# Notifikasi Guru Terlambat & Teguran — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Admin dan kepala sekolah menerima web push saat guru absen masuk Terlambat, dan bisa mengirim teguran yang tampil di beranda/halaman absen guru sampai diakui.

**Architecture:** Event `created` di `Attendance` → `LateCheckInNotifier` (lewat `defer()`) → notifikasi `TeacherCheckedInLate` via `WebPushChannel`. Teguran = tabel `reprimands` + `ReprimandPolicy`, dua controller tipis (admin, kepala sekolah) dan satu partial guru yang diisi view composer.

**Tech Stack:** Laravel 12, Blade + Alpine, Pest, `laravel-notification-channels/webpush` ^13.

**Spec:** `docs/superpowers/specs/2026-11-28-notifikasi-telat-dan-teguran-design.md`

## Global Constraints

- `declare(strict_types=1);` di file PHP baru; `$fillable` eksplisit; validasi lewat Form Request; otorisasi lewat Policy di server.
- Kunci VAPID hanya dari `.env` (`VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`, `VAPID_SUBJECT`); tanpa kunci → tombol aktivasi tidak tampil, pengiriman dilewati.
- Kegagalan push tidak pernah menggagalkan absen (`report()` saja).
- Tanpa commit kecuali diminta pemilik proyek. `public/build` ikut git → `npm run build` bila ada kelas CSS baru.
- Lolos Pint, PHPStan level 7, dan seluruh suite Pest.

## Review Focus

1. Worker lama masih aktif saat push pertama → tombol aktivasi harus memaksa worker baru (`SKIP_WAITING`) sebelum `subscribe`. Tidak bisa diuji Pest; diperiksa lewat baca kode.
2. `endpoint` langganan = URL yang akan di-POST server (SSRF) → hanya host layanan push resmi yang diterima. Tes di Task 1.
3. Guru tanpa kantor (`office_id` null) terlambat → kepala sekolah tanpa kantor tidak boleh ikut menerima. Tes di Task 2.
4. Kepala sekolah menandai-baca / menarik teguran milik orang lain → 403. Tes di Task 3.
5. Pesan teguran berisi HTML → tampil ter-escape. Tes di Task 4.

---

### Task 1: Paket web push + langganan

**Files:** `composer.json`, migrasi `push_subscriptions` (publish dari paket), `.env.example`, `app/Models/User.php`, `app/Http/Requests/StorePushSubscriptionRequest.php`, `app/Http/Controllers/PushSubscriptionController.php`, `routes/web.php`, `public/sw.js`, `resources/views/partials/push-toggle.blade.php`, `resources/views/admin/dashboard.blade.php`, `resources/views/attendance/dashboard.blade.php`, Test: `tests/Feature/PushSubscriptionTest.php`

**Produces:**
- `User::isHeadmaster(): bool` (role slug `kepala-sekolah`), `User::canSupervise(): bool` (admin atau kepala sekolah), trait `HasPushSubscriptions`.
- Rute `push-subscriptions.store` (POST) & `push-subscriptions.destroy` (DELETE), `auth` + `throttle:10,1`.
- `window.pushToggle(vapidKey, storeUrl)` — komponen Alpine dengan `state`: `unsupported|off|on|denied`, `busy`, `enable()`, `disable()`.

- [ ] Tes: admin & kepala sekolah bisa simpan langganan (`endpoint` `https://fcm.googleapis.com/fcm/send/abc`, `keys.p256dh`, `keys.auth`) → baris di `push_subscriptions`; guru → 403; `endpoint` `https://169.254.169.254/x` → error validasi `endpoint`; DELETE menghapus baris.
- [ ] `composer require laravel-notification-channels/webpush`, publish migrasi, tambah kunci kosong di `.env.example`.
- [ ] Form Request: `authorize` = `canSupervise()`; `endpoint` required|url|max:500 + host berakhiran salah satu `fcm.googleapis.com`, `push.apple.com`, `push.services.mozilla.com`, `notify.windows.com`; `keys.p256dh`, `keys.auth` required|string|max:255.
- [ ] Controller: `store` → `updatePushSubscription`, `destroy` → `deletePushSubscription`; keduanya 204.
- [ ] `sw.js`: handler `push` (showNotification dari JSON paket) dan `notificationclick` (fokus/navigasi ke `data.url` same-origin, fallback `/attendance/dashboard`).
- [ ] Partial `push-toggle` (prop `variant`: `admin|guru`), tampil hanya bila `canSupervise()` dan kunci VAPID ada; pasang di dashboard admin dan *Layanan* beranda kepala sekolah.
- [ ] Jalankan tes → hijau.

### Task 2: Notifikasi saat guru terlambat

**Files:** `app/Notifications/TeacherCheckedInLate.php`, `app/Services/LateCheckInNotifier.php`, `app/Models/Attendance.php`, Test: `tests/Feature/LateCheckInNotificationTest.php`

**Consumes:** `User::canSupervise()`, rute `admin.reprimands.create` & `attendance.reprimands.create` (Task 3).
**Produces:** `LateCheckInNotifier::recipients(User $teacher): Collection<int, User>`, `LateCheckInNotifier::notify(Attendance $attendance): void`.

- [ ] Tes (`Notification::fake()`, `$this->withoutDefer()`): Attendance `late` → terkirim ke admin dan kepala sekolah sekantor; tidak ke kepala sekolah kantor lain, tidak ke guru itu; kepala sekolah terlambat → tidak ke dirinya; guru `office_id` null → hanya admin; Attendance `present` → `assertNothingSent`.
- [ ] `Attendance::booted()`: `created` + status Late → `defer(fn () => app(LateCheckInNotifier::class)->notify($attendance))`.
- [ ] `notify`: lewati bila `config('webpush.vapid.public_key')` kosong **dan bukan** saat `Notification` di-fake (cek kunci dilakukan di `via()` notifikasi: tanpa kunci → `[]`); bungkus `try/catch` → `report()`.
- [ ] Notifikasi: judul `Guru terlambat`; isi `{Nama} absen masuk {HH.mm}, terlambat {n} menit · {kantor}`; `data.url` sesuai penerima (admin vs kepala sekolah); `tag` `late-{attendance id}`.
- [ ] Jalankan tes → hijau.

### Task 3: Teguran — data, policy, layar pengirim

**Files:** migrasi `create_reprimands_table`, `app/Models/Reprimand.php`, `app/Policies/ReprimandPolicy.php`, `app/Http/Requests/StoreReprimandRequest.php`, `app/Http/Controllers/Admin/ReprimandController.php`, `app/Http/Controllers/Employee/ReprimandController.php`, `routes/web.php`, `resources/views/admin/reprimands/{index,create}.blade.php`, `resources/views/attendance/reprimands/{index,create}.blade.php`, sidebar admin, *Layanan* beranda, Test: `tests/Feature/ReprimandTest.php`

**Produces:**
- `User::scopeReprimandableBy(Builder $query, User $sender)`: non-admin; untuk kepala sekolah juga sekantor dan bukan dirinya; selain admin/kepala sekolah → kosong.
- `ReprimandPolicy::create(User $sender, User $target)`, `delete(User, Reprimand)` (admin atau pengirim), `acknowledge(User, Reprimand)` (pemilik `user_id`).
- Rute `admin.reprimands.{index,create,store,destroy}`; `attendance.reprimands.{index,create,store,destroy}` (middleware `can-approve-leave`); `attendance.reprimands.read` (PATCH, semua user login).

- [ ] Tes: admin menegur guru mana pun; kepala sekolah menegur guru sekantor ✓, kantor lain → 403, admin sebagai target → 403; guru biasa → 403; pesan kosong / > 500 karakter → error validasi; pengirim menarik teguran ✓, kepala sekolah lain → 403; indeks kepala sekolah hanya memuat kirimannya.
- [ ] Migrasi + model + policy + request + dua controller + rute + empat view + tautan menu.
- [ ] Jalankan tes → hijau.

### Task 4: Teguran di layar guru

**Files:** `resources/views/attendance/partials/reprimands.blade.php`, `app/Providers/AppServiceProvider.php` (view composer), `resources/views/attendance/dashboard.blade.php`, `resources/views/attendance/selfie.blade.php`, `Employee\ReprimandController::read`, Test: tambahan di `tests/Feature/ReprimandTest.php`

- [ ] Tes: guru melihat tegurannya yang belum dibaca di `attendance.dashboard` dan `attendance.selfie`, tidak melihat milik orang lain; pesan `<b>x</b>` tampil ter-escape; PATCH `read` mengisi `read_at` dan teguran hilang; PATCH teguran orang lain → 403.
- [ ] Composer mengisi `$reprimands` (belum dibaca, `with('sender:id,name')`, terbaru dulu); partial memakai `x-guru.notice tone="warn" role="alert"` + tombol **Saya mengerti**.
- [ ] Jalankan tes → hijau.

### Task 5: Verifikasi akhir

- [ ] `./vendor/bin/pint`, `./vendor/bin/phpstan analyse`, `php artisan test`, `npm run build`.
