{{-- Logika saklar notifikasi. Disertakan DI DALAM pembungkus saklar: sebagai
     saudara baris daftar, <script> memutus garis pemisah `.g-list__item + .g-list__item`. --}}
@once
<script>
    window.pushToggle = function (vapidKey, url) {
        return {
            state: 'off', // unsupported | off | on | denied
            busy: false,
            failed: null, // null | 'network' | 'server'
            get hint() {
                if (this.failed === 'server') return 'Server menolak permintaan. Muat ulang halaman, lalu coba lagi.';
                if (this.failed) return 'Gagal mengubah notifikasi. Periksa koneksi lalu coba lagi.';
                return {
                    unsupported: 'Perangkat ini belum mendukung notifikasi. Di iPhone, buka dari aplikasi yang terpasang di Layar Utama (iOS 16.4 ke atas).',
                    denied: 'Izin notifikasi diblokir. Izinkan lewat pengaturan perangkat, lalu buka ulang aplikasi.',
                    on: 'Aktif di perangkat ini.',
                    off: 'Dapatkan kabar saat ada guru yang absen terlambat.',
                }[this.state];
            },
            async init() {
                if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
                    this.state = 'unsupported';
                    return;
                }
                if (Notification.permission === 'denied') {
                    this.state = 'denied';
                    return;
                }
                const registration = await this.ready();
                if (!registration) {
                    this.state = 'unsupported';
                    return;
                }
                const existing = await registration.pushManager.getSubscription();
                if (!existing) {
                    this.state = 'off';
                    return;
                }
                // Langganan hidup di browser, bukan di akun: daftarkan ulang agar
                // server tahu perangkat ini milik akun yang sedang masuk (ganti
                // akun, baris terhapus, kunci server diganti).
                try {
                    await this.send('POST', existing.toJSON());
                    this.state = 'on';
                } catch (error) {
                    this.state = 'off';
                }
            },
            // `ready` tidak pernah selesai bila pendaftaran service worker gagal
            // (mis. mode privat): jangan biarkan tombol menggantung.
            ready() {
                return Promise.race([
                    navigator.serviceWorker.ready,
                    new Promise((resolve) => setTimeout(() => resolve(null), 5000)),
                ]);
            },
            // PWA lama masih dijalankan service worker lama yang belum punya
            // handler push; worker baru menunggu sampai aplikasi ditutup.
            // Naikkan dulu supaya push pertama tidak mendarat di worker lama.
            promote(registration) {
                const worker = registration.installing || registration.waiting;
                if (!worker) return Promise.resolve();

                return new Promise((done) => {
                    const timer = setTimeout(done, 4000);
                    navigator.serviceWorker.addEventListener('controllerchange', () => {
                        clearTimeout(timer);
                        done();
                    }, { once: true });
                    const skip = () => worker.postMessage({ type: 'SKIP_WAITING' });
                    if (worker.state === 'installed') {
                        skip();
                    } else {
                        worker.addEventListener('statechange', () => worker.state === 'installed' && skip());
                    }
                });
            },
            send(method, body) {
                return fetch(url, {
                    method,
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                    },
                    body: JSON.stringify(body),
                }).then((response) => {
                    if (!response.ok) throw Object.assign(new Error('HTTP ' + response.status), { server: true });
                });
            },
            async enable() {
                this.busy = true;
                this.failed = null;
                let subscription = null;
                try {
                    if ((await Notification.requestPermission()) !== 'granted') {
                        this.state = Notification.permission === 'denied' ? 'denied' : 'off';
                        return;
                    }
                    const registration = await this.ready();
                    if (!registration) {
                        this.state = 'unsupported';
                        return;
                    }
                    // Paksa cek sw.js terbaru dulu: tanpa ini worker baru bisa belum
                    // terdeteksi dan promote() tidak punya apa-apa untuk dinaikkan.
                    await registration.update().catch(() => {});
                    await this.promote(registration);
                    subscription = await registration.pushManager.subscribe({
                        userVisibleOnly: true,
                        applicationServerKey: this.keyBytes(vapidKey),
                    });
                    await this.send('POST', subscription.toJSON());
                    this.state = 'on';
                } catch (error) {
                    // Jangan tinggalkan langganan yang tidak dikenal server.
                    await subscription?.unsubscribe().catch(() => {});
                    this.failed = error?.server ? 'server' : 'network';
                } finally {
                    this.busy = false;
                }
            },
            async disable() {
                this.busy = true;
                this.failed = null;
                try {
                    const registration = await this.ready();
                    const subscription = await registration?.pushManager.getSubscription();
                    if (subscription) {
                        await this.send('DELETE', { endpoint: subscription.endpoint });
                        await subscription.unsubscribe();
                    }
                    this.state = 'off';
                } catch (error) {
                    this.failed = error?.server ? 'server' : 'network';
                } finally {
                    this.busy = false;
                }
            },
            keyBytes(key) {
                const base64 = (key + '='.repeat((4 - (key.length % 4)) % 4)).replace(/-/g, '+').replace(/_/g, '/');
                return Uint8Array.from(atob(base64), (char) => char.charCodeAt(0));
            },
        };
    };
</script>
@endonce
