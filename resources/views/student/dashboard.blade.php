@extends('layouts.app')

@section('title', 'Beranda')

@section('content')
    <x-page-header
        :title="'Halo, '.$user->name"
        :description="now()->translatedFormat('l, d F Y').($user->schoolClass ? ' - Kelas '.$user->schoolClass->label : '')">
        <x-slot:actions>
            <a href="{{ route('student.routines.index') }}"
               class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-extrabold text-slate-700 hover:bg-slate-50">
                <x-heroicon-o-clock class="size-5" aria-hidden="true" />
                Jadwal harian
            </a>
        </x-slot:actions>
    </x-page-header>

    @include('student.partials.push-banner')

    <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <x-stat-card icon="chart-bar" label="Progres tugas" :value="$progress.'%'" tone="emerald"
                     :hint="$completedTasks.' dari '.$totalTasks.' tugas'" />
        <x-stat-card icon="clipboard-document-check" label="Tugas mendatang" :value="$upcomingTasks->count()" tone="amber" />
        <x-stat-card icon="calendar-days" label="Jadwal hari ini" :value="$todaySchedules->count()" tone="sky" />
        <x-stat-card icon="sparkles" label="Kegiatan hari ini" :value="$todayActivities->count()" tone="violet" />
    </div>

    <div class="mt-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-base font-extrabold text-slate-900">Progres penyelesaian tugas</h3>
                <p class="text-sm text-slate-500">Selesaikan tugas tepat waktu agar tidak menumpuk.</p>
            </div>
            <x-badge :tone="$progress >= 80 ? 'emerald' : ($progress >= 50 ? 'amber' : 'rose')">{{ $progress }}%</x-badge>
        </div>
        <div class="mt-3 h-3 overflow-hidden rounded-full bg-slate-100" role="progressbar"
             aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100" aria-label="Progres tugas">
            <div class="h-full rounded-full bg-gradient-to-r from-sky-500 to-emerald-500" style="width: {{ $progress }}%"></div>
        </div>
    </div>

    <section class="mt-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div class="flex items-center gap-2">
                <x-heroicon-o-heart class="size-5 text-emerald-600" aria-hidden="true" />
                <div>
                    <h3 class="text-base font-extrabold text-slate-900">Perkembangan Gaya Hidup</h3>
                    <p class="text-sm text-slate-500">Persentase checklist harian 7 hari terakhir.</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <x-badge :tone="$lifestyleSummary['average'] >= 80 ? 'emerald' : ($lifestyleSummary['average'] >= 50 ? 'amber' : 'rose')">
                    Rata-rata {{ $lifestyleSummary['average'] }}%
                </x-badge>
                <a href="{{ route('student.lifestyle.index') }}" class="text-sm font-bold text-sky-700 hover:text-sky-800">Lihat detail</a>
            </div>
        </div>

        <div class="mt-4">
            <x-lifestyle-chart :series="$lifestyleSeries" title="Grafik perkembangan gaya hidup 7 hari terakhir"
                               empty-title="Belum ada checklist gaya hidup"
                               empty-message="Checklist akan tampil di sini setelah admin mengisi target dan kegiatan harianmu." />
        </div>
    </section>

    <div class="mt-5 grid gap-5 lg:grid-cols-2">
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <div class="flex items-center gap-2">
                    <x-heroicon-o-calendar-days class="size-5 text-sky-600" aria-hidden="true" />
                    <h3 class="text-base font-extrabold text-slate-900">Jadwal hari ini</h3>
                </div>
                <a href="{{ route('student.schedule') }}" class="text-sm font-bold text-sky-700 hover:text-sky-800">Jadwal lengkap</a>
            </div>

            @if ($todaySchedules->isEmpty())
                <div class="p-4">
                    <x-empty-state icon="calendar-days" title="Tidak ada jadwal hari ini"
                                   message="Nikmati waktu istirahat atau cek jadwal besok." />
                </div>
            @else
                <ol class="relative space-y-0 px-5 py-2">
                    @foreach ($todaySchedules as $schedule)
                        <li class="flex gap-3 py-3">
                            <div class="flex w-12 shrink-0 flex-col items-end">
                                <span class="text-xs font-extrabold text-slate-700">{{ substr($schedule->start_time, 0, 5) }}</span>
                                <span class="text-[11px] text-slate-400">{{ substr($schedule->end_time, 0, 5) }}</span>
                            </div>
                            <div class="relative flex-1 border-l-2 border-slate-100 pl-4">
                                <span class="absolute -left-1.5 top-1.5 size-3 rounded-full border-2 border-white bg-sky-500"></span>
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-sm font-bold text-slate-800">{{ $schedule->subject_label }}</p>
                                    @if ($schedule->user_id)
                                        <x-badge tone="violet">Pribadi</x-badge>
                                    @endif
                                </div>
                                <p class="mt-0.5 flex flex-wrap items-center gap-x-3 gap-y-0.5 text-xs text-slate-500">
                                    <span class="inline-flex items-center gap-1">
                                        <x-heroicon-o-map-pin class="size-3.5" aria-hidden="true" />
                                        {{ $schedule->room ?? 'Ruang kelas' }}
                                    </span>
                                    @if ($schedule->teacher)
                                        <span class="inline-flex items-center gap-1">
                                            <x-heroicon-o-user class="size-3.5" aria-hidden="true" />
                                            {{ $schedule->teacher }}
                                        </span>
                                    @endif
                                </p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <div class="flex items-center gap-2">
                    <x-heroicon-o-clipboard-document-check class="size-5 text-amber-600" aria-hidden="true" />
                    <h3 class="text-base font-extrabold text-slate-900">Tugas terdekat</h3>
                </div>
                <a href="{{ route('student.tasks.index') }}" class="text-sm font-bold text-sky-700 hover:text-sky-800">Semua tugas</a>
            </div>

            @if ($upcomingTasks->isEmpty())
                <div class="p-4">
                    <x-empty-state icon="check-circle" title="Tidak ada tugas mendatang"
                                   message="Bagus! Semua tugas yang ada sudah selesai." />
                </div>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($upcomingTasks as $task)
                        @php
                            $done = $task->completions->isNotEmpty()
                        @endphp
                        <li class="flex items-start gap-3 px-5 py-3.5">
                            <form method="POST" action="{{ route('student.tasks.complete', $task) }}" class="pt-0.5">
                                @csrf
                                <button type="submit"
                                        class="grid size-8 place-items-center rounded-full border-2 transition {{ $done ? 'border-emerald-500 bg-emerald-500 text-white' : 'border-slate-300 text-transparent hover:border-emerald-400 hover:text-emerald-500' }}"
                                        aria-label="{{ $done ? 'Tandai belum selesai' : 'Tandai selesai' }}">
                                    <x-heroicon-o-check class="size-4" aria-hidden="true" />
                                </button>
                            </form>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-sm font-bold {{ $done ? 'text-slate-400 line-through' : 'text-slate-800' }}">{{ $task->title }}</p>
                                    @if ($task->user_id)
                                        <x-badge tone="violet">Pribadi</x-badge>
                                    @endif
                                </div>
                                <p class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-slate-500">
                                    <span class="inline-flex items-center gap-1">
                                        <x-heroicon-o-clock class="size-3.5" aria-hidden="true" />
                                        {{ $task->due_at->translatedFormat('d M, H:i') }}
                                    </span>
                                    @if ($task->subject)
                                        <span class="inline-flex items-center gap-1">
                                            <x-subject-dot :color="$task->subject->color" />
                                            {{ $task->subject->name }}
                                        </span>
                                    @endif
                                </p>
                            </div>
                            @if ($done)
                                <x-badge tone="emerald">Selesai</x-badge>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <div class="mt-5 grid gap-5 lg:grid-cols-2">
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <div class="flex items-center gap-2">
                    <x-heroicon-o-sparkles class="size-5 text-violet-600" aria-hidden="true" />
                    <h3 class="text-base font-extrabold text-slate-900">Kegiatan hari ini</h3>
                </div>
                <a href="{{ route('student.activities.index') }}" class="text-sm font-bold text-sky-700 hover:text-sky-800">Semua kegiatan</a>
            </div>

            @if ($todayActivities->isEmpty())
                <div class="p-4">
                    <x-empty-state icon="sparkles" title="Tidak ada kegiatan hari ini" />
                </div>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($todayActivities as $activity)
                        <li class="flex items-start gap-3 px-5 py-3.5">
                            <span class="mt-0.5 grid size-9 shrink-0 place-items-center rounded-xl bg-violet-50 text-violet-600">
                                <x-heroicon-o-sparkles class="size-5" aria-hidden="true" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-bold text-slate-800">{{ $activity->title }}</p>
                                <p class="mt-0.5 flex flex-wrap items-center gap-x-3 gap-y-0.5 text-xs text-slate-500">
                                    <span class="inline-flex items-center gap-1">
                                        <x-heroicon-o-clock class="size-3.5" aria-hidden="true" />
                                        {{ $activity->starts_at->format('H:i') }}
                                    </span>
                                    @if ($activity->location)
                                        <span class="inline-flex items-center gap-1">
                                            <x-heroicon-o-map-pin class="size-3.5" aria-hidden="true" />
                                            {{ $activity->location }}
                                        </span>
                                    @endif
                                </p>
                            </div>
                            <x-badge tone="violet">{{ $activity->category_label }}</x-badge>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <div class="space-y-5">
            @if ($overdueTasks->isNotEmpty())
                <section class="rounded-2xl border border-rose-200 bg-rose-50 p-5">
                    <div class="flex items-center gap-2 text-rose-700">
                        <x-heroicon-o-exclamation-triangle class="size-5" aria-hidden="true" />
                        <h3 class="text-base font-extrabold">Tugas terlambat</h3>
                    </div>
                    <ul class="mt-3 space-y-2.5">
                        @foreach ($overdueTasks as $task)
                            <li class="flex items-start justify-between gap-3 rounded-xl bg-white/70 px-3 py-2.5">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-bold text-slate-800">{{ $task->title }}</p>
                                    <p class="text-xs text-rose-600">Jatuh tempo {{ $task->due_at->translatedFormat('d M, H:i') }}</p>
                                </div>
                                <x-badge tone="rose">Terlambat</x-badge>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
                    <x-heroicon-o-megaphone class="size-5 text-amber-600" aria-hidden="true" />
                    <h3 class="text-base font-extrabold text-slate-900">Pengumuman</h3>
                </div>

                @if ($announcements->isEmpty())
                    <div class="p-4">
                        <x-empty-state icon="megaphone" title="Belum ada pengumuman" />
                    </div>
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($announcements as $announcement)
                            <li class="px-5 py-3.5">
                                <p class="text-sm font-bold text-slate-800">{{ $announcement->title }}</p>
                                <p class="mt-1 line-clamp-2 text-sm text-slate-500">{{ $announcement->body }}</p>
                                <p class="mt-1.5 text-xs text-slate-400">{{ $announcement->published_at?->translatedFormat('d M Y, H:i') }}</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
@endsection
