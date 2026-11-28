{{-- Saklar notifikasi guru terlambat, hanya untuk admin & kepala sekolah.
     variant: guru (baris daftar di beranda PWA) | admin (panel di dashboard).
     Tanpa kunci VAPID di .env saklar tidak ditampilkan. --}}
@php
    $variant ??= 'guru';
    $vapidKey = config('webpush.vapid.public_key');
@endphp

@if (\App\Services\LateCheckInNotifier::pushConfigured() && auth()->user()?->canSupervise())
    @if ($variant === 'admin')
        <section aria-labelledby="judul-notif-telat" class="admin-glass-panel flex flex-wrap items-center justify-between gap-4 p-6"
            x-data="pushToggle(@js($vapidKey), @js(route('push-subscriptions.store')))">
            <div class="min-w-0">
                <h2 id="judul-notif-telat" class="text-sm font-bold">Notifikasi Guru Terlambat</h2>
                <p class="admin-muted text-sm" x-text="hint" role="status">Dapatkan kabar saat ada guru yang absen terlambat.</p>
            </div>
            <button type="button" class="admin-button-primary px-4 py-2 text-sm" x-show="state === 'off'" @click="enable()" :disabled="busy">Aktifkan notifikasi</button>
            <button type="button" class="admin-button-secondary px-4 py-2 text-sm" x-show="state === 'on'" x-cloak @click="disable()" :disabled="busy">Matikan</button>
            @include('partials.push-toggle-script')
        </section>
    @else
        <div class="g-list__item" x-data="pushToggle(@js($vapidKey), @js(route('push-subscriptions.store')))">
            <span class="g-list__icon"><x-guru.icon name="bell" /></span>
            <span class="g-list__body">
                <span class="g-list__title">Notifikasi Guru Terlambat</span>
                <span class="g-list__desc" x-text="hint" role="status">Dapatkan kabar saat ada guru yang absen terlambat.</span>
            </span>
            <button type="button" class="g-btn g-btn--primary g-btn--sm" x-show="state === 'off'" @click="enable()" :disabled="busy">Aktifkan</button>
            <button type="button" class="g-btn g-btn--secondary g-btn--sm" x-show="state === 'on'" x-cloak @click="disable()" :disabled="busy">Matikan</button>
            @include('partials.push-toggle-script')
        </div>
    @endif
@endif
