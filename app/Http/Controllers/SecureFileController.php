<?php

namespace App\Http\Controllers;

use Aws\Exception\AwsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use League\Flysystem\UnableToReadFile;

class SecureFileController extends Controller
{
    /**
     * Get the storage disk to use based on environment
     */
    protected function getDisk(): string
    {
        // Use B2 if configured, otherwise fall back to local
        if (config('filesystems.disks.b2.key') && app()->environment('production')) {
            return 'b2';
        }
        return 'private_docs';
    }

    /**
     * Serve a file from storage (B2 in production, local in development)
     * Route: GET /dokumen/lihat/{path}
     */
    public function show(Request $request, $path)
    {
        if (!Auth::check()) {
            abort(403, 'Akses ditolak.');
        }

        if (strpos($path, '..') !== false || preg_match('/[\x00-\x1F\x7F]/', $path)) {
            abort(400, 'Invalid path.');
        }

        $path = ltrim(str_replace('\\', '/', $path), '/');

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (!in_array($extension, ['pdf', 'webp', 'jpg', 'jpeg', 'png'], true)) {
            abort(400, 'Format file tidak didukung.');
        }

        $this->authorizeFileAccess($path);

        $pathsToTry = [$path];
        if (str_starts_with($path, 'dokumen/')) {
            $pathsToTry[] = substr($path, 8);
        }

        $mimeType = match ($extension) {
            'pdf' => 'application/pdf',
            'webp' => 'image/webp',
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            default => 'application/octet-stream',
        };

        $headers = [
            'Content-Type' => $mimeType,
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ];

        if ($this->getDisk() === 'b2') {
            foreach ($pathsToTry as $key) {
                try {
                    // Read once: exists() and response() would issue separate metadata requests.
                    $stream = Storage::disk('b2')->readStream($key);
                } catch (UnableToReadFile $error) {
                    $cause = $error->getPrevious();
                    if ($cause instanceof AwsException && $cause->getStatusCode() === 404
                        && in_array($cause->getAwsErrorCode(), ['NoSuchKey', 'NotFound'], true)) {
                        continue;
                    }

                    Log::error('B2 document read failed', [
                        'path' => $key,
                        'status' => $cause instanceof AwsException ? $cause->getStatusCode() : null,
                        'code' => $cause instanceof AwsException ? $cause->getAwsErrorCode() : get_debug_type($cause),
                    ]);

                    return response('Berkas belum dapat diakses. Coba lagi nanti.', 503, [
                        'Content-Type' => 'text/plain; charset=UTF-8',
                        'Cache-Control' => 'private, no-store',
                    ]);
                }

                return response()->streamDownload(static function () use ($stream) {
                    try {
                        fpassthru($stream);
                    } finally {
                        fclose($stream);
                    }
                }, basename($key), $headers, 'inline');
            }
        }

        // Opening a local disk would create its root on read-only deployments.
        if (is_dir(config('filesystems.disks.private_docs.root'))) {
            $local = Storage::disk('private_docs');
            foreach ($pathsToTry as $key) {
                if ($local->exists($key)) {
                    return $local->response($key, basename($key), $headers, 'inline');
                }
            }
        }

        Log::warning('Document not found in storage', ['path' => $path]);

        return response('Berkas tidak ditemukan di penyimpanan. Hubungi pengelola SIMAK.', 404, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    protected function authorizeFileAccess(string $path): void
    {
        $user = Auth::user();

        if (!$user) {
            abort(403, 'Akses ditolak.');
        }

        if (in_array($user->role, ['Dinas', 'SuperAdmin'], true)) {
            return;
        }

        $paths = array_values(array_unique([
            $path,
            ltrim($path, '/'),
            str_starts_with($path, 'dokumen/') ? substr($path, 8) : 'dokumen/' . ltrim($path, '/'),
        ]));

        $mutasiKeluar = $this->findByFileColumns('mutasi_keluar', [
            'file_suket_keluar',
            'file_suket_dapo',
            'file_suket_diterima',
            'file_rapor',
            'file_arsip_scan',
        ], $paths);

        if ($mutasiKeluar) {
            $allowed = $user->role === 'Operator'
                ? $mutasiKeluar->pengusul === $user->username
                : $mutasiKeluar->npsn_sekolah_asal === $user->npsn || $mutasiKeluar->pengusul === $user->username;

            abort_unless($allowed, 403, 'Anda tidak berhak mengakses dokumen ini.');
            return;
        }

        $mutasiMasuk = $this->findByFileColumns('mutasi_masuk', [
            'file_surat_permohonan',
            'file_arsip_scan',
        ], $paths);

        if ($mutasiMasuk) {
            $allowed = $user->role === 'Operator'
                ? $mutasiMasuk->pengusul === $user->username
                : $mutasiMasuk->npsn_sekolah_tujuan === $user->npsn || $mutasiMasuk->pengusul === $user->username;

            abort_unless($allowed, 403, 'Anda tidak berhak mengakses dokumen ini.');
            return;
        }

        $siswa = $this->findByFileColumns('mutasi_masuk_siswa', [
            'file_surat_pindah',
            'file_surat_dapodik',
            'file_rekomendasi',
            'file_ijazah_sd',
            'file_rapor',
            'file_surat_penyaluran',
            'file_rekam_didik',
        ], $paths);

        if ($siswa) {
            $parent = DB::table('mutasi_masuk')->where('id_mutasi', $siswa->id_mutasi)->first();
            $allowed = $parent && ($user->role === 'Operator'
                ? $parent->pengusul === $user->username
                : $parent->npsn_sekolah_tujuan === $user->npsn || $parent->pengusul === $user->username);

            abort_unless($allowed, 403, 'Anda tidak berhak mengakses dokumen ini.');
            return;
        }

        Log::warning("File access denied because no owner record was found: {$path}");
        abort(403, 'Anda tidak berhak mengakses dokumen ini.');
    }

    protected function findByFileColumns(string $table, array $columns, array $paths): ?object
    {
        return DB::table($table)
            ->where(function ($query) use ($columns, $paths) {
                foreach ($columns as $column) {
                    $query->orWhereIn($column, $paths);
                }
            })
            ->first();
    }
}
