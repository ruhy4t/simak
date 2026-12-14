<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MutationRevisionHistoryService
{
    public function diff(object $original, array $updated, array $labels): array
    {
        $changes = [];

        foreach ($updated as $field => $value) {
            $oldValue = $original->{$field} ?? null;

            if ($this->normalize($oldValue) === $this->normalize($value)) {
                continue;
            }

            $changes[] = [
                'item' => $labels[$field]['item'] ?? 'Data Usulan',
                'field' => $labels[$field]['field'] ?? $field,
                'before' => $this->displayValue($oldValue),
                'after' => $this->displayValue($value),
            ];
        }

        return $changes;
    }

    public function documentChange(string $item, string $field, bool $hadFile): array
    {
        return [
            'item' => $item,
            'field' => $field,
            'before' => $hadFile ? 'File lama' : 'Belum ada file',
            'after' => 'File baru diunggah',
        ];
    }

    public function record(
        string $mutationType,
        string $mutationId,
        int $revisionNumber,
        ?string $previousRequest,
        ?string $previousStatus,
        string $submittedBy,
        array $changes
    ): void {
        // History was added after the resubmission flow. Keep legacy deployments
        // working until the history migration has been applied.
        if (!Schema::hasTable('mutation_revision_histories')) {
            return;
        }

        $revisionNumber = (int) DB::table('mutation_revision_histories')
            ->where('mutation_type', $mutationType)
            ->where('mutation_id', $mutationId)
            ->max('revision_number') + 1;

        DB::table('mutation_revision_histories')->insert([
            'mutation_type' => $mutationType,
            'mutation_id' => $mutationId,
            'revision_number' => $revisionNumber,
            'previous_request' => $previousRequest,
            'previous_status' => $previousStatus,
            'submitted_by' => $submittedBy,
            'changes' => json_encode($changes, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'submitted_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function forMutation(string $mutationType, string $mutationId)
    {
        return DB::table('mutation_revision_histories')
            ->where('mutation_type', $mutationType)
            ->where('mutation_id', $mutationId)
            ->orderByDesc('revision_number')
            ->get()
            ->map(function (object $history): object {
                $history->changes = json_decode($history->changes, true, 512, JSON_THROW_ON_ERROR);

                return $history;
            });
    }

    private function normalize(mixed $value): mixed
    {
        if ($value instanceof \Stringable) {
            $value = (string) $value;
        }

        if (is_string($value)) {
            return trim($value);
        }

        return $value;
    }

    private function displayValue(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }

        return (string) $value;
    }
}
