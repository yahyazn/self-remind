@extends('layouts.app')

@section('title', 'Checklist Gaya Hidup')

@section('content')
    <x-page-header title="Checklist Gaya Hidup"
                   description="Catat target dan kegiatan harian klien, lalu pantau grafik perkembangannya.">
        <x-slot:actions>
            <a href="{{ route('admin.lifestyle.create', $selectedUser ? ['user' => $selectedUser->id] : []) }}"
               class="inline-flex items-center gap-2 rounded-xl bg-sky-600 px-4 py-2.5 text-sm font-extrabold text-white shadow-sm transition hover:bg-sky-700">
                <x-heroicon-o-plus class="size-5" aria-hidden="true" />
                Tambah checklist
            </a>
        </x-slot:actions>
    </x-page-header>

    @php
        $periodLabel = $periodOptions[$period] ?? '14 hari terakhir';
        $statusOptions = [
            '' => 'Semua status',
            'done' => 'Sudah dilakukan',
            'pending' => 'Belum dilakukan',
        ];
        $hasFilter = $search !== '' || $status !== '' || request()->filled('period');
    @endphp

    <form method="GET" action="{{ route('admin.lifestyle.index') }}"
          class="mb-4 grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 xl:grid-cols-[1fr_16rem_11rem_12rem_auto]">
        <x-form.input name="q" :value="$search" placeholder="Cari target atau kegiatan..." aria-label="Cari checklist" />
        <x-form.select name="user" :options="$clients->all()" :value="$selectedUser?->id"
                       aria-label="Filter klien" />
        <x-form.select name="period" :options="$periodOptions" :value="$period"
                       aria-label="Filter periode" />
        <x-form.select name="status" :options="$statusOptions" :value="$status"
                       aria-label="Filter status" />
        <div class="flex items-center gap-2">
            <button type="submit"
                    class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-slate-800 px-4 py-2.5 text-sm font-extrabold text-white transition hover:bg-slate-900">
                <x-heroicon-o-funnel class="size-5" aria-hidden="true" />
                Filter
            </button>
            @if ($hasFilter)
                <a href="{{ route('admin.lifestyle.index', $selectedUser ? ['user' => $selectedUser->id] : []) }}"
                   class="rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-bold text-slate-600 hover:bg-slate-50">Reset</a>
            @endif
        </div>
    </form>

    @if (! $selectedUser)
        <x-empty-state icon="users" title="Belum ada klien aktif"
                       message="Tambahkan klien terlebih dahulu untuk mulai mencatat checklist gaya hidup.">
            <a href="{{ route('admin.students.create') }}"
               class="inline-flex items-center gap-2 rounded-xl bg-sky-600 px-4 py-2.5 text-sm font-extrabold text-white hover:bg-sky-700">
                <x-heroicon-o-plus class="size-5" aria-hidden="true" />
                Tambah klien
            </a>
        </x-empty-state>
    @else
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
                        <h3 class="text-base font-extrabold text-slate-900">Grafik Perkembangan {{ $selectedUser->name }}</h3>
                        <p class="text-sm text-slate-500">Persentase kegiatan checklist yang selesai setiap hari.</p>
                    </div>
                </div>
                <x-badge tone="sky">{{ $periodLabel }}</x-badge>
            </div>

            <p class="mt-1 text-xs font-semibold text-slate-400">
                {{ $start->translatedFormat('d M Y') }} &ndash; {{ $end->translatedFormat('d M Y') }}
            </p>

            <div class="mt-4">
                <x-lifestyle-chart :series="$series"
                                   :title="'Grafik perkembangan gaya hidup '.$selectedUser->name"
                                   :empty-message="'Belum ada checklist untuk '.$selectedUser->name.' pada periode ini. Tambahkan entri untuk mulai melihat grafik.'" />
            </div>
        </section>

        <section class="mt-5">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-base font-extrabold text-slate-900">
                    Riwayat Checklist
                    <span class="ml-1 text-sm font-bold text-slate-400">({{ $checklists->total() }})</span>
                </h3>
            </div>

            @if ($checklists->isEmpty())
                <x-empty-state icon="heart" title="Belum ada checklist"
                               message="Belum ada entri checklist untuk klien ini pada periode yang dipilih.">
                    <a href="{{ route('admin.lifestyle.create', ['user' => $selectedUser->id]) }}"
                       class="inline-flex items-center gap-2 rounded-xl bg-sky-600 px-4 py-2.5 text-sm font-extrabold text-white hover:bg-sky-700">
                        <x-heroicon-o-plus class="size-5" aria-hidden="true" />
                        Tambah checklist
                    </a>
                </x-empty-state>
            @else
                <div class="space-y-3">
                    @foreach ($checklists as $checklist)
                        <article class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:flex-row sm:items-start sm:p-5">
                            <div class="flex w-24 shrink-0 flex-col items-center rounded-xl bg-sky-50 py-2 text-sky-700">
                                <span class="text-lg font-extrabold leading-none">{{ $checklist->date->format('d') }}</span>
                                <span class="mt-1 text-[11px] font-bold text-sky-600">{{ $checklist->date->translatedFormat('M Y') }}</span>
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-badge :tone="$checklist->is_done ? 'emerald' : 'amber'">{{ $checklist->status_label }}</x-badge>
                                    <span class="text-xs font-bold text-slate-500">{{ $checklist->user?->name ?? 'Klien terhapus' }}</span>
                                </div>
                                <h4 class="mt-1.5 font-extrabold text-slate-900">{{ $checklist->activity }}</h4>
                                <p class="mt-1 flex flex-wrap items-center gap-x-1.5 text-xs text-slate-500">
                                    <span class="font-bold text-slate-600">Target harian:</span>
                                    <span>{{ $checklist->daily_target }}</span>
                                </p>
                                @if ($checklist->notes)
                                    <p class="mt-2 flex items-start gap-1.5 rounded-xl bg-slate-50 px-3 py-2 text-xs text-slate-600">
                                        <x-heroicon-o-chat-bubble-left-ellipsis class="mt-0.5 size-4 shrink-0 text-slate-400" aria-hidden="true" />
                                        <span>{{ $checklist->notes }}</span>
                                    </p>
                                @endif
                            </div>

                            <div class="flex items-center gap-2">
                                <a href="{{ route('admin.lifestyle.edit', $checklist) }}"
                                   class="inline-flex items-center gap-1.5 rounded-xl bg-slate-100 px-3 py-2 text-xs font-bold text-slate-700 hover:bg-slate-200">
                                    <x-heroicon-o-pencil-square class="size-4" aria-hidden="true" /> Edit
                                </a>
                                <form method="POST" action="{{ route('admin.lifestyle.destroy', $checklist) }}"
                                      onsubmit="return confirm(@js('Hapus checklist '.$checklist->activity.'?'))">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" aria-label="Hapus checklist {{ $checklist->activity }}"
                                            class="rounded-xl bg-rose-50 p-2 text-rose-700 hover:bg-rose-100">
                                        <x-heroicon-o-trash class="size-4" aria-hidden="true" />
                                    </button>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="mt-4">{{ $checklists->links() }}</div>
            @endif
        </section>
    @endif
@endsection
