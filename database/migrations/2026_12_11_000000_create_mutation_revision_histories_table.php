<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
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

            $table->unique(['mutation_type', 'mutation_id', 'revision_number'], 'uniq_mutation_revision');
            $table->index(['mutation_type', 'mutation_id', 'submitted_at'], 'idx_mutation_revision_history');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mutation_revision_histories');
    }
};
