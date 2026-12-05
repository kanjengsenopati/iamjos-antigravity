<?php

namespace App\Providers;

use App\Models\NavigationMenu;
use App\Models\SidebarBlock;
use App\View\Composers\PublicLayoutComposer;
use App\View\Composers\PublicSidebarComposer;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class NavigationServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Reconciled single source of truth for public layouts and navbar
        View::composer(['components.layouts.public', 'layouts.public', 'components.public.navbar'], function ($view) {
            $journal = PublicSidebarComposer::resolveJournal($view);

            if (!$journal) {
                $view->with([
                    'primaryNavItems' => collect(),
                    'userNavItems' => collect(),
                    'footerNavItems' => collect(),
                    'sidebarBlocks' => collect(),
                    'leftSidebarBlocks' => collect(),
                    'primaryMenu' => collect(),
                    'isCustomPrimaryMenu' => false,
                    'userMenu' => collect(),
                    'footerMenu' => collect(),
                    'currentJournal' => null,
                ]);
                return;
            }

            $navData = app(PublicLayoutComposer::class)->composeNavigationData($journal);
            $sidebarBlocks = PublicSidebarComposer::resolveBlocksForJournal($journal, 'right');
            $leftSidebarBlocks = PublicSidebarComposer::resolveBlocksForJournal($journal, 'left');

            $view->with(array_merge($navData, [
                'journal' => $journal,
                'currentJournal' => $journal,
                'sidebarBlocks' => $sidebarBlocks,
                'leftSidebarBlocks' => $leftSidebarBlocks,
            ]));
        });

        // Compose navigation data for admin settings page
        View::composer(['admin.journals.settings-navigation', 'journal.admin.settings.navigation'], function ($view) {
            $journal = current_journal();

            if (!$journal) {
                return;
            }

            // Get all menus for this journal (OJS 3.3 uses assignments)
            $menus = NavigationMenu::where('journal_id', $journal->id)
                ->with(['assignments' => function ($q) {
                    $q->orderBy('order')->with('item');
                }])
                ->get();

            // Get all sidebar blocks
            $sidebarBlocks = SidebarBlock::forJournal($journal->id)
                ->ordered()
                ->get();

            // Available system blocks
            $availableSystemBlocks = SidebarBlock::getSystemBlocks();

            $view->with([
                'navigationMenus' => $menus,
                'sidebarBlocks' => $sidebarBlocks,
                'availableSystemBlocks' => $availableSystemBlocks,
            ]);
        });
    }
}
