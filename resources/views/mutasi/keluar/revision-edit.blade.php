@extends('layouts.app')

@section('title', 'Perbaiki Mutasi Keluar')

@section('content')
    @php
        $documents = [];
        $cancelled = $mutasi->status === 'Dibatalkan';
        $requirements = [
            'suket_keluar' => ['Surat Pindah Keluar', 1, true],
            'suket_dapo' => ['Surat Dapodik', 1, true],
            'suket_diterima' => ['Surat Diterima', 1, empty($mutasi->tujuan_luar_negeri)],
            'rapor' => ['Rapor', 2, true],
        ];
        foreach ($requirements as $key => [$label, $max, $required]) {
            $path = $mutasi->{'file_'.$key} ?? null;
            if (!$path && !$required && !$cancelled) {
                continue;
            }
            $status = $mutasi->{'verif_'.$key} ?? null;
            $documents[] = [
                'name' => 'file_'.$key, 'label' => $label, 'max' => $max,
                'path' => $path, 'approved' => (bool) $status,
                'editable' => $cancelled || in_array($status, [0, '0', false], true)
                    || ($status === null && !$path),
            ];
        }
    @endphp

    <x-revision-form type="keluar" :mutasi="$mutasi" :documents="$documents">
        <details class="rounded-xl border border-slate-200 bg-white" @if(old('nama_murid') !== null) open @endif>
            <summary class="cursor-pointer p-5 font-semibold text-slate-900">Data murid, surat dan sekolah tujuan</summary>
            <div class="space-y-6 px-5 pb-5">
                <!-- Data Murid -->
                <div>
                    <h3 class="text-lg font-bold text-slate-900 mb-6 flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg bg-blue-100 flex items-center justify-center">
                            <i class="bi bi-person-fill text-blue-600 text-xl"></i>
                        </div>
                        Data Murid
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">Nama Murid <span
                                    class="text-rose-500">*</span></label>
                            <input type="text" name="nama_murid" required value="{{ old('nama_murid', $mutasi->nama_murid) }}"
                                class="w-full px-4 py-2.5 bg-slate-50 border-0 rounded-xl focus:ring-2 focus:ring-blue-100 focus:bg-white transition text-slate-900">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">NISN <span
                                    class="text-rose-500">*</span></label>
                            <input type="text" name="nisn" required maxlength="10" value="{{ old('nisn', $mutasi->nisn) }}"
                                class="w-full px-4 py-2.5 bg-slate-50 border-0 rounded-xl focus:ring-2 focus:ring-blue-100 focus:bg-white transition text-slate-900">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">NIS</label>
                            <input type="text" name="nis" value="{{ old('nis', $mutasi->nis) }}"
                                class="w-full px-4 py-2.5 bg-slate-50 border-0 rounded-xl focus:ring-2 focus:ring-blue-100 focus:bg-white transition text-slate-900">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">Kelas <span
                                    class="text-rose-500">*</span></label>
                            <div class="relative">
                                <select name="kelas" required
                                    class="w-full px-4 py-2.5 bg-slate-50 border-0 rounded-xl focus:ring-2 focus:ring-blue-100 focus:bg-white transition text-slate-900 appearance-none">
                                    <option value="VII" {{ $mutasi->kelas == 'VII' ? 'selected' : '' }}>VII</option>
                                    <option value="VIII" {{ $mutasi->kelas == 'VIII' ? 'selected' : '' }}>VIII</option>
                                    <option value="IX" {{ $mutasi->kelas == 'IX' ? 'selected' : '' }}>IX</option>
                                </select>
                                <i
                                    class="bi bi-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none"></i>
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">Tempat Lahir</label>
                            <input type="text" name="tempat_lahir" value="{{ old('tempat_lahir', $mutasi->tempat_lahir) }}"
                                class="w-full px-4 py-2.5 bg-slate-50 border-0 rounded-xl focus:ring-2 focus:ring-blue-100 focus:bg-white transition text-slate-900">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">Tanggal Lahir</label>
                            <input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir', $mutasi->tanggal_lahir) }}"
                                class="w-full px-4 py-2.5 bg-slate-50 border-0 rounded-xl focus:ring-2 focus:ring-blue-100 focus:bg-white transition text-slate-900">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">Jenis Kelamin</label>
                            <div class="relative">
                                <select name="jenis_kelamin"
                                    class="w-full px-4 py-2.5 bg-slate-50 border-0 rounded-xl focus:ring-2 focus:ring-blue-100 focus:bg-white transition text-slate-900 appearance-none">
                                    <option value="L" {{ $mutasi->jenis_kelamin == 'L' ? 'selected' : '' }}>Laki-laki</option>
                                    <option value="P" {{ $mutasi->jenis_kelamin == 'P' ? 'selected' : '' }}>Perempuan</option>
                                </select>
                                <i
                                    class="bi bi-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Surat Mutasi dari Sekolah Asal -->
                <div>
                    <h3 class="text-lg font-bold text-slate-900 mb-6 flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg bg-orange-100 flex items-center justify-center">
                            <i class="bi bi-file-earmark-text-fill text-orange-600 text-xl"></i>
                        </div>
                        Surat Mutasi dari Sekolah Asal
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">Nomor Surat Mutasi <span
                                    class="text-rose-500">*</span></label>
                            <input type="text" name="nomor_surat_sekolah" required
                                value="{{ old('nomor_surat_sekolah', $mutasi->nomor_surat_sekolah) }}"
                                class="w-full px-4 py-2.5 bg-slate-50 border-0 rounded-xl focus:ring-2 focus:ring-orange-100 focus:bg-white transition text-slate-900"
                                placeholder="contoh: 421/XXX/SMP/2024">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">Tanggal Surat Mutasi <span
                                    class="text-rose-500">*</span></label>
                            <input type="date" name="tanggal_surat_sekolah" required
                                value="{{ old('tanggal_surat_sekolah', $mutasi->tanggal_surat_sekolah) }}"
                                class="w-full px-4 py-2.5 bg-slate-50 border-0 rounded-xl focus:ring-2 focus:ring-orange-100 focus:bg-white transition text-slate-900">
                        </div>
                    </div>
                </div>
                <!-- Sekolah Tujuan -->
                <div>
                    <h3 class="text-lg font-bold text-slate-900 mb-6 flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg bg-emerald-100 flex items-center justify-center">
                            <i class="bi bi-geo-alt-fill text-emerald-600 text-xl"></i>
                        </div>
                        Sekolah Tujuan
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">NPSN Sekolah Tujuan <span
                                    class="text-rose-500">*</span></label>
                            <div class="relative">
                                <input type="text" name="npsn_sekolah_tujuan" id="npsn_sekolah_tujuan" required maxlength="8"
                                    value="{{ old('npsn_sekolah_tujuan', $mutasi->npsn_sekolah_tujuan) }}"
                                    class="w-full px-4 py-2.5 bg-slate-50 border-0 rounded-xl focus:ring-2 focus:ring-emerald-100 focus:bg-white transition text-slate-900">
                                <span id="npsn_loading" class="hidden absolute right-3 top-2.5 text-slate-400">
                                    <i class="bi bi-arrow-repeat animate-spin"></i>
                                </span>
                            </div>
                            <p id="npsn_status" class="text-xs mt-1 text-slate-500">Contoh: 12345678</p>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">Nama Sekolah Tujuan <span
                                    class="text-rose-500">*</span></label>
                            <input type="text" name="nama_sekolah_tujuan" id="nama_sekolah_tujuan" required
                                value="{{ old('nama_sekolah_tujuan', $mutasi->nama_sekolah_tujuan) }}"
                                class="w-full px-4 py-2.5 bg-slate-50 border-0 rounded-xl focus:ring-2 focus:ring-emerald-100 focus:bg-white transition text-slate-900">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">Provinsi Tujuan</label>
                            <select id="provinsi_tujuan_select"
                                class="w-full px-4 py-2.5 bg-slate-50 border-0 rounded-xl focus:ring-2 focus:ring-emerald-100 focus:bg-white transition text-slate-900">
                                <option value="">Pilih Provinsi</option>
                            </select>
                            <input type="hidden" id="provinsi_tujuan" name="provinsi_tujuan"
                                value="{{ old('provinsi_tujuan', $mutasi->provinsi_tujuan) }}">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-2">Kabupaten/Kota Tujuan</label>
                            <select id="kabupaten_kota_tujuan_select"
                                class="w-full px-4 py-2.5 bg-slate-50 border-0 rounded-xl focus:ring-2 focus:ring-emerald-100 focus:bg-white transition text-slate-900">
                                <option value="">Pilih Kabupaten/Kota</option>
                            </select>
                            <input type="hidden" id="kabupaten_kota_tujuan" name="kabupaten_kota_tujuan"
                                value="{{ old('kabupaten_kota_tujuan', $mutasi->kabupaten_kota_tujuan) }}">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-semibold text-slate-700 mb-2">Alamat Sekolah Tujuan</label>
                            <textarea name="alamat_sekolah_tujuan" id="alamat_sekolah_tujuan" rows="2"
                                class="w-full px-4 py-2.5 bg-slate-50 border-0 rounded-xl focus:ring-2 focus:ring-emerald-100 focus:bg-white transition text-slate-900">{{ old('alamat_sekolah_tujuan', $mutasi->alamat_sekolah_tujuan) }}</textarea>
                        </div>
                        <div class="md:col-span-2">
                            <label
                                class="flex items-center gap-3 cursor-pointer p-3 rounded-xl hover:bg-slate-50 transition border border-transparent hover:border-slate-100">
                                <input type="checkbox" name="tujuan_luar_negeri" id="tujuan_luar_negeri" value="1"
                                    class="w-5 h-5 rounded-sm text-sky-600 focus:ring-sky-500" {{ old('tujuan_luar_negeri_flag', $mutasi->tujuan_luar_negeri ?? 0) ? 'checked' : '' }} onchange="toggleTujuanLuarNegeri()">
                                <span class="text-sm font-medium text-slate-700">Sekolah Tujuan di Luar Negeri</span>
                            </label>
                            <input type="hidden" id="tujuan_luar_negeri_hidden" name="tujuan_luar_negeri_flag"
                                value="{{ old('tujuan_luar_negeri_flag', $mutasi->tujuan_luar_negeri ?? 0) }}">
                        </div>
                    </div>
                </div>

                <!-- Alasan Pindah -->
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">Alasan Pindah <span
                            class="text-rose-500">*</span></label>
                    <textarea name="alasan_pindah" required rows="3"
                        class="w-full px-4 py-2.5 bg-slate-50 border-0 rounded-xl focus:ring-2 focus:ring-slate-100 focus:bg-white transition text-slate-900">{{ old('alasan_pindah', $mutasi->alasan_pindah) }}</textarea>
                </div>
            </div>
        </details>
    </x-revision-form>

@endsection

@push('scripts')
    <script src="{{ asset('js/mutasi-keluar.js') }}?v={{ config('app.asset_version') }}"></script>
    <script>
        window.MUTASI_CONFIG = {
            routes: {
                index: '{{ route('mutasi.keluar.index') }}',
                apiNpsn: '{{ route('mutasi.keluar.api.npsn', ['npsn' => ':npsn']) }}',
                apiSatpen: '{{ route('satpen.api.find', ['npsn' => ':npsn']) }}',
                apiProvinces: '{{ route('mutasi.keluar.api.provinces') }}',
                apiRegencies: '{{ route('mutasi.keluar.api.regencies', ['provinceId' => ':provinceId']) }}'
            }
        };
    </script>
@endpush
