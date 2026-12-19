@extends('layouts.app')

@section('title', 'Kegiatan Sekolah')

@section('content')
    <x-page-header title="Kegiatan" description="Kelola kegiatan sekolah dan kegiatan pribadi klien.">
        <x-slot:actions>
            <a href="{{ route('admin.activities.create') }}"
               class="inline-flex items-center gap-2 rounded-xl bg-sky-600 px-4 py-2.5 text-sm font-extrabold text-white shadow-sm transition hover:bg-sky-700">
                <x-heroicon-o-plus class="size-5" aria-hidden="true" />
                Tambah kegiatan
            </a>
        </x-slot:actions>
    </x-page-header>

    @php
        $classOptions = $classes->mapWithKeys(fn ($class) => [$class->id => $class->label])->all()
    @endphp

    <form method="GET" action="{{ route('admin.activities.index') }}"
          class="mb-4 grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-[14rem_14rem_auto]">
        <x-form.select name="class" :options="$classOptions" :value="$classId" placeholder="Semua kelas" aria-label="Filter kelas" />
        <x-form.select name="category" :options="\App\Models\Activity::CATEGORIES" :value="$category" placeholder="Semua kategori" aria-label="Filter kategori" />
        <div class="flex items-center gap-2">
            <button type="submit"
                    class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-slate-800 px-4 py-2.5 text-sm font-extrabold text-white transition hover:bg-slate-900">
                <x-heroicon-o-funnel class="size-5" aria-hidden="true" />
                Filter
            </button>
            @if ($classId || $category !== '')
                <a href="{{ route('admin.activities.index') }}"
                   class="rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm font-bold text-slate-600 hover:bg-slate-50">Reset</a>
            @endif
        </div>
    </form>

    @if ($activities->isEmpty())
        <x-empty-state icon="sparkles" title="Belum ada kegiatan"
                       message="Tambahkan kegiatan agar klien tahu acara sekolah yang akan datang.">
            <a href="{{ route('admin.activities.create') }}"
               class="inline-flex items-center gap-2 rounded-xl bg-sky-600 px-4 py-2.5 text-sm font-extrabold text-white hover:bg-sky-700">
                <x-heroicon-o-plus class="size-5" aria-hidden="true" />
                Tambah kegiatan
            </a>
        </x-empty-state>
    @else
        <div class="grid gap-3 lg:grid-cols-2">
            @foreach ($activities as $activity)
                <article class="flex gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                    <div class="flex w-14 shrink-0 flex-col items-center rounded-xl bg-emerald-50 py-2 text-emerald-700">
                        <span class="text-[11px] font-extrabold uppercase">{{ $activity->starts_at->translatedFormat('M') }}</span>
                        <span class="text-xl font-extrabold leading-tight">{{ $activity->starts_at->format('d') }}</span>
                        <span class="text-[11px] font-bold">{{ $activity->starts_at->format('Y') }}</span>
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-badge tone="emerald">{{ $activity->category_label }}</x-badge>
                            @if ($activity->user_id)
                                <x-badge tone="violet">Pribadi</x-badge>
                                <span class="text-xs font-bold text-slate-500">{{ $activity->user?->name ?? 'Klien terhapus' }}</span>
                            @else
                                <span class="text-xs font-bold text-slate-500">{{ $activity->schoolClass?->label ?? 'Semua kelas' }}</span>
                            @endif
                        </div>
                        <h3 class="mt-1.5 font-extrabold text-slate-900">{{ $activity->title }}</h3>
                        <p class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
                            <span class="inline-flex items-center gap-1">
                                <x-heroicon-o-clock class="size-4" aria-hidden="true" />
                                @if ($activity->is_all_day)
                                    Sepanjang hari
                                @else
                                    {{ $activity->starts_at->format('H:i') }}{{ $activity->ends_at ? ' - '.$activity->ends_at->format('H:i') : '' }}
                                @endif
                            </span>
                            @if ($activity->location)
                                <span class="inline-flex items-center gap-1">
                                    <x-heroicon-o-map-pin class="size-4" aria-hidden="true" />
                                    {{ $activity->location }}
                                </span>
                            @endif
                        </p>
                        @if ($activity->description)
                            <p class="mt-1.5 line-clamp-2 text-sm text-slate-500">{{ $activity->description }}</p>
                        @endif

                        <div class="mt-3 flex items-center gap-2">
                            <a href="{{ route('admin.activities.edit', $activity) }}"
                               class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-200">
                                <x-heroicon-o-pencil-square class="size-4" aria-hidden="true" /> Edit
                            </a>
                            <form method="POST" action="{{ route('admin.activities.destroy', $activity) }}"
                                  onsubmit="return confirm('Hapus kegiatan {{ $activity->title }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-rose-50 px-3 py-1.5 text-xs font-bold text-rose-700 hover:bg-rose-100">
                                    <x-heroicon-o-trash class="size-4" aria-hidden="true" /> Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-4">{{ $activities->links() }}</div>
    @endif
@endsection
