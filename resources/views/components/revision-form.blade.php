@props(['type', 'mutasi', 'documents'])
@php
    [$pending, $retained] = collect($documents)->partition('editable');
    $back = route("mutasi.$type.show", $mutasi->id_mutasi);
@endphp
<div class="mx-auto max-w-4xl space-y-5 px-3 py-4 sm:px-6 sm:py-6">
    <header class="flex items-center gap-3">
        <a href="{{ $back }}" aria-label="Kembali ke detail pengajuan"
            class="grid size-10 shrink-0 place-items-center rounded-xl border border-slate-200 bg-white text-slate-600 hover:bg-sky-50">
            <i class="bi bi-arrow-left"></i>
        </a>
        <div>
            <h1 class="text-xl font-bold text-slate-900 sm:text-2xl">Perbaikan Mutasi {{ ucfirst($type) }}</h1>
            <p class="mt-1 text-sm text-slate-600">#{{ $mutasi->id_mutasi }} · {{ $type === 'masuk' ? $mutasi->nama_sekolah_tujuan : $mutasi->nama_murid }}</p>
        </div>
    </header>

    @if($mutasi->catatan_berkas ?? null)
        <section class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-amber-950 sm:p-5">
            <h2 class="flex items-center gap-2 font-semibold"><i class="bi bi-chat-left-text"></i> Catatan Dinas</h2>
            <p class="mt-2 whitespace-pre-line text-sm leading-6 wrap-anywhere">{{ trim($mutasi->catatan_berkas) }}</p>
        </section>
    @endif

    <form method="POST" action="{{ route("mutasi.$type.revision.submit", $mutasi->id_mutasi) }}"
        enctype="multipart/form-data" class="space-y-4" x-data="revisionForm" @invalid.capture="revealField" @change="updateFiles">
        @csrf
        @method('PUT')
        @if($pending->isNotEmpty())
            <section class="rounded-xl border border-slate-200 bg-white">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 p-4 sm:p-5">
                    <h2 class="text-lg font-bold text-slate-900">Dokumen yang perlu diperbaiki</h2>
                    <span class="rounded-full bg-sky-50 px-3 py-1 text-sm font-semibold text-sky-800" role="status">
                        <span x-text="selected">0</span> dari {{ $pending->count() }} dipilih
                    </span>
                </div>
                <div class="divide-y divide-slate-100">
                    @foreach($pending as $document)
                        <x-revision-document :document="$document" />
                    @endforeach
                </div>
            </section>
        @else
            <p class="rounded-xl bg-sky-50 p-4 text-sm text-sky-900">Tidak ada dokumen yang perlu diunggah ulang. Sesuaikan data pengajuan dengan catatan Dinas.</p>
        @endif

        @if($retained->isNotEmpty())
            <details class="rounded-xl border border-slate-200 bg-white">
                <summary class="cursor-pointer p-5 font-semibold text-slate-900">
                    Dokumen yang tetap digunakan ({{ $retained->count() }})
                    <span class="mt-1 block text-sm font-normal text-slate-600">Buka untuk melihat berkas. Tidak perlu unggah ulang.</span>
                </summary>
                <div class="divide-y divide-slate-100 border-t border-slate-100">
                    @foreach($retained as $document)
                        <x-revision-document :document="$document" />
                    @endforeach
                </div>
            </details>
        @endif

        <section class="space-y-3 pt-2">
            <h2 class="font-semibold text-slate-800">Ubah data jika diminta Dinas</h2>
            {{ $slot }}
        </section>
        <div class="flex flex-col-reverse items-stretch gap-3 pt-2 sm:flex-row sm:items-center sm:justify-end">
            <a href="{{ $back }}" class="rounded-xl px-5 py-3 text-center font-medium text-slate-600 hover:bg-slate-100">Batal</a>
            <button type="submit" class="rounded-xl bg-sky-700 px-6 py-3 font-semibold text-white shadow-sm hover:bg-sky-800">
                <i class="bi bi-send mr-2" aria-hidden="true"></i>Kirim Ulang ke Dinas
            </button>
        </div>
    </form>
</div>
