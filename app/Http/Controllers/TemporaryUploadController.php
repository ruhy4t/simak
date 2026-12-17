<?php

namespace App\Http\Controllers;

use App\Services\TemporaryUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class TemporaryUploadController extends Controller
{
    public function __construct(private readonly TemporaryUploadService $temporaryUploads)
    {
    }

    public function store(Request $request)
    {
        if (app()->environment('production') && $this->temporaryUploads->disk() !== 'b2') {
            return response()->json(['success' => false, 'message' => 'Penyimpanan dokumen belum tersedia. Hubungi administrator.'], 503);
        }

        $validator = Validator::make($request->all(), [
            'file' => 'required|file|mimes:pdf,jpg,jpeg,png,webp|max:2048', // Max 2MB
        ], [
            'file.required' => 'File wajib dipilih.',
            'file.file' => 'Berkas yang diunggah tidak valid.',
            'file.mimes' => 'Format file harus PDF, JPG, PNG, atau WebP.',
            'file.max' => 'Ukuran file maksimal 2 MB. Silakan kompres file terlebih dahulu.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first('file'),
                'errors' => $validator->errors(),
            ], 422);
        }

        $file = $request->file('file');
        $path = $this->temporaryUploads->createPath(
            $file->getClientOriginalName(),
            $request->user()->getAuthIdentifier(),
        );
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath());
        $extension = strtolower($file->getClientOriginalExtension());
        if (!in_array($mime, config('uploads.allowed_mime_by_extension.'.$extension, []), true)) {
            return response()->json(['success' => false, 'message' => 'Isi dokumen tidak sesuai dengan ekstensi file.'], 422);
        }

        try {
            $disk = $this->temporaryUploads->disk();
            $stored = Storage::disk($disk)->putFileAs(dirname($path), $file, basename($path));
            if (!$stored) {
                throw new \RuntimeException('Berkas sementara gagal disimpan.');
            }

            return response()->json([
                'success' => true,
                'path' => $path,
                'disk' => $disk,
                'metadata' => [
                    'mime_type' => $mime,
                    'size' => $file->getSize(),
                    'expires_in' => (int) config('uploads.temporary_ttl_hours') * 3600,
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Temp upload failed: '.$e->getMessage());
            return $this->safeJsonError('Upload gagal', $e);
        }
    }
}
