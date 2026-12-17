<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class MutationRevisionFormTest extends TestCase
{
    private function renderForm(string $type, object $mutasi, array $siswaList = []): string
    {
        $this->actingAs(new User(['role' => 'Operator']));
        $source = file_get_contents(resource_path("views/mutasi/$type/revision-edit.blade.php"));
        $form = str_replace("@extends('layouts.app')", '', $source);

        $html = Blade::render($form."\n@yield('content')\n@stack('scripts')", compact('mutasi', 'siswaList'), true);
        $this->assertStringContainsString('data-revision-upload', $html);
        $this->assertStringContainsString('data-sign-url="'.route('api.upload-temp-url').'"', $html);
        $this->assertSame(1, substr_count($html, 'js/revision-upload.js'));

        return $html;
    }

    public function test_incoming_keeps_approved_documents_visible_and_only_allows_replacing_the_rejected_report(): void
    {
        $mutasi = (object) [
            'id_mutasi' => 'MM1', 'status' => 'Perlu Perbaikan', 'catatan_berkas' => 'Rapor',
            'verif_surat_permohonan' => 1, 'file_surat_permohonan' => 'letter.pdf',
            'tanggal_surat' => '2026-01-01', 'nomor_surat' => '1', 'nama_sekolah_tujuan' => '',
            'npsn_sekolah_tujuan' => '', 'alamat_sekolah_tujuan' => '', 'provinsi_tujuan' => '',
            'kabupaten_kota_tujuan' => '',
        ];
        $student = (object) [
            'id' => 1, 'asal_luar_negeri' => 1, 'nama_murid' => 'A', 'nisn' => '',
            'kelas' => '7', 'jenis_kelamin' => 'L', 'tanggal_diterima' => '2026-01-01',
            'verif_surat_penyaluran' => 1, 'file_surat_penyaluran' => 'placement.pdf',
            'verif_ijazah_sd' => true, 'file_ijazah_sd' => null,
            'verif_rapor' => '1', 'file_rapor' => 'report.pdf',
        ];
        $other = clone $student;
        $other->id = 2;
        $other->verif_rapor = '0';
        $other->file_rapor = 'rejected.pdf';
        $html = $this->renderForm('masuk', $mutasi, [$student, $other]);

        foreach ([1, 2] as $id) {
            $this->assertStringContainsString("aria-controls=\"revision-student-$id\"", $html);
            $this->assertStringContainsString("id=\"revision-student-$id\"", $html);
            $this->assertStringContainsString("$id. A", $html);
        }
        $this->assertStringNotContainsString('id="revision-students"', $this->renderForm('masuk', $mutasi, [$student]));

        $this->assertStringNotContainsString('max-w-4xl', $html);
        $this->assertStringContainsString('Data Surat &amp; Sekolah Tujuan', $html);
        $this->assertStringContainsString('Dokumen Pendukung', $html);
        $this->assertSame(1, substr_count($html, 'type="file"'));
        $this->assertStringContainsString('Lolos verifikasi, tetap digunakan', $html);
        $this->assertStringContainsString('name="siswa[1][nama_murid]"', $html);
        $this->assertStringContainsString('name="siswa[2][file_rapor]"', $html);
        $this->assertMatchesRegularExpression('/<input\b[^>]*name="siswa\[2\]\[file_rapor\]"[^>]*\brequired\b/', $html);
        $this->assertStringNotContainsString('sticky bottom-6', $html);
        foreach (['letter.pdf', 'placement.pdf', 'report.pdf', 'rejected.pdf'] as $path) {
            $this->assertStringContainsString($path, $html);
        }
        $this->assertStringContainsString('Data Surat &amp; Sekolah Tujuan', $html);
        $this->assertStringContainsString('Dokumen Pendukung', $html);

        $mutasi->verif_surat_permohonan = 0;
        $html = $this->renderForm('masuk', $mutasi, [$student, $other]);
        $this->assertSame(2, substr_count($html, 'type="file"'));
        $this->assertStringContainsString('name="file_surat_permohonan"', $html);
        $this->assertMatchesRegularExpression('/<input\b[^>]*name="file_surat_permohonan"[^>]*\brequired\b/', $html);
    }

    public function test_outgoing_approved_files_can_be_viewed_without_upload_controls(): void
    {
        $mutasi = (object) [
            'id_mutasi' => 'MK1', 'status' => 'Perlu Perbaikan', 'catatan_berkas' => 'Nama',
            'nama_murid' => 'A', 'nisn' => '', 'nis' => '', 'jenis_kelamin' => 'L', 'kelas' => '7',
            'tanggal_lahir' => '2013-01-01', 'tempat_lahir' => '', 'nomor_surat_sekolah' => '',
            'tanggal_surat_sekolah' => '2026-01-01', 'nama_sekolah_tujuan' => '', 'alasan_pindah' => '',
            'npsn_sekolah_tujuan' => '', 'alamat_sekolah_tujuan' => '', 'provinsi_tujuan' => '',
            'kabupaten_kota_tujuan' => '', 'tujuan_luar_negeri' => 0,
        ];
        foreach (['suket_keluar', 'suket_dapo', 'suket_diterima', 'rapor'] as $field) {
            $mutasi->{'file_'.$field} = $field.'.pdf';
            $mutasi->{'verif_'.$field} = '1';
        }

        $html = $this->renderForm('keluar', $mutasi);
        $this->assertStringContainsString('Kirim Ulang ke Dinas', $html);
        $this->assertStringContainsString('Dokumen yang tetap digunakan (4)', $html);
        $this->assertStringNotContainsString('Dokumen yang perlu diperbaiki', $html);
        $this->assertStringNotContainsString('type="file"', $html);
        foreach (['suket_keluar', 'suket_dapo', 'suket_diterima', 'rapor'] as $field) {
            $this->assertStringContainsString($field.'.pdf', $html);
        }
        $this->assertSame(4, substr_count($html, 'Lolos verifikasi'));
        $this->assertStringNotContainsString('Berkas belum tersedia', $html);
    }

}
