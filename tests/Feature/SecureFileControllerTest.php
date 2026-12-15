<?php

namespace Tests\Feature;

use App\Models\User;
use Aws\Command;
use Aws\Exception\AwsException;
use Aws\MockHandler;
use Aws\Result;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecureFileControllerTest extends TestCase
{
    private MockHandler $handler;

    private const PATH = 'mutasi_masuk/2026/11/test_rapor.pdf';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware();
        $this->actingAs(new User(['role' => 'Operator', 'username' => 'owner']));
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        DB::statement('CREATE TABLE mutasi_keluar (file_suket_keluar TEXT, file_suket_dapo TEXT, file_suket_diterima TEXT, file_rapor TEXT, file_arsip_scan TEXT)');
        DB::statement('CREATE TABLE mutasi_masuk (id_mutasi TEXT, pengusul TEXT, status TEXT, file_surat_permohonan TEXT, file_arsip_scan TEXT)');
        DB::statement('CREATE TABLE mutasi_masuk_siswa (id_mutasi TEXT, file_surat_pindah TEXT, file_surat_dapodik TEXT, file_rekomendasi TEXT, file_ijazah_sd TEXT, file_rapor TEXT, file_surat_penyaluran TEXT, file_rekam_didik TEXT)');
        DB::table('mutasi_masuk')->insert(['id_mutasi' => 'MM1', 'pengusul' => 'owner', 'status' => 'Perlu Perbaikan']);
        DB::table('mutasi_masuk_siswa')->insert(['id_mutasi' => 'MM1', 'file_rapor' => self::PATH]);

        $this->handler = new MockHandler();
        $this->app['env'] = 'production';
        config(['filesystems.disks.b2' => [
            'driver' => 's3', 'key' => 'test', 'secret' => 'test', 'region' => 'us-west-004',
            'bucket' => 'test-bucket', 'throw' => true, 'handler' => $this->handler, 'retries' => 0,
        ]]);
        $local = Storage::fake('private_docs');
        config(['filesystems.disks.private_docs.root' => $local->path('')]);
    }

    private function failure(int $status, string $code): AwsException
    {
        return new AwsException('Read failed', new Command('GetObject'), [
            'response' => new Response($status), 'code' => $code,
        ]);
    }

    public function test_owner_can_read_the_original_report_without_a_metadata_request(): void
    {
        $this->handler->append(new Result(['Body' => Utils::streamFor('original')]));
        $response = $this->get('/dokumen/lihat/'.self::PATH);
        $response->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertStreamedContent('original');
        $this->assertSame('GetObject', $this->handler->getLastCommand()->getName());
        $this->assertSame(self::PATH, $this->handler->getLastCommand()['Key']);
    }

    public function test_other_operator_cannot_read_the_file(): void
    {
        $this->actingAs(new User(['role' => 'Operator', 'username' => 'other']));
        $this->get('/dokumen/lihat/'.self::PATH)->assertForbidden();
        $this->assertNull($this->handler->getLastRequest());
    }

    public function test_legacy_prefix_is_retried_only_for_missing_keys(): void
    {
        $this->handler->append($this->failure(404, 'NoSuchKey'), new Result(['Body' => Utils::streamFor('old')]));
        $this->get('/dokumen/lihat/dokumen/'.self::PATH)->assertOk()->assertStreamedContent('old');
    }

    public function test_missing_remote_file_can_still_be_served_from_private_storage(): void
    {
        Storage::disk('private_docs')->put(self::PATH, 'local');
        $this->handler->append($this->failure(404, 'NoSuchKey'));
        $this->get('/dokumen/lihat/'.self::PATH)->assertOk()->assertStreamedContent('local');
    }

    public function test_missing_file_does_not_prompt_for_reupload(): void
    {
        $this->handler->append($this->failure(404, 'NoSuchKey'));
        $this->get('/dokumen/lihat/'.self::PATH)->assertNotFound()->assertDontSee('unggah ulang');
    }

    public function test_missing_remote_key_does_not_create_a_local_directory_on_read_only_hosts(): void
    {
        Storage::forgetDisk('private_docs');
        config(['filesystems.disks.private_docs.root' => __FILE__.'/unavailable']);
        $this->handler->append($this->failure(404, 'NoSuchKey'));

        $this->get('/dokumen/lihat/'.self::PATH)->assertNotFound();
    }

    public function test_storage_errors_are_not_reported_as_missing_files(): void
    {
        foreach ([$this->failure(403, 'AccessDenied'), $this->failure(404, 'NoSuchBucket'),
            $this->failure(503, 'SlowDown'), new AwsException('offline', new Command('GetObject'))] as $failure) {
            $this->handler->append($failure);
            $this->get('/dokumen/lihat/'.self::PATH)->assertStatus(503)->assertDontSee('tidak ditemukan');
        }
    }
}
