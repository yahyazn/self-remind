@extends('layouts.app')

@section('title', $activity ? 'Edit Kegiatan' : 'Tambah Kegiatan')

@section('content')
    <x-page-header :title="$activity ? 'Edit Kegiatan' : 'Tambah Kegiatan'"
                   :description="$activity?->user_id ? 'Kegiatan pribadi klien. Pemilik kegiatan tidak dapat diubah.' : 'Kegiatan dapat ditujukan untuk semua kelas atau kelas tertentu.'" />

    @php
        $isPersonal = $activity?->user_id !== null;
        $classOptions = $classes->mapWithKeys(fn ($class) => [$class->id => $class->label])->all()
    @endphp

    <form method="POST"
          action="{{ $activity ? route('admin.activities.update', $activity) : route('admin.activities.store') }}"
          class="max-w-3xl space-y-5">
        @csrf
        @if ($activity)
            @method('PATCH')
        @endif

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="grid gap-4 sm:grid-cols-2">
                @if ($isPersonal)
                    <div class="rounded-xl border border-violet-200 bg-violet-50 p-3 text-sm font-semibold text-violet-800 sm:col-span-2">
                        Kegiatan pribadi milik <strong>{{ $activity->user?->name ?? 'Klien terhapus' }}</strong>.
                    </div>
                @endif
                <x-form.input name="title" label="Judul kegiatan" :value="$activity?->title" required
                              placeholder="Contoh: Peringatan Hari Pahlawan" class="sm:col-span-2" />
                <x-form.select name="category" label="Kategori" :options="\App\Models\Activity::CATEGORIES"
                               :value="$activity?->category ?? 'akademik'" required />
                @unless ($isPersonal)
                    <x-form.select name="school_class_id" label="Kelas" :options="$classOptions"
                                   :value="$activity?->school_class_id" placeholder="Semua kelas" />
                @endunless
                <x-form.input name="location" label="Lokasi" :value="$activity?->location"
                              placeholder="Contoh: Lapangan sekolah" class="sm:col-span-2" />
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
                                     rows="4" placeholder="Tuliskan detail kegiatan yang perlu diketahui klien." />
                </div>
            </div>
        </section>

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <a href="{{ route('admin.activities.index') }}"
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
