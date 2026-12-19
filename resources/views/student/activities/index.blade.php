@extends('layouts.app')

@section('title', 'Kegiatan')

@section('content')
    <x-page-header title="Kegiatan" description="Ikuti kegiatan sekolah dan kegiatan pribadimu.">
        <x-slot:actions>
            <a href="{{ route('student.activities.create') }}"
               class="inline-flex items-center gap-2 rounded-xl bg-sky-600 px-4 py-2.5 text-sm font-extrabold text-white hover:bg-sky-700">
                <x-heroicon-o-plus class="size-5" aria-hidden="true" />
                Tambah kegiatan
            </a>
        </x-slot:actions>
    </x-page-header>

    @php
        $statusOptions = [
            ['label' => 'Akan datang', 'value' => 'upcoming'],
            ['label' => 'Sudah lewat', 'value' => 'past'],
        ];
    @endphp

    <div class="mb-4 space-y-3">
        <div class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1">
            @foreach ($statusOptions as $option)
                @php
                    $active = $status === $option['value']
                @endphp
                <a href="{{ route('student.activities.index', array_filter(['status' => $option['value'], 'category' => $category])) }}"
                   @class([
                       'inline-flex shrink-0 items-center rounded-xl px-3.5 py-2 text-sm font-extrabold transition',
                       'bg-slate-800 text-white shadow-sm' => $active,
                       'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50' => ! $active,
                   ])>
                    {{ $option['label'] }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('student.activities.index') }}"
              class="flex gap-2 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm">
            <input type="hidden" name="status" value="{{ $status }}">
            <select name="category" aria-label="Filter kategori"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm font-semibold text-slate-700 outline-none focus:border-sky-500 focus:ring-4 focus:ring-sky-100">
                <option value="">Semua kategori</option>
                @foreach (\App\Models\Activity::CATEGORIES as $value => $label)
                    <option value="{{ $value }}" @selected($category === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-sky-600 px-4 py-2.5 text-sm font-extrabold text-white hover:bg-sky-700">
                <x-heroicon-o-funnel class="size-5" aria-hidden="true" />
                <span class="hidden sm:inline">Filter</span>
            </button>
        </form>
    </div>

    @if ($activities->isEmpty())
        <x-empty-state icon="sparkles"
                       :title="$status === 'past' ? 'Belum ada kegiatan yang lewat' : 'Belum ada kegiatan'"
                       message="Kegiatan sekolah atau kegiatan pribadimu akan muncul di sini." />
    @else
        <div class="space-y-3">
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
                            @elseif (! $activity->school_class_id)
                                <x-badge tone="sky">Semua kelas</x-badge>
                            @else
                                <x-badge tone="sky">{{ $activity->schoolClass?->label }}</x-badge>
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
                            <p class="mt-1.5 text-sm text-slate-600">{{ $activity->description }}</p>
                        @endif
                        @if ($activity->user_id)
                            <div class="mt-3 flex flex-wrap gap-2">
                                <a href="{{ route('student.activities.edit', $activity) }}"
                                   class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-extrabold text-slate-700 hover:bg-slate-50">
                                    <x-heroicon-o-pencil-square class="size-4" aria-hidden="true" />
                                    Edit
                                </a>
                                <form method="POST" action="{{ route('student.activities.destroy', $activity) }}"
                                      onsubmit="return confirm('Hapus kegiatan pribadi ini?')">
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
                </article>
            @endforeach
        </div>

        <div class="mt-4">{{ $activities->links() }}</div>
    @endif
@endsection
