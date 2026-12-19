<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0ea5e9">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="{{ config('app.name') }}">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" type="image/png" href="/icons/icon-192.png">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
    <title>@yield('title', 'Masuk') | {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-gradient-to-br from-sky-50 via-white to-amber-50 text-slate-800 antialiased">
    <div class="flex min-h-dvh items-center justify-center px-4 py-10 sm:px-6">
        <div class="w-full max-w-md">
            <div class="mb-8 flex flex-col items-center text-center">
                <x-application-logo class="justify-center" />
                <p class="mt-4 text-sm text-slate-500">Pengingat jadwal, kegiatan, dan tugas sekolah.</p>
            </div>

            <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-xl shadow-sky-100/60 sm:p-8">
                @if (session('status'))
                    <div class="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                        {{ session('status') }}
                    </div>
                @endif

                @yield('content')
            </div>

            <div class="mt-6 flex flex-col items-center gap-1 text-center text-xs text-slate-400">
                <p>&copy; {{ date('Y') }} {{ config('app.name') }}</p>
                <a href="{{ route('privacy') }}" class="font-semibold text-slate-500 transition hover:text-sky-600">Kebijakan privasi</a>
            </div>
        </div>
    </div>
</body>
</html>
