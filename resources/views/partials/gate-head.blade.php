{{-- <head> bersama halaman depan dan halaman auth. Butuh $title, $description, $branding. --}}
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="color-scheme" content="light dark">
<meta name="theme-color" content="#F4F1EA">
<meta name="description" content="{{ $description }}">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="AbsenKu">
<link rel="manifest" href="{{ route('manifest') }}">
<link rel="icon" href="{{ $branding->iconUrl() }}">
<link rel="apple-touch-icon" href="{{ $branding->iconUrl() }}">
<title>{{ $title }}</title>

{{-- Kontrak tema: localStorage 'appearance' = 'light' | 'dark'; kosong = ikut OS.
     'welcome-theme' dibaca demi instalasi lama. data-theme dipakai skrip, class
     .dark dipakai token .guru. Dijalankan sebelum render agar tidak berkedip. --}}
<script>
    (() => {
        let theme = null;
        try {
            theme = localStorage.getItem('appearance') ?? localStorage.getItem('welcome-theme');
        } catch (error) {}
        if (theme !== 'light' && theme !== 'dark') {
            theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        }
        document.documentElement.dataset.theme = theme;
        document.documentElement.classList.toggle('dark', theme === 'dark');
    })();
</script>

@vite(['resources/css/app.css', 'resources/js/app.js'])
