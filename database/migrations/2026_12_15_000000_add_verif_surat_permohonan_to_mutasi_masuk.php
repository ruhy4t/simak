<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('mutasi_masuk', 'verif_surat_permohonan')) {
            return;
        }

        Schema::table('mutasi_masuk', function (Blueprint $table) {
            $table->boolean('verif_surat_permohonan')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('mutasi_masuk', function (Blueprint $table) {
            $table->dropColumn('verif_surat_permohonan');
        });
    }
};
