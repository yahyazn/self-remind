@extends('layouts.app')

@section('title', 'Progres Tugas')

@section('content')
    @php
        $isPersonal = $task->user_id !== null;
    @endphp

    <x-page-header :title="$task->title"
                   :description="$isPersonal ? 'Progres tugas pribadi '.($task->user?->name ?? 'klien').'.' : 'Progres penyelesaian tugas '.$task->schoolClass?->label.'.'">
        <x-slot:actions>
            <a href="{{ route('admin.tasks.index') }}"
               class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-extrabold text-slate-700 hover:bg-slate-50">
                <x-heroicon-o-arrow-left class="size-5" aria-hidden="true" />
                Kembali
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-4 sm:grid-cols-3">
        <x-stat-card icon="users" :label="$isPersonal ? 'Pemilik tugas' : 'Klien di kelas'" :value="$total" tone="sky" />
        <x-stat-card icon="check-circle" label="Sudah selesai" :value="$completed" tone="emerald" />
        <x-stat-card icon="chart-bar" label="Persentase" :value="$percent.'%'" tone="amber" />
    </div>

    <section class="mt-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-base font-extrabold text-slate-900">{{ $isPersonal ? 'Progres tugas' : 'Progres kelas' }}</h3>
                <p class="text-sm text-slate-500">
                    Tenggat {{ $task->due_at->translatedFormat('l, d M Y, H:i') }}
                    @if ($task->subject)
                        - {{ $task->subject->name }}
                    @endif
                </p>
            </div>
            <x-badge :tone="$percent >= 80 ? 'emerald' : ($percent >= 50 ? 'amber' : 'rose')">{{ $percent }}%</x-badge>
        </div>
        <div class="mt-3 h-3 overflow-hidden rounded-full bg-slate-100" role="progressbar"
             aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100" aria-label="Persentase penyelesaian tugas">
            <div class="h-full rounded-full bg-gradient-to-r from-sky-500 to-emerald-500" style="width: {{ $percent }}%"></div>
        </div>
    </section>

    <section class="mt-5 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4">
            <h3 class="text-base font-extrabold text-slate-900">{{ $isPersonal ? 'Pemilik tugas' : 'Daftar klien' }}</h3>
        </div>

        @if ($students->isEmpty())
            <div class="p-4">
                <x-empty-state icon="users"
                               :title="$isPersonal ? 'Pemilik tugas tidak ditemukan' : 'Belum ada klien di kelas ini'"
                               :message="$isPersonal ? 'Akun pemilik tugas sudah tidak tersedia.' : 'Tambahkan klien ke kelas untuk melihat progres tugas.'" />
            </div>
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($students as $student)
                    @php
                        $completion = $task->completions->firstWhere('user_id', $student->id)
                    @endphp
                    <li class="flex items-center gap-3 px-5 py-3">
                        <span class="grid size-9 shrink-0 place-items-center rounded-full bg-slate-100 text-sm font-extrabold text-slate-600">
                            {{ strtoupper(mb_substr($student->name, 0, 1)) }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-bold text-slate-800">{{ $student->name }}</p>
                            <p class="truncate text-xs text-slate-500">{{ $student->username }}</p>
                        </div>
                        @if ($completion)
                            <div class="text-right">
                                <x-badge tone="emerald">Selesai</x-badge>
                                <p class="mt-1 text-[11px] text-slate-400">{{ $completion->completed_at?->translatedFormat('d M, H:i') }}</p>
                            </div>
                        @elseif ($task->due_at->isPast())
                            <x-badge tone="rose">Belum selesai</x-badge>
                        @else
                            <x-badge tone="slate">Belum selesai</x-badge>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endsection
