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
            'name' => 'file_surat_permohonan', 'label' => 'Surat Permohonan', 'max' => 1, 'student_id' => null,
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
                    'student' => $siswa->nama_murid, 'student_id' => $siswa->id, 'path' => $path, 'approved' => (bool) $status,
            'editable' => $mutasi->status === 'Dibatalkan'
                        || in_array($status, [0, '0', false], true)
                        || ($status === null && !$path),
                ];
            }
        }
    @endphp

    <div class="space-y-8 animate-fade-in-up" x-data="{ activeDoc: null }">
        <div class="flex items-center gap-4">
            <a href="{{ route('mutasi.masuk.show', $mutasi->id_mutasi) }}" class="w-10 h-10 flex items-center justify-center bg-white border border-slate-200 rounded-xl text-slate-500 hover:text-sky-600 hover:border-sky-200 transition shadow-xs" aria-label="Kembali ke detail pengajuan">
                <i class="bi bi-arrow-left text-xl"></i>
            </a>
            <div class="flex-1">
                <h1 class="text-2xl font-bold text-slate-900">Perbaiki Data Mutasi Masuk</h1>
                <div class="flex items-center gap-2 mt-1 text-sm text-slate-500">
                    <span class="px-2 py-0.5 bg-slate-100 rounded-sm text-slate-600 font-mono">#{{ $mutasi->id_mutasi }}</span>
                </div>
            </div>
            <span class="inline-flex items-center px-4 py-1.5 rounded-full text-sm font-semibold bg-rose-100 text-rose-700 border border-rose-200">{{ $mutasi->status }}</span>
        </div>

        @if($mutasi->catatan_berkas)
            <div class="bg-amber-50 border border-amber-100 rounded-2xl p-6">
                <h3 class="text-lg font-bold text-amber-900 mb-3 flex items-center gap-2"><i class="bi bi-exclamation-triangle-fill text-amber-600"></i>Catatan Perbaikan dari Dinas</h3>
                <div class="bg-white/50 rounded-xl p-4 border border-amber-100/50">
                    <p class="text-amber-900 whitespace-pre-line font-medium leading-relaxed">{{ $mutasi->catatan_berkas }}</p>
                </div>
            </div>
        @endif

        <form action="{{ route('mutasi.masuk.revision.submit', $mutasi->id_mutasi) }}" method="POST" enctype="multipart/form-data" class="space-y-8">
            @csrf
            @method('PUT')

            <div class="bg-white rounded-2xl shadow-xs border border-slate-100 p-6 sm:p-8">
                <h3 class="text-lg font-bold text-slate-900 mb-8 flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-sky-100 flex items-center justify-center"><i class="bi bi-building-fill text-sky-600 text-xl"></i></div>
                    Data Surat &amp; Sekolah Tujuan
                </h3>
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

                    @if($mutasi->file_surat_permohonan)
                        <div class="md:col-span-2">
                            <button type="button" @click="activeDoc = activeDoc === 'surat_permohonan' ? null : 'surat_permohonan'" class="px-4 py-2 bg-white text-sky-700 border border-sky-100 rounded-xl">Lihat Surat Permohonan Saat Ini</button>
                            <a class="ml-3 text-sm text-sky-700 underline" href="{{ route('dokumen.view', ['path' => $mutasi->file_surat_permohonan]) }}" target="_blank" rel="noopener">Buka di tab baru</a>
                            <iframe x-show="activeDoc === 'surat_permohonan'" title="Pratinjau Surat Permohonan" src="{{ route('dokumen.view', ['path' => $mutasi->file_surat_permohonan]) }}" class="mt-3 w-full h-96 border rounded-xl"></iframe>
                        </div>
                    @endif
                    @if($canReplaceLetter)
                        <div class="md:col-span-2">
                            <label class="block text-sm font-semibold text-slate-700 mb-2">Surat Permohonan {{ $mutasi->file_surat_permohonan ? '(unggah jika perlu diganti)' : '(wajib diunggah)' }}</label>
                            <input type="file" name="file_surat_permohonan" accept="application/pdf" @if($mutasi->status === 'Dibatalkan' || !$mutasi->file_surat_permohonan) required @endif class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-sm file:font-semibold file:bg-sky-50 file:text-sky-700 hover:file:bg-sky-100">
                            <p class="text-xs text-slate-500 mt-1">Maksimal 1 MB. Kosongkan jika berkas lama tidak perlu diganti.</p>
                        </div>
                    @endif
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-xs border border-slate-100 p-6 sm:p-8">
                <h3 class="text-lg font-bold text-slate-900 mb-8 flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-blue-100 flex items-center justify-center"><i class="bi bi-people-fill text-blue-600 text-xl"></i></div>Data Murid</h3>
                @if(count($siswaList) > 1)
                    <div id="revision-students" role="group" aria-label="Pilih murid" class="mb-8 flex flex-wrap gap-2" hidden>
                        @foreach($siswaList as $siswa)
                            <button type="button" aria-controls="revision-student-{{ $siswa->id }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                                class="max-w-full break-words rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold aria-pressed:bg-blue-600 aria-pressed:text-white">
                                {{ $loop->iteration }}. {{ $siswa->nama_murid }}
                            </button>
                        @endforeach
                    </div>
                @endif
                <div class="space-y-8">
                @foreach($siswaList as $index => $siswa)
                    <div id="revision-student-{{ $siswa->id }}" class="bg-slate-50 rounded-2xl p-6 sm:p-8 border border-slate-200 relative">
                        <div class="absolute -top-4 -left-3 w-10 h-10 bg-linear-to-br from-blue-500 to-blue-600 text-white rounded-xl flex items-center justify-center font-bold shadow-lg">{{ $index + 1 }}</div>
                        <h4 class="text-lg font-bold text-slate-900 mb-6">{{ $siswa->nama_murid }} <span class="text-sm font-normal text-slate-500">&middot; {{ $siswa->nisn }}</span></h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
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
                        <div class="mt-6 border-t pt-4">
                            <h4 class="text-sm font-semibold text-gray-900 mb-3">Dokumen Pendukung</h4>
                            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                                @foreach($documents as $document)
                                    @if(($document['student_id'] ?? null) === $siswa->id)
                                        <div class="p-4 {{ $document['editable'] ? 'bg-amber-50 border-amber-200' : 'bg-emerald-50 border-emerald-200' }} rounded-xl border">
                                            <label class="block text-xs font-bold uppercase tracking-wide text-slate-800 mb-2">{{ $document['label'] }}</label>
                                            @if($document['editable'])
                                                <input type="file" name="{{ $document['name'] }}" accept="{{ $document['name'] === "siswa[{$siswa->id}][file_rekam_didik]" ? 'application/pdf,image/jpeg,image/png' : 'application/pdf' }}" @if(!$document['path'] && in_array($document['label'], ['Ijazah SD/Sederajat', 'Rapor Terakhir']) && $mutasi->status === 'Dibatalkan') required @endif class="block w-full text-xs text-slate-500 file:mr-2 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-amber-100 file:text-amber-700">
                                                @if($document['path'])<div class="mt-2 flex gap-3"><button type="button" class="text-xs text-sky-700 underline" @click="activeDoc = activeDoc === '{{ $document['path'] }}' ? null : '{{ $document['path'] }}'">Lihat berkas saat ini</button><a class="text-xs text-sky-700 underline" href="{{ route('dokumen.view', ['path' => $document['path']]) }}" target="_blank" rel="noopener">Buka di tab baru</a></div>@endif
                                            @else
                                                <p class="text-sm font-medium text-emerald-700">{{ $document['approved'] ? 'Lolos verifikasi, tetap digunakan' : 'Tidak perlu diunggah ulang' }}</p>
                                                @if($document['path'])<a class="mt-2 inline-block text-xs text-sky-700 underline" href="{{ route('dokumen.view', ['path' => $document['path']]) }}" target="_blank" rel="noopener">Lihat berkas</a>@endif
                                            @endif
                                            @if($document['path'])<iframe x-show="activeDoc === '{{ $document['path'] }}'" title="Pratinjau {{ $document['label'] }}" src="{{ route('dokumen.view', ['path' => $document['path']]) }}" class="mt-3 w-full h-80 border rounded-lg"></iframe>@endif
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endforeach
                </div>
            </div>

            <div class="flex justify-end gap-3 sticky bottom-6 z-10 w-full">
                <div class="flex gap-4 bg-white/80 backdrop-blur-md p-2 rounded-2xl shadow-xl border border-slate-200/50">
                    <a href="{{ route('mutasi.masuk.show', $mutasi->id_mutasi) }}" class="px-6 py-3 bg-white border border-slate-300 shadow-xs hover:bg-slate-50 text-slate-700 rounded-xl transition font-medium">Batal</a>
                    <button type="submit" class="px-6 py-3 bg-blue-600 shadow-lg shadow-blue-500/20 hover:bg-blue-700 text-white rounded-xl transition font-bold flex items-center"><i class="bi bi-check-lg mr-2"></i>Simpan Perubahan &amp; Kirim Ulang</button>
                </div>
            </div>
        </form>
    </div>

@push('scripts')
        <script src="{{ asset('js/mutasi-masuk.js') }}?v={{ config('app.asset_version') }}"></script>
        <script>
            const studentPicker = document.getElementById('revision-students');
            if (studentPicker) {
                const buttons = studentPicker.querySelectorAll('button');
                const selectStudent = (selected) => {
                    for (const button of buttons) {
                        document.getElementById(button.getAttribute('aria-controls')).hidden = button !== selected;
                        button.setAttribute('aria-pressed', String(button === selected));
                    }
                };
                for (const button of buttons) {
                    button.addEventListener('click', () => selectStudent(button));
                    document.getElementById(button.getAttribute('aria-controls')).addEventListener('invalid', event => {
                        if (event.target === event.target.form.querySelector('input:invalid, select:invalid, textarea:invalid')) selectStudent(button);
                    }, true);
                }
                selectStudent(buttons[0]);
                studentPicker.hidden = false;
            }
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
