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

### 3.1 Konfigurasi Database MySQL

Proyek ini diatur untuk menggunakan **MySQL** sebagai database utama. Sebelum menjalankan migrasi, pastikan Anda telah:

1. **Install MySQL Server** (misalnya via XAMPP, WAMP, atau MySQL Community Server) dan pastikan MySQL berjalan di port `3306`.
2. **Aktifkan ekstensi `pdo_mysql`** di PHP (sudah tersedia di `php.ini`, baris `extension=pdo_mysql`).
3. **Buat database** bernama `nadi_bayang` di MySQL:
   ```sql
   CREATE DATABASE nadi_bayang CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
4. **Pastikan `.env`** mengatur koneksi MySQL (sudah dikonfigurasi):
   ```
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=nadi_bayang
   DB_USERNAME=root
   DB_PASSWORD=
   ```
5. **File SQLite lama** (`database/database.sqlite`) telah di-rename menjadi `database.sqlite.bak` agar tidak bentrok dengan MySQL.

### 3.2 Langkah Instalasi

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

### 6.1 Informasi untuk Setup Server (Jawaban untuk Admin Server)

| # | Pertanyaan | Jawaban |
|---|-----------|---------|
| 1 | **Stack & versi** | **Laravel 13** (PHP framework), **PHP 8.5.8**, **Node.js / Vite** (frontend build tool). Bukan PHP native, bukan Python. |
| 2 | **Source code** | Source code ada di repositori lokal proyek ini. Silakan salin seluruh isi folder ke server atau ekspor sebagai `.zip`. Tidak ada link GitHub publik saat ini. |
| 3 | **Database MySQL** | Nama database: `nadi_bayang` (charset `utf8mb4`, collation `utf8mb4_unicode_ci`). File `.sql` belum diekspor; jalankan `php artisan migrate --seed` di server untuk membuat semua tabel (users, permission tables, hotspot_accounts, profile_photo_path, cache, sessions, jobs). |
| 4 | **File `.env` / MikroTik API** | Salin `.env.example` ke `.env`, lalu isi settingan MikroTik dari Sigit:<br>`HOTSPOT_DRIVER=mikrotik`<br>`HOTSPOT_BASE_URL=http://192.168.10.5:8728`<br>`HOTSPOT_USERNAME=api-web`<br>`HOTSPOT_PASSWORD=<password_dari_Sigit>`<br>`HOTSPOT_SSL_VERIFY=false`<br>Server Hotspot: `1` |
| 5 | **Port & perintah start** | Bukan Node.js. Aplikasi PHP/Laravel dijalankan melalui **Nginx** (port 80/443) atau **PHP built-in server** (port 8000 untuk development). Jangan gunakan port 80 atau 3000 untuk `php artisan serve`; gunakan port 8000 atau diarahkan melalui Nginx. Perintah start: `php artisan serve --host=0.0.0.0 --port=8000` (dev) atau via Nginx + PHP-FPM (production). |

### 6.2 Langkah Deploy di Debian

1. Copy proyek ke `/var/www/nadi-bayang`:
   ```bash
   sudo mkdir -p /var/www/nadi-bayang
   sudo cp -r . /var/www/nadi-bayang/
   cd /var/www/nadi-bayang
   ```

2. Install dependensi:
   ```bash
   composer install --no-dev --optimize-autoloader
   npm ci && npm run build
   ```

3. Siapkan environment:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Edit `.env` dan isi `APP_URL`, `DB_*`, serta `HOTSPOT_*` sesuai settingan MikroTik dari Sigit (lihat tabel di atas).

4. Buat database MySQL `nadi_bayang` dan jalankan migrasi:
   ```bash
   mysql -u root -p -e "CREATE DATABASE nadi_bayang CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   php artisan migrate --force --seed
   ```

5. Buat symlink storage dan cache konfigurasi:
   ```bash
   php artisan storage:link
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

6. Konfigurasi Nginx (lihat `deploy/nginx/nadi-bayang.conf`) dan jalankan `cloudflared` sebagai service systemd (lihat `deploy/cloudflared/config.yml`).

7. Set production:
   ```
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://hotspot.domain-anda.com
   ```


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

---

## 8. Antarmuka Pengguna (UI) — Profil & Foto Profil

### 8.1 Halaman Profil (`/profile`)

Halaman profil tersedia untuk semua user yang sudah login (`middleware: auth`) dan terdiri dari:

| Seksi | Fungsi |
|-------|--------|
| **Foto Profil** | Unggah, lihat, dan hapus foto profil staf. Default menggunakan logo `Nadi bayang.png` jika belum ada foto. |
| **Informasi Profil** | Perbarui nama dan email (melalui `update-profile-information-form`). |
| **Keamanan / Kata Sandi** | Ubah kata sandi (melalui `update-password-form`). |
| **Hapus Akun** | Nonaktifkan akun sendiri dengan verifikasi kata sandi saat ini (melalui `delete-user-form`). |

### 8.2 Upload Foto Profil

- File foto disimpan di `storage/app/public/profile-photos` dan diakses via symlink `public/storage`.
- Validasi: wajib berupa gambar, ekstensi `jpeg/png/jpg/gif/webp`, maksimal 2MB.
- Saat upload foto baru, foto lama akan dihapus otomatis dari storage.
- Tombol **Hapus foto** mengembalikan ke default logo Nadi Bayang.

### 8.3 Preview Foto Profil (Modal)

Klik foto profil (di halaman profil atau avatar di sidebar admin) akan membuka modal overlay dengan:
- Backdrop blur gelap (`bg-black/60 backdrop-blur-sm`).
- Foto ditampilkan dalam ukuran maksimal (`max-w-full max-h-[60vh]`) dengan `object-contain` agar tidak terpotong.
- Tombol **Tutup** untuk menutup modal.
- Mendukung `x-transition` untuk halus saat buka/tutup.

### 8.4 Logo Nadi Bayang Adaptif (Light / Dark Mode)

Komponen `<x-nadi.brand />` (digunakan di sidebar admin, halaman auth, dan captive portal) menggunakan logo `Nadi bayang.png` dengan perilaku:

| Mode | Wadah Container | Logo |
|------|-----------------|------|
| **Light** | `bg-nadi-bone/80 border-slate-900/10` (terang) | Logo tanpa efek tambahan |
| **Dark** | `bg-white/5 border-white/10` (gelap) | `drop-shadow(0 0 10px rgba(184,255,60,0.5))` agar tetap terang & kontras |

Transisi warna wadah dan glow logo terjadi secara instan saat toggle Mode Gelap ↔ Mode Siang, dan menghormati `prefers-reduced-motion: reduce`.

### 8.5 Avatar di Sidebar Admin

Avatar di footer sidebar admin (`app.blade.php`) menampilkan:
- Foto profil user jika `profile_photo_path` tersedia (`asset('storage/...')`).
- Inisial nama (huruf besar 2 karakter) sebagai fallback.
- Lingkaran kecil berwarna `nadi-acid` di sudut kanan bawah sebagai indikator online/aktif.
- Klik avatar membuka modal preview foto profil yang sama.

### 8.6 Rute & Controller Terkait

| Rute | Metode | Nama Route | Controller |
|------|--------|------------|------------|
| `/profile` | GET | `profile.edit` | `ProfileController@edit` |
| `/profile` | PATCH | `profile.update` | `ProfileController@update` |
| `/profile/photo` | POST | `profile.photo` | `ProfileController@uploadPhoto` |
| `/profile/photo` | DELETE | `profile.photo.delete` | `ProfileController@deletePhoto` |
| `/profile` | DELETE | `profile.destroy` | `ProfileController@destroy` |

### 8.7 Migrasi Database

```php
// database/migrations/2026_12_08_000000_add_profile_photo_path_to_users_table.php
$table->string('profile_photo_path')->nullable()->after('email');
```

Model `User` ditambahkan dengan `profile_photo_path` di `$fillable` dan helper `profilePhotoUrl()` yang mengembalikan URL foto atau fallback ke logo Nadi Bayang.

---

## 9. Template HTML MikroTik Hotspot (Login & Status)

Bagian ini berisi kode HTML statis mandiri yang diekstrak dari view Blade/Livewire asli dan dikonversi agar dapat digunakan langsung di **MikroTik Hotspot** (folder `hotspot` di router MikroTik) tanpa sintaks Blade (`@...`) atau Livewire (`wire:...`).

### 9.1 File Sumber yang Diekstrak

| File Blade/Livewire | Fungsi | Dikonversi Menjadi |
|---------------------|--------|-------------------|
| `resources/views/livewire/portal/captive-login.blade.php` | Halaman login captive portal pengguna hotspot | `login.html` |
| `resources/views/livewire/portal/hotspot-status.blade.php` | Halaman status & info sesi setelah login | `status.html` |
| `resources/views/layouts/portal.blade.php` | Layout wrapper portal (header, footer, brand) | Digabungkan ke kedua HTML di atas |
| `resources/views/components/nadi/brand.blade.php` | Komponen logo Nadi Bayang adaptif | Digabungkan ke header kedua HTML |
| `resources/css/app.css` | Styling Nadi Bayang (Tailwind + kustom) | Disisipkan sebagai `<style>` di setiap HTML |

### 9.2 Cara Pakai di MikroTik Hotspot

1. Salin isi blok kode berikut ke file `login.html` dan `status.html`.
2. Letakkan keduanya di dalam folder `hotspot` di MikroTik (via WinBox → Files → `hotspot/`).
3. Pastikan berkas `Nadi bayang.png` juga diunggah ke folder `hotspot/` agar logo tidak pecah.
4. Di MikroTik IP → Hotspot → Server Profiles, pilih profile hotspot yang digunakan, atur:
   - **Login HTML**: `login.html`
   - **Status HTML**: `status.html`
5. Variabel MikroTik yang digunakan (tandai dengan `$(...)`) akan otomatis diisi oleh router saat halaman dimuat.

### 9.3 Aset Pendukung yang Wajib Disalin

| Berkas | Sumber | Keterangan |
|--------|--------|------------|
| `Nadi bayang.png` | `public/images/Nadi bayang.png` | Logo utama (favicon + header) |
| `kecelawa.png` | `public/images/animals/kecelawa.png` | (Opsional) Ikon mode gelap |
| `elang.png` | `public/images/animals/elang.png` | (Opsional) Ikon mode siang |

---

### 9.4 Kode HTML — `login.html` (Halaman Login Hotspot)

```html
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Hotspot — Nadi Bayang</title>
    <link rel="icon" href="Nadi bayang.png" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=JetBrains+Mono:wght@400;500;600&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root {
            --nadi-ink: #05060a;
            --nadi-coal: #0a0c12;
            --nadi-panel: #10131c;
            --nadi-line: #222836;
            --nadi-fog: #8b93a7;
            --nadi-bone: #f4f0e6;
            --nadi-sand: #e6dcc8;
            --nadi-acid: #b8ff3c;
            --nadi-spark: #ff3d81;
            --nadi-sky: #38e8ff;
            --nadi-ember: #ff7a3c;
            --nadi-amber: #f4b53f;
            --nadi-moss: #6fae3a;
        }
        .dark { color-scheme: dark; }
        body {
            font-family: 'Space Grotesk', sans-serif;
            background-color: #f4f0e6;
            color: #475569;
        }
        .dark body {
            background-color: #05060a;
            color: #f4f0e6;
        }
        .font-display { font-family: 'Bebas Neue', sans-serif; }
        .font-mono { font-family: 'JetBrains Mono', monospace; }
        .text-nadi-ink { color: #05060a; }
        .text-nadi-bone { color: #f4f0e6; }
        .text-nadi-acid { color: #b8ff3c; }
        .text-nadi-moss { color: #6fae3a; }
        .text-nadi-fog { color: #8b93a7; }
        .text-nadi-spark { color: #ff3d81; }
        .text-nadi-sky { color: #38e8ff; }
        .text-nadi-amber { color: #f4b53f; }
        .bg-nadi-bone { background-color: #f4f0e6; }
        .bg-nadi-ink { background-color: #05060a; }
        .bg-nadi-acid { background-color: #b8ff3c; }
        .bg-nadi-panel { background-color: #10131c; }
        .border-nadi-acid { border-color: #b8ff3c; }
        .dark .border-nadi-acid { border-color: #b8ff3c; }
        .shadow-panel {
            box-shadow: 0 24px 70px -36px rgba(3, 6, 12, 0.85);
        }
        .dark .shadow-panel {
            box-shadow: 0 24px 70px -36px rgba(3, 6, 12, 0.95);
        }
        .nb-kicker {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.688rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.22em;
            color: #94a3b8;
        }
        .dark .nb-kicker { color: #8b93a7; }
        .nb-kicker::before {
            content: '';
            display: inline-block;
            height: 0.375rem;
            width: 0.375rem;
            border-radius: 9999px;
            background-color: #6fae3a;
            box-shadow: 0 0 12px rgba(184, 255, 60, 0.8);
        }
        .dark .nb-kicker::before { background-color: #b8ff3c; }
        .nb-heading {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 1.875rem;
            font-weight: normal;
            line-height: 1;
            text-transform: uppercase;
            letter-spacing: 0.02em;
            color: #1e293b;
        }
        .dark .nb-heading { color: #f4f0e6; }
        .nb-label {
            display: block;
            margin-bottom: 0.375rem;
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.625rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.18em;
            color: #94a3b8;
        }
        .dark .nb-label { color: #8b93a7; }
        .nb-input {
            width: 100%;
            border-radius: 0.75rem;
            border: 1px solid rgba(148, 163, 184, 0.09);
            background-color: rgba(255, 255, 255, 0.85);
            padding: 0.875rem 1rem;
            font-size: 0.875rem;
            color: #1e293b;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .dark .nb-input {
            border-color: rgba(255, 255, 255, 0.1);
            background-color: rgba(5, 6, 10, 0.6);
            color: #f4f0e6;
        }
        .nb-input::placeholder { color: #94a3b8; }
        .dark .nb-input::placeholder { color: #8b93a7; }
        .nb-input:focus {
            border-color: #6fae3a;
            box-shadow: 0 0 0 2px rgba(184, 255, 60, 0.25);
        }
        .dark .nb-input:focus {
            border-color: #b8ff3c;
            box-shadow: 0 0 0 2px rgba(184, 255, 60, 0.12);
        }
        .nb-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            border-radius: 0.75rem;
            padding: 0.625rem 1rem;
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            outline: none;
            border: none;
        }
        .nb-btn--primary {
            background-color: #05060a;
            color: #f4f0e6;
            box-shadow: 0 10px 15px -3px rgba(5, 6, 10, 0.2);
        }
        .dark .nb-btn--primary {
            background-color: #b8ff3c;
            color: #05060a;
        }
        .nb-btn--primary:hover {
            background-color: #1e293b;
        }
        .dark .nb-btn--primary:hover { background-color: #d4ff66; }
        .nb-btn--ghost {
            border: 1px solid rgba(148, 163, 184, 0.09);
            background-color: rgba(255, 255, 255, 0.6);
            color: #475569;
        }
        .dark .nb-btn--ghost {
            border: 1px solid rgba(255, 255, 255, 0.15);
            background-color: rgba(255, 255, 255, 0.05);
            color: #f4f0e6;
        }
        .nb-btn--ghost:hover {
            border-color: rgba(148, 163, 184, 0.15);
            background-color: #ffffff;
        }
        .dark .nb-btn--ghost:hover {
            border-color: rgba(255, 255, 255, 0.3);
            background-color: rgba(255, 255, 255, 0.1);
        }
        .nb-btn--danger {
            background-color: #e11d48;
            color: #ffffff;
        }
        .dark .nb-btn--danger {
            background-color: #ff3d81;
            color: #05060a;
        }
        .dark .nb-btn--danger:hover { background-color: #fb7185; }
        .nb-btn--sm {
            border-radius: 0.5rem;
            padding: 0.375rem 0.75rem;
            font-size: 0.75rem;
        }
        .nb-btn--sm svg { width: 1rem; height: 1rem; }
        .nb-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            border-radius: 9999px;
            padding: 0.25rem 0.625rem;
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.625rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.14em;
        }
        .nb-badge--acid {
            background-color: rgba(184, 255, 60, 0.09);
            color: #6fae3a;
        }
        .dark .nb-badge--acid {
            background-color: rgba(184, 255, 60, 0.06);
            color: #b8ff3c;
        }
        .nb-badge--amber {
            background-color: rgba(244, 181, 63, 0.09);
            color: #d97706;
        }
        .dark .nb-badge--amber { color: #f4b53f; }
        .nb-badge--spark {
            background-color: rgba(255, 61, 129, 0.06);
            color: #e11d48;
        }
        .dark .nb-badge--spark { color: #ff3d81; }
        .nb-badge--muted {
            background-color: rgba(148, 163, 184, 0.06);
            color: #64748b;
        }
        .dark .nb-badge--muted {
            background-color: rgba(255, 255, 255, 0.05);
            color: #8b93a7;
        }
        .nb-alert {
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            border-radius: 0.75rem;
            border: 1px solid;
            padding: 0.75rem 1rem;
            font-size: 0.875rem;
        }
        .nb-alert--error {
            border-color: rgba(251, 113, 133, 0.3);
            background-color: rgba(251, 113, 133, 0.1);
            color: #991b1b;
        }
        .dark .nb-alert--error { color: #fca5a5; }
        .nb-alert--info {
            border-color: rgba(56, 232, 255, 0.3);
            background-color: rgba(56, 232, 255, 0.1);
            color: #0c4a6e;
        }
        .dark .nb-alert--info { color: #67e8f9; }
        .nb-portal-card {
            position: relative;
            overflow: hidden;
            border-radius: 1.5rem;
            border: 1px solid rgba(148, 163, 184, 0.09);
            background-color: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(12px);
        }
        .dark .nb-portal-card {
            border-color: rgba(255, 255, 255, 0.1);
            background-color: rgba(16, 19, 28, 0.85);
        }
        .nb-portal-card::before {
            content: '';
            position: absolute;
            inset-x: 0;
            top: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(184, 255, 60, 0.9), rgba(255, 61, 129, 0.7), transparent);
        }
        .nb-logo-container {
            display: inline-flex;
            height: 3rem;
            width: 3rem;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            border-radius: 0.75rem;
            border: 1px solid;
            padding: 0.25rem;
            background-color: rgba(244, 240, 230, 0.8);
            border-color: rgba(148, 163, 184, 0.09);
        }
        .dark .nb-logo-container {
            background-color: rgba(255, 255, 255, 0.05);
            border-color: rgba(255, 255, 255, 0.1);
        }
        .nb-logo-img {
            height: 2.25rem;
            width: 2.25rem;
            object-fit: contain;
        }
        .dark .nb-logo-img {
            filter: drop-shadow(0 0 10px rgba(184, 255, 60, 0.5));
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.001ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.001ms !important;
            }
        }
    </style>
</head>
<body class="min-h-screen flex flex-col justify-between px-4 py-6 sm:px-6 lg:px-8">

    <!-- Animal stage placeholder (optional, MikroTik may not support animations) -->
    <!-- <div class="fixed inset-0 z-0 pointer-events-none" aria-hidden="true"></div> -->

    <div class="relative z-10 flex min-h-screen flex-col justify-between">
        <header class="mx-auto flex w-full max-w-3xl items-center justify-between gap-3">
            <a href="#" class="focus:outline-none">
                <div class="inline-flex items-center gap-3">
                    <div class="relative flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-xl border p-1 nb-logo-container">
                        <img src="Nadi bayang.png" alt="Nadi Bayang" class="h-9 w-9 object-contain nb-logo-img">
                        <span class="absolute -bottom-0.5 -right-0.5 h-2.5 w-2.5 rounded-full border-2 border-nadi-ink bg-nadi-acid dark:border-nadi-acid dark:bg-nadi-acid"></span>
                    </div>
                    <div class="leading-tight">
                        <div class="font-display text-xl uppercase tracking-[0.08em] text-slate-900 dark:text-nadi-bone">
                            Nadi <span class="text-nadi-moss dark:text-nadi-acid">Bayang</span>
                        </div>
                        <div class="font-mono text-[10px] uppercase tracking-[0.18em] text-slate-500 dark:text-nadi-fog">
                            Hotspot Captive Portal
                        </div>
                    </div>
                </div>
            </a>
            <div class="flex items-center gap-2">
                <span class="nb-kicker">Gerbang Jaringan Nadi Bayang</span>
                <span class="nb-badge nb-badge--amber">Mode Pratinjau UI</span>
            </div>
        </header>

        <main class="mx-auto my-8 w-full max-w-lg">
            <div class="nb-portal-card p-6 sm:p-8">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                    <span class="nb-kicker">Gerbang Jaringan Nadi Bayang</span>
                    <span class="nb-badge nb-badge--amber">Mode Pratinjau UI</span>
                </div>

                <h1 class="nb-heading mt-3">Login Hotspot</h1>
                <p class="mt-1.5 text-sm text-slate-600 dark:text-nadi-fog">
                    Masukkan username dan kata sandi voucher hotspot untuk membuka akses internet.
                </p>

                <!-- Info pesan dari MikroTik: $(error) atau $(chap-id) -->
                <div id="portal-notice" class="mt-4 nb-alert nb-alert--info hidden">
                    <span id="portal-notice-text">Selamat datang di Nadi Bayang Hotspot.</span>
                </div>

                <div id="portal-error" class="mt-4 nb-alert nb-alert--error hidden">
                    <span id="portal-error-text">Username atau kata sandi salah.</span>
                </div>

                <form id="login-form" class="mt-6 space-y-4" action="$(link-login-only)" method="post">
                    <input type="hidden" name="username" value="">
                    <input type="hidden" name="password" value="">
                    <input type="hidden" name="dst" value="">
                    <input type="hidden" name="popup" value="true">

                    <div>
                        <label for="portal-username" class="nb-label">Username / Kode Voucher</label>
                        <input
                            id="portal-username"
                            type="text"
                            name="username"
                            class="nb-input"
                            placeholder="Contoh: bayang-rpl01"
                            autocomplete="username"
                            required
                        >
                    </div>

                    <div>
                        <label for="portal-password" class="nb-label">Kata Sandi / PIN</label>
                        <input
                            id="portal-password"
                            type="password"
                            name="password"
                            class="nb-input"
                            placeholder="Masukkan kata sandi"
                            autocomplete="current-password"
                            required
                        >
                    </div>

                    <!-- Info IP/MAC yang terdeteksi MikroTik: $(ip), $(mac) -->
                    <div id="client-info" class="rounded-xl border border-slate-900/10 bg-slate-900/5 px-3.5 py-2.5 font-mono text-[11px] text-slate-600 dark:border-white/10 dark:bg-black/25 dark:text-nadi-fog hidden">
                        <div>IP Terdetekri: <span id="client-ip">$(ip)</span></div>
                        <div>MAC Terdetekri: <span id="client-mac">$(mac)</span></div>
                    </div>

                    <button type="submit" class="nb-btn nb-btn--primary w-full">
                        Hubungkan ke Hotspot
                    </button>

                    <div class="pt-1 text-center">
                        <a href="$(link-login)" class="nb-btn nb-btn--ghost nb-btn--sm w-full">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M19 12H5m7-7-7 7 7 7"/>
                            </svg>
                            <span>Kembali ke Dashboard</span>
                        </a>
                    </div>
                </form>
            </div>
        </main>

        <footer class="mx-auto flex w-full max-w-3xl flex-wrap items-center justify-between gap-2 text-xs text-slate-500 dark:text-nadi-fog">
            <span>Jalur Akses Pengguna Hotspot · Terpisah dari Panel Administrator</span>
            <div class="flex items-center gap-3">
                <a href="#" class="text-nadi-moss hover:text-nadi-ink dark:text-nadi-acid dark:hover:text-nadi-bone underline underline-offset-4">Beranda</a>
                <a href="#" class="text-nadi-moss hover:text-nadi-ink dark:text-nadi-acid dark:hover:text-nadi-bone underline underline-offset-4">Login Staf / Admin</a>
            </div>
        </footer>
    </div>

    <script>
        // MikroTik hotspot placeholder injection example:
        // Jika $(error) tidak kosong, tampilkan alert error
        var errorMsg = '$(error)';
        if (errorMsg && errorMsg !== '$(error)') {
            var errBox = document.getElementById('portal-error');
            var errText = document.getElementById('portal-error-text');
            if (errBox && errText) {
                errText.textContent = errorMsg;
                errBox.classList.remove('hidden');
            }
        }

        var noticeMsg = '$(chap-id)';
        if (noticeMsg && noticeMsg !== '$(chap-id)') {
            var noticeBox = document.getElementById('portal-notice');
            var noticeText = document.getElementById('portal-notice-text');
            if (noticeBox && noticeText) {
                noticeText.textContent = noticeMsg;
                noticeBox.classList.remove('hidden');
            }
        }

        // Tampilkan info IP/MAC jika tersedia
        var clientIp = '$(ip)';
        var clientMac = '$(mac)';
        var clientInfo = document.getElementById('client-info');
        if (clientInfo && (clientIp !== '$(ip)' || clientMac !== '$(mac)')) {
            var ipEl = document.getElementById('client-ip');
            var macEl = document.getElementById('client-mac');
            if (ipEl && clientIp !== '$(ip)') ipEl.textContent = clientIp;
            if (macEl && clientMac !== '$(mac)') macEl.textContent = clientMac;
            clientInfo.classList.remove('hidden');
        }
    </script>
</body>
</html>
```

---

### 9.5 Kode HTML — `status.html` (Halaman Status & Informasi Pengguna)

```html
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status Hotspot — Nadi Bayang</title>
    <link rel="icon" href="Nadi bayang.png" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=JetBrains+Mono:wght@400;500;600&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root {
            --nadi-ink: #05060a;
            --nadi-coal: #0a0c12;
            --nadi-panel: #10131c;
            --nadi-line: #222836;
            --nadi-fog: #8b93a7;
            --nadi-bone: #f4f0e6;
            --nadi-sand: #e6dcc8;
            --nadi-acid: #b8ff3c;
            --nadi-spark: #ff3d81;
            --nadi-sky: #38e8ff;
            --nadi-ember: #ff7a3c;
            --nadi-amber: #f4b53f;
            --nadi-moss: #6fae3a;
        }
        .dark { color-scheme: dark; }
        body {
            font-family: 'Space Grotesk', sans-serif;
            background-color: #f4f0e6;
            color: #475569;
        }
        .dark body {
            background-color: #05060a;
            color: #f4f0e6;
        }
        .font-display { font-family: 'Bebas Neue', sans-serif; }
        .font-mono { font-family: 'JetBrains Mono', monospace; }
        .text-nadi-ink { color: #05060a; }
        .text-nadi-bone { color: #f4f0e6; }
        .text-nadi-acid { color: #b8ff3c; }
        .text-nadi-moss { color: #6fae3a; }
        .text-nadi-fog { color: #8b93a7; }
        .text-nadi-spark { color: #ff3d81; }
        .text-nadi-sky { color: #38e8ff; }
        .text-nadi-amber { color: #f4b53f; }
        .bg-nadi-bone { background-color: #f4f0e6; }
        .bg-nadi-ink { background-color: #05060a; }
        .bg-nadi-acid { background-color: #b8ff3c; }
        .bg-nadi-panel { background-color: #10131c; }
        .border-nadi-acid { border-color: #b8ff3c; }
        .dark .border-nadi-acid { border-color: #b8ff3c; }
        .shadow-panel {
            box-shadow: 0 24px 70px -36px rgba(3, 6, 12, 0.85);
        }
        .dark .shadow-panel {
            box-shadow: 0 24px 70px -36px rgba(3, 6, 12, 0.95);
        }
        .nb-kicker {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.688rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.22em;
            color: #94a3b8;
        }
        .dark .nb-kicker { color: #8b93a7; }
        .nb-kicker::before {
            content: '';
            display: inline-block;
            height: 0.375rem;
            width: 0.375rem;
            border-radius: 9999px;
            background-color: #6fae3a;
            box-shadow: 0 0 12px rgba(184, 255, 60, 0.8);
        }
        .dark .nb-kicker::before { background-color: #b8ff3c; }
        .nb-heading {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 1.875rem;
            font-weight: normal;
            line-height: 1;
            text-transform: uppercase;
            letter-spacing: 0.02em;
            color: #1e293b;
        }
        .dark .nb-heading { color: #f4f0e6; }
        .nb-label {
            display: block;
            margin-bottom: 0.375rem;
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.625rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.18em;
            color: #94a3b8;
        }
        .dark .nb-label { color: #8b93a7; }
        .nb-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            border-radius: 9999px;
            padding: 0.25rem 0.625rem;
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.625rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.14em;
        }
        .nb-badge--acid {
            background-color: rgba(184, 255, 60, 0.09);
            color: #6fae3a;
        }
        .dark .nb-badge--acid {
            background-color: rgba(184, 255, 60, 0.06);
            color: #b8ff3c;
        }
        .nb-badge--amber {
            background-color: rgba(244, 181, 63, 0.09);
            color: #d97706;
        }
        .dark .nb-badge--amber { color: #f4b53f; }
        .nb-badge--sky {
            background-color: rgba(56, 232, 255, 0.09);
            color: #0c4a6e;
        }
        .dark .nb-badge--sky { color: #67e8f9; }
        .nb-badge--muted {
            background-color: rgba(148, 163, 184, 0.06);
            color: #64748b;
        }
        .dark .nb-badge--muted {
            background-color: rgba(255, 255, 255, 0.05);
            color: #8b93a7;
        }
        .nb-dot {
            display: inline-block;
            height: 0.375rem;
            width: 0.375rem;
            border-radius: 9999px;
        }
        .animate-pulse {
            animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
        .nb-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            border-radius: 0.75rem;
            padding: 0.625rem 1rem;
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            outline: none;
            border: none;
        }
        .nb-btn--primary {
            background-color: #05060a;
            color: #f4f0e6;
        }
        .dark .nb-btn--primary {
            background-color: #b8ff3c;
            color: #05060a;
        }
        .nb-btn--primary:hover {
            background-color: #1e293b;
        }
        .dark .nb-btn--primary:hover { background-color: #d4ff66; }
        .nb-btn--ghost {
            border: 1px solid rgba(148, 163, 184, 0.09);
            background-color: rgba(255, 255, 255, 0.6);
            color: #475569;
        }
        .dark .nb-btn--ghost {
            border: 1px solid rgba(255, 255, 255, 0.15);
            background-color: rgba(255, 255, 255, 0.05);
            color: #f4f0e6;
        }
        .nb-btn--ghost:hover {
            border-color: rgba(148, 163, 184, 0.15);
            background-color: #ffffff;
        }
        .dark .nb-btn--ghost:hover {
            border-color: rgba(255, 255, 255, 0.3);
            background-color: rgba(255, 255, 255, 0.1);
        }
        .nb-btn--soft {
            background-color: rgba(148, 163, 184, 0.05);
            color: #475569;
        }
        .dark .nb-btn--soft {
            background-color: rgba(255, 255, 255, 0.05);
            color: #f4f0e6;
        }
        .nb-btn--soft:hover {
            background-color: rgba(148, 163, 184, 0.1);
        }
        .dark .nb-btn--soft:hover { background-color: rgba(255, 255, 255, 0.1); }
        .nb-btn--danger {
            background-color: #e11d48;
            color: #ffffff;
        }
        .dark .nb-btn--danger {
            background-color: #ff3d81;
            color: #05060a;
        }
        .dark .nb-btn--danger:hover { background-color: #fb7185; }
        .nb-btn--sm {
            border-radius: 0.5rem;
            padding: 0.375rem 0.75rem;
            font-size: 0.75rem;
        }
        .nb-btn--sm svg { width: 1rem; height: 1rem; }
        .nb-portal-card {
            position: relative;
            overflow: hidden;
            border-radius: 1.5rem;
            border: 1px solid rgba(148, 163, 184, 0.09);
            background-color: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(12px);
        }
        .dark .nb-portal-card {
            border-color: rgba(255, 255, 255, 0.1);
            background-color: rgba(16, 19, 28, 0.85);
        }
        .nb-portal-card::before {
            content: '';
            position: absolute;
            inset-x: 0;
            top: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(184, 255, 60, 0.9), rgba(255, 61, 129, 0.7), transparent);
        }
        .nb-logo-container {
            display: inline-flex;
            height: 3rem;
            width: 3rem;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            border-radius: 0.75rem;
            border: 1px solid;
            padding: 0.25rem;
            background-color: rgba(244, 240, 230, 0.8);
            border-color: rgba(148, 163, 184, 0.09);
        }
        .dark .nb-logo-container {
            background-color: rgba(255, 255, 255, 0.05);
            border-color: rgba(255, 255, 255, 0.1);
        }
        .nb-logo-img {
            height: 2.25rem;
            width: 2.25rem;
            object-fit: contain;
        }
        .dark .nb-logo-img {
            filter: drop-shadow(0 0 10px rgba(184, 255, 60, 0.5));
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.001ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.001ms !important;
            }
            .animate-pulse { animation: none !important; }
        }
    </style>
</head>
<body class="min-h-screen flex flex-col justify-between px-4 py-6 sm:px-6 lg:px-8">

    <div class="relative z-10 flex min-h-screen flex-col justify-between">
        <header class="mx-auto flex w-full max-w-3xl items-center justify-between gap-3">
            <a href="$(link-login)" class="focus:outline-none">
                <div class="inline-flex items-center gap-3">
                    <div class="relative flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-xl border p-1 nb-logo-container">
                        <img src="Nadi bayang.png" alt="Nadi Bayang" class="h-9 w-9 object-contain nb-logo-img">
                        <span class="absolute -bottom-0.5 -right-0.5 h-2.5 w-2.5 rounded-full border-2 border-nadi-ink bg-nadi-acid dark:border-nadi-acid dark:bg-nadi-acid"></span>
                    </div>
                    <div class="leading-tight">
                        <div class="font-display text-xl uppercase tracking-[0.08em] text-slate-900 dark:text-nadi-bone">
                            Nadi <span class="text-nadi-moss dark:text-nadi-acid">Bayang</span>
                        </div>
                        <div class="font-mono text-[10px] uppercase tracking-[0.18em] text-slate-500 dark:text-nadi-fog">
                            Hotspot Captive Portal
                        </div>
                    </div>
                </div>
            </a>
            <div class="flex items-center gap-2">
                <a href="#" class="nb-btn nb-btn--ghost nb-btn--sm">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M19 12H5m7-7-7 7 7 7"/>
                    </svg>
                    <span>Dashboard</span>
                </a>
                <!-- Theme toggle placeholder (MikroTik does not support JS theme toggle natively) -->
                <span class="nb-badge nb-badge--acid">
                    <span class="nb-dot bg-nadi-moss dark:bg-nadi-acid animate-pulse"></span>
                    Terhubung
                </span>
                <span class="nb-badge nb-badge--amber">Mode Pratinjau UI</span>
            </div>
        </header>

        <main class="mx-auto my-8 w-full max-w-lg">
            <div class="nb-portal-card p-6 sm:p-8">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                    <div class="inline-flex items-center gap-2">
                        <span class="nb-badge nb-badge--acid">
                            <span class="nb-dot bg-nadi-moss dark:bg-nadi-acid animate-pulse"></span>
                            Terhubung
                        </span>
                        <span class="nb-badge nb-badge--amber">Mode Pratinjau UI</span>
                    </div>

                    <button type="button" onclick="location.reload()" class="nb-btn nb-btn--ghost nb-btn--sm">
                        Segarkan
                    </button>
                </div>

                <h1 class="nb-heading mt-4">$(username)</h1>
                <p class="mt-1 text-sm text-slate-600 dark:text-nadi-fog">
                    Profil layanan: <span class="font-mono font-semibold text-slate-900 dark:text-nadi-bone">$(profile)</span>
                </p>

                <dl class="mt-6 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="rounded-xl border border-slate-900/10 bg-white/70 p-3.5 dark:border-white/10 dark:bg-white/[0.03]">
                        <dt class="nb-label">IP Address</dt>
                        <dd class="font-mono text-sm font-semibold text-slate-900 dark:text-nadi-bone">$(ip)</dd>
                    </div>

                    <div class="rounded-xl border border-slate-900/10 bg-white/70 p-3.5 dark:border-white/10 dark:bg-white/[0.03]">
                        <dt class="nb-label">MAC Address</dt>
                        <dd class="font-mono text-sm font-semibold text-slate-900 dark:text-nadi-bone">$(mac)</dd>
                    </div>

                    <div class="rounded-xl border border-slate-900/10 bg-white/70 p-3.5 dark:border-white/10 dark:bg-white/[0.03]">
                        <dt class="nb-label">Uptime Berjalan</dt>
                        <dd class="font-mono text-sm font-semibold text-slate-900 dark:text-nadi-bone">$(uptime)</dd>
                        <div class="mt-0.5 font-mono text-[11px] text-slate-500 dark:text-nadi-fog">
                            Login: $(login-time)
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-900/10 bg-white/70 p-3.5 dark:border-white/10 dark:bg-white/[0.03]">
                        <dt class="nb-label">Sisa Durasi Akses</dt>
                        <dd class="font-mono text-sm font-semibold text-nadi-moss dark:text-nadi-acid">$(time-left)</dd>
                        <div class="mt-0.5 font-mono text-[11px] text-slate-500 dark:text-nadi-fog">
                            s/d $(expires-after)
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-900/10 bg-white/70 p-3.5 dark:border-white/10 dark:bg-white/[0.03]">
                        <dt class="nb-label">Download (RX)</dt>
                        <dd class="font-mono text-sm font-semibold text-slate-900 dark:text-nadi-bone">$(bytes-in-nice)</dd>
                        <div class="mt-0.5 font-mono text-[11px] text-slate-500 dark:text-nadi-fog">
                            Kecepatan: $(rate-bytes-in-nice)
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-900/10 bg-white/70 p-3.5 dark:border-white/10 dark:bg-white/[0.03]">
                        <dt class="nb-label">Upload (TX)</dt>
                        <dd class="font-mono text-sm font-semibold text-slate-900 dark:text-nadi-bone">$(bytes-out-nice)</dd>
                        <div class="mt-0.5 font-mono text-[11px] text-slate-500 dark:text-nadi-fog">
                            Kecepatan: $(rate-bytes-out-nice)
                        </div>
                    </div>
                </dl>

                <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-slate-900/10 pt-5 dark:border-white/10">
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="$(link-orig)" class="nb-btn nb-btn--soft nb-btn--sm">
                            Lanjutkan ke Tujuan →
                        </a>
                    </div>

                    <button type="button" onclick="location.href='$(link-logout)'" class="nb-btn nb-btn--danger">
                        Putuskan Koneksi
                    </button>
                </div>

                <div class="mt-3 font-mono text-[11px] text-slate-500 dark:text-nadi-fog">
                    ID Sesi: $(session-id)
                </div>
            </div>
        </main>

        <footer class="mx-auto flex w-full max-w-3xl flex-wrap items-center justify-between gap-2 text-xs text-slate-500 dark:text-nadi-fog">
            <span>Jalur Akses Pengguna Hotspot · Terpisah dari Panel Administrator</span>
            <div class="flex items-center gap-3">
                <a href="#" class="text-nadi-moss hover:text-nadi-ink dark:text-nadi-acid dark:hover:text-nadi-bone underline underline-offset-4">Beranda</a>
                <a href="$(link-logout)" class="text-nadi-moss hover:text-nadi-ink dark:text-nadi-acid dark:hover:text-nadi-bone underline underline-offset-4">Keluar</a>
            </div>
        </footer>
    </div>
</body>
</html>
```

---

### 9.6 Daftar Variabel Placeholder MikroTik yang Digunakan

| Placeholder | Keterangan |
|-------------|------------|
| `$(username)` | Nama pengguna hotspot |
| `$(password)` | Kata sandi pengguna (hanya login form) |
| `$(error)` | Pesan error login (username salah, dll.) |
| `$(chap-id)` | ID challenge MikroTik (untuk notifikasi) |
| `$(ip)` | Alamat IP pengguna |
| `$(mac)` | Alamat MAC pengguna |
| `$(uptime)` | Waktu sesi berjalan |
| `$(login-time)` | Waktu login |
| `$(time-left)` | Sisa durasi akses |
| `$(expires-after)` | Waktu kedaluwarsa akses |
| `$(bytes-in-nice)` | Total download (format terbaca) |
| `$(bytes-out-nice)` | Total upload (format terbaca) |
| `$(rate-bytes-in-nice)` | Kecepatan download saat ini |
| `$(rate-bytes-out-nice)` | Kecepatan upload saat ini |
| `$(session-id)` | ID sesi unik |
| `$(link-login)` | URL login MikroTik |
| `$(link-login-only)` | URL login hanya (tanpa redirect) |
| `$(link-logout)` | URL logout / putuskan koneksi |
| `$(link-orig)` | URL tujuan asli sebelum diarahkan ke hotspot |
| `$(profile)` | Nama profil layanan pengguna |


