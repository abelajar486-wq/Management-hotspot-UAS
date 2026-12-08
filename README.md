# Nadi Bayang — Smart Hotspot Management System

Proyek praktik kolaborasi kelas **XI TKJ & RPL** untuk membangun sistem manajemen hotspot berbasis web menggunakan **Laravel 13**, **Livewire 4**, **Laravel Breeze**, dan **Spatie Laravel Permission**, lengkap dengan antarmuka bertema *street-art* gelap/misterius, toggle **Mode Gelap (Kelelawar)** / **Mode Siang (Elang)**, serta struktur siap sambung ke **MikroTik API**.

---

## 1. Struktur Folder & Arsitektur Utama

```text
├── app/
│   ├── Http/Controllers/Auth/       # Autentikasi staf/admin berbasis Laravel Breeze
│   ├── Livewire/
│   │   ├── Admin/
│   │   │   ├── DashboardOverview.php  # Ringkasan kondisi hotspot & status gateway
│   │   │   ├── ActiveSessions.php     # Pemantauan sesi aktif + modal Kick User
│   │   │   ├── HotspotAccounts.php    # CRUD akun hotspot & kontrol durasi/kedaluwarsa
│   │   │   └── AccessControl.php      # Manajemen role & izin Spatie (Administrator)
│   │   └── Portal/
│   │       ├── CaptiveLogin.php       # Halaman login captive portal pengguna hotspot
│   │       └── HotspotStatus.php      # Halaman status & info sesi pengguna hotspot
│   ├── Models/
│   │   ├── User.php                   # Model staf/admin dengan Spatie HasRoles
│   │   └── HotspotAccount.php         # Model akun hotspot, batas uptime, masa berlaku
│   ├── Services/Hotspot/
│   │   ├── Contracts/HotspotGateway.php # Kontrak gateway netral-driver
│   │   ├── HotspotManager.php         # Resolver driver ("mock" vs "mikrotik")
│   │   ├── MockHotspotGateway.php     # State simulasi UI (jelas ditandai is_mock = true)
│   │   └── MikrotikHotspotGateway.php # Placeholder integrasi API MikroTik
│   └── Support/Format.php             # Helper format bytes, rate, uptime, tanggal
├── assets/images/                     # Referensi gambar asli kelelawar & elang dari tim desain
├── public/images/animals/             # Aset gambar siap saji web (kelelawar.png & elang.png)
├── config/hotspot.php                 # Konfigurasi driver & kredensial env server
├── deploy/
│   ├── nginx/nadi-bayang.conf         # Contoh vhost Nginx untuk Debian
│   └── cloudflared/config.yml         # Contoh konfigurasi Cloudflare Tunnel
└── resources/views/
    ├── components/nadi/               # Animal stage, theme toggle, brand, mock banner
    ├── layouts/                       # app.blade.php (Admin), guest.blade.php (Auth), portal.blade.php
    └── livewire/                      # View komponen Admin & Captive Portal
```

---

## 2. Pengelolaan Aset `assets/images` (Mode Gelap & Mode Siang)

1. File referensi asli tersimpan di `assets/images/kelewar.png` dan `assets/images/elang.jpeg`.
2. Versi siap tayang web ditempatkan pada `public/images/animals/`:
   - `public/images/animals/kelelawar.png` — digunakan pada **Mode Gelap** (`.dark`).
   - `public/images/animals/elang.png` — digunakan pada **Mode Siang** (light mode).
3. Komponen `<x-nadi.animal-stage />` memuat kedua gambar via `asset('images/animals/...')` dengan `pointer-events-none`, `z-0`, `opacity` halus, `loading="lazy"`, serta mendukung `@media (prefers-reduced-motion: reduce)` sehingga:
   - Tidak mengganggu keterbacaan teks maupun klik tombol aksi (`z-10`).
   - Bekerja otomatis baik saat `php artisan serve` + `npm run dev` maupun *production build* (`npm run build`) di Nginx.
4. Peralihan mode disimpan di `localStorage` (`nadi-bayang-theme`) dan diterapkan sebelum render di `<head>` (`<x-nadi.head-assets />`) agar bebas kedipan (*FOUC*).

---

## 3. Instalasi & Setup Lokal (Breeze + Spatie)

```bash
# 1. Install dependensi PHP & Node
composer install
npm install

# 2. Siapkan environment & kunci aplikasi
cp .env.example .env
php artisan key:generate

# 3. Jalankan migrasi (termasuk tabel Spatie Permission & hotspot_accounts) + seeder
php artisan migrate --seed

# 4. Build aset frontend (atau `npm run dev` untuk mode pengembangan)
npm run build

# 5. Jalankan server lokal
php artisan serve
```

### Akun Bawaan Seeder
| Tipe | Email / Username | Kata Sandi | Role / Catatan |
| --- | --- | --- | --- |
| Staf Admin | `admin@nadibayang.test` | `password` | `administrator` (akses penuh) |
| Operator Piket | `operator@nadibayang.test` | `password` | `operator` (kelola akun & kick sesi) |
| Hotspot Aktif | `bayang-rpl01` | `nadi1234` | Login via `/portal` |
| Hotspot Kedaluwarsa | `voucher-lewat` | `lewat00` | Uji validasi kedaluwarsa di `/portal` |

> **Catatan Registrasi Staf:** Pendaftaran mandiri lewat `/register` otomatis memberikan role **`auditor`** (baca saja) sehingga pengguna baru tidak langsung memperoleh hak administrator atau pemutusan sesi.

---

## 4. Alur Halaman (*User Flow*)

1. **Alur Administrator / Operator (Terproteksi Breeze + Spatie):**
   - `/login` atau `/register` → masuk ke `/dashboard` (middleware `auth`, `verified`, `role:administrator|operator|auditor`).
   - `/admin/sessions` → pantau pengguna aktif, cari/filter real-time, dan aksi **Kick User** dengan modal konfirmasi (`permission:hotspot.sessions.kick`).
   - `/admin/accounts` → tambah, lihat detail, ubah, atur durasi/kedaluwarsa, aktif/nonaktifkan, atau hapus akun hotspot.
   - `/admin/access` → khusus `administrator` (`permission:hotspot.access.manage`) untuk mengubah role staf.
2. **Alur Pengguna Hotspot (Captive Portal Terpisah):**
   - `/portal` → halaman login pengguna hotspot (menggunakan session khusus `nadi_portal_session`, terpisah dari session Breeze admin).
   - `/portal/status` → menampilkan status koneksi, IP, MAC, waktu login, uptime, sisa waktu, pemakaian RX/TX, serta tombol **Putuskan Koneksi**.

---

## 5. Titik Sambung Integrasi API MikroTik (Kosong / Siap Diisi)

Saat `HOTSPOT_DRIVER=mock`, sistem menampilkan banner **Mode Pratinjau UI (Mock State)** dan tidak pernah mengklaim data simulasi sebagai data router asli.
Untuk menyambungkan ke MikroTik asli:
1. Isi variabel server di `.env` (`HOTSPOT_DRIVER=mikrotik`, `HOTSPOT_BASE_URL`, `HOTSPOT_USERNAME`, `HOTSPOT_PASSWORD`).
2. Implementasikan metode pada `app/Services/Hotspot/MikrotikHotspotGateway.php`.

---

## 6. Deployment Debian + Nginx + Cloudflare Tunnel

1. Copy proyek ke `/var/www/nadi-bayang`, jalankan `composer install --no-dev --optimize-autoloader`, `npm ci && npm run build`, `php artisan migrate --force`, dan `php artisan config:cache route:cache view:cache`.
2. Gunakan contoh virtual host Nginx di `deploy/nginx/nadi-bayang.conf`.
3. Gunakan contoh tunnel di `deploy/cloudflared/config.yml` dan jalankan `cloudflared` sebagai service systemd.
4. Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://hotspot.domain-anda.com`.

---

## 7. Checklist Pengujian UI & Alur

- [ ] **Mode Gelap / Siang:** Toggle beralih mulus, kelelawar muncul di mode gelap dan elang muncul di mode terang tanpa menutupi tombol/teks.
- [ ] **Reduced Motion:** Aktifkan *Reduce Motion* di OS/DevTools → animasi terbang berhenti/tersembunyi rapi.
- [ ] **Proteksi Role & Permission:** User tanpa role ditolak (`403`) di `/dashboard`; Auditor tidak bisa membuat akun atau melakukan *Kick User*; Operator tidak bisa membuka `/admin/access`.
- [ ] **Dashboard & Mock Banner:** Banner pratinjau tampil jelas saat `HOTSPOT_DRIVER=mock`.
- [ ] **Sesi Aktif & Kick User:** Pencarian/filter berfungsi real-time; tombol *Kick User* memunculkan modal konfirmasi sebelum memutus sesi.
- [ ] **CRUD Akun & Durasi:** Tambah, detail, ubah, perpanjang masa berlaku (+1j / +24j), nonaktifkan, dan hapus akun berfungsi tanpa error.
- [ ] **Captive Portal:** Login akun aktif masuk ke `/portal/status`; akun nonaktif atau kedaluwarsa ditolak dengan pesan jelas; tombol putuskan koneksi mengembalikan ke `/portal`.
- [ ] **Responsif Mobile:** Sidebar admin berubah menjadi drawer pada layar kecil dan tabel bisa digulir horizontal dengan rapi.
