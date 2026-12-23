@extends('layouts.app')

@section('title', 'Perkembangan Gaya Hidup')

@section('content')
    <x-page-header title="Perkembangan Gaya Hidup"
                   description="Lihat catatan target dan kegiatan harianmu serta grafik perkembangannya.">
        <x-slot:actions>
            <a href="{{ route('student.dashboard') }}"
               class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-extrabold text-slate-700 hover:bg-slate-50">
                <x-heroicon-o-home class="size-5" aria-hidden="true" />
                Beranda
            </a>
        </x-slot:actions>
    </x-page-header>

    @php
        $periodLabel = $periodOptions[$period] ?? '14 hari terakhir';
    @endphp

    <form method="GET" action="{{ route('student.lifestyle.index') }}"
          class="mb-4 grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-[1fr_auto] sm:items-end">
        <x-form.select name="period" label="Periode" :options="$periodOptions" :value="$period" />
        <div class="flex items-center gap-2">
            <button type="submit"
                    class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-slate-800 px-4 py-2.5 text-sm font-extrabold text-white transition hover:bg-slate-900">
                <x-heroicon-o-funnel class="size-5" aria-hidden="true" />
                Tampilkan
            </button>
            @if (request()->filled('period'))
                <a href="{{ route('student.lifestyle.index') }}"
                   class="rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-bold text-slate-600 hover:bg-slate-50">Reset</a>
            @endif
        </div>
    </form>

    <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <x-stat-card icon="heart" label="Total entri" :value="$summary['entries']" tone="sky"
                     :hint="$summary['days_with_data'].' hari terisi'" />
        <x-stat-card icon="check-circle" label="Selesai" :value="$summary['done']" tone="emerald"
                     :hint="'dari '.$summary['entries'].' entri'" />
        <x-stat-card icon="clock" label="Belum" :value="$summary['pending']" tone="amber" />
        <x-stat-card icon="chart-bar" label="Rata-rata" :value="$summary['average'].'%'" tone="violet"
                     :hint="'tertinggi '.$summary['best_percent'].'%'" />
    </div>

    <section class="mt-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="flex items-center gap-2">
                <x-heroicon-o-chart-bar class="size-5 text-sky-600" aria-hidden="true" />
                <div>
                    <h3 class="text-base font-extrabold text-slate-900">Grafik Perkembangan</h3>
                    <p class="text-sm text-slate-500">Persentase kegiatan checklist yang selesai setiap hari.</p>
                </div>
            </div>
            <x-badge tone="sky">{{ $periodLabel }}</x-badge>
        </div>

        <p class="mt-1 text-xs font-semibold text-slate-400">
            {{ $start->translatedFormat('d M Y') }} &ndash; {{ $end->translatedFormat('d M Y') }}
        </p>

        <div class="mt-4">
            <x-lifestyle-chart :series="$series" title="Grafik perkembangan gaya hidupmu"
                               empty-message="Checklist gaya hidupmu belum diisi pada periode ini. Grafik akan muncul setelah admin menambahkan catatan." />
        </div>
    </section>

    <section class="mt-5">
        <h3 class="mb-3 text-base font-extrabold text-slate-900">
            Riwayat Checklist
            <span class="ml-1 text-sm font-bold text-slate-400">({{ $checklists->total() }})</span>
        </h3>

        @if ($checklists->isEmpty())
            <x-empty-state icon="heart" title="Belum ada checklist"
                           message="Belum ada catatan checklist gaya hidup untukmu pada periode ini." />
        @else
            <div class="space-y-5">
                @foreach ($checklists->groupBy(fn ($checklist) => $checklist->date->toDateString()) as $date => $entries)
                    <div>
                        <p class="mb-2 inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wide text-slate-500">
                            <x-heroicon-o-calendar-days class="size-4" aria-hidden="true" />
                            {{ $entries->first()->date->translatedFormat('l, d F Y') }}
                        </p>
                        <div class="space-y-3">
                            @foreach ($entries as $checklist)
                                <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <h4 class="font-extrabold text-slate-900">{{ $checklist->activity }}</h4>
                                            <p class="mt-1 flex flex-wrap items-center gap-x-1.5 text-xs text-slate-500">
                                                <span class="font-bold text-slate-600">Target harian:</span>
                                                <span>{{ $checklist->daily_target }}</span>
                                            </p>
                                        </div>
                                        <x-badge :tone="$checklist->is_done ? 'emerald' : 'amber'">{{ $checklist->status_label }}</x-badge>
                                    </div>
                                    @if ($checklist->notes)
                                        <p class="mt-2 flex items-start gap-1.5 rounded-xl bg-slate-50 px-3 py-2 text-xs text-slate-600">
                                            <x-heroicon-o-chat-bubble-left-ellipsis class="mt-0.5 size-4 shrink-0 text-slate-400" aria-hidden="true" />
                                            <span>{{ $checklist->notes }}</span>
                                        </p>
                                    @endif
                                </article>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-4">{{ $checklists->links() }}</div>
        @endif
    </section>
@endsection
