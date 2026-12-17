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

    // Local development and tests only. Production clients upload directly to B2.
    public function store(Request $request)
    {
        if (!app()->environment('local', 'testing')) {
            return response()->json(['success' => false, 'message' => 'Muat ulang halaman untuk mengunggah langsung ke B2.'], 409);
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

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $path = $this->temporaryUploads->createPath(
                $file->getClientOriginalName(),
                $request->user()->getAuthIdentifier(),
            );

            try {
                $disk = $this->temporaryUploads->disk();
                Storage::disk($disk)->put($path, file_get_contents($file->getRealPath()));
                $metadata = $this->temporaryUploads->validateOwned(
                    $path,
                    $request->user()->getAuthIdentifier(),
                );
                Log::info("Temp file uploaded to {$disk}: {$path}");

                return response()->json([
                    'success' => true,
                    'path' => $path,
                    'disk' => $disk,
                    'metadata' => [
                        'mime_type' => $metadata['mime_type'],
                        'size' => $metadata['size'],
                        'expires_in' => (int) config('uploads.temporary_ttl_hours') * 3600,
                    ],
                ]);
            } catch (\Exception $e) {
                Log::error("Temp upload failed: " . $e->getMessage());
                return $this->safeJsonError('Upload gagal', $e);
            }
        }
        return response()->json(['success' => false, 'message' => 'No file uploaded'], 400);
    }

    /**
     * Generate Presigned URL for Direct Upload (B2/S3)
     */
    public function generateUploadUrl(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'filename' => 'required|string',
            'size' => 'required|integer|min:1|max:'.config('uploads.temporary_max_bytes'),
            'content_type' => 'required|string|in:application/pdf,image/jpeg,image/png,image/webp'
        ], [
            'filename.required' => 'Nama file tidak terbaca.',
            'content_type.required' => 'Tipe file tidak terbaca.',
            'content_type.in' => 'Format file harus PDF, JPG, PNG, atau WebP.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $filename = $request->input('filename');
        $contentType = $request->input('content_type');
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $allowedMimeByExtension = [
            'pdf' => 'application/pdf',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
        ];

        if (!isset($allowedMimeByExtension[$ext]) || $allowedMimeByExtension[$ext] !== $contentType) {
            return response()->json([
                'success' => false,
                'message' => 'Format file tidak didukung.'
            ], 422);
        }

        if ($this->temporaryUploads->disk() !== 'b2' || !config('filesystems.disks.b2.bucket')
            || !config('filesystems.disks.b2.endpoint') || !config('filesystems.disks.b2.secret')) {
            return response()->json([
                'success' => false,
                'message' => 'Unggahan langsung ke B2 belum tersedia. Hubungi administrator.',
            ], 503);
        }

        // Secure Filename
        $path = $this->temporaryUploads->createPath(
            $filename,
            $request->user()->getAuthIdentifier(),
        );

        try {
            // 3. Generate Presigned URL using AWS S3 Client directly
            // Note: Flysystem v3 doesn't expose getClient(), so we create the client directly
            $bucket = config('filesystems.disks.b2.bucket');
            $endpoint = config('filesystems.disks.b2.endpoint');
            $region = config('filesystems.disks.b2.region', 'us-west-004');
            $key = config('filesystems.disks.b2.key');
            $secret = config('filesystems.disks.b2.secret');

            $client = new \Aws\S3\S3Client([
                'version' => 'latest',
                'region' => $region,
                'endpoint' => $endpoint,
                'use_path_style_endpoint' => true,
                'request_checksum_calculation' => 'when_required',
                'credentials' => [
                    'key' => $key,
                    'secret' => $secret,
                ],
            ]);

            $cmd = $client->getCommand('PutObject', [
                'Bucket' => $bucket,
                'Key' => $path,
                'ContentType' => $contentType,
            ]);

            $expiry = '+30 minutes';
            $presignedRequest = $client->createPresignedRequest($cmd, $expiry);
            $presignedUrl = (string) $presignedRequest->getUri();

            return response()->json([
                'success' => true,
                'upload_url' => $presignedUrl,
                'relative_path' => $path,
                'method' => 'PUT',
                'headers' => [
                    'Content-Type' => $contentType
                ],
                'expires_in' => 1800 // seconds
            ]);

        } catch (\Exception $e) {
            Log::error("Failed to generate presigned URL: " . $e->getMessage());
            return $this->safeJsonError('Gagal membuat URL upload', $e);
        }
    }

}
