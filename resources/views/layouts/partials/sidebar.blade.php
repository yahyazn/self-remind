@php
    $isAdmin = auth()->user()->isAdmin();

    $items = $isAdmin
        ? [
            ['label' => 'Dasbor', 'icon' => 'home', 'pattern' => 'admin.dashboard', 'route' => 'admin.dashboard'],
            ['label' => 'Klien', 'icon' => 'users', 'pattern' => 'admin.students.*', 'route' => 'admin.students.index'],
            ['label' => 'Kelas', 'icon' => 'academic-cap', 'pattern' => 'admin.classes.*', 'route' => 'admin.classes.index'],
            ['label' => 'Mata Pelajaran', 'icon' => 'book-open', 'pattern' => 'admin.subjects.*', 'route' => 'admin.subjects.index'],
            ['label' => 'Jadwal', 'icon' => 'calendar-days', 'pattern' => 'admin.schedules.*', 'route' => 'admin.schedules.index'],
            ['label' => 'Jadwal Harian', 'icon' => 'clock', 'pattern' => 'admin.routines.*', 'route' => 'admin.routines.index'],
            ['label' => 'Gaya Hidup', 'icon' => 'heart', 'pattern' => 'admin.lifestyle.*', 'route' => 'admin.lifestyle.index'],
            ['label' => 'Kegiatan', 'icon' => 'sparkles', 'pattern' => 'admin.activities.*', 'route' => 'admin.activities.index'],
            ['label' => 'Tugas', 'icon' => 'clipboard-document-check', 'pattern' => 'admin.tasks.*', 'route' => 'admin.tasks.index'],
            ['label' => 'Pengumuman', 'icon' => 'megaphone', 'pattern' => 'admin.announcements.*', 'route' => 'admin.announcements.index'],
        ]
        : [
            ['label' => 'Beranda', 'icon' => 'home', 'pattern' => 'student.dashboard', 'route' => 'student.dashboard'],
            ['label' => 'Jadwal', 'icon' => 'calendar-days', 'pattern' => 'student.schedule*', 'route' => 'student.schedule'],
            ['label' => 'Jadwal Harian', 'icon' => 'clock', 'pattern' => 'student.routines.*', 'route' => 'student.routines.index'],
            ['label' => 'Tugas', 'icon' => 'clipboard-document-check', 'pattern' => 'student.tasks.*', 'route' => 'student.tasks.index'],
            ['label' => 'Kegiatan', 'icon' => 'sparkles', 'pattern' => 'student.activities.*', 'route' => 'student.activities.index'],
            ['label' => 'Kalender', 'icon' => 'calendar', 'pattern' => 'student.calendar', 'route' => 'student.calendar'],
            ['label' => 'Gaya Hidup', 'icon' => 'heart', 'pattern' => 'student.lifestyle.*', 'route' => 'student.lifestyle.index'],
            ['label' => 'Notifikasi', 'icon' => 'bell', 'pattern' => 'student.notifications.*', 'route' => 'student.notifications.index'],
        ];
@endphp

<div x-cloak x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false"
     class="fixed inset-0 z-40 bg-slate-900/50 md:hidden" aria-hidden="true"></div>

<aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full md:translate-x-0'"
       class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col border-r border-slate-200 bg-white transition-transform duration-200 md:w-20 lg:w-64"
       aria-label="Navigasi utama">
    <div class="flex h-16 items-center justify-between border-b border-slate-100 px-4">
        <a href="{{ $isAdmin ? route('admin.dashboard') : route('student.dashboard') }}" class="flex items-center">
            <x-application-logo class="flex md:hidden lg:flex" />
            <x-application-logo compact class="hidden md:flex lg:hidden" />
        </a>
        <button type="button" @click="sidebarOpen = false"
                class="rounded-xl p-2 text-slate-500 hover:bg-slate-100 md:hidden" aria-label="Tutup menu">
            <x-heroicon-o-x-mark class="size-5" aria-hidden="true" />
        </button>
    </div>

    <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4" aria-label="Menu {{ $isAdmin ? 'admin' : 'klien' }}">
        @foreach ($items as $item)
            @php
                $active = request()->routeIs($item['pattern'])
            @endphp
            <a href="{{ route($item['route']) }}"
               title="{{ $item['label'] }}"
               aria-label="{{ $item['label'] }}"
               @class([
                   'flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition md:justify-center lg:justify-start',
                   'bg-sky-50 text-sky-700' => $active,
                   'text-slate-600 hover:bg-slate-50 hover:text-slate-900' => ! $active,
               ])>
                <x-dynamic-component :component="'heroicon-o-'.$item['icon']" class="size-5 shrink-0" aria-hidden="true" />
                <span class="inline md:hidden lg:inline">{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>

    <div class="space-y-1 border-t border-slate-100 px-3 py-4">
        @php
            $profileActive = request()->routeIs('profile.*')
        @endphp
        <a href="{{ route('profile.edit') }}" title="Profil" aria-label="Profil"
           @class([
               'flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition md:justify-center lg:justify-start',
               'bg-sky-50 text-sky-700' => $profileActive,
               'text-slate-600 hover:bg-slate-50 hover:text-slate-900' => ! $profileActive,
           ])>
            <x-heroicon-o-user-circle class="size-5 shrink-0" aria-hidden="true" />
            <span class="inline md:hidden lg:inline">Profil</span>
        </a>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" title="Keluar" aria-label="Keluar"
                    class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-rose-50 hover:text-rose-700 md:justify-center lg:justify-start">
                <x-heroicon-o-arrow-right-start-on-rectangle class="size-5 shrink-0" aria-hidden="true" />
                <span class="inline md:hidden lg:inline">Keluar</span>
            </button>
        </form>
    </div>
</aside>
