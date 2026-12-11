@props(['histories'])

@if($histories->isNotEmpty())
    <section class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6 sm:p-8">
        <div class="flex items-center gap-3 mb-6">
            <div class="w-10 h-10 rounded-xl bg-violet-100 text-violet-700 flex items-center justify-center">
                <i class="bi bi-clock-history text-xl"></i>
            </div>
            <div>
                <h2 class="text-lg font-bold text-slate-900">Riwayat Perbaikan</h2>
                <p class="text-sm text-slate-500">Permintaan sebelumnya dan perubahan yang dikirim ulang.</p>
            </div>
        </div>

        <div class="space-y-5">
            @foreach($histories as $history)
                <article class="rounded-xl border border-slate-200 overflow-hidden">
                    <header class="flex flex-wrap items-center justify-between gap-3 bg-slate-50 px-5 py-4 border-b border-slate-200">
                        <div>
                            <p class="font-bold text-slate-900">Kirim ulang ke-{{ $history->revision_number }}</p>
                            <p class="text-xs text-slate-500 mt-1">
                                {{ \Carbon\Carbon::parse($history->submitted_at)->translatedFormat('j F Y, H:i') }} WIB
                                <span class="mx-1">&bull;</span>
                                Oleh {{ $history->submitted_by }}
                            </p>
                        </div>
                        <span class="rounded-full bg-violet-100 px-3 py-1 text-xs font-bold text-violet-700">
                            {{ $history->previous_status ?? 'Perlu Perbaikan' }}
                        </span>
                    </header>

                    <div class="p-5 space-y-4">
                        @if($history->previous_request)
                            <div class="rounded-lg bg-amber-50 border border-amber-200 p-4">
                                <p class="text-xs font-bold uppercase tracking-wide text-amber-800 mb-1">
                                    Permintaan Perbaikan Sebelumnya
                                </p>
                                <p class="text-sm text-amber-900 whitespace-pre-line">{{ $history->previous_request }}</p>
                            </div>
                        @else
                            <p class="text-sm text-slate-500">Tidak ada catatan tertulis dari Dinas.</p>
                        @endif

                        @if(!empty($history->changes))
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wide text-slate-500 mb-2">
                                    Perubahan yang Dikirim
                                </p>
                                <div class="divide-y divide-slate-100 rounded-lg border border-slate-200">
                                    @foreach($history->changes as $change)
                                        <div class="px-4 py-3 text-sm">
                                            <p class="font-semibold text-slate-800">{{ $change['item'] }} &mdash; {{ $change['field'] }}</p>
                                            <p class="mt-1 text-slate-600">
                                                <span class="text-rose-700">{{ $change['before'] }}</span>
                                                <i class="bi bi-arrow-right mx-2 text-slate-400"></i>
                                                <span class="text-emerald-700">{{ $change['after'] }}</span>
                                            </p>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @else
                            <p class="text-sm text-slate-500">Tidak ada perubahan data yang terdeteksi.</p>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    </section>
@endif
