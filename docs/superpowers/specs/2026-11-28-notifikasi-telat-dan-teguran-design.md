# Notifikasi Guru Terlambat & Teguran — Design

**Tanggal:** 2026-11-28
**Status:** Menunggu persetujuan

## Masalah

Admin dan kepala sekolah baru tahu ada guru terlambat kalau membuka rekap.
Mereka juga tidak punya cara menegur guru lewat aplikasi.

Tujuan:

1. Admin dan kepala sekolah menerima notifikasi di perangkat **saat seorang guru
   absen masuk dengan status Terlambat** — juga ketika aplikasi sedang tertutup.
2. Admin dan kepala sekolah bisa menulis **teguran** untuk seorang guru; teguran
   tampil mencolok saat guru itu membuka absen.
3. PWA yang sudah terpasang **tidak perlu dipasang ulang**.

## Bukan tujuan

- Notifikasi untuk guru yang **belum absen sama sekali** (butuh cron; ditolak
  pemilik proyek untuk tahap ini).
- Notifikasi push ke guru saat ditegur. Teguran cukup tampil di aplikasi.
- Perubahan pada aplikasi iOS native / endpoint `Api\*` untuk teguran.
- Daftar/riwayat notifikasi di dalam aplikasi. Rekap harian sudah memuat siapa
  yang terlambat.

## Pendekatan yang dipertimbangkan

| Cara | Kelebihan | Kekurangan |
| --- | --- | --- |
| **A. Web Push lewat `laravel-notification-channels/webpush`** (dipilih) | Sampai walau aplikasi tertutup; tabel langganan, kanal notifikasi, dan pembuat kunci VAPID sudah disediakan; cocok dengan pola `Notification` yang sudah dipakai | Dua paket baru (paket ini + `minishlink/web-push`) |
| B. `minishlink/web-push` langsung | Satu paket lebih sedikit | Tabel, model, dan pengirim ditulis sendiri (~100 baris) tanpa manfaat tambahan |
| C. Push kosong bertanda tangan VAPID buatan sendiri, isi diambil service worker | Tanpa paket | Kriptografi tulis tangan; iOS mencabut izin bila push tidak menampilkan notifikasi |
| D. Polling saat aplikasi terbuka | Paling sederhana | Tidak ada notifikasi saat aplikasi tertutup — gagal memenuhi tujuan |

Dipilih **A**. Diverifikasi: versi 13 mendukung `illuminate/* ^12.0` dan PHP ^8.2.
Pilihan teknis ini keputusan pembangun, bukan permintaan pemilik proyek.

## Bagian 1 — Notifikasi guru terlambat

### Pemicu

Satu kait di event `created` model `Attendance`: bila `status === Late`, kirim
`TeacherCheckedInLate`. Satu tempat ini mencakup absen dari PWA
(`Employee\AttendanceController::store`) maupun aplikasi iOS
(`Api\AttendanceController`), termasuk absen dari antrean offline (notifikasi
menyebut jam absen sebenarnya).

Pengiriman memakai `defer()` — berjalan setelah respons terkirim, jadi absen
guru tidak melambat dan tidak perlu queue worker di hosting. Kegagalan kirim
dicatat di log, tidak pernah menggagalkan absen.

### Penerima

- Semua user dengan role `is_admin`.
- User dengan role `kepala-sekolah` yang `office_id`-nya sama dengan guru itu.
- Guru yang terlambat sendiri tidak pernah menerima notifikasinya sendiri.

Aturan kantor untuk kepala sekolah adalah usulan pembangun (MI dan SMP dua unit
terpisah); pemilik proyek belum membantahnya.

### Isi

- Judul: `Guru terlambat`
- Isi: `{Nama} absen masuk {HH.mm}, terlambat {n} menit · {Nama kantor}`
  (`n` dari `FineCalculator::lateMinutes`, yang sudah dipakai rekap).
- Ketuk notifikasi → form teguran dengan guru itu sudah terpilih (admin:
  `admin.reprimands.create?user=ID`; kepala sekolah: `attendance.reprimands.create?user=ID`).

### Berlangganan (tanpa pasang ulang)

- `public/sw.js` ditambah handler `push` dan `notificationclick`. PWA terpasang
  mengambil `sw.js` baru dengan sendirinya.
- Service worker baru di proyek ini **menunggu** sampai aplikasi ditutup
  (tidak ada `skipWaiting` otomatis). Karena itu tombol aktivasi, sebelum
  berlangganan, mengirim pesan `SKIP_WAITING` (sudah didukung worker lama) bila
  ada worker yang menunggu, dan menunggu `controllerchange`. Tanpa ini push
  pertama bisa mendarat di worker lama yang tidak punya handler.
- Tombol **"Aktifkan notifikasi"** hanya untuk admin dan kepala sekolah:
  kartu di dashboard admin, dan satu baris di daftar *Layanan* beranda kepala
  sekolah. Izin browser wajib dipicu ketukan pengguna — tidak bisa otomatis.
  Tombol berubah jadi "Notifikasi aktif · Matikan" setelah berlangganan.
- Bila perangkat tidak mendukung (`PushManager` tidak ada — mis. iPhone di
  Safari biasa atau iOS < 16.4), tampilkan petunjuk, bukan tombol mati.
- Endpoint (auth, `throttle`): `POST /push-subscriptions` dan
  `DELETE /push-subscriptions`, divalidasi Form Request (`endpoint` url https,
  `keys.p256dh`, `keys.auth`). Hanya admin/kepala sekolah yang boleh (403 lainnya).
- Langganan yang ditolak layanan push (410/404) dihapus otomatis oleh paket.

### Konfigurasi

`VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`, `VAPID_SUBJECT` di `.env` (contoh kosong
di `.env.example`). Dibuat sekali per server dengan `php artisan webpush:vapid`.
Tanpa kunci, tombol aktivasi tidak ditampilkan dan pengiriman dilewati.

### Catatan setelah tinjauan kode (2026-11-28)

- Kedua kunci VAPID wajib ada; hanya salah satu → saklar disembunyikan, tidak ada yang dikirim.
- Langganan melekat pada **browser**, bukan sesi login: setelah logout, notifikasi tetap
  muncul di perangkat itu sampai "Matikan" ditekan. Saat saklar dibuka, langganan yang ada
  didaftarkan ulang atas nama akun yang sedang masuk.
- Push yang ditolak layanan push dicatat di log (`Web push ditolak layanan push`), begitu
  juga host endpoint yang tidak dikenal.

## Bagian 2 — Teguran

### Data

```
reprimands
  - id
  - user_id     (FK users, cascade)   # guru yang ditegur
  - sender_id   (FK users, cascade)   # admin / kepala sekolah
  - message     (text, maks 500 karakter)
  - read_at     (timestamp, nullable) # saat guru menekan "Saya mengerti"
  - timestamps
  - INDEX (user_id, read_at)
```

Model `Reprimand` dengan `$fillable` eksplisit; relasi `user`, `sender`.

### Siapa boleh apa (`ReprimandPolicy`, diperiksa di server)

- **Admin:** menegur user non-admin mana pun; melihat dan menarik semua teguran.
- **Kepala sekolah:** menegur user non-admin di kantornya sendiri, selain
  dirinya; melihat dan menarik teguran yang ia kirim.
- **Guru:** hanya melihat dan menandai-baca teguran miliknya.
- Menarik (hapus) teguran disediakan untuk salah kirim.

### Layar pengirim

- **Admin** — menu sidebar *Teguran* (`admin.reprimands.index|create|store|destroy`):
  tabel guru, isi, dikirim, status *Belum dibaca / Dibaca {waktu}*, paginasi server.
- **Kepala sekolah** — baris *Teguran Guru* di *Layanan* beranda, layout
  `x-layouts.mobile` dengan komponen `x-guru.*`
  (`attendance.reprimands.index|create|store|destroy`), middleware
  `can-approve-leave` yang sudah ada.

Form: pilih guru (dibatasi sesuai policy) + isi teguran. Validasi Form Request.

### Layar guru

Partial `attendance/partials/reprimands.blade.php`, disertakan di beranda
(`attendance.dashboard`) dan halaman absen (`attendance.selfie`).

**Direvisi 2026-11-28 atas permintaan pemilik proyek:** teguran tampil sebagai
**pop-up modal** yang melayang di atas halaman setiap kali halaman dimuat atau
di-refresh — bukan kotak di dalam alur halaman.

```
        ┌───────────────────────────────┐
        │ ⚠  Teguran dari Hj. Siti R.   │
        │    28 Nov 2026 07.40          │
        │                               │
        │ Mohon hadir tepat waktu.      │
        │ Sudah tiga kali terlambat.    │
        │ 1 teguran lain menunggu…      │
        │                               │
        │ [ Tutup ]  [ Saya mengerti ]  │
        └───────────────────────────────┘
```

- `<dialog class="g-dialog">` dibuka dengan `showModal()` saat halaman dimuat.
- **Saya mengerti** (`PATCH attendance/reprimands/{reprimand}/read`) mengisi
  `read_at`; teguran itu tidak muncul lagi.
- **Tutup** (atau Esc) hanya menyembunyikan pop-up untuk kali ini; ia muncul
  lagi di pemuatan halaman berikutnya. Guru tetap bisa absen tanpa mengakui dulu.
- Beberapa teguran belum dibaca tampil satu per satu, yang terlama dulu.

## Pengujian (Pest)

- Absen Terlambat → notifikasi ke admin dan kepala sekolah sekantor; **tidak**
  ke kepala sekolah kantor lain, tidak ke guru itu sendiri; absen tepat waktu
  tidak mengirim apa pun.
- Simpan/hapus langganan: validasi, dan 403 untuk guru biasa.
- Teguran: admin boleh; kepala sekolah boleh untuk kantornya dan 403 untuk
  kantor lain; guru biasa 403.
- Guru melihat tegurannya di beranda, tidak melihat teguran orang lain, dan
  hanya bisa menandai-baca miliknya.

## Langkah deploy

1. `composer install`
2. `php artisan migrate` (tabel `push_subscriptions`, `reprimands`)
3. `php artisan webpush:vapid` sekali di server, isi `VAPID_SUBJECT`
4. Admin dan kepala sekolah menekan "Aktifkan notifikasi" di perangkat masing-masing

## Diserahkan ke pembangun

Nama kelas/berkas persisnya, teks mikro, dan penempatan visual tombol di
dashboard admin mengikuti komponen yang sudah ada.
