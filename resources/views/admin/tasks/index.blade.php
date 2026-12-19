@extends('layouts.app')

@section('title', 'Tugas Klien')

@section('content')
    <x-page-header title="Tugas Klien" description="Buat tugas dan pantau penyelesaiannya oleh klien.">
        <x-slot:actions>
            <a href="{{ route('admin.tasks.create') }}"
               class="inline-flex items-center gap-2 rounded-xl bg-sky-600 px-4 py-2.5 text-sm font-extrabold text-white shadow-sm transition hover:bg-sky-700">
                <x-heroicon-o-plus class="size-5" aria-hidden="true" />
                Tambah tugas
            </a>
        </x-slot:actions>
    </x-page-header>

    @php
        $classOptions = $classes->mapWithKeys(fn ($class) => [$class->id => $class->label])->all()
    @endphp

    <form method="GET" action="{{ route('admin.tasks.index') }}"
          class="mb-4 grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-[1fr_14rem_14rem_auto]">
        <x-form.input name="search" :value="$search" placeholder="Cari judul tugas..." aria-label="Cari tugas" />
        <x-form.select name="class" :options="$classOptions" :value="$classId" placeholder="Semua kelas" aria-label="Filter kelas" />
        <x-form.select name="status" :options="['upcoming' => 'Mendatang', 'overdue' => 'Lewat tenggat']"
                       :value="$status" placeholder="Semua status" aria-label="Filter status" />
        <div class="flex items-center gap-2">
            <button type="submit"
                    class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-slate-800 px-4 py-2.5 text-sm font-extrabold text-white transition hover:bg-slate-900">
                <x-heroicon-o-funnel class="size-5" aria-hidden="true" />
                Filter
            </button>
            @if ($search !== '' || $classId || $status !== '')
                <a href="{{ route('admin.tasks.index') }}"
                   class="rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-bold text-slate-600 hover:bg-slate-50">Reset</a>
            @endif
        </div>
    </form>

    @if ($tasks->isEmpty())
        <x-empty-state icon="clipboard-document-check" title="Belum ada tugas"
                       message="Tambahkan tugas agar klien mendapat pengingat otomatis.">
            <a href="{{ route('admin.tasks.create') }}"
               class="inline-flex items-center gap-2 rounded-xl bg-sky-600 px-4 py-2.5 text-sm font-extrabold text-white hover:bg-sky-700">
                <x-heroicon-o-plus class="size-5" aria-hidden="true" />
                Tambah tugas
            </a>
        </x-empty-state>
    @else
        <div class="space-y-3">
            @foreach ($tasks as $task)
                @php
                    $overdue = $task->due_at->isPast()
                @endphp
                <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="font-extrabold text-slate-900">{{ $task->title }}</h3>
                                @if ($task->user_id)
                                    <x-badge tone="violet">Pribadi</x-badge>
                                @endif
                                @if ($overdue)
                                    <x-badge tone="rose">Lewat tenggat</x-badge>
                                @else
                                    <x-badge tone="sky">Mendatang</x-badge>
                                @endif
                            </div>
                            <p class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
                                <span class="inline-flex items-center gap-1">
                                    <x-heroicon-o-academic-cap class="size-4" aria-hidden="true" />
                                    @if ($task->user_id)
                                        Pribadi - {{ $task->user?->name ?? 'Klien terhapus' }}
                                    @else
                                        {{ $task->schoolClass?->label ?? '-' }}
                                    @endif
                                </span>
                                @if ($task->subject)
                                    <span class="inline-flex items-center gap-1">
                                        <x-subject-dot :color="$task->subject->color" />
                                        {{ $task->subject->name }}
                                    </span>
                                @endif
                                <span class="inline-flex items-center gap-1">
                                    <x-heroicon-o-clock class="size-4" aria-hidden="true" />
                                    {{ $task->due_at->translatedFormat('d M Y, H:i') }}
                                </span>
                            </p>
                            @if ($task->description)
                                <p class="mt-1.5 line-clamp-2 text-sm text-slate-500">{{ $task->description }}</p>
                            @endif
                        </div>

                        <div class="text-right">
                            <p class="text-2xl font-extrabold text-slate-900">{{ $task->completions_count }}</p>
                            <p class="text-xs font-bold text-slate-500">{{ $task->user_id ? 'selesai' : 'klien selesai' }}</p>
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3">
                        <a href="{{ route('admin.tasks.progress', $task) }}"
                           class="inline-flex items-center gap-1.5 rounded-lg bg-sky-50 px-3 py-1.5 text-xs font-bold text-sky-700 hover:bg-sky-100">
                            <x-heroicon-o-chart-bar class="size-4" aria-hidden="true" /> Lihat progres
                        </a>
                        <a href="{{ route('admin.tasks.edit', $task) }}"
                           class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-200">
                            <x-heroicon-o-pencil-square class="size-4" aria-hidden="true" /> Edit
                        </a>
                        <form method="POST" action="{{ route('admin.tasks.destroy', $task) }}"
                              onsubmit="return confirm('Hapus tugas {{ $task->title }}?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-rose-50 px-3 py-1.5 text-xs font-bold text-rose-700 hover:bg-rose-100">
                                <x-heroicon-o-trash class="size-4" aria-hidden="true" /> Hapus
                            </button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-4">{{ $tasks->links() }}</div>
    @endif
@endsection
