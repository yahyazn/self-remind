<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0ea5e9">
    <meta name="vapid-public-key" content="{{ trim((string) config('webpush.vapid.public_key')) }}">
    <meta name="unread-count-url" content="{{ route('notifications.unread-count') }}">
    <meta name="push-subscribe-url" content="{{ route('push.subscribe') }}">
    <meta name="push-unsubscribe-url" content="{{ route('push.unsubscribe') }}">
    <meta name="push-test-url" content="{{ route('push.test') }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="{{ config('app.name') }}">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" type="image/png" href="/icons/icon-192.png">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
    <title>@yield('title', 'Dasbor') | {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-slate-50 text-slate-800 antialiased"
      x-data="{ sidebarOpen: false }">
    @include('layouts.partials.sidebar')

    <div class="md:pl-20 lg:pl-64">
        @include('layouts.partials.topbar')

        <main class="mx-auto w-full max-w-7xl px-4 pb-24 pt-5 sm:px-6 sm:pt-6 md:pb-10 lg:px-8 lg:pt-8">
            @include('layouts.partials.flash')
            @yield('content')
        </main>
    </div>

    @if (auth()->user()->isStudent())
        @include('layouts.partials.bottom-nav')
    @endif
</body>
</html>
