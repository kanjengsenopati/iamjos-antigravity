<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class StorageFallbackController extends Controller
{
    /**
     * Melayani file publik dari storage/app/public/{path} ketika symlink public/storage
     * tidak dapat dibuat pada lingkungan shared hosting (mis. symlink() dinonaktifkan).
     *
     * Tetap mempertahankan kompatibilitas penuh dengan signed temporary URL milik
     * disk 'local' Laravel 12 (?signature=...&expires=...).
     *
     * Catatan: Jika symlink fisik public/storage sudah ada, Nginx/Apache akan melayani
     * file publik secara langsung tanpa menyentuh controller ini (zero overhead).
     */
    public function serve(Request $request, string $path): Response
    {
        // Pertahankan dukungan penuh untuk Laravel 12 signed temporary URL (disk 'local')
        if ($request->has('signature')) {
            abort_unless($request->hasValidSignature(), 403);

            return Storage::disk('local')->response($path);
        }

        $normalized = str_replace('\\', '/', ltrim($path, '/'));

        // Tolak path kosong, null byte, atau traversal
        if ($normalized === '' || str_contains($normalized, "\0") || str_contains($normalized, '..')) {
            abort(404);
        }

        // Tolak akses ke file/folder tersembunyi (diawali titik seperti .gitignore / .htaccess)
        foreach (explode('/', $normalized) as $segment) {
            if ($segment === '' || str_starts_with($segment, '.')) {
                abort(404);
            }
        }

        $baseRoot = realpath(storage_path('app/public'));
        if ($baseRoot === false) {
            abort(404);
        }

        $targetPath = realpath($baseRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized));
        if ($targetPath === false) {
            abort(404);
        }

        // Pastikan path hasil resolve benar-benar berada di dalam storage/app/public
        $basePrefix = rtrim($baseRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (!str_starts_with($targetPath, $basePrefix) || !is_file($targetPath) || !is_readable($targetPath)) {
            abort(404);
        }

        return response()->file($targetPath, [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
