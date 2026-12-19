@extends('layouts.app')

@section('title', $task ? 'Edit Tugas' : 'Tambah Tugas')

@section('content')
    <x-page-header :title="$task ? 'Edit Tugas' : 'Tambah Tugas'"
                   description="Tugas pribadi hanya terlihat olehmu dan admin." />

    @php
        $subjectOptions = $subjects->mapWithKeys(fn ($subject) => [$subject->id => $subject->name.' ('.$subject->code.')'])->all();
    @endphp

    <form method="POST"
          action="{{ $task ? route('student.tasks.update', $task) : route('student.tasks.store') }}"
          class="max-w-3xl space-y-5">
        @csrf
        @if ($task)
            @method('PATCH')
        @endif

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-form.input name="title" label="Judul tugas" :value="$task?->title" required
                              placeholder="Contoh: Latihan soal pecahan" class="sm:col-span-2" />
                <x-form.select name="subject_id" label="Mata pelajaran (opsional)" :options="$subjectOptions"
                               :value="$task?->subject_id" placeholder="Tanpa mapel" />
                <x-form.input name="due_at" type="datetime-local" label="Tenggat waktu" required
                              :value="$task?->due_at?->format('Y-m-d\TH:i')" />
                <div class="sm:col-span-2">
                    <x-form.textarea name="description" label="Deskripsi (opsional)" :value="$task?->description"
                                     rows="4" placeholder="Tuliskan detail tugasmu." />
                </div>
            </div>
        </section>

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <a href="{{ route('student.tasks.index') }}"
               class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-extrabold text-slate-700 hover:bg-slate-50">
                Batal
            </a>
            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-sky-600 px-5 py-2.5 text-sm font-extrabold text-white shadow-sm hover:bg-sky-700">
                <x-heroicon-o-check class="size-5" aria-hidden="true" />
                {{ $task ? 'Simpan perubahan' : 'Simpan tugas' }}
            </button>
        </div>
    </form>
@endsection
