@extends('layouts.app')

@section('title', $task ? 'Edit Tugas' : 'Tambah Tugas')

@section('content')
    <x-page-header :title="$task ? 'Edit Tugas' : 'Tambah Tugas'"
                   :description="$task?->user_id ? 'Tugas pribadi klien. Pemilik tugas tidak dapat diubah.' : 'Tugas akan muncul di beranda klien sesuai kelasnya.'" />

    @php
        $isPersonal = $task?->user_id !== null;
        $classOptions = $classes->mapWithKeys(fn ($class) => [$class->id => $class->label])->all();
        $subjectOptions = $subjects->mapWithKeys(fn ($subject) => [$subject->id => $subject->name.' ('.$subject->code.')'])->all();
    @endphp

    <form method="POST"
          action="{{ $task ? route('admin.tasks.update', $task) : route('admin.tasks.store') }}"
          class="max-w-3xl space-y-5">
        @csrf
        @if ($task)
            @method('PATCH')
        @endif

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="grid gap-4 sm:grid-cols-2">
                @if ($isPersonal)
                    <div class="rounded-xl border border-violet-200 bg-violet-50 p-3 text-sm font-semibold text-violet-800 sm:col-span-2">
                        Tugas pribadi milik <strong>{{ $task->user?->name ?? 'Klien terhapus' }}</strong>.
                    </div>
                @endif
                <x-form.input name="title" label="Judul tugas" :value="$task?->title" required
                              placeholder="Contoh: Latihan soal pecahan" class="sm:col-span-2" />
                @unless ($isPersonal)
                    <x-form.select name="school_class_id" label="Kelas" :options="$classOptions"
                                   :value="$task?->school_class_id" placeholder="Pilih kelas" required />
                @endunless
                <x-form.select name="subject_id" label="Mata pelajaran (opsional)" :options="$subjectOptions"
                               :value="$task?->subject_id" placeholder="Tanpa mapel"
                               class="{{ $isPersonal ? 'sm:col-span-2' : '' }}" />
                <x-form.input name="due_at" type="datetime-local" label="Tenggat waktu" required
                              :value="$task?->due_at?->format('Y-m-d\TH:i')" class="sm:col-span-2" />
                <div class="sm:col-span-2">
                    <x-form.textarea name="description" label="Deskripsi (opsional)" :value="$task?->description"
                                     rows="4" placeholder="Tuliskan instruksi tugas dengan jelas." />
                </div>
            </div>
        </section>

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <a href="{{ route('admin.tasks.index') }}"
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
