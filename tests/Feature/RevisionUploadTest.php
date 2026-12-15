<?php

namespace Tests\Feature;

use App\Services\FileUploadService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RevisionUploadTest extends TestCase
{
    public function test_repeated_revisions_keep_latest_document_after_cleanup(): void
    {
        $disk = Storage::fake('private_docs');
        $service = app(FileUploadService::class);
        $upload = function (string $contents) use ($service): string {
            $request = Request::create('/', 'POST', [], [], [
                'file_rapor' => UploadedFile::fake()->createWithContent('rapor.pdf', $contents),
            ]);

            return $service->uploadMutasiKeluarRevisionFiles($request, 'MK-123')['file_rapor'];
        };

        $old = $upload('%PDF-1.4 old');
        $new = $upload('%PDF-1.4 new');
        $this->assertNotSame($old, $new);
        $this->assertSame('%PDF-1.4 old', $disk->get($old));
        $service->deleteOldFile($old);
        $disk->assertMissing($old);
        $this->assertSame('%PDF-1.4 new', $disk->get($new));
    }
}
