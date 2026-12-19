@extends('layouts.app')

@section('title', 'Tugas')

@section('content')
    <x-page-header title="Tugas" description="Tandai tugas yang sudah selesai agar progres belajarmu tercatat.">
        <x-slot:actions>
            <a href="{{ route('student.tasks.create') }}"
               class="inline-flex items-center gap-2 rounded-xl bg-sky-600 px-4 py-2.5 text-sm font-extrabold text-white hover:bg-sky-700">
                <x-heroicon-o-plus class="size-5" aria-hidden="true" />
                Tambah tugas
            </a>
        </x-slot:actions>
    </x-page-header>

    @php
        $tabs = [
            ['label' => 'Semua', 'value' => '', 'count' => $counts['total'], 'tone' => 'sky'],
            ['label' => 'Belum', 'value' => 'belum', 'count' => $counts['pending'], 'tone' => 'amber'],
            ['label' => 'Terlambat', 'value' => 'terlambat', 'count' => $counts['late'], 'tone' => 'rose'],
            ['label' => 'Selesai', 'value' => 'selesai', 'count' => $counts['done'], 'tone' => 'emerald'],
        ];
    @endphp

    <div class="-mx-1 mb-4 flex gap-2 overflow-x-auto px-1 pb-2">
        @foreach ($tabs as $tab)
            @php
                $active = $status === $tab['value']
            @endphp
            <a href="{{ route('student.tasks.index', array_filter(['status' => $tab['value']])) }}"
               @class([
                   'inline-flex shrink-0 items-center gap-1.5 rounded-xl px-3.5 py-2 text-sm font-extrabold transition',
                   'bg-slate-800 text-white shadow-sm' => $active,
                   'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50' => ! $active,
               ])>
                {{ $tab['label'] }}
                <span @class([
                    'grid min-w-5 place-items-center rounded-full px-1 text-[10px] font-extrabold',
                    'bg-white/20 text-white' => $active,
                    'bg-slate-100 text-slate-500' => ! $active,
                ])>{{ $tab['count'] }}</span>
            </a>
        @endforeach
    </div>

    @if ($tasks->isEmpty())
        <x-empty-state icon="clipboard-document-check"
                       :title="$status === 'selesai' ? 'Belum ada tugas selesai' : 'Tidak ada tugas di sini'"
                       :message="$status === 'terlambat' ? 'Bagus! Tidak ada tugas yang terlambat.' : 'Tugas baru dari gurumu atau tugas pribadimu akan muncul di halaman ini.'" />
    @else
        <div class="space-y-3">
            @foreach ($tasks as $task)
                @php
                    $done = $task->completions->isNotEmpty();
                    $late = ! $done && $task->due_at->isPast();
                    $isPersonal = $task->user_id !== null;
                @endphp
                <article @class([
                    'rounded-2xl border bg-white p-4 shadow-sm sm:p-5',
                    'border-rose-200' => $late,
                    'border-slate-200' => ! $late,
                ])>
                    <div class="flex items-start gap-3">
                        <form method="POST" action="{{ route('student.tasks.complete', $task) }}" class="pt-0.5">
                            @csrf
                            <button type="submit"
                                    aria-label="{{ $done ? 'Batalkan tanda selesai untuk '.$task->title : 'Tandai selesai '.$task->title }}"
                                    class="grid size-10 place-items-center rounded-full border-2 transition {{ $done ? 'border-emerald-500 bg-emerald-500 text-white' : 'border-slate-300 text-transparent hover:border-emerald-400 hover:text-emerald-500' }}">
                                <x-heroicon-o-check class="size-5" aria-hidden="true" />
                            </button>
                        </form>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 @class([
                                    'font-extrabold',
                                    'text-slate-400 line-through' => $done,
                                    'text-slate-900' => ! $done,
                                ])>{{ $task->title }}</h3>
                                @if ($isPersonal)
                                    <x-badge tone="violet">Pribadi</x-badge>
                                @endif
                                @if ($done)
                                    <x-badge tone="emerald">Selesai</x-badge>
                                @elseif ($late)
                                    <x-badge tone="rose">Terlambat</x-badge>
                                @endif
                            </div>

                            <p class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
                                <span @class([
                                    'inline-flex items-center gap-1 font-bold',
                                    'text-rose-600' => $late,
                                ])>
                                    <x-heroicon-o-clock class="size-4" aria-hidden="true" />
                                    {{ $task->due_at->translatedFormat('l, d M Y, H:i') }}
                                </span>
                                @if ($task->subject)
                                    <span class="inline-flex items-center gap-1">
                                        <x-subject-dot :color="$task->subject->color" />
                                        {{ $task->subject->name }}
                                    </span>
                                @endif
                            </p>

                            @if ($task->description)
                                <p @class([
                                    'mt-2 text-sm',
                                    'text-slate-400 line-through' => $done,
                                    'text-slate-600' => ! $done,
                                ])>{{ $task->description }}</p>
                            @endif

                            <p class="mt-2 text-[11px] font-semibold text-slate-400">
                                {{ $done ? 'Ketuk lingkaran untuk membatalkan tanda selesai.' : 'Ketuk lingkaran jika tugas sudah dikerjakan.' }}
                            </p>

                            @if ($isPersonal)
                                <div class="mt-2 flex flex-wrap gap-2">
                                    <a href="{{ route('student.tasks.edit', $task) }}"
                                       class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-extrabold text-slate-700 hover:bg-slate-50">
                                        <x-heroicon-o-pencil-square class="size-4" aria-hidden="true" />
                                        Edit
                                    </a>
                                    <form method="POST" action="{{ route('student.tasks.destroy', $task) }}"
                                          onsubmit="return confirm('Hapus tugas pribadi ini?')">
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
            @endforeach
        </div>

        <div class="mt-4">{{ $tasks->links() }}</div>
    @endif
@endsection
