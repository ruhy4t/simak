@props(['document'])
@php
    $name = $document['name'];
    $id = str_replace(['[', ']'], ['-', ''], $name);
    $label = $document['label'];
    $path = $document['path'];
    $max = $document['max'] ?? null;
    $url = $path ? route('dokumen.view', ['path' => $path], false) : null;
@endphp
<div x-data="{ open: false }" class="min-w-0 p-4 sm:px-5">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between sm:gap-6">
        <div class="min-w-0">
            <p id="{{ $id }}-title" class="font-semibold text-slate-900 wrap-anywhere">
                {{ $label }}
                @if(!empty($document['student']))
                    <span class="block text-sm font-medium text-slate-600">{{ $document['student'] }}</span>
                @endif
            </p>
            @if(!$document['editable'] && $document['approved'])
                <p class="mt-1 text-xs font-medium text-emerald-700">
                    <i class="bi bi-check-circle" aria-hidden="true"></i> Lolos verifikasi
                </p>
            @endif
            @if($url)
                <div class="mt-1 flex flex-wrap items-center gap-x-4 text-sm font-medium text-sky-700">
                    <button type="button" @click="open = !open" :aria-expanded="open" aria-describedby="{{ $id }}-title" class="py-1 hover:underline">
                        <i class="bi bi-eye" aria-hidden="true"></i> {{ $document['editable'] ? 'Lihat berkas lama' : 'Pratinjau' }}
                    </button>
                    <a href="{{ $url }}" target="_blank" rel="noopener" aria-describedby="{{ $id }}-title" class="py-1 hover:underline">
                        Buka di tab baru <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
                    </a>
                </div>
            @elseif(!$document['editable'])
                <p class="text-sm text-slate-600">Tautan berkas tidak tersedia.</p>
            @endif
        </div>
        @if($document['editable'])
            <div class="min-w-0 sm:w-80 sm:shrink-0">
                <label for="{{ $id }}" class="mb-1 block text-xs font-medium text-slate-600">
                    {{ $path ? 'Berkas pengganti' : 'Berkas baru' }} &middot; PDF{{ $max ? ', maksimal '.$max.' MB' : '' }}
                </label>
                <div x-data="revisionFile" class="relative mt-1 flex items-center gap-3 rounded-lg border border-slate-200 bg-slate-50 focus-within:ring-2 focus-within:ring-sky-600">
                    <span class="shrink-0 rounded-l-lg bg-sky-100 px-3 py-3 text-sm font-semibold text-sky-800" aria-hidden="true">Pilih PDF</span>
                    <span class="truncate pr-2 text-sm text-slate-700" x-text="filename" :title="filename" aria-hidden="true">Belum dipilih</span>
                    <input type="file" id="{{ $id }}" name="{{ $name }}" accept="application/pdf" aria-describedby="{{ $id }}-title"
                        @if($max && $name !== 'file_surat_permohonan') onchange="validateFile(this, {{ $max }})" @endif
                        @change="showFilename" class="absolute inset-0 size-full cursor-pointer opacity-0">
                </div>
            </div>
        @endif
    </div>
    @if($url)
        <template x-if="open">
            <iframe title="Pratinjau {{ $label }} {{ $document['student'] ?? '' }}" src="{{ $url }}" class="mt-3 h-96 w-full rounded-lg border border-slate-200 bg-slate-100"></iframe>
        </template>
    @endif
</div>
