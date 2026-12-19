@extends('layouts.app')

@section('title', 'Jadwal Pelajaran')

@section('content')
    <x-page-header title="Jadwal Pelajaran"
                   :description="$class ? 'Jadwal kelas '.$class->label.' dan jadwal pribadimu. Ketuk hari untuk melihat jadwal.' : 'Jadwal pelajaran pribadimu. Ketuk hari untuk melihat jadwal.'">
        <x-slot:actions>
            <a href="{{ route('student.schedules.create') }}"
               class="inline-flex items-center gap-2 rounded-xl bg-sky-600 px-4 py-2.5 text-sm font-extrabold text-white hover:bg-sky-700">
                <x-heroicon-o-plus class="size-5" aria-hidden="true" />
                Tambah jadwal
            </a>
        </x-slot:actions>
    </x-page-header>

    @if ($schedules->isEmpty())
        <x-empty-state icon="calendar-days" title="Belum ada jadwal"
                       message="Tambahkan jadwal pelajaran pribadimu agar tampil di sini." />
    @else
        @php
            $days = \App\Models\Schedule::DAYS;
            $defaultDay = $schedules->has(now()->isoWeekday()) ? now()->isoWeekday() : $schedules->keys()->first();
        @endphp

        <div x-data="{ day: {{ $defaultDay }} }">
            <div class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-2" role="tablist" aria-label="Pilih hari">
                @foreach ($days as $number => $label)
                    <button type="button" role="tab" @click="day = {{ $number }}"
                            :aria-selected="day === {{ $number }}"
                            :class="day === {{ $number }} ? 'bg-sky-600 text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                            class="inline-flex shrink-0 items-center gap-1.5 rounded-xl px-3.5 py-2 text-sm font-extrabold transition">
                        {{ $label }}
                        @if ($schedules->has($number))
                            <span class="grid min-w-5 place-items-center rounded-full px-1 text-[10px] font-extrabold"
                                  :class="day === {{ $number }} ? 'bg-white/25 text-white' : 'bg-slate-100 text-slate-500'">
                                {{ $schedules->get($number)->count() }}
                            </span>
                        @endif
                    </button>
                @endforeach
            </div>

            @foreach ($days as $number => $label)
                <div x-show="day === {{ $number }}" x-cloak class="mt-4 space-y-3" role="tabpanel" aria-label="Jadwal hari {{ $label }}">
                    @forelse ($schedules->get($number, collect()) as $schedule)
                        @php
                            $isPersonal = $schedule->isOwnedBy(auth()->user());
                        @endphp
                        <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                            <div class="flex items-start gap-4">
                                <div class="flex w-14 shrink-0 flex-col items-center rounded-xl bg-sky-50 py-2 text-sky-700">
                                    <span class="text-sm font-extrabold">{{ substr($schedule->start_time, 0, 5) }}</span>
                                    <span class="mt-0.5 text-[10px] font-bold text-sky-500">{{ substr($schedule->end_time, 0, 5) }}</span>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="flex items-center gap-2 font-extrabold text-slate-900">
                                            <x-subject-dot :color="$schedule->subject?->color ?? 'sky'" />
                                            {{ $schedule->subject_label }}
                                        </p>
                                        @if ($isPersonal)
                                            <x-badge tone="violet">Pribadi</x-badge>
                                        @endif
                                    </div>
                                    <p class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
                                        <span class="inline-flex items-center gap-1">
                                            <x-heroicon-o-map-pin class="size-4" aria-hidden="true" />
                                            {{ $schedule->room ?: 'Ruang kelas' }}
                                        </span>
                                        @if ($schedule->teacher)
                                            <span class="inline-flex items-center gap-1">
                                                <x-heroicon-o-user class="size-4" aria-hidden="true" />
                                                {{ $schedule->teacher }}
                                            </span>
                                        @endif
                                    </p>
                                    @if ($schedule->note)
                                        <p class="mt-2 rounded-lg bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-800">
                                            {{ $schedule->note }}
                                        </p>
                                    @endif
                                    @if ($isPersonal)
                                        <div class="mt-3 flex flex-wrap gap-2">
                                            <a href="{{ route('student.schedules.edit', $schedule) }}"
                                               class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-extrabold text-slate-700 hover:bg-slate-50">
                                                <x-heroicon-o-pencil-square class="size-4" aria-hidden="true" />
                                                Edit
                                            </a>
                                            <form method="POST" action="{{ route('student.schedules.destroy', $schedule) }}"
                                                  onsubmit="return confirm('Hapus jadwal pelajaran ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="inline-flex items-center gap-1.5 rounded-lg border border-rose-200 bg-white px-2.5 py-1.5 text-xs font-extrabold text-rose-600 hover:bg-rose-50">
                                                    <x-heroicon-o-trash class="size-4" aria-hidden="true" />
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="rounded-2xl border border-dashed border-slate-300 bg-white/60 px-5 py-8 text-center">
                            <p class="text-sm font-bold text-slate-600">Tidak ada pelajaran pada hari {{ $label }}</p>
                            <p class="mt-1 text-xs text-slate-500">Gunakan waktu ini untuk istirahat atau belajar mandiri.</p>
                        </div>
                    @endforelse
                </div>
            @endforeach
        </div>
    @endif
@endsection
