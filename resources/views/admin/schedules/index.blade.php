@extends('layouts.app')

@section('title', 'Jadwal Pelajaran')

@section('content')
    <x-page-header title="Jadwal Pelajaran" description="Susun jadwal kelas dan kelola jadwal pribadi klien.">
        <x-slot:actions>
            <a href="{{ route('admin.schedules.create') }}"
               class="inline-flex items-center gap-2 rounded-xl bg-sky-600 px-4 py-2.5 text-sm font-extrabold text-white shadow-sm transition hover:bg-sky-700">
                <x-heroicon-o-plus class="size-5" aria-hidden="true" />
                Tambah jadwal
            </a>
        </x-slot:actions>
    </x-page-header>

    @php
        $classOptions = $classes->mapWithKeys(fn ($class) => [$class->id => $class->label])->all();
        $dayOptions = collect(\App\Models\Schedule::DAYS)->mapWithKeys(fn ($label, $day) => [$day => $label])->all();
    @endphp

    <form method="GET" action="{{ route('admin.schedules.index') }}"
          class="mb-4 grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-[14rem_12rem_auto]">
        <x-form.select name="class" :options="$classOptions" :value="$classId" placeholder="Semua kelas" aria-label="Filter kelas" />
        <x-form.select name="day" :options="$dayOptions" :value="$day" placeholder="Semua hari" aria-label="Filter hari" />
        <div class="flex items-center gap-2">
            <button type="submit"
                    class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-slate-800 px-4 py-2.5 text-sm font-extrabold text-white transition hover:bg-slate-900">
                <x-heroicon-o-funnel class="size-5" aria-hidden="true" />
                Filter
            </button>
            @if ($classId || $day)
                <a href="{{ route('admin.schedules.index') }}"
                   class="rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-bold text-slate-600 hover:bg-slate-50">Reset</a>
            @endif
        </div>
    </form>

    @if ($schedules->isEmpty())
        <x-empty-state icon="calendar-days" title="Belum ada jadwal"
                       message="Tambahkan jadwal agar klien tahu pelajaran apa yang harus diikuti.">
            <a href="{{ route('admin.schedules.create') }}"
               class="inline-flex items-center gap-2 rounded-xl bg-sky-600 px-4 py-2.5 text-sm font-extrabold text-white hover:bg-sky-700">
                <x-heroicon-o-plus class="size-5" aria-hidden="true" />
                Tambah jadwal
            </a>
        </x-empty-state>
    @else
        <div class="hidden overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm md:block">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-bold">Hari</th>
                            <th scope="col" class="px-4 py-3 font-bold">Jam</th>
                            <th scope="col" class="px-4 py-3 font-bold">Kelas</th>
                            <th scope="col" class="px-4 py-3 font-bold">Mata pelajaran</th>
                            <th scope="col" class="px-4 py-3 font-bold">Ruang / guru</th>
                            <th scope="col" class="px-4 py-3 text-right font-bold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($schedules as $schedule)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 font-bold text-slate-700">{{ $schedule->day_name }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $schedule->time_range }}</td>
                                <td class="px-4 py-3 text-slate-600">
                                    @if ($schedule->user_id)
                                        <x-badge tone="violet">Pribadi</x-badge>
                                        <span class="ml-1 font-semibold text-slate-700">{{ $schedule->user?->name ?? 'Klien terhapus' }}</span>
                                    @else
                                        {{ $schedule->schoolClass?->label ?? '-' }}
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2.5">
                                        <x-subject-dot :color="$schedule->subject?->color ?? 'sky'" />
                                        <span class="font-bold text-slate-800">{{ $schedule->subject_label }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-500">
                                    {{ $schedule->room ?: 'Ruang kelas' }}
                                    @if ($schedule->teacher)
                                        <span class="mx-1 text-slate-300">/</span>{{ $schedule->teacher }}
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end gap-1">
                                        <a href="{{ route('admin.schedules.edit', $schedule) }}" title="Edit jadwal"
                                           class="rounded-lg p-2 text-slate-500 hover:bg-sky-50 hover:text-sky-700">
                                            <x-heroicon-o-pencil-square class="size-5" aria-hidden="true" />
                                        </a>
                                        <form method="POST" action="{{ route('admin.schedules.destroy', $schedule) }}"
                                              onsubmit="return confirm('Hapus jadwal {{ $schedule->subject_label }} hari {{ $schedule->day_name }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Hapus jadwal"
                                                    class="rounded-lg p-2 text-slate-500 hover:bg-rose-50 hover:text-rose-700">
                                                <x-heroicon-o-trash class="size-5" aria-hidden="true" />
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-3 md:hidden">
            @foreach ($schedules as $schedule)
                <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-extrabold uppercase tracking-wide text-sky-600">{{ $schedule->day_name }}, {{ $schedule->time_range }}</p>
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="mt-1 flex items-center gap-2 font-extrabold text-slate-800">
                                    <x-subject-dot :color="$schedule->subject?->color ?? 'sky'" />
                                    {{ $schedule->subject_label }}
                                </p>
                                @if ($schedule->user_id)
                                    <x-badge tone="violet">Pribadi</x-badge>
                                @endif
                            </div>
                            <p class="mt-1 text-xs text-slate-500">
                                @if ($schedule->user_id)
                                    {{ $schedule->user?->name ?? 'Klien terhapus' }}
                                @else
                                    {{ $schedule->schoolClass?->label ?? '-' }}
                                @endif
                                - {{ $schedule->room ?: 'Ruang kelas' }}
                            </p>
                        </div>
                        <div class="flex shrink-0 items-center gap-1">
                            <a href="{{ route('admin.schedules.edit', $schedule) }}" aria-label="Edit jadwal"
                               class="rounded-lg p-2 text-slate-500 hover:bg-sky-50 hover:text-sky-700">
                                <x-heroicon-o-pencil-square class="size-5" aria-hidden="true" />
                            </a>
                            <form method="POST" action="{{ route('admin.schedules.destroy', $schedule) }}"
                                  onsubmit="return confirm('Hapus jadwal ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" aria-label="Hapus jadwal"
                                        class="rounded-lg p-2 text-slate-500 hover:bg-rose-50 hover:text-rose-700">
                                    <x-heroicon-o-trash class="size-5" aria-hidden="true" />
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-4">{{ $schedules->links() }}</div>
    @endif
@endsection
