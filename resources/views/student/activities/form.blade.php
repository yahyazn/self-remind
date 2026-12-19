@extends('layouts.app')

@section('title', $activity ? 'Edit Kegiatan' : 'Tambah Kegiatan')

@section('content')
    <x-page-header :title="$activity ? 'Edit Kegiatan' : 'Tambah Kegiatan'"
                   description="Kegiatan pribadi hanya terlihat olehmu dan admin." />

    <form method="POST"
          action="{{ $activity ? route('student.activities.update', $activity) : route('student.activities.store') }}"
          class="max-w-3xl space-y-5">
        @csrf
        @if ($activity)
            @method('PATCH')
        @endif

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-form.input name="title" label="Judul kegiatan" :value="$activity?->title" required
                              placeholder="Contoh: Belajar kelompok" class="sm:col-span-2" />
                <x-form.select name="category" label="Kategori" :options="\App\Models\Activity::CATEGORIES"
                               :value="$activity?->category ?? 'lainnya'" required />
                <x-form.input name="location" label="Lokasi (opsional)" :value="$activity?->location"
                              placeholder="Contoh: Perpustakaan" />
                <x-form.input name="starts_at" type="datetime-local" label="Mulai" required
                              :value="$activity?->starts_at?->format('Y-m-d\TH:i')" />
                <x-form.input name="ends_at" type="datetime-local" label="Selesai (opsional)"
                              :value="$activity?->ends_at?->format('Y-m-d\TH:i')" />
                <div class="sm:col-span-2">
                    <x-form.checkbox name="is_all_day" label="Kegiatan sepanjang hari"
                                     :checked="$activity?->is_all_day ?? false" />
                </div>
                <div class="sm:col-span-2">
                    <x-form.textarea name="description" label="Deskripsi (opsional)" :value="$activity?->description"
                                     rows="4" placeholder="Tuliskan detail kegiatanmu." />
                </div>
            </div>
        </section>

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <a href="{{ route('student.activities.index') }}"
               class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-extrabold text-slate-700 hover:bg-slate-50">
                Batal
            </a>
            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-sky-600 px-5 py-2.5 text-sm font-extrabold text-white shadow-sm hover:bg-sky-700">
                <x-heroicon-o-check class="size-5" aria-hidden="true" />
                {{ $activity ? 'Simpan perubahan' : 'Simpan kegiatan' }}
            </button>
        </div>
    </form>
@endsection
