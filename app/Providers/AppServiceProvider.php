<?php

namespace App\Providers;

use App\Models\Issue;
use App\Models\Submission;
use App\Models\ReviewAssignment;
use App\Policies\IssuePolicy;
use App\Policies\SubmissionPolicy;
use App\Policies\ReviewAssignmentPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
use App\View\Composers\PublicLayoutComposer;
use App\View\Composers\SiteLayoutComposer;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(
            \App\Services\SettingsManager::class,
            fn () => new \App\Services\SettingsManager()
        );

        $this->app->singleton(\App\Services\LicenseService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // ─── Keamanan: Peringatkan jika Redis berjalan tanpa password di production ───
        // Redis tanpa autentikasi di production adalah risiko keamanan serius.
        // Set REDIS_PASSWORD di .env untuk menghilangkan peringatan ini.
        if (app()->environment('production') && empty(config('database.redis.default.password'))) {
            \Illuminate\Support\Facades\Log::warning(
                'SECURITY WARNING: Redis berjalan tanpa autentikasi di environment production. ' .
                'Set REDIS_PASSWORD di file .env untuk mengamankan instance Redis Anda.'
            );
        }

        if (str_starts_with(config('app.url'), 'https://')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        Paginator::defaultView('vendor.pagination.tailwind');
        // Paginator::defaultSimpleView('vendor.pagination.simple-tailwind');

        \Carbon\Carbon::setLocale('id');

        // ─── Storage Route Fallback (kompatibel dengan Laravel 12 storage.local) ───
        // Didaftarkan setelah seluruh provider boot agar melayani file publik di
        // storage/app/public/{path} ketika symlink public/storage tidak tersedia,
        // sekaligus tetap mempertahankan signed temporary URL untuk disk 'local'.
        $this->app->booted(function () {
            \Illuminate\Support\Facades\Route::get(
                '/storage/{path}',
                [\App\Http\Controllers\Public\StorageFallbackController::class, 'serve']
            )->where('path', '.*')->name('storage.local');
        });

        /**
         * Directive @journalRole
         * Cara pakai: @journalRole('Editor|Manager', $journal->id) ... @endJournalRole
         */
        Blade::if('journalRole', function ($roles, $journalParam = null) {
            $user = Auth::user();
            
            if (!$user) {
                return false;
            }

            // Jika parameter tidak dikirim, ambil dari route
            if (is_null($journalParam)) {
                $journalParam = request()->route('journal');
            }

            // Resolve ID
            $journalId = null;
            if ($journalParam instanceof \App\Models\Journal) {
                $journalId = $journalParam->id;
            } elseif (is_string($journalParam)) {
                if (\Illuminate\Support\Str::isUuid($journalParam)) {
                    $journalId = $journalParam;
                } else {
                    $journal = \App\Models\Journal::where('slug', $journalParam)
                                ->first(['id']);
                    $journalId = $journal ? $journal->id : null;
                }
            } elseif (is_numeric($journalParam)) {
                 $journalId = $journalParam;
            }

            if (!$journalId) {
                return false; 
            }

            return $user->hasJournalRole($roles, $journalId);
        });

        /**
         * Directive @journalPermission
         * Usage: @journalPermission([1, 2], $journal->id) ... @endJournalPermission
         * Or: @journalPermission([Role::LEVEL_MANAGER, Role::LEVEL_SECTION_EDITOR], $journal->id)
         */
        Blade::if('journalPermission', function ($levels, $journalParam = null) {
            $user = Auth::user();

            if (!$user) {
                return false;
            }

             // Jika parameter tidak dikirim, ambil dari route
            if (is_null($journalParam)) {
                $journalParam = request()->route('journal');
            }

            // Resolve ID
            $journalId = null;
            if ($journalParam instanceof \App\Models\Journal) {
                $journalId = $journalParam->id;
            } elseif (is_string($journalParam)) {
                if (\Illuminate\Support\Str::isUuid($journalParam)) {
                    $journalId = $journalParam;
                } else {
                    $journal = \App\Models\Journal::where('slug', $journalParam)
                                ->first(['id']);
                    $journalId = $journal ? $journal->id : null;
                }
            } elseif (is_numeric($journalParam)) {
                 $journalId = $journalParam;
            }

            if (!$journalId) {
                return false;
            }

            return $user->hasJournalPermission($levels, $journalId);
        });

        // Register View Composer for Public Layout (both regular and component versions)
        View::composer([
            'layouts.public',
            'components.layouts.public',
        ], PublicLayoutComposer::class);

        // Also register PublicSidebarComposer to the layouts because they check $sidebarBlocks->isNotEmpty()
        View::composer([
            'layouts.public',
            'components.layouts.public',
        ], \App\View\Composers\PublicSidebarComposer::class);

        // Register View Composer for Public Sidebar
        View::composer([
            'components.public.sidebar',
        ], \App\View\Composers\PublicSidebarComposer::class);

        // ─── Global Locale Sharing ────────────────────────────────────────────
        // Share $currentLocale and $isId to ALL views so every layout/component
        // can render translated labels without declaring @php blocks locally.
        // Source of truth: session('app_locale') → app()->getLocale()
        View::composer('*', function ($view) {
            $currentLocale = session('app_locale', app()->getLocale());
            $view->with('currentLocale', $currentLocale);
            $view->with('isId', in_array($currentLocale, ['id', 'id_ID']));
        });

        // Register View Composer for Portal/Site Layout
        View::composer([
            'layouts.portal',
            'site.*',
            'components.site.navbar',
            'components.site.footer',
        ], SiteLayoutComposer::class);

        // Register custom phpmail mail driver
        Mail::extend('phpmail', function (array $config) {
            return new \App\Mail\Transport\PhpMailTransport();
        });

        // Override Laravel mail configuration dynamically from database SystemSettings
        try {
            $isStaging = \App\Http\Middleware\StagingEnvironmentShield::isStaging();
            $allowStagingLiveMail = (bool) env('STAGING_ALLOW_LIVE_MAIL', false);
            $stagingMailTo = env('STAGING_MAIL_TO');

            if ($isStaging && !empty($stagingMailTo)) {
                Mail::alwaysTo($stagingMailTo);
            }

            if ($isStaging && !$allowStagingLiveMail && empty($stagingMailTo)) {
                // Staging Safety Shield: prevent accidental live emails to real authors/reviewers
                config(['mail.default' => 'log']);
            } else {
                $mailer = \App\Facades\Settings::system('mail_mailer');
                if ($mailer) {
                    config(['mail.default' => $mailer]);
                    config(['mail.mailers.smtp.host' => \App\Facades\Settings::system('mail_host', config('mail.mailers.smtp.host'))]);
                    config(['mail.mailers.smtp.port' => (int) \App\Facades\Settings::system('mail_port', config('mail.mailers.smtp.port'))]);
                    config(['mail.mailers.smtp.username' => \App\Facades\Settings::system('mail_username', config('mail.mailers.smtp.username'))]);
                    config(['mail.mailers.smtp.password' => \App\Facades\Settings::system('mail_password', config('mail.mailers.smtp.password'))]);
                    
                    $encryption = \App\Facades\Settings::system('mail_encryption');
                    if ($encryption === 'ssl') {
                        config(['mail.mailers.smtp.scheme' => 'smtps']);
                    } elseif ($encryption === 'tls') {
                        config(['mail.mailers.smtp.scheme' => null]);
                    } else {
                        config(['mail.mailers.smtp.scheme' => null]);
                    }
                    
                    config(['mail.from.address' => \App\Facades\Settings::system('mail_from_address', config('mail.from.address'))]);
                    config(['mail.from.name' => \App\Facades\Settings::system('mail_from_name', config('mail.from.name'))]);
                }
            }

            // Override dynamic queue connection from database
            $queueConnection = \App\Facades\Settings::system('mail_queue_connection');
            if ($queueConnection) {
                config(['queue.default' => $queueConnection]);
            }
        } catch (\Throwable $e) {
            // Silence database/connection errors during early boot (e.g. migrations, install, seeds)
        }
    }
}
