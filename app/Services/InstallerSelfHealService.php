<?php

namespace App\Services;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Symfony\Component\Process\Process;

class InstallerSelfHealService
{
    /**
     * Daftar fungsi PHP yang dinonaktifkan di php.ini (disable_functions).
     *
     * @return array<int, string>
     */
    public function getDisabledFunctions(): array
    {
        return array_values(array_filter(array_map(
            'trim',
            explode(',', (string) (ini_get('disable_functions') ?: ''))
        )));
    }

    /**
     * Periksa apakah sebuah fungsi PHP aktif dan tidak masuk disable_functions.
     */
    public function isFunctionAvailable(string $function): bool
    {
        return function_exists($function) && !in_array($function, $this->getDisabledFunctions(), true);
    }

    /**
     * Kembalikan status akses storage publik:
     * - 'symlink'  : public/storage symlink atau junction fisik aktif
     * - 'fallback' : route fallback Laravel (/storage/{path}) aktif & folder target dapat dibaca
     * - 'none'     : belum tersedia
     */
    public function getStorageLinkStatus(): string
    {
        $link = public_path('storage');
        if (is_link($link) || (file_exists($link) && is_dir($link))) {
            return 'symlink';
        }

        $target = storage_path('app/public');
        if (Route::has('storage.local') && is_dir($target) && is_readable($target)) {
            return 'fallback';
        }

        return 'none';
    }

    /**
     * Smart Self-Healing untuk file/direktori permission.
     *
     * Alur:
     * 1. Untuk .env: salin dari .env.example jika belum ada, lalu chmod 0664 jika read-only.
     * 2. Untuk direktori:
     *    a. Belum ada -> mkdir(0775, true)
     *    b. Tidak writable -> chmod(0775)
     *    c. Masih tidak writable tapi parent writable -> buat ulang direktori milik web server & pindahkan isi
     *    d. Tetap terkunci OS/root -> kembalikan diagnosa + perintah salin 1-klik
     */
    public function fixPermission(string $key, string $path): array
    {
        $cleanPath = rtrim($path, "/\\");

        // Kasus khusus file .env
        if ($key === '.env') {
            if (!file_exists($cleanPath)) {
                return $this->fixEnvFile();
            }

            clearstatcache(true, $cleanPath);
            if (is_writable($cleanPath)) {
                return [
                    'key'            => $key,
                    'fixed'          => true,
                    'method'         => 'already_ok',
                    'message'        => 'File .env sudah dapat ditulis.',
                    'manual_command' => null,
                ];
            }

            @chmod($cleanPath, 0664);
            clearstatcache(true, $cleanPath);

            if (is_writable($cleanPath)) {
                return [
                    'key'            => $key,
                    'fixed'          => true,
                    'method'         => 'chmod',
                    'message'        => 'Izin file .env berhasil diperbaiki (0664).',
                    'manual_command' => null,
                ];
            }

            return [
                'key'            => $key,
                'fixed'          => false,
                'method'         => 'manual_required',
                'message'        => 'File .env tidak dapat diubah izinnya oleh web server (kemungkinan dimiliki user root).',
                'manual_command' => 'chmod 664 ' . $cleanPath,
            ];
        }

        // Kasus 1: Direktori belum ada -> buat baru
        if (!file_exists($cleanPath)) {
            @mkdir($cleanPath, 0775, true);
            clearstatcache(true, $cleanPath);

            if (is_dir($cleanPath) && is_writable($cleanPath)) {
                return [
                    'key'            => $key,
                    'fixed'          => true,
                    'method'         => 'mkdir',
                    'message'        => "Direktori {$key} berhasil dibuat dan kini dapat ditulis.",
                    'manual_command' => null,
                ];
            }
        }

        // Kasus 2: Sudah writable
        clearstatcache(true, $cleanPath);
        if (is_dir($cleanPath) && is_writable($cleanPath)) {
            return [
                'key'            => $key,
                'fixed'          => true,
                'method'         => 'already_ok',
                'message'        => "Direktori {$key} sudah dapat ditulis.",
                'manual_command' => null,
            ];
        }

        // Kasus 3: Coba chmod 0775
        if (is_dir($cleanPath)) {
            @chmod($cleanPath, 0775);
            clearstatcache(true, $cleanPath);

            if (is_writable($cleanPath)) {
                return [
                    'key'            => $key,
                    'fixed'          => true,
                    'method'         => 'chmod',
                    'message'        => "Izin direktori {$key} berhasil diperbaiki (0775).",
                    'manual_command' => null,
                ];
            }
        }

        // Kasus 4: Smart Recreate jika parent writable (umum pada folder hasil extract ZIP/Git beda owner)
        // Jangan lakukan smart recreate pada root storage/ agar tidak mengganggu session/log aktif.
        $parentDir = dirname($cleanPath);
        $isSafeToRecreate = is_dir($cleanPath)
            && is_writable($parentDir)
            && realpath($cleanPath) !== realpath(storage_path())
            && realpath($cleanPath) !== realpath(base_path());

        if ($isSafeToRecreate) {
            $recreated = $this->recreateDirectoryAsWebServer($cleanPath);
            clearstatcache(true, $cleanPath);

            if ($recreated && is_dir($cleanPath) && is_writable($cleanPath)) {
                return [
                    'key'            => $key,
                    'fixed'          => true,
                    'method'         => 'recreate',
                    'message'        => "Direktori {$key} berhasil dibuat ulang dengan kepemilikan web server dan kini dapat ditulis.",
                    'manual_command' => null,
                ];
            }
        }

        // Kasus 5: Terkunci oleh OS / owner root
        return [
            'key'            => $key,
            'fixed'          => false,
            'method'         => 'manual_required',
            'message'        => "Server menolak perubahan izin pada {$key} (kemungkinan dimiliki user root/berbeda). Salin perintah di bawah untuk dijalankan di panel/terminal server.",
            'manual_command' => 'chmod -R 775 ' . $cleanPath,
        ];
    }

    /**
     * Multi-Tier Storage Link Self-Healing:
     * Tier 1: PHP symlink() / Artisan storage:link
     * Tier 2: Shell ln -sfn (Linux via proc_open/exec) atau mklink /J (Windows)
     * Tier 3: Laravel Storage Route Fallback (/storage/{path})
     */
    public function fixStorageLink(): array
    {
        $target = storage_path('app/public');
        $link = public_path('storage');

        // Pastikan folder target storage/app/public/ ada terlebih dahulu
        if (!is_dir($target)) {
            $this->fixPermission('storage/app/public/', $target);
        }

        // Cek apakah symlink fisik sudah ada
        clearstatcache(true, $link);
        if (is_link($link) || (file_exists($link) && is_dir($link))) {
            return [
                'key'            => 'storage_link',
                'fixed'          => true,
                'mode'           => 'symlink',
                'method'         => 'already_ok',
                'message'        => 'Storage Symlink sudah aktif.',
                'manual_command' => null,
            ];
        }

        // Tier 1: PHP native symlink() / Artisan storage:link
        if ($this->isFunctionAvailable('symlink') && is_dir($target)) {
            try {
                Artisan::call('storage:link');
            } catch (\Throwable $e) {
                @symlink($target, $link);
            }

            clearstatcache(true, $link);
            if (is_link($link) || file_exists($link)) {
                return [
                    'key'            => 'storage_link',
                    'fixed'          => true,
                    'mode'           => 'symlink',
                    'method'         => 'php_symlink',
                    'message'        => 'Storage Symlink berhasil dibuat.',
                    'manual_command' => null,
                ];
            }
        }

        // Tier 2: OS command via proc_open / exec
        if (is_dir($target)) {
            if (PHP_OS_FAMILY === 'Windows') {
                if ($this->isFunctionAvailable('exec')) {
                    @exec('mklink /J "' . $link . '" "' . $target . '"');
                }
            } else {
                if ($this->isFunctionAvailable('proc_open')) {
                    try {
                        $process = new Process(['ln', '-sfn', $target, $link]);
                        $process->setTimeout(10);
                        $process->run();
                    } catch (\Throwable $e) {
                        // Lanjut ke fallback berikutnya
                    }
                } elseif ($this->isFunctionAvailable('exec')) {
                    @exec('ln -sfn ' . escapeshellarg($target) . ' ' . escapeshellarg($link));
                }
            }

            clearstatcache(true, $link);
            if (is_link($link) || file_exists($link)) {
                return [
                    'key'            => 'storage_link',
                    'fixed'          => true,
                    'mode'           => 'symlink',
                    'method'         => 'shell_link',
                    'message'        => 'Storage Symlink berhasil dibuat melalui perintah sistem.',
                    'manual_command' => null,
                ];
            }
        }

        // Tier 3: Laravel Storage Route Fallback
        if (Route::has('storage.local') && is_dir($target) && is_readable($target)) {
            return [
                'key'            => 'storage_link',
                'fixed'          => true,
                'mode'           => 'fallback',
                'method'         => 'route_fallback',
                'message'        => 'Fungsi symlink dibatasi server, namun Mode Fallback (/storage/...) otomatis aktif sehingga file publik tetap dapat diakses tanpa terminal.',
                'manual_command' => null,
            ];
        }

        return [
            'key'            => 'storage_link',
            'fixed'          => false,
            'mode'           => 'none',
            'method'         => 'manual_required',
            'message'        => 'Gagal mengaktifkan Storage Symlink. Pastikan direktori storage/app/public/ dapat dibaca.',
            'manual_command' => 'php artisan storage:link',
        ];
    }

    /**
     * Salin .env.example menjadi .env jika belum ada.
     */
    public function fixEnvFile(): array
    {
        $envPath = base_path('.env');
        $examplePath = base_path('.env.example');

        if (file_exists($envPath)) {
            return [
                'key'            => 'env',
                'fixed'          => true,
                'method'         => 'already_ok',
                'message'        => 'File .env sudah tersedia.',
                'manual_command' => null,
            ];
        }

        if (!file_exists($examplePath)) {
            return [
                'key'            => 'env',
                'fixed'          => false,
                'method'         => 'manual_required',
                'message'        => 'File template .env.example tidak ditemukan di root aplikasi.',
                'manual_command' => null,
            ];
        }

        if (is_writable(base_path()) && @copy($examplePath, $envPath)) {
            @chmod($envPath, 0664);
            clearstatcache(true, $envPath);

            return [
                'key'            => 'env',
                'fixed'          => true,
                'method'         => 'copy_example',
                'message'        => 'File .env berhasil dibuat dari .env.example.',
                'manual_command' => null,
            ];
        }

        return [
            'key'            => 'env',
            'fixed'          => false,
            'method'         => 'manual_required',
            'message'        => 'Tidak memiliki izin untuk membuat file .env di direktori root aplikasi.',
            'manual_command' => 'cp .env.example .env && php artisan key:generate',
        ];
    }

    /**
     * Generate APP_KEY jika belum terkonfigurasi di .env.
     */
    public function fixAppKey(): array
    {
        $envPath = base_path('.env');

        if (!file_exists($envPath)) {
            $envRes = $this->fixEnvFile();
            if (!$envRes['fixed']) {
                return [
                    'key'            => 'app_key',
                    'fixed'          => false,
                    'method'         => 'manual_required',
                    'message'        => 'File .env belum tersedia untuk menyimpan APP_KEY.',
                    'manual_command' => 'cp .env.example .env && php artisan key:generate',
                ];
            }
        }

        $envRaw = @file_get_contents($envPath) ?: '';
        if (preg_match('/^APP_KEY=base64:.+/m', $envRaw)) {
            return [
                'key'            => 'app_key',
                'fixed'          => true,
                'method'         => 'already_ok',
                'message'        => 'APP_KEY sudah terkonfigurasi.',
                'manual_command' => null,
            ];
        }

        if (!is_writable($envPath)) {
            $this->fixPermission('.env', $envPath);
        }

        if (is_writable($envPath)) {
            try {
                Artisan::call('key:generate', ['--force' => true]);
                clearstatcache(true, $envPath);
                $updatedRaw = @file_get_contents($envPath) ?: '';

                if (preg_match('/^APP_KEY=base64:.+/m', $updatedRaw)) {
                    return [
                        'key'            => 'app_key',
                        'fixed'          => true,
                        'method'         => 'artisan_key_generate',
                        'message'        => 'APP_KEY berhasil di-generate secara otomatis.',
                        'manual_command' => null,
                    ];
                }
            } catch (\Throwable $e) {
                // Fallback manual key generation jika Artisan gagal
                $generatedKey = 'base64:' . base64_encode(random_bytes(32));
                if (preg_match('/^APP_KEY=.*/m', $envRaw)) {
                    $newContent = preg_replace('/^APP_KEY=.*/m', 'APP_KEY=' . $generatedKey, $envRaw);
                } else {
                    $newContent = rtrim($envRaw) . "\nAPP_KEY=" . $generatedKey . "\n";
                }

                if (@file_put_contents($envPath, $newContent) !== false) {
                    return [
                        'key'            => 'app_key',
                        'fixed'          => true,
                        'method'         => 'native_key_generate',
                        'message'        => 'APP_KEY berhasil di-generate secara otomatis.',
                        'manual_command' => null,
                    ];
                }
            }
        }

        return [
            'key'            => 'app_key',
            'fixed'          => false,
            'method'         => 'manual_required',
            'message'        => 'Gagal menulis APP_KEY ke file .env (pastikan .env dapat ditulis).',
            'manual_command' => 'php artisan key:generate',
        ];
    }

    /**
     * Jalankan perbaikan untuk semua item yang bisa disembuhkan sekaligus.
     *
     * @param  array<string, string>  $permissionPaths
     * @return array<int, array<string, mixed>>
     */
    public function fixAll(array $permissionPaths): array
    {
        $results = [];

        // 1. Pastikan .env ada & APP_KEY terisi
        if (!file_exists(base_path('.env'))) {
            $results[] = $this->fixEnvFile();
        }

        $envRaw = file_exists(base_path('.env')) ? (@file_get_contents(base_path('.env')) ?: '') : '';
        if (!preg_match('/^APP_KEY=base64:.+/m', $envRaw)) {
            $results[] = $this->fixAppKey();
        }

        // 2. Perbaiki semua permission yang bermasalah
        foreach ($permissionPaths as $key => $path) {
            clearstatcache(true, $path);
            if (!file_exists($path) || !is_writable($path)) {
                $results[] = $this->fixPermission($key, $path);
            }
        }

        // 3. Perbaiki Storage Symlink jika belum aktif
        if ($this->getStorageLinkStatus() === 'none') {
            $results[] = $this->fixStorageLink();
        }

        return $results;
    }

    /**
     * Buat ulang direktori milik user web server dengan menyalin isi lama
     * dan memindahkan direktori lama ke backup sementara.
     */
    private function recreateDirectoryAsWebServer(string $dirPath): bool
    {
        try {
            $suffix = bin2hex(random_bytes(4));
        } catch (\Throwable $e) {
            $suffix = (string) mt_rand(100000, 999999);
        }

        $tempDir = $dirPath . '_selfheal_' . $suffix;
        $backupDir = $dirPath . '_bak_' . date('YmdHis') . '_' . $suffix;

        if (!@mkdir($tempDir, 0775, true)) {
            return false;
        }

        // Salin isi direktori lama jika dapat dibaca
        if (is_readable($dirPath)) {
            $this->copyDirectoryContents($dirPath, $tempDir);
        }

        // Tukar direktori lama dengan direktori baru milik web server
        if (!@rename($dirPath, $backupDir)) {
            @File::deleteDirectory($tempDir);
            return false;
        }

        if (!@rename($tempDir, $dirPath)) {
            // Rollback jika rename gagal
            @rename($backupDir, $dirPath);
            @File::deleteDirectory($tempDir);
            return false;
        }

        // Coba hapus backup jika memungkinkan (jika gagal karena owner berbeda, abaikan dengan aman)
        @File::deleteDirectory($backupDir);

        return true;
    }

    /**
     * Salin isi direktori secara rekursif tanpa menghentikan proses jika ada file yang terkunci.
     */
    private function copyDirectoryContents(string $source, string $destination): void
    {
        $items = @scandir($source);
        if (!is_array($items)) {
            return;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $srcPath = $source . DIRECTORY_SEPARATOR . $item;
            $dstPath = $destination . DIRECTORY_SEPARATOR . $item;

            if (is_dir($srcPath)) {
                if (@mkdir($dstPath, 0775, true) || is_dir($dstPath)) {
                    $this->copyDirectoryContents($srcPath, $dstPath);
                }
            } elseif (is_file($srcPath) && is_readable($srcPath)) {
                @copy($srcPath, $dstPath);
                @chmod($dstPath, 0664);
            }
        }
    }
}
