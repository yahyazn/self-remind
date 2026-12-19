@extends('layouts.app')

@section('title', $schedule ? 'Edit Jadwal Pelajaran' : 'Tambah Jadwal Pelajaran')

@section('content')
    <x-page-header :title="$schedule ? 'Edit Jadwal Pelajaran' : 'Tambah Jadwal Pelajaran'"
                   description="Jadwal pelajaran pribadi hanya terlihat olehmu dan admin." />

    @php
        $dayOptions = collect(\App\Models\Schedule::DAYS)->mapWithKeys(fn ($label, $day) => [$day => $label])->all();
    @endphp

    <form method="POST"
          action="{{ $schedule ? route('student.schedules.update', $schedule) : route('student.schedules.store') }}"
          class="max-w-3xl space-y-5">
        @csrf
        @if ($schedule)
            @method('PATCH')
        @endif

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-form.input name="subject_name" label="Nama mata pelajaran" :value="$schedule?->subject_name" required
                              placeholder="Contoh: Matematika" class="sm:col-span-2" />
                <x-form.select name="day_of_week" label="Hari" :options="$dayOptions"
                               :value="$schedule?->day_of_week ?? 1" required />
                <div class="grid grid-cols-2 gap-4">
                    <x-form.input name="start_time" type="time" label="Jam mulai"
                                  :value="$schedule?->start_time ? substr($schedule->start_time, 0, 5) : ''" required />
                    <x-form.input name="end_time" type="time" label="Jam selesai"
                                  :value="$schedule?->end_time ? substr($schedule->end_time, 0, 5) : ''" required />
                </div>
                <x-form.input name="room" label="Ruang (opsional)" :value="$schedule?->room" placeholder="Contoh: Ruang 7A" />
                <x-form.input name="teacher" label="Guru (opsional)" :value="$schedule?->teacher" placeholder="Contoh: Bu Rina" />
                <x-form.input name="note" label="Catatan (opsional)" :value="$schedule?->note"
                              placeholder="Contoh: bawa buku paket" class="sm:col-span-2" />
            </div>
        </section>

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <a href="{{ route('student.schedule') }}"
               class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-extrabold text-slate-700 hover:bg-slate-50">
                Batal
            </a>
            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-sky-600 px-5 py-2.5 text-sm font-extrabold text-white shadow-sm hover:bg-sky-700">
                <x-heroicon-o-check class="size-5" aria-hidden="true" />
                {{ $schedule ? 'Simpan perubahan' : 'Simpan jadwal' }}
            </button>
        </div>
    </form>
@endsection
