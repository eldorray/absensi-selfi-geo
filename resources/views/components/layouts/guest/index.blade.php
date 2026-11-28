@props([
    'title',
    'description' => 'Aplikasi presensi MI Daarul Hikmah.',
    'heading',
    'headingId' => 'auth-heading',
    'lead' => null,
    'backHref' => null,
    'backLabel' => 'Kembali ke beranda',
])
@php
    $branding = \App\Models\ApplicationSetting::current();
    $now = now()->locale('id');
@endphp
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    @include('partials.gate-head', ['title' => $title.' | AbsenKu', 'description' => $description])
</head>
<body class="guru gate" data-auth-layout="guest">
    <div class="gate-page gate-page--auth">
        <header class="gate-bar gate-bar--auth">
            <a class="g-iconbtn" href="{{ $backHref ?? route('home') }}" aria-label="{{ $backLabel }}">
                <svg aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m15 18-6-6 6-6"></path>
                </svg>
            </a>

            <div class="brand-lockup">
                @if ($branding->logoUrl())
                    <img src="{{ $branding->logoUrl() }}" alt="" class="brand-logo">
                @endif
                <div class="app-title">
                    <strong>AbsenKu</strong>
                    <span>MI Daarul Hikmah</span>
                </div>
            </div>

            @include('partials.gate-theme-toggle')
        </header>

        <main class="gate-auth">
            {{-- Gema dari lembar jam datang di halaman depan. Hiasan: tidak dibacakan. --}}
            <p class="gate-strip" aria-hidden="true">
                <span>{{ $now->isoFormat('dddd, D MMMM') }}</span>
                <time data-clock>{{ $now->format('H.i') }}</time>
            </p>

            {{-- Slot $icon dari halaman auth lama sengaja tidak dirender lagi. --}}
            <section class="gate-intro" aria-labelledby="{{ $headingId }}">
                <h1 id="{{ $headingId }}">{{ $heading }}</h1>
                @if ($lead)
                    <p>{{ $lead }}</p>
                @endif
            </section>

            {{ $slot }}
        </main>

        <footer class="gate-foot">&copy; {{ date('Y') }} YPDH Al Madani</footer>
    </div>

    @include('partials.gate-scripts')
</body>
</html>
