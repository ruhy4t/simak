@extends('layouts.app')

@section('title', 'Perbaiki Mutasi Masuk')

@section('content')
    @php
        $canReplaceLetter = $mutasi->status === 'Dibatalkan'
            || (isset($mutasi->verif_surat_permohonan)
                ? !$mutasi->verif_surat_permohonan
                : empty($mutasi->file_surat_permohonan)
                    || preg_match('/^\s*-?\s*surat permohonan (?:izin mutasi )?tidak sesuai/im', $mutasi->catatan_berkas ?? ''));
        $documents = [[
            'name' => 'file_surat_permohonan', 'label' => 'Surat Permohonan', 'max' => 1,
            'path' => $mutasi->file_surat_permohonan, 'editable' => $canReplaceLetter,
            'approved' => (bool) ($mutasi->verif_surat_permohonan ?? false),
        ]];

        foreach ($siswaList as $siswa) {
            $foreign = $siswa->asal_luar_negeri == 1;
            $requirements = [
                'surat_pindah' => ['Surat Keterangan Pindah Sekolah', !$foreign],
                'surat_dapodik' => ['Surat Keterangan Pindah Dapodik', !$foreign],
                'rekomendasi' => ['Surat Rekomendasi (Dinas/Kemenag)', !$foreign],
                'ijazah_sd' => ['Ijazah SD/Sederajat', true],
                'rapor' => ['Rapor Terakhir', true],
                'surat_penyaluran' => ['Surat Penyaluran Pendidikan', $foreign],
                'rekam_didik' => ['Rekam Didik', !$foreign],
            ];
            foreach ($requirements as $key => [$label, $required]) {
                $path = $siswa->{'file_'.$key} ?? null;
                if (!$path && !$required) {
                    continue;
                }
                $status = $siswa->{'verif_'.$key} ?? null;
                $documents[] = [
                    'name' => "siswa[{$siswa->id}][file_{$key}]", 'label' => $label,
                    'student' => $siswa->nama_murid, 'path' => $path, 'approved' => (bool) $status,
                    'editable' => in_array($status, [0, '0', false], true)
                        || ($status === null && (!$path || $mutasi->status === 'Dibatalkan')),
                ];
            }
        }
    @endphp

    <x-revision-form type="masuk" :mutasi="$mutasi" :documents="$documents">
        <details class="rounded-xl border border-slate-200 bg-white" @if(old('nomor_surat') !== null) open @endif>
            <summary class="cursor-pointer p-5 font-semibold text-slate-900">Data surat dan sekolah tujuan</summary>
            <div class="px-5 pb-5">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Nomor Surat -->
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Nomor Surat Permohonan</label>
                        <input type="text" name="nomor_surat" value="{{ old('nomor_surat', $mutasi->nomor_surat) }}"
                            class="w-full px-4 py-2.5 bg-slate-50 border-0 rounded-xl focus:ring-2 focus:ring-sky-100 focus:bg-white transition text-slate-900 placeholder:text-slate-400" required>
                    </div>

                    <!-- Tanggal Surat -->
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Tanggal Surat</label>
                        <input type="date" name="tanggal_surat" value="{{ old('tanggal_surat', $mutasi->tanggal_surat) }}"
                            class="w-full px-4 py-2.5 bg-slate-50 border-0 rounded-xl focus:ring-2 focus:ring-sky-100 focus:bg-white transition text-slate-900" required>
                    </div>

                    <!-- NPSN (Lookup) -->
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">NPSN Sekolah Tujuan</label>
                        <div class="relative">
                            <input type="text" name="npsn_sekolah_tujuan" id="npsn_tujuan_input"
                                value="{{ old('npsn_sekolah_tujuan', $mutasi->npsn_sekolah_tujuan) }}"
                                class="w-full px-4 py-2.5 bg-slate-50 border-0 rounded-xl focus:ring-2 focus:ring-sky-100 focus:bg-white transition text-slate-900 uppercase font-mono"
                                maxlength="8" required oninput="window.lookupNpsnTujuan(this.value)">
                            <div id="npsn_tujuan_status" class="absolute right-3 top-1/2 -translate-y-1/2"></div>
                        </div>
                        <p class="text-xs text-slate-500 mt-1">Ketik 8 digit NPSN untuk mengisi otomatis.</p>
                    </div>

                    <!-- Nama Sekolah -->
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Nama Sekolah Tujuan</label>
                        <input type="text" name="nama_sekolah_tujuan" id="nama_tujuan_input"
                            value="{{ old('nama_sekolah_tujuan', $mutasi->nama_sekolah_tujuan) }}"
                            class="w-full px-4 py-2.5 bg-slate-50 border-0 rounded-xl focus:ring-2 focus:ring-sky-100 focus:bg-white transition text-slate-900" required>
                    </div>

                    <!-- Alamat Sekolah -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Alamat Sekolah Tujuan</label>
                        <textarea name="alamat_sekolah_tujuan" id="alamat_tujuan_input" rows="2"
                            class="w-full px-4 py-2.5 bg-slate-50 border-0 rounded-xl focus:ring-2 focus:ring-sky-100 focus:bg-white transition text-slate-900"
                            required>{{ old('alamat_sekolah_tujuan', $mutasi->alamat_sekolah_tujuan) }}</textarea>
                    </div>

                    <!-- Optional Prov/City for Manual Input -->
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Provinsi Tujuan</label>
                        <input type="text" name="provinsi_tujuan" id="provinsi_tujuan_input"
                            value="{{ old('provinsi_tujuan', $mutasi->provinsi_tujuan ?? '') }}"
                            class="w-full px-4 py-2.5 bg-slate-50 border-0 rounded-xl focus:ring-2 focus:ring-sky-100 focus:bg-white transition text-slate-900">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Kabupaten/Kota Tujuan</label>
                        <input type="text" name="kabupaten_kota_tujuan" id="kabupaten_kota_tujuan_input"
                            value="{{ old('kabupaten_kota_tujuan', $mutasi->kabupaten_kota_tujuan ?? '') }}"
                            class="w-full px-4 py-2.5 bg-slate-50 border-0 rounded-xl focus:ring-2 focus:ring-sky-100 focus:bg-white transition text-slate-900">
                    </div>
                </div>
            </div>
        </details>
        <details class="rounded-xl border border-slate-200 bg-white" @if(old('siswa')) open @endif>
            <summary class="cursor-pointer p-5 font-semibold text-slate-900">Data murid ({{ count($siswaList) }})</summary>
            <div class="space-y-3 px-5 pb-5">
                @foreach($siswaList as $index => $siswa)
                    <details class="rounded-lg bg-slate-50" @if(old("siswa.{$siswa->id}")) open @endif>
                        <summary class="cursor-pointer p-4 text-sm font-semibold text-slate-800">{{ $index + 1 }}. {{ $siswa->nama_murid }} &middot; {{ $siswa->nisn }}</summary>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 p-4 pt-0">
                            <!-- Identitas Murid -->
                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-2">Nama Murid</label>
                                <input type="text" name="siswa[{{ $siswa->id }}][nama_murid]"
                                    value="{{ old("siswa.{$siswa->id}.nama_murid", $siswa->nama_murid) }}"
                                    class="w-full px-4 py-2.5 bg-white border-0 rounded-xl focus:ring-2 focus:ring-sky-100 transition text-slate-900 shadow-xs"
                                    required>
                            </div>

                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-2">NISN</label>
                                <input type="text" name="siswa[{{ $siswa->id }}][nisn]"
                                    value="{{ old("siswa.{$siswa->id}.nisn", $siswa->nisn) }}"
                                    class="w-full px-4 py-2.5 bg-white border-0 rounded-xl focus:ring-2 focus:ring-sky-100 transition text-slate-900 shadow-xs"
                                    required>
                            </div>

                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-2">Jenis Kelamin</label>
                                <div class="relative">
                                    <select name="siswa[{{ $siswa->id }}][jenis_kelamin]"
                                        class="w-full px-4 py-2.5 bg-white border-0 rounded-xl focus:ring-2 focus:ring-sky-100 transition text-slate-900 shadow-xs appearance-none"
                                        required>
                                        <option value="L" {{ $siswa->jenis_kelamin == 'L' ? 'selected' : '' }}>Laki-laki</option>
                                        <option value="P" {{ $siswa->jenis_kelamin == 'P' ? 'selected' : '' }}>Perempuan</option>
                                    </select>
                                    <i class="bi bi-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none"></i>
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-2">Kelas</label>
                                <input type="text" name="siswa[{{ $siswa->id }}][kelas]"
                                    value="{{ old("siswa.{$siswa->id}.kelas", $siswa->kelas) }}"
                                    class="w-full px-4 py-2.5 bg-white border-0 rounded-xl focus:ring-2 focus:ring-sky-100 transition text-slate-900 shadow-xs"
                                    required>
                            </div>

                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-2">Tanggal Diterima</label>
                                <input type="date" name="siswa[{{ $siswa->id }}][tanggal_diterima]"
                                    value="{{ old("siswa.{$siswa->id}.tanggal_diterima", $siswa->tanggal_diterima) }}"
                                    class="w-full px-4 py-2.5 bg-white border-0 rounded-xl focus:ring-2 focus:ring-sky-100 transition text-slate-900 shadow-xs"
                                    required>
                            </div>
                        </div>
                    </details>
                @endforeach
            </div>
        </details>
    </x-revision-form>

@push('scripts')
        <script src="{{ asset('js/mutasi-masuk.js') }}?v={{ config('app.asset_version') }}"></script>
        <script>
            window.MUTASI_CONFIG = {
                routes: {
                    index: '{{ route('mutasi.masuk.index') }}',
                    apiNpsn: '{{ route('mutasi.masuk.api.npsn', ['npsn' => ':npsn']) }}',
                    apiProvinces: '{{ route('mutasi.masuk.api.provinces') }}',
                    apiRegencies: '{{ route('mutasi.masuk.api.regencies', ['provinceId' => ':provinceId']) }}'
                },
                isDinasEntry: {{ auth()->user()->role === 'Dinas' || auth()->user()->role === 'SuperAdmin' ? 'true' : 'false' }}
            };
        </script>
    @endpush
@endsection
