<?php

namespace Tests\Feature;

use App\Services\FileUploadService;
use App\Services\TemporaryUploadService;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RevisionUploadTest extends TestCase
{
    private function stagedRequest(array $uploads): Request
    {
        $user = new User();
        $user->id = 42;
        $request = Request::create('/', 'POST', ['revision_files' => $uploads]);
        $request->setUserResolver(fn () => $user);
        $request->all();

        return $request;
    }

    public function test_only_selected_outgoing_file_is_replaced(): void
    {
        $temp = Storage::fake('local');
        $docs = Storage::fake('private_docs');
        $docs->put('approved.pdf', '%PDF-1.4 approved');
        $service = app(TemporaryUploadService::class);
        $path = $service->createPath('rapor.pdf', 42);
        $temp->put($path, '%PDF-1.4 revised');
        $rules = ['file_rapor' => 'nullable|file|mimes:pdf|max:2048', 'file_suket_dapo' => 'prohibited'];
        $request = $service->revisionRequest($this->stagedRequest(['file_rapor' => $path]), $rules);
        $this->assertTrue(Validator::make($request->all(), $rules)->passes());
        $paths = app(FileUploadService::class)->uploadMutasiKeluarRevisionFiles($request, 'MK-1');
        $this->assertSame(['file_rapor'], array_keys($paths));
        $this->assertSame('%PDF-1.4 revised', $docs->get($paths['file_rapor']));
        $this->assertSame('%PDF-1.4 approved', $docs->get('approved.pdf'));
        $service->clearRevisionUploads($request);
        $temp->assertMissing($path);
    }

    public function test_incoming_files_keep_student_ids_and_size_rules(): void
    {
        $temp = Storage::fake('local');
        $service = app(TemporaryUploadService::class);
        $uploads = [];
        $rules = [];
        foreach ([7, 21, 34] as $id) {
            $path = $service->createPath('rapor.pdf', 42);
            $temp->put($path, "%PDF-1.4 $id\n".str_repeat(' ', 1600000));
            $uploads['siswa'][$id]['file_rapor'] = $path;
            $rules["siswa.$id.file_rapor"] = 'required|file|mimes:pdf|max:2048';
        }
        $request = $service->revisionRequest($this->stagedRequest($uploads), $rules);
        $this->assertTrue(Validator::make($request->all(), $rules)->passes());
        foreach ([7, 21, 34] as $id) {
            $this->assertStringStartsWith("%PDF-1.4 $id\n", $request->file("siswa.$id.file_rapor")->get());
        }
        $rules['siswa.7.file_rapor'] = 'required|file|max:1024';
        $this->assertTrue(Validator::make($request->all(), $rules)->fails());
    }

    public function test_rejects_locked_unknown_and_other_users_files(): void
    {
        $temp = Storage::fake('local');
        $service = app(TemporaryUploadService::class);
        $rules = ['file_rapor' => 'prohibited', 'siswa.7.file_rapor' => 'nullable|file|mimes:pdf'];
        foreach (['file_rapor' => 42, 'siswa.8.file_rapor' => 42, 'siswa.7.file_rapor' => 43] as $key => $owner) {
            $path = $service->createPath('rapor.pdf', $owner);
            $temp->put($path, '%PDF-1.4 test');
            $uploads = [];
            data_set($uploads, $key, $path);
            try {
                $service->revisionRequest($this->stagedRequest($uploads), $rules);
                $this->fail("Unexpected replacement of $key");
            } catch (ValidationException $exception) {
                $temp->assertExists($path);
            }
        }
    }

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
