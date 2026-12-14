@props(['title' => null, 'heading' => null, 'meta' => null])
@php
    $user = auth()->user();
    $links = match (true) {
        $user?->isAdmin() => [
            ['admin.dashboard', 'Ringkasan', 'admin.dashboard'],
            ['admin.technicians.index', 'Teknisi', 'admin.technicians.*'],
            ['admin.orders.index', 'Pesanan', 'admin.orders.*'],
            ['admin.finance.index', 'Keuangan', 'admin.finance.*'],
            ['admin.complaints.index', 'Komplain', 'admin.complaints.*'],
            ['admin.master.index', 'Master', 'admin.master.*'],
            ['admin.users.index', 'Pengguna', 'admin.users.*'],
        ],
        $user?->isTeknisi() => [
            ['teknisi.dashboard', 'Dashboard', 'teknisi.dashboard'],
            ['teknisi.earnings', 'Pendapatan', 'teknisi.earnings'],
            ['teknisi.profile.edit', 'Profil Workshop', 'teknisi.profile.*'],
        ],
        $user !== null => [
            ['customer.dashboard', 'Pesanan Saya', 'customer.dashboard'],
            ['customer.orders.create', 'Pesan Servis', 'customer.orders.create'],
            ['customer.profile.edit', 'Profil', 'customer.profile.*'],
        ],
        default => [
            ['landing', 'Beranda', 'landing'],
            ['login', 'Masuk', 'login'],
            ['register', 'Daftar', 'register'],
            ['register.technician', 'Daftar Mitra', 'register.technician'],
        ],
    };
@endphp
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <meta name="description" content="EzCell: marketplace jasa perbaikan HP dan laptop on-demand dengan Approval Gate transparan dan garansi digital." />
    <title>{{ $title ? $title.' | EzCell' : 'EzCell: Marketplace Servis HP dan Laptop On-Demand' }}</title>
    <script>
        try { var t = localStorage.getItem('ezcell-theme'); if (t) document.documentElement.setAttribute('data-theme', t); } catch (e) {}
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700&family=IBM+Plex+Mono:wght@600&family=Instrument+Sans:wght@400;600;700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{ $head ?? '' }}
</head>
<body x-data="shell" @toast.window="pushToast($event.detail)">
    <div class="liquid-canvas" aria-hidden="true"></div>

    <header class="studio-bar" aria-label="Navigasi utama EzCell">
        <div class="studio-bar__inner">
            <a class="studio-brand" href="{{ auth()->check() ? route('dashboard') : route('landing') }}" aria-label="Beranda EzCell">
                <span class="brand-mark" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="6" y="2" width="12" height="20" rx="3" /><path d="M10 18h4" /><path d="M9.5 9.5 11.5 11.5 14.5 8" />
                    </svg>
                </span>
                <span class="studio-brand__name">EzCell</span>
            </a>

            <nav class="site-nav" aria-label="Menu">
                @foreach ($links as [$route, $label, $pattern])
                    <a href="{{ route($route) }}" class="screen-pill {{ request()->routeIs($pattern) ? 'is-active' : '' }}" @if(request()->routeIs($pattern)) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>

            <div class="studio-controls nav-user">
                <button type="button" class="chrome-btn" @click="toggleTheme()" aria-label="Ganti tema terang dan gelap">
                    <span x-text="dark ? 'Terang' : 'Gelap'">Gelap</span>
                </button>
                @auth
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="chrome-btn">Keluar</button>
                    </form>
                @endauth
            </div>
        </div>
    </header>

    <main class="app-stage">
        @if ($heading)
            <div class="folio-bar">
                <div>
                    <h1 class="folio-bar__title">{{ $heading }}</h1>
                    @if ($meta)<span class="folio-bar__meta">{{ $meta }}</span>@endif
                </div>
                @isset($actions)<div class="folio-bar__actions">{{ $actions }}</div>@endisset
            </div>
        @endif

        @include('partials.flash')

        {{ $slot }}
    </main>

    <x-toast />
</body>
</html>
