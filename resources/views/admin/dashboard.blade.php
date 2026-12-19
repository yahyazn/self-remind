@extends('layouts.app')

@section('title', 'Dasbor Admin')

@section('content')
    <x-page-header title="Dasbor Admin" description="Pantau seluruh klien, jadwal, kegiatan, dan tugas sekolah.">
        <x-slot:actions>
            <a href="{{ route('admin.tasks.create') }}"
               class="inline-flex items-center gap-2 rounded-xl bg-sky-600 px-4 py-2.5 text-sm font-extrabold text-white shadow-sm transition hover:bg-sky-700">
                <x-heroicon-o-plus class="size-5" aria-hidden="true" />
                Tambah tugas
            </a>
            <a href="{{ route('admin.activities.create') }}"
               class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-extrabold text-slate-700 transition hover:bg-slate-50">
                <x-heroicon-o-sparkles class="size-5" aria-hidden="true" />
                Tambah kegiatan
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <x-stat-card icon="users" label="Klien aktif" :value="$stats['students']" tone="sky" />
        <x-stat-card icon="academic-cap" label="Kelas" :value="$stats['classes']" tone="violet" />
        <x-stat-card icon="clipboard-document-check" label="Tugas aktif" :value="$stats['active_tasks']" tone="amber" />
        <x-stat-card icon="sparkles" label="Kegiatan 7 hari" :value="$stats['activities']" tone="emerald" />
    </div>

    <div class="mt-5 grid gap-5 lg:grid-cols-3">
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm lg:col-span-2">
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <div class="flex items-center gap-2">
                    <x-heroicon-o-clipboard-document-check class="size-5 text-sky-600" aria-hidden="true" />
                    <h3 class="text-base font-extrabold text-slate-900">Tugas mendatang</h3>
                </div>
                <a href="{{ route('admin.tasks.index') }}" class="text-sm font-bold text-sky-700 hover:text-sky-800">Lihat semua</a>
            </div>

            @if ($upcomingTasks->isEmpty())
                <div class="p-4">
                    <x-empty-state icon="clipboard-document-check" title="Belum ada tugas mendatang"
                                   message="Tambahkan tugas agar klien mendapat pengingat otomatis." />
                </div>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($upcomingTasks as $task)
                        <li class="flex items-start gap-3 px-5 py-3.5">
                            <span class="mt-0.5 grid size-9 shrink-0 place-items-center rounded-xl bg-amber-50 text-amber-600">
                                <x-heroicon-o-clock class="size-5" aria-hidden="true" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-bold text-slate-800">{{ $task->title }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    @if ($task->user_id)
                                        Pribadi - {{ $task->user?->name ?? 'Klien terhapus' }}
                                    @else
                                        {{ $task->schoolClass?->label ?? '-' }}
                                    @endif
                                    @if ($task->subject)
                                        <span class="mx-1 text-slate-300">/</span>{{ $task->subject->name }}
                                    @endif
                                </p>
                            </div>
                            <span class="shrink-0 text-right text-xs">
                                <span class="block font-bold text-slate-700">{{ $task->due_at->translatedFormat('d M') }}</span>
                                <span class="text-slate-400">{{ $task->due_at->format('H:i') }}</span>
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <div class="flex items-center gap-2">
                    <x-heroicon-o-calendar-days class="size-5 text-violet-600" aria-hidden="true" />
                    <h3 class="text-base font-extrabold text-slate-900">Jadwal hari ini</h3>
                </div>
                <span class="text-xs font-bold text-slate-400">{{ now()->translatedFormat('l') }}</span>
            </div>

            @if ($todaySchedules->isEmpty())
                <div class="p-4">
                    <x-empty-state icon="calendar-days" title="Tidak ada jadwal hari ini" />
                </div>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($todaySchedules as $schedule)
                        <li class="flex items-center gap-3 px-5 py-3">
                            <span class="w-11 shrink-0 text-xs font-extrabold text-slate-500">{{ substr($schedule->start_time, 0, 5) }}</span>
                            <x-subject-dot :color="$schedule->subject?->color ?? 'sky'" />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-bold text-slate-800">{{ $schedule->subject_label }}</p>
                                <p class="truncate text-xs text-slate-500">
                                    @if ($schedule->user_id)
                                        Pribadi - {{ $schedule->user?->name ?? 'Klien terhapus' }}
                                    @else
                                        {{ $schedule->schoolClass?->label ?? '-' }}
                                    @endif
                                    - {{ $schedule->room ?? 'Ruang kelas' }}
                                </p>
                            </div>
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
                    <x-heroicon-o-sparkles class="size-5 text-emerald-600" aria-hidden="true" />
                    <h3 class="text-base font-extrabold text-slate-900">Kegiatan terdekat</h3>
                </div>
                <a href="{{ route('admin.activities.index') }}" class="text-sm font-bold text-sky-700 hover:text-sky-800">Lihat semua</a>
            </div>

            @if ($recentActivities->isEmpty())
                <div class="p-4">
                    <x-empty-state icon="sparkles" title="Belum ada kegiatan" message="Buat kegiatan sekolah untuk semua kelas atau kelas tertentu." />
                </div>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($recentActivities as $activity)
                        <li class="flex items-start gap-3 px-5 py-3.5">
                            <span class="mt-0.5 grid size-9 shrink-0 place-items-center rounded-xl bg-emerald-50 text-emerald-600">
                                <x-heroicon-o-sparkles class="size-5" aria-hidden="true" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-bold text-slate-800">{{ $activity->title }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    {{ $activity->starts_at->translatedFormat('d M Y, H:i') }}
                                    @if ($activity->user_id)
                                        <span class="mx-1 text-slate-300">/</span>Pribadi - {{ $activity->user?->name ?? 'Klien terhapus' }}
                                    @elseif ($activity->schoolClass)
                                        <span class="mx-1 text-slate-300">/</span>{{ $activity->schoolClass->name }}
                                    @else
                                        <span class="mx-1 text-slate-300">/</span>Semua kelas
                                    @endif
                                </p>
                            </div>
                            <x-badge tone="emerald">{{ $activity->category_label }}</x-badge>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="rounded-2xl border border-slate-200 bg-gradient-to-br from-sky-600 to-indigo-600 p-5 text-white shadow-sm sm:p-6">
            <h3 class="text-lg font-extrabold">Aksi cepat</h3>
            <p class="mt-1 text-sm text-sky-100">Kelola data sekolah dengan cepat dari satu tempat.</p>

            <div class="mt-5 grid grid-cols-2 gap-2.5">
                <a href="{{ route('admin.students.index') }}"
                   class="flex items-center gap-2.5 rounded-xl bg-white/15 px-3 py-3 text-sm font-bold backdrop-blur transition hover:bg-white/25">
                    <x-heroicon-o-users class="size-5" aria-hidden="true" />
                    Data klien
                </a>
                <a href="{{ route('admin.schedules.index') }}"
                   class="flex items-center gap-2.5 rounded-xl bg-white/15 px-3 py-3 text-sm font-bold backdrop-blur transition hover:bg-white/25">
                    <x-heroicon-o-calendar-days class="size-5" aria-hidden="true" />
                    Jadwal
                </a>
                <a href="{{ route('admin.tasks.index') }}"
                   class="flex items-center gap-2.5 rounded-xl bg-white/15 px-3 py-3 text-sm font-bold backdrop-blur transition hover:bg-white/25">
                    <x-heroicon-o-clipboard-document-check class="size-5" aria-hidden="true" />
                    Tugas
                </a>
                <a href="{{ route('admin.announcements.index') }}"
                   class="flex items-center gap-2.5 rounded-xl bg-white/15 px-3 py-3 text-sm font-bold backdrop-blur transition hover:bg-white/25">
                    <x-heroicon-o-megaphone class="size-5" aria-hidden="true" />
                    Pengumuman
                </a>
            </div>
        </section>
    </div>
@endsection
