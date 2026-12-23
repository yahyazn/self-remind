@extends('layouts.app')

@section('title', $checklist ? 'Edit Checklist Gaya Hidup' : 'Tambah Checklist Gaya Hidup')

@section('content')
    <x-page-header :title="$checklist ? 'Edit Checklist Gaya Hidup' : 'Tambah Checklist Gaya Hidup'"
                   description="Catat target harian dan kegiatan klien untuk memantau perkembangannya." />

    @php
        $clientOptions = $clients->all();
    @endphp

    <form method="POST"
          action="{{ $checklist ? route('admin.lifestyle.update', $checklist) : route('admin.lifestyle.store') }}"
          class="max-w-3xl space-y-5">
        @csrf
        @if ($checklist)
            @method('PATCH')
        @endif

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-form.select name="user_id" label="Klien" :options="$clientOptions"
                               :value="$checklist?->user_id ?? $selectedUserId" placeholder="Pilih klien" required
                               class="sm:col-span-2" />
                <x-form.input name="date" type="date" label="Tanggal" required
                              :value="$checklist?->date?->format('Y-m-d') ?? now()->toDateString()" />
                <x-form.input name="daily_target" label="Target harian" required
                              :value="$checklist?->daily_target" placeholder="Contoh: Minum 8 gelas air"
                              hint="Target yang ingin dicapai klien." />
                <x-form.input name="activity" label="Kegiatan" required
                              :value="$checklist?->activity" placeholder="Contoh: Minum air putih setelah bangun tidur"
                              class="sm:col-span-2" />
                <div class="sm:col-span-2">
                    <x-form.checkbox name="is_done" label="Sudah dilakukan"
                                     hint="Centang jika kegiatan ini sudah dilakukan klien."
                                     :checked="$checklist?->is_done ?? false" />
                </div>
                <div class="sm:col-span-2">
                    <x-form.textarea name="notes" label="Catatan (opsional)" :value="$checklist?->notes"
                                     rows="3" placeholder="Tambahkan catatan perkembangan bila perlu." />
                </div>
            </div>
        </section>

        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <a href="{{ route('admin.lifestyle.index', $checklist ? ['user' => $checklist->user_id] : []) }}"
               class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-extrabold text-slate-700 hover:bg-slate-50">
                Batal
            </a>
            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-sky-600 px-5 py-2.5 text-sm font-extrabold text-white shadow-sm hover:bg-sky-700">
                <x-heroicon-o-check class="size-5" aria-hidden="true" />
                {{ $checklist ? 'Simpan perubahan' : 'Simpan checklist' }}
            </button>
        </div>
    </form>
@endsection
