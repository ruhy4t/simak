<?php

namespace Tests\Unit;

use App\Services\MutationRevisionHistoryService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MutationRevisionHistoryServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');

        Schema::create('mutation_revision_histories', function (Blueprint $table): void {
            $table->id();
            $table->string('mutation_type', 20);
            $table->string('mutation_id', 50);
            $table->unsignedInteger('revision_number');
            $table->string('previous_status', 50)->nullable();
            $table->text('previous_request')->nullable();
            $table->string('submitted_by', 50);
            $table->json('changes');
            $table->timestamp('submitted_at');
            $table->timestamps();
        });
    }

    public function test_it_records_only_changed_fields_and_previous_request(): void
    {
        $service = app(MutationRevisionHistoryService::class);
        $original = (object) [
            'nama_murid' => 'Budi',
            'kelas' => 'VIII',
        ];

        $changes = $service->diff(
            $original,
            [
                'nama_murid' => 'Budi Santoso',
                'kelas' => 'VIII',
            ],
            [
                'nama_murid' => ['item' => 'Data Murid', 'field' => 'Nama Murid'],
                'kelas' => ['item' => 'Data Murid', 'field' => 'Kelas'],
            ]
        );

        $service->record(
            'keluar',
            'MK-001',
            1,
            'Perbaiki nama murid.',
            'Perlu Perbaikan',
            'operator',
            $changes
        );

        $history = $service->forMutation('keluar', 'MK-001')->first();

        $this->assertSame('Perbaiki nama murid.', $history->previous_request);
        $this->assertSame([
            [
                'item' => 'Data Murid',
                'field' => 'Nama Murid',
                'before' => 'Budi',
                'after' => 'Budi Santoso',
            ],
        ], $history->changes);
    }

    public function test_it_marks_document_replacement_without_storing_the_old_path(): void
    {
        $service = app(MutationRevisionHistoryService::class);

        $this->assertSame(
            [
                'item' => 'Dokumen',
                'field' => 'Rapor',
                'before' => 'File lama',
                'after' => 'File baru diunggah',
            ],
            $service->documentChange('Dokumen', 'Rapor', true)
        );
    }

    public function test_record_does_not_block_resubmission_when_history_table_is_missing(): void
    {
        Schema::drop('mutation_revision_histories');

        $service = app(MutationRevisionHistoryService::class);

        $service->record('masuk', 'MM-001', 1, 'Perbaiki data.', 'Perlu Perbaikan', 'operator', []);

        $this->assertFalse(Schema::hasTable('mutation_revision_histories'));
    }

    public function test_record_uses_next_stored_revision_number(): void
    {
        $service = app(MutationRevisionHistoryService::class);

        $service->record('masuk', 'MM-001', 1, 'Perbaiki data.', 'Perlu Perbaikan', 'operator', []);
        $service->record('masuk', 'MM-001', 1, 'Perbaiki lagi.', 'Perlu Perbaikan', 'operator', []);

        $this->assertSame(
            [1, 2],
            DB::table('mutation_revision_histories')
                ->where('mutation_type', 'masuk')
                ->where('mutation_id', 'MM-001')
                ->orderBy('revision_number')
                ->pluck('revision_number')
                ->map(fn ($number) => (int) $number)
                ->all()
        );
    }
}
