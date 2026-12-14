# Panduan Deployment Web & Backend API — Gym Member OA (Laravel)

Dokumen ini adalah panduan resmi untuk melakukan deployment aplikasi **Web Admin Panel, Landing Page Publik, dan REST API Mobile** (`gym-member-oa`) ke server produksi (cPanel / Shared Hosting maupun VPS).

- **Target URL Produksi Default**: `https://tubanictcode.com/gym-member`
- **Framework**: Laravel 11 (`PHP >= 8.2`)
- **Sinkronisasi Mobile**: Aplikasi Flutter (`gym_member_oa_mobile`) secara default mengakses `https://tubanictcode.com/gym-member/api` dan media di `https://tubanictcode.com/gym-member/storage`.

---

## 1. Prasyarat Server Produksi

Pastikan server hosting / VPS memenuhi seluruh kebutuhan berikut sebelum memulai:

1. **PHP**: versi `8.2`, `8.3`, atau `8.4`.
2. **Ekstensi PHP Wajib Aktif**:
   - `pdo_mysql`, `mysqli`
   - `gd` *(wajib untuk resize gambar Intervention Image v3 & generate QR Code PNG)*
   - `mbstring`, `openssl`, `fileinfo`, `ctype`, `json`, `tokenizer`, `xml`, `bcmath`, `curl`
3. **Database**: MySQL `8.0+` atau MariaDB `10.6+`.
4. **Tools & Fitur Hosting**:
   - Composer `2.x`
   - Akses **Terminal / SSH** di cPanel
   - **Cron Jobs** di cPanel *(wajib untuk scheduler auto-expire membership)*
   - **SSL / HTTPS aktif** *(wajib karena aplikasi Android memaksa koneksi HTTPS via `network_security_config.xml`)*
   - Akun **SMTP Email aktif** *(wajib untuk pengiriman kode OTP 6 digit saat registrasi member di aplikasi mobile)*

---

## 2. Struktur Folder Deployment

Terdapat dua skema penempatan file. Pilih yang sesuai dengan server klien.

### Opsi A — Deploy di Subfolder cPanel (`https://tubanictcode.com/gym-member`) — *Direkomendasikan untuk cPanel*

Jangan meletakkan seluruh source code Laravel (termasuk `.env` dan `vendor/`) langsung di dalam `public_html` agar file konfigurasi sensitif tidak bisa diakses dari browser.

```text
/home/<cpanel_user>/
├── apps/
│   └── gym-member-oa/              <-- Seluruh source code Laravel (.env, app/, vendor/, storage/)
└── public_html/
    └── gym-member/                 <-- Hanya isi folder public/ (index.php, .htaccess, assets/, symlink storage)
```

1. Salin seluruh isi folder `public/` dari `/home/<cpanel_user>/apps/gym-member-oa/public/` ke `/home/<cpanel_user>/public_html/gym-member/`.
2. Ubah `/home/<cpanel_user>/public_html/gym-member/index.php` agar mengarah ke folder aplikasi:

```php
<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

if (file_exists($maintenance = __DIR__.'/../../apps/gym-member-oa/storage/framework/maintenance.php')) {
    require $maintenance;
}

require __DIR__.'/../../apps/gym-member-oa/vendor/autoload.php';

(require_once __DIR__.'/../../apps/gym-member-oa/bootstrap/app.php')
    ->handleRequest(Request::capture());
```

3. Pastikan `/home/<cpanel_user>/public_html/gym-member/.htaccess` memuat `RewriteBase` dan penerusan header `Authorization` (wajib untuk Laravel Sanctum Bearer Token):

```apache
<IfModule mod_rewrite.c>
    <IfModule mod_negotiation.c>
        Options -MultiViews -Indexes
    </IfModule>

    RewriteEngine On
    RewriteBase /gym-member/

    # Handle Authorization Header (WAJIB untuk API Sanctum Flutter)
    RewriteCond %{HTTP:Authorization} .
    RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]

    # Handle X-XSRF-Token Header
    RewriteCond %{HTTP:x-xsrf-token} .
    RewriteRule .* - [E=HTTP_XSRF_TOKEN:%{HTTP:XSRF-Token}]

    # Redirect Trailing Slashes If Not A Folder...
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_URI} (.+)/$
    RewriteRule ^ %1 [L,R=301]

    # Send Requests To Front Controller...
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteRule ^ index.php [L]
</IfModule>
```

### Opsi B — Deploy di Subdomain / VPS (Document Root langsung ke `/public`)

Jika menggunakan subdomain khusus (mis. `https://gym.domainklien.com`) atau VPS (Nginx/Apache):
- Arahkan **Document Root** web server langsung ke `/path/to/gym-member-oa/public`.
- Tidak perlu memindahkan `public/` atau mengedit `index.php`.

---

## 3. Langkah Deployment Step-by-Step

### Langkah 1 — Siapkan Database MySQL di cPanel
1. Buka menu **MySQL® Databases** di cPanel.
2. Buat database baru (contoh: `<cpanel_user>_gym_member`).
3. Buat user database baru dengan password kuat.
4. Hubungkan (*Add User to Database*) dengan **ALL PRIVILEGES**.

### Langkah 2 — Upload / Clone Source Code & Install Dependensi
Masuk ke **Terminal cPanel / SSH**:

```bash
mkdir -p ~/apps
cd ~/apps
git clone <URL_REPO_LARAVEL> gym-member-oa
cd gym-member-oa

# Pastikan di branch main terbaru
git checkout main
git pull origin main

# Install dependensi produksi (tanpa dev dependencies)
composer install --no-dev --optimize-autoloader
```

> **Jika server tidak punya Composer / Git**: Jalankan `composer install --no-dev --optimize-autoloader` di komputer lokal, arsipkan menjadi `.zip` (kecualikan `.env`, `.git`, `node_modules`, dan `storage/logs/*.log`), lalu upload & ekstrak ke `~/apps/gym-member-oa`.

### Langkah 3 — Konfigurasi File `.env` Produksi
Salin `.env.example` menjadi `.env`, lalu sesuaikan nilainya untuk produksi:

```bash
cp .env.example .env
nano .env
```

Gunakan konfigurasi produksi berikut:

```env
APP_NAME="Gym Member OA"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_TIMEZONE=Asia/Jakarta
APP_URL=https://tubanictcode.com/gym-member

APP_LOCALE=id
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=id_ID

APP_MAINTENANCE_DRIVER=file
BCRYPT_ROUNDS=12

LOG_CHANNEL=daily
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=<cpanel_user>_gym_member
DB_USERNAME=<cpanel_user>_gym_user
DB_PASSWORD="<PASSWORD_DATABASE_KUAT>"

SESSION_DRIVER=file
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_PATH=/
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

FILESYSTEM_DISK=public
CACHE_STORE=file
QUEUE_CONNECTION=sync
BROADCAST_CONNECTION=log

# WAJIB SMTP AKTIF — Registrasi member Flutter akan gagal/rollback jika email OTP gagal terkirim
MAIL_MAILER=smtp
MAIL_HOST=mail.tubanictcode.com
MAIL_PORT=465
MAIL_USERNAME=no-reply@tubanictcode.com
MAIL_PASSWORD="<PASSWORD_EMAIL_SMTP>"
MAIL_ENCRYPTION=ssl
MAIL_FROM_ADDRESS="no-reply@tubanictcode.com"
MAIL_FROM_NAME="${APP_NAME}"
```

> **Catatan Penting:**
> - **`APP_TIMEZONE=Asia/Jakarta`** wajib diset agar jadwal scheduler `00:05`, batas absensi harian/mingguan, dan timestamp invoice/laporan sesuai WIB.
> - **`APP_DEBUG=false`** wajib di produksi agar stack trace & variabel sensitif tidak bocor.
> - **`FILESYSTEM_DISK=public`** wajib diset agar foto gym, profil, bukti pembayaran, dan QR Code tersimpan di `storage/app/public/uploads/*`.

Lalu generate `APP_KEY` (khusus instalasi pertama kali):

```bash
php artisan key:generate --force
```

### Langkah 4 — Hak Akses Folder & Symlink Storage
Pastikan folder `storage` dan `bootstrap/cache` dapat ditulis oleh PHP:

```bash
chmod -R 775 storage bootstrap/cache
```

Buat symlink storage agar media & QR Code bisa diakses di `https://tubanictcode.com/gym-member/storage/...`:

- **Jika pakai Opsi B (Document Root ke `/public`)**:
  ```bash
  php artisan storage:link
  ```
- **Jika pakai Opsi A (Subfolder cPanel `public_html/gym-member`)**:
  ```bash
  ln -s /home/<cpanel_user>/apps/gym-member-oa/storage/app/public /home/<cpanel_user>/public_html/gym-member/storage
  ```

Verifikasi bahwa folder berikut bisa diakses setelah symlink dibuat:
- `uploads/user/`
- `uploads/gym/`
- `uploads/payment/`
- `uploads/review/`
- `uploads/qrcode/`

### Langkah 5 — Migrasi & Seeder Database

**Untuk Database Baru / Kosong (Instalasi Pertama):**
```bash
php artisan migrate --force
php artisan db:seed --force
```

**Untuk Database Eksisting (Upgrade dari versi lama):**
> **PERINGATAN**: JANGAN pernah menjalankan `php artisan migrate:fresh` di produksi!

```bash
# Backup database terlebih dahulu, lalu jalankan migrasi inkremental:
php artisan migrate --force
```

### Langkah 6 — Optimasi Cache Produksi
Jalankan perintah optimasi agar routing, config, dan view Blade berjalan maksimal:

```bash
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### Langkah 7 — Pasang Cron Job cPanel (Scheduler Otomatis)
Aplikasi memiliki scheduler harian pukul `00:05` WIB (`routes/console.php` -> `membership:process-lifecycle`) untuk:
1. Auto-expire membership yang melewati tanggal berlaku atau saldo kredit habis.
2. Mengirim notifikasi pengingat otomatis H-7 dan H-3 sebelum masa aktif berakhir.
3. Membersihkan sesi login kadaluarsa di `tbl_login_sessions`.

Buka menu **Cron Jobs** di cPanel, pilih **Common Settings: Once Per Minute (`* * * * *`)**, dan isi command:

```bash
/usr/local/bin/php /home/<cpanel_user>/apps/gym-member-oa/artisan schedule:run >> /dev/null 2>&1
```

*(Sesuaikan path binary PHP cPanel, misalnya `/usr/local/bin/ea-php83` jika multi-PHP aktif. Cek dengan `which php` di Terminal cPanel.)*

---

## 4. Hardening Wajib Sebelum Serah Terima ke Klien

Lakukan seluruh langkah berikut segera setelah instalasi pertama berhasil:

1. **Ganti Akun Superadmin Default**:
   - Login pertama menggunakan akun seeder `S_User`:
     - Email: `applicator@example.com`
     - Password: `password123`
   - Segera masuk ke menu **Profile** atau **User Management** untuk mengubah **email** dan **password** menggunakan kombinasi kuat (minimal 8 karakter, huruf besar, huruf kecil, angka, dan simbol).
2. **Lengkapi Identitas Brand di Menu Setting**:
   - Nama aplikasi, nomor WhatsApp aktif (otomatis terhubung ke tombol konsultasi di Landing Page), email support resmi, alamat, deskripsi.
   - Upload **Logo** dan **Favicon** resmi klien (format PNG/JPG/WebP; SVG otomatis diblokir demi keamanan).
   - Isi URL Google Play Store & App Store jika sudah tersedia.
3. **Verifikasi Proteksi File Sensitif**:
   - Buka di browser `https://tubanictcode.com/gym-member/.env` dan `https://tubanictcode.com/gym-member/.git/config` — keduanya **wajib** mengembalikan `403 Forbidden` atau `404 Not Found`.

---

## 5. Checklist Verifikasi Pasca-Deploy (Smoke Test)

Centang seluruh poin sebelum menyatakan server siap dipakai aplikasi Mobile & klien:

- [ ] **Landing Page** (`https://tubanictcode.com/gym-member/`) terbuka normal via HTTPS tanpa error CSS/JS.
- [ ] **Login Web Admin** (`/login`) berhasil masuk ke `/dashboard` dan KPI tampil tanpa error.
- [ ] **Upload Media & Storage**: Upload foto gym atau logo di Setting, pastikan gambar tampil (tidak broken image).
- [ ] **Generate QR & Invoice PDF**: Konfirmasi 1 pembayaran uji coba -> pastikan file QR muncul di `/storage/uploads/qrcode/...` dan tombol **Cetak Invoice** membuka halaman A4 dengan benar.
- [ ] **Report Export**: Buka menu **Report** -> uji tombol Export CSV dan Print PDF.
- [ ] **API Health & Auth**:
  - Uji `POST /api/auth/register` -> pastikan **email kode OTP 6 digit benar-benar masuk ke inbox** (cek juga folder Spam jika domain belum punya SPF/DKIM).
  - Uji `POST /api/auth/verifyOtp` -> akun aktif (`status = 1`).
  - Uji `POST /api/auth/login` -> kembalikan `data.token` dan `data.user.role`.
  - Uji `GET /api/profile` dengan header `Authorization: Bearer <token>` -> mengembalikan `200 OK` (bukan `401`).
- [ ] **Scheduler Manual Test**: Jalankan `php artisan membership:process-lifecycle` via Terminal cPanel dan pastikan selesai tanpa error.

---

## 6. Prosedur Update / Redeploy & Rollback

### Update Rilis Baru
```bash
cd /home/<cpanel_user>/apps/gym-member-oa

# 1. Aktifkan mode maintenance
php artisan down --retry=60

# 2. Backup database (via phpMyAdmin atau mysqldump)
mysqldump -u <DB_USER> -p <DB_NAME> > ~/backup_gym_$(date +%Y%m%d_%H%M).sql

# 3. Tarik kode terbaru & update dependensi
git pull origin main
composer install --no-dev --optimize-autoloader

# 4. Sinkronkan aset public jika ada perubahan di public/assets/
# (Khusus Opsi A subfolder cPanel)
cp -ru public/assets/* /home/<cpanel_user>/public_html/gym-member/assets/

# 5. Jalankan migrasi & segarkan cache
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 6. Buka kembali aplikasi
php artisan up
```

### Rollback Cepat
Jika terjadi kendala kritis pasca update:
1. `php artisan down`
2. Kembalikan commit sebelumnya: `git checkout <COMMIT_SEBELUMNYA>` + `composer install --no-dev --optimize-autoloader`
3. Restore backup SQL jika ada perubahan skema DB.
4. `php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan up`

---

## 7. Troubleshooting Umum cPanel

| Gejala | Penyebab Utama | Solusi |
|---|---|---|
| API selalu `401 Unauthenticated` padahal Bearer token valid | Apache/CGI cPanel memotong header `Authorization` | Pastikan blok `RewriteCond %{HTTP:Authorization} .` ada di `.htaccess` folder publik. |
| Gambar / QR Code `404 Not Found` | Symlink `storage` belum dibuat atau salah arah | Periksa `ls -la public_html/gym-member/storage`, buat ulang symlink ke `apps/gym-member-oa/storage/app/public`, dan pastikan `FILESYSTEM_DISK=public`. |
| Registrasi member mobile error `500` | Konfigurasi SMTP di `.env` salah / port diblokir | Cek `storage/logs/laravel-*.log`, pastikan `MAIL_HOST`, `MAIL_PORT` (`465` SSL atau `587` TLS), username, dan password SMTP valid. |
| Error `Class Gd` / gagal upload foto atau generate QR | Ekstensi PHP `gd` belum aktif di cPanel | Buka **Select PHP Version** di cPanel dan centang ekstensi `gd`. |
| Perubahan `.env` tidak berpengaruh | Config masih ter-cache | Jalankan `php artisan config:clear && php artisan config:cache`. |
| Error `419 Page Expired` saat login web | `APP_URL` tidak pakai `https://` atau `SESSION_DOMAIN` salah | Pastikan `APP_URL=https://tubanictcode.com/gym-member`, `SESSION_SECURE_COOKIE=true`, lalu clear cache & cookies browser. |
