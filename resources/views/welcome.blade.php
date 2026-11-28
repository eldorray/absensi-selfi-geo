@php
    $branding = \App\Models\ApplicationSetting::current();
    $now = now()->locale('id');
@endphp
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    @include('partials.gate-head', [
        'title' => 'AbsenKu | MI Daarul Hikmah',
        'description' => 'Aplikasi presensi MI Daarul Hikmah dengan verifikasi swafoto dan lokasi.',
    ])
</head>
<body class="guru gate">
    <div class="gate-page">
        <header class="gate-bar">
            <div class="gate-brand">
                <img src="{{ $branding->logoUrl() ?? $branding->iconUrl() }}" alt="">
                <div>
                    <strong>AbsenKu</strong>
                    <span>MI Daarul Hikmah</span>
                </div>
            </div>

            @include('partials.gate-theme-toggle')
        </header>

        <main class="gate-home">
            <section class="gate-pitch" aria-labelledby="welcome-heading">
                <h1 id="welcome-heading">Presensi yang siap saat Anda tiba.</h1>
                <p>AbsenKu memeriksa swafoto dan lokasi ketika Anda memulai presensi.</p>
            </section>

            {{-- Lembar jam datang: jam berjalan, lalu apa saja yang dicatat saat absen. --}}
            <section class="g-card g-card--hero gate-sheet" aria-label="Yang dicatat saat Anda absen">
                <div class="gate-sheet__head">
                    <span>{{ $now->isoFormat('dddd, D MMMM') }}</span>
                    <span>WIB</span>
                </div>

                <p class="gate-clock">
                    <time data-clock>{{ $now->format('H.i') }}</time>
                    <span class="gate-clock__sec" data-clock-seconds aria-hidden="true">{{ $now->format('s') }}</span>
                </p>

                <dl class="gate-rows">
                    <div>
                        <svg aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="8.5"></circle>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 7.5V12l3 2"></path>
                        </svg>
                        <dt>Jam datang</dt>
                        <dd>Tercatat otomatis saat Anda absen</dd>
                    </div>
                    <div>
                        <svg aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <circle cx="12" cy="8" r="3.2"></circle>
                            <path stroke-linecap="round" d="M5.5 19c.8-3.2 3-5 6.5-5s5.7 1.8 6.5 5"></path>
                        </svg>
                        <dt>Verifikasi swafoto</dt>
                        <dd>Foto wajah diambil langsung dari kamera</dd>
                    </div>
                    <div>
                        <svg aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 10c0 5-7 10-7 10S5 15 5 10a7 7 0 1 1 14 0Z"></path>
                            <circle cx="12" cy="10" r="2.2"></circle>
                        </svg>
                        <dt>Verifikasi lokasi</dt>
                        <dd>Absen hanya dari area sekolah</dd>
                    </div>
                </dl>
            </section>

            <div class="gate-cta">
                @auth
                    <p>Selamat datang kembali, <strong>{{ auth()->user()->name }}</strong></p>
                    <a class="g-btn g-btn--primary" href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('attendance.dashboard') }}">Buka Dashboard</a>
                @else
                    <a class="g-btn g-btn--primary" href="{{ route('login') }}">Masuk ke AbsenKu</a>
                @endauth
            </div>
        </main>

        <footer class="gate-foot">&copy; {{ date('Y') }} YPDH Al Madani</footer>
    </div>

    @include('partials.gate-scripts')
</body>
</html>
