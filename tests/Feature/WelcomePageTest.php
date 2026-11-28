<?php

use App\Models\Role;
use App\Models\User;

// Halaman depan sekeluarga dengan PWA guru (token .guru) dan membuka dengan
// "lembar jam datang": jam berjalan + apa saja yang dicatat saat absen.
it('renders the welcome gateway in the teacher app visual family', function () {
    $response = $this->get(route('home'));

    $response->assertSuccessful()
        ->assertSee('Presensi yang siap saat Anda tiba.')
        ->assertSee('Jam datang')
        ->assertSee('Verifikasi swafoto')
        ->assertSee('Verifikasi lokasi')
        ->assertSee('Masuk ke AbsenKu')
        ->assertSee('href="'.route('login').'"', false)
        ->assertSee('aria-label="Aktifkan tema gelap"', false)
        ->assertSee('data-theme-toggle', false)
        ->assertSee('<body class="guru gate">', false)
        ->assertSee('data-clock', false)
        ->assertSee(now()->locale('id')->isoFormat('dddd, D MMMM'))
        ->assertDontSee('phone-shell', false)
        ->assertDontSee('dynamic-island', false)
        ->assertDontSee('--md-sys-color', false)
        ->assertDontSee('animate-blob');
});

it('keeps the gateway styles responsive, themed and calm for reduced motion', function () {
    $css = (string) file_get_contents(resource_path('css/gate.css'));

    expect($css)
        ->toContain('@media (min-width: 56rem)')
        ->toContain('prefers-reduced-motion: reduce')
        ->toContain('.dark .gate')
        ->toContain('var(--g-hero)')
        ->and((string) file_get_contents(resource_path('css/app.css')))->toContain('@import "./gate.css";');
});

it('stores the welcome theme under the shared appearance key', function () {
    $this->get(route('home'))
        ->assertSuccessful()
        ->assertSee("localStorage.getItem('appearance') ?? localStorage.getItem('welcome-theme')", false)
        ->assertSee("localStorage.setItem('appearance'", false)
        ->assertSee("matchMedia('(prefers-color-scheme: dark)')", false)
        ->assertDontSee("localStorage.setItem('welcome-theme'", false);
});

it('links authenticated employees to their dashboard', function () {
    $role = Role::firstOrCreate(
        ['slug' => 'guru'],
        ['name' => 'Guru', 'is_admin' => false],
    );
    $user = User::factory()->create(['role_id' => $role->id]);

    $response = $this->actingAs($user)->get(route('home'));

    $response->assertSuccessful()
        ->assertSee('Selamat datang kembali,')
        ->assertSee($user->name)
        ->assertSee('Buka Dashboard')
        ->assertSee('href="'.route('attendance.dashboard').'"', false);
});

it('links authenticated administrators to the admin dashboard', function () {
    $role = Role::firstOrCreate(
        ['slug' => 'admin'],
        ['name' => 'Admin', 'is_admin' => true],
    );
    $user = User::factory()->create(['role_id' => $role->id]);

    $response = $this->actingAs($user)->get(route('home'));

    $response->assertSuccessful()
        ->assertSee('Buka Dashboard')
        ->assertSee('href="'.route('admin.dashboard').'"', false);
});
