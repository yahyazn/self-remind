@extends('layouts.app')

@section('title', $routine ? 'Edit Jadwal Harian' : 'Tambah Jadwal Harian')

@section('content')
    <x-page-header :title="$routine ? 'Edit Jadwal Harian' : 'Tambah Jadwal Harian'"
                   description="Jadwal ini hanya untukmu dan pengingatnya dikirim sebelum kegiatan dimulai." />

    <form method="POST"
          action="{{ $routine ? route('student.routines.update', $routine) : route('student.routines.store') }}"
          class="max-w-3xl space-y-5">
        @csrf
        @if ($routine)
            @method('PATCH')
        @endif

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-form.input name="title" label="Nama kegiatan" :value="$routine?->title" required
                              placeholder="Contoh: Bangun tidur, merapikan tempat tidur" class="sm:col-span-2" />
                <x-form.select name="category" label="Kategori"
                               :options="\App\Models\DailyRoutine::CATEGORIES"
                               :value="$routine?->category ?? 'lainnya'" required />
                <x-form.input name="reminder_minutes_before" type="number" min="0" max="120"
                              label="Pengingat (menit sebelum)" required
                              :value="$routine?->reminder_minutes_before ?? 10" />
                <x-form.input name="start_time" type="time" label="Jam mulai" required
                              :value="$routine?->start_time ? substr($routine->start_time, 0, 5) : ''" />
                <x-form.input name="end_time" type="time" label="Jam selesai (opsional)"
                              :value="$routine?->end_time ? substr($routine->end_time, 0, 5) : ''" />
                <div class="flex items-end sm:col-span-2">
                    <x-form.checkbox name="is_active" label="Jadwal aktif"
                                     hint="Jadwal nonaktif tidak akan mengirim pengingat."
                                     :checked="$routine?->is_active ?? true" />
                </div>
            </div>
        </section>

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <a href="{{ route('student.routines.index') }}"
               class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-extrabold text-slate-700 hover:bg-slate-50">
                Batal
            </a>
            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-sky-600 px-5 py-2.5 text-sm font-extrabold text-white shadow-sm hover:bg-sky-700">
                <x-heroicon-o-check class="size-5" aria-hidden="true" />
                {{ $routine ? 'Simpan perubahan' : 'Simpan jadwal' }}
            </button>
        </div>
    </form>
@endsection
