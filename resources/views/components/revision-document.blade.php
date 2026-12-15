@props(['label', 'name', 'path', 'editable', 'max' => null, 'showPreview' => false])
@php
    $url = $path ? route('dokumen.view', ['path' => $path], false) : '';
    $id = str_replace(['[', ']'], ['-', ''], $name);
@endphp
<div x-data="revisionDocumentPreview" data-url="{{ $url }}"
    @if(!$editable && !$showPreview) x-cloak x-show="state === 'missing' || state === 'error'" @endif
    class="min-w-0 rounded-xl border border-slate-200 bg-white p-4">
    <p class="text-sm font-semibold text-slate-800">{{ $label }}</p>
    <p x-cloak x-show="state === 'missing'" role="alert" class="mt-2 text-sm text-amber-800">
        {{ $path ? 'Berkas lama tidak ditemukan. Unggah ulang berkas ini.' : 'Berkas wajib belum tersedia. Silakan unggah berkas ini.' }}
    </p>
    <div x-cloak x-show="state === 'error'" role="alert" class="mt-2 text-sm text-amber-800">
        Berkas belum dapat diperiksa.
        <button type="button" @click="retry" class="underline font-semibold">Coba lagi</button>
    </div>
    @unless($editable)
        <template x-if="state === 'missing'">
    @endunless
        <div class="mt-3">
            <label for="{{ $id }}" class="block text-xs font-medium text-slate-700">
                Unggah {{ $label }} (PDF{{ $max ? ', maksimal '.$max.' MB' : '' }})
            </label>
            <input type="file" id="{{ $id }}" name="{{ $name }}" accept="application/pdf"
                @if($max && !$showPreview) onchange="validateFile(this, {{ $max }})" @endif
                class="mt-2 block w-full min-w-0 text-sm text-slate-600 file:mr-2 file:rounded-lg file:border-0 file:bg-sky-50 file:px-3 file:py-2 file:font-semibold file:text-sky-700">
        </div>
    @unless($editable)
        </template>
    @endunless
    @if($path && ($editable || $showPreview))
        <p x-show="state === 'checking'" class="mt-2 text-xs text-slate-600">Memeriksa berkas…</p>
        <div x-cloak x-show="state === 'ready'" class="mt-3">
            <button type="button" @click="toggle" :aria-expanded="open" class="text-sm font-semibold text-sky-700">
                <i class="bi bi-eye"></i> Lihat berkas saat ini
            </button>
            <template x-if="open">
                <div class="mt-2 rounded-lg border border-slate-200 overflow-hidden">
                    <iframe title="Pratinjau {{ $label }}" src="{{ $url }}" class="w-full h-80 bg-slate-100"></iframe>
                    <a href="{{ $url }}" target="_blank" rel="noopener" class="block text-center py-2 text-sm text-sky-700">
                        Buka layar penuh
                    </a>
                </div>
            </template>
        </div>
    @endif
</div>
