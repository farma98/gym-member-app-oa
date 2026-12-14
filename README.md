# Gym Member OA (GMA) — Web Admin Panel, Landing Page & REST API

**Gym Member OA (GMA)** adalah platform aggregator keanggotaan multi-gym berbasis **Laravel 11** yang mencakup:
1. **Landing Page Publik** — Halaman promosi modern (Light/Dark Mode + Bahasa ID/EN) yang menampilkan katalog gym rekanan, paket keanggotaan, dan ulasan member secara *real-time*.
2. **Admin Panel Web (GMA)** — Dashboard operasional & keuangan, pengelolaan master data, transaksi membership & pembayaran, generate QR Code + cetak invoice PDF, absensi check-in/check-out via QR Scanner, bagi hasil mitra gym (*profit sharing*), laporan Excel/PDF, broadcast notifikasi, RBAC dinamis, audit log, serta menu **Download & Kelola APK Android**.
3. **REST API Backend (Laravel Sanctum)** — Backend terpadu untuk aplikasi mobile Flutter ([gym-member-app-mobile-oa](https://github.com/farma98/gym-member-app-mobile-oa)).

---

## Daftar Isi

- [Fitur Utama](#fitur-utama)
- [Tech Stack](#tech-stack)
- [Arsitektur Sistem](#arsitektur-sistem)
- [Struktur Direktori](#struktur-direktori)
- [Prasyarat Sistem](#prasyarat-sistem)
- [Instalasi & Setup Lokal](#instalasi--setup-lokal)
- [Role & Akun Default Seeder](#role--akun-default-seeder)
- [Menu Download & Kelola APK (Admin)](#menu-download--kelola-apk-admin)
- [Ringkasan REST API Mobile](#ringkasan-rest-api-mobile)
- [Scheduler Otomatis (Cron Job)](#scheduler-otomatis-cron-job)
- [Keamanan & Otorisasi](#keamanan--otorisasi)
- [Automated Testing](#automated-testing)
- [Deployment Produksi](#deployment-produksi)

---

## Fitur Utama

### 1. Landing Page Publik (`/`)
- Menampilkan gym rekanan aktif, paket keanggotaan (`credit` & `duration`), serta ulasan member yang sudah disetujui admin (`gr_is_approved = 1`).
- Mendukung **Light/Dark Mode** dan **Bilingual (ID / EN)** melalui dropdown preferensi pada navbar.
- Branding dinamis dari `tbl_settings` (nama brand, logo, favicon, kontak WhatsApp, serta tautan Google Play & App Store).
- Halaman error HTTP custom yang selaras dengan tema Landing Page.

### 2. Admin Panel Web (`/login` -> `/dashboard`)
- **Dashboard KPI & Analitik**:
  - Ringkasan omzet bulan ini, bagi hasil aplikasi & mitra, antrean tindakan pending (payment, review, profit), grafik transaksi/paket (ApexCharts), demografi member, dan daftar kehadiran terbaru.
- **Membership & Pembayaran**:
  - Pembuatan paket keanggotaan tipe **Duration** (masa aktif bulanan) maupun **Credit** (kuota poin + masa berlaku hari).
  - Verifikasi bukti transfer & konfirmasi pembayaran secara atomik (`PaymentConfirmationService`).
  - Generate otomatis **QR Code PNG & Base64** beserta UUID token (`m_token`) saat pembayaran dikonfirmasi `completed`.
  - **Cetak Invoice PDF A4** (`/membership_payment/invoice/{id}`) lengkap dengan kop brand, rincian paket, gym eligible, dan QR Code.
- **Absensi & QR Scanner (`/attandence`)**:
  - Check-in berbasis scan QR Code / verifikasi token (`/attandence/scanVerify`) dengan validasi periode aktif, batas kunjungan harian (`ps_daily_limit`), batas mingguan (`ps_weekly_limit`), dan saldo kredit (`ps_credit_limit`).
  - Check-out kunjungan dengan proteksi *double check-out*.
- **Profit Sharing & Payout Mitra**:
  - Kalkulasi otomatis bagi hasil aplikasi & gym rekanan (`tbl_profit_transactions`) secara idempoten saat pembayaran disetujui.
  - Manajemen status pencairan (*settlement*) ke mitra gym.
- **Laporan Operasional & Keuangan (`/report`)**:
  - 3 tab laporan terpadu (**Pembayaran/Omzet**, **Kunjungan/Attendance**, dan **Bagi Hasil/Profit**).
  - Filter rentang tanggal, cabang gym, dan status; dilengkapi **Export CSV/Excel (UTF-8 BOM streaming)** dan **Cetak / Print PDF**.
- **Moderasi Review & Notifikasi**:
  - Moderasi ulasan & rating gym (`Published` / `Unpublished`) sebelum tampil di publik & aplikasi mobile.
  - Broadcast notifikasi in-app ke seluruh member aktif atau ke pengguna tertentu.
- **Menu Download APK (`/download_apk`)**:
  - Unduh langsung file APK release Android dari panel Admin.
  - **QR Code Download** agar admin/staf dapat langsung scan dari kamera HP Android untuk mengunduh APK.
  - **Upload & Update Versi APK** langsung dari Admin Panel (khusus Admin) lengkap dengan progress bar, versi, catatan rilis, SHA-256 checksum, dan manajemen arsip file APK.
- **Master Data, RBAC & Audit Log**:
  - Master Provinsi, Kota, Gym Area (+ galeri foto & koordinat GPS), Gym Staff, Package Plan, Plan-Gym, Gym Profit, Payment Method, User, Role, Menu, Setting System, Profile, dan Log History (`tbl_audit_logs`).

### 3. REST API Mobile (`/api/*`)
- Autentikasi register + **OTP 6 digit via email SMTP**, login **Laravel Sanctum Bearer Token**, lockout 15 menit setelah 5x gagal login, dan logout revoke token.
- Endpoint lengkap untuk peran **Customer** (eksplorasi gym, paket, langganan, upload bukti bayar, QR pass, riwayat absensi, ulasan, notifikasi) dan **Admin/Staff** (verifikasi QR, check-in/check-out, konfirmasi pembayaran).

---

## Tech Stack

| Komponen | Teknologi |
|---|---|
| **Backend Framework** | PHP `^8.2`, Laravel `^11.31` |
| **API Auth** | Laravel Sanctum `^4.2` |
| **Database** | MySQL `8.0+` / MariaDB `10.6+` (SQLite untuk PHPUnit test) |
| **Admin UI** | Blade, Bootstrap 5 (GMA Theme), Alpine.js v3, jQuery, Yajra DataTables `^11.0`, ApexCharts, SweetAlert2, Toastr, Select2, Tom-Select |
| **Media & QR Code** | Intervention Image `^3.0` (GD), Chillerlan PHP QRCode `^5.0` |
| **Build Assets** | Vite `^6.0`, Tailwind CSS `^3.4` |
| **Testing** | PHPUnit `^11.0` |

---

## Arsitektur Sistem

```mermaid
flowchart TB
    Public["Visitor (Browser)\nLanding Page (ID/EN + Light/Dark)"] --> WebRoutes["routes/web.php\nSession + CheckAccess + AutoLogoutIfIdle + VerifySessionToken"]
    Admin["Admin / Mitra / Staff (Browser)\nBlade + Bootstrap 5 + Alpine.js + DataTables"] --> WebRoutes
    Mobile["Flutter Mobile App\ngym-member-app-mobile-oa"] --> ApiRoutes["routes/api.php (/api/*)\nForceJsonResponse + Sanctum + Throttle"]

    WebRoutes --> WebCtrl["Controllers/Web/C_*\n+ FormRequests"]
    ApiRoutes --> ApiCtrl["Controllers/Api/C_*\n+ FormRequests + API Resources"]

    WebCtrl --> Services["Domain Service Layer\napp/Services/*"]
    ApiCtrl --> Services

    Services --> Models["Eloquent Models (M_*)\n& Query Builder"]
    Models --> DB[("MySQL / MariaDB\ntbl_*")]
    Services --> Storage["Public Disk Storage\nstorage/app/public/uploads/*"]
```

Logika bisnis lintas Web Admin dan REST API dipusatkan di `app/Services/` (*Single Source of Truth*):
- `PaymentConfirmationService` — Konfirmasi pembayaran, kalkulasi durasi/kredit, generate QR Code, trigger profit sharing & notifikasi.
- `AttendanceCheckInService` — Check-in atomik (`lockForUpdate()`) dengan validasi limit harian/mingguan/kredit & check-out.
- `MembershipService` — Pembuatan membership + tagihan pending & verifikasi QR token ter-scope cabang.
- `AccessControlService` — RBAC dinamis (`tbl_menus`, `tbl_accesses`) & isolasi data cabang (`tbl_gym_staffs`) dengan memoisasi per-request.
- `ImageUploadService`, `ProfitSharingService`, `NotificationService`.

---

## Struktur Direktori

```text
gym-member-oa/
├── app/
│   ├── Console/Commands/       # Scheduler lifecycle membership (auto-expire & reminder H-7/H-3)
│   ├── Helpers/                # GeneralHelper.php (façade), DatatableHelper.php
│   ├── Http/
│   │   ├── Controllers/Web/    # Web Admin & Landing Controllers (C_Dashboard, C_DownloadApk, dll.)
│   │   ├── Controllers/Api/    # REST API Controllers untuk Flutter (C_Auth, C_Gym, C_Membership, dll.)
│   │   ├── Middleware/         # CheckAccess, AutoLogoutIfIdle, VerifySessionToken, RememberMe, ShareUser, ForceJsonResponse
│   │   ├── Requests/           # FormRequest validation terstruktur
│   │   └── Resources/          # API Resource transformers untuk payload Flutter
│   ├── Models/                 # Eloquent Models (prefix M_*, tabel prefix tbl_*)
│   └── Services/               # Domain Service Layer
├── database/
│   ├── migrations/             # Skema tabel tbl_*, FK hardening, indexes, & seed menu
│   └── seeders/                # S_Role, S_Province, S_City, S_User, S_Menu, S_Access, S_Setting, S_DummyTransactional
├── docs/
│   └── DEPLOYMENT_WEB.md       # Panduan lengkap deployment cPanel & VPS
├── public/assets/              # Tema Admin, CSS Landing, vendor libs, JS per modul
├── resources/views/
│   ├── components/             # Komponen Blade reusable (header, modal, detail, datatable, status)
│   ├── errors/                 # Halaman error HTTP custom (403, 404, 419, 429, 500, 503)
│   ├── layouts/                # Layout auth & home (sidebar, navbar, footer)
│   └── pages/
│       ├── landing/            # Landing page publik
│       └── home/               # Halaman per modul Admin (dashboard, membership, attandence, report, download_apk, dll.)
├── routes/
│   ├── web.php                 # Route publik & Admin Panel
│   ├── api.php                 # Route REST API Flutter (prefix nama api.*)
│   └── console.php             # Jadwal cron scheduler
├── storage/app/public/uploads/ # Media upload (user, gym, payment, review, qrcode, apk)
└── tests/                      # Unit & Feature tests (PHPUnit)
```

---

## Prasyarat Sistem

- **PHP** `>= 8.2` (disarankan PHP `8.2` / `8.3` / `8.4`)
- **Ekstensi PHP Wajib**: `pdo_mysql`, `mysqli`, `gd`, `mbstring`, `openssl`, `fileinfo`, `ctype`, `json`, `tokenizer`, `xml`, `bcmath`, `curl`
- **Composer** `2.x`
- **Database**: MySQL `8.0+` atau MariaDB `10.6+`
- **Node.js & NPM** *(opsional, hanya jika mengubah aset Vite/Tailwind)*

---

## Instalasi & Setup Lokal

1. **Clone repository & masuk ke direktori proyek**
   ```bash
   git clone https://github.com/farma98/gym-member-app-oa.git
   cd gym-member-app-oa
   ```

2. **Install dependensi PHP**
   ```bash
   composer install
   ```

3. **Salin file konfigurasi `.env` dan generate key**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Sesuaikan konfigurasi database, storage, dan timezone di `.env`**
   ```env
   APP_NAME="Gym Member OA"
   APP_URL=http://127.0.0.1:8000
   APP_TIMEZONE=Asia/Jakarta
   FILESYSTEM_DISK=public

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=db_gym_member_oa
   DB_USERNAME=root
   DB_PASSWORD=
   ```
   *(Konfigurasikan juga `MAIL_*` SMTP apabila menguji fitur registrasi OTP email pada aplikasi Flutter.)*

5. **Buat symlink storage publik**
   ```bash
   php artisan storage:link
   ```

6. **Jalankan migrasi & seeder database**
   ```bash
   php artisan migrate
   php artisan db:seed
   ```

   *(Opsional — untuk data demo lengkap berisi gym, 4 paket plan, member, pembayaran, absensi, ulasan, dan profit transaksi)*:
   ```bash
   php artisan db:seed --class=S_DummyTransactional
   ```

7. **Jalankan server pengembangan**
   ```bash
   php artisan serve
   ```
   - Landing Page: `http://127.0.0.1:8000/`
   - Login Admin Panel: `http://127.0.0.1:8000/login`

---

## Role & Akun Default Seeder

Seeder `S_Role` dan `S_User` menyediakan struktur peran berikut:

| Role | Level (`r_level`) | Akses Web Admin | Akses Mobile App |
|---|:---:|---|---|
| **Applicator** (Superadmin) | `1` | Akses penuh lintas semua modul & semua cabang gym | Admin Shell |
| **Owner / Mitra** | `2` | Akses manajemen; ter-scope per cabang bila ditugaskan di `tbl_gym_staffs` | Admin Shell |
| **Staff** | `3` | Akses operasional terbatas cabang gym + unduh APK | Admin Shell (QR Scanner) |
| **Customer** | `4` | Ditolak masuk Web Admin | Customer Shell |

**Akun Superadmin Default (`S_User`)**:
- **Email**: `applicator@example.com`
- **Password**: `password123`

> **Penting untuk Produksi**: Segera ubah email dan password akun Superadmin default setelah instalasi pertama melalui menu **Profile** atau **Management User**.

---

## Menu Download & Kelola APK (Admin)

Panel Admin menyediakan menu khusus **Download APK** (`/download_apk`) pada sidebar (dan shortcut pada navbar) untuk distribusi internal maupun ke mitra/staf:

- **Hak Akses (RBAC `download_apk`)**:
  - **Applicator & Owner (`r_level <= 2`)**: Melihat, mengunduh, mengunggah/memperbarui versi APK, serta menghapus arsip APK.
  - **Staff (`r_level == 3`)**: Melihat informasi rilis dan mengunduh APK (tidak dapat upload/hapus).
- **Lokasi Penyimpanan**: File `.apk` dan metadata `manifest.json` disimpan di `storage/app/public/uploads/apk/` (tidak ikut ter-commit ke Git).
- **Fitur Utama**:
  - Tombol **Download APK** langsung (`Content-Type: application/vnd.android.package-archive`).
  - **QR Code Download** untuk di-scan langsung menggunakan kamera HP Android.
  - Salin tautan download langsung dan **SHA-256 Checksum**.
  - Validasi unggahan ketat (ekstensi `.apk` + pemeriksaan *ZIP magic bytes* `PK\x03\x04`) & pencatatan otomatis ke `tbl_audit_logs`.
- **Konfigurasi PHP Server (untuk upload APK via Web)**: Pastikan di `php.ini` / cPanel PHP Options nilai `upload_max_filesize` dan `post_max_size` minimal `100M`–`200M` (alternatifnya file `.apk` dapat langsung diletakkan di `storage/app/public/uploads/apk/`).

---

## Ringkasan REST API Mobile

Semua endpoint API berada di bawah prefix `/api`, dipaksa merespons JSON (`ForceJsonResponse`), dan menggunakan `Authorization: Bearer <sanctum_token>` untuk route terproteksi.

| Modul | Method & Endpoint | Keterangan |
|---|---|---|
| **Auth (Publik)** | `POST /api/auth/register`, `POST /api/auth/verifyOtp`, `POST /api/auth/login` | Registrasi OTP email & login Sanctum (`throttle:30,1`) |
| **Auth & Profile** | `POST /api/auth/logout`, `GET /api/profile` | Revoke token & profil user (`role`, `province`, `city`) |
| **Gym** | `GET /api/gym/getTrendingGym`, `getGeneralGym`, `getShow/{id}`, `getExploreGym` | Daftar, detail, koordinat, galeri, & filter gym |
| **Plan** | `GET /api/plan/getCheapPlan`, `getPlan`, `getVisitPlan/{id}` | Daftar paket & gym rekanan beserta limit kunjungan |
| **Payment Method** | `GET /api/payment_method` | Daftar metode pembayaran aktif |
| **Membership** | `GET/POST /api/membership/*`, `POST /api/membership/status/{id}` | Daftar, buat, edit, hapus, & toggle status (khusus Admin) |
| **Payment & QR** | `GET/PUT/POST /api/membership_payment/*`, `GET /api/membership_payment/verify/{token}` | Tagihan, upload bukti bayar, konfirmasi Admin + QR, verifikasi token QR |
| **Attendance** | `GET /api/attandence/getAttandence`, `POST /api/attandence/store`, `POST /api/attandence/checkout/{id}` | Riwayat, check-in bervalidasi limit, & check-out |
| **Gym Review** | `GET /api/gym_review/getShowByGymId/{id}`, `POST/PUT/DELETE /api/gym_review/*` | Lihat ulasan ter-approve & kirim ulasan + foto |
| **Notification** | `GET /api/notification`, `POST /api/notification/read/{id}`, `POST /api/notification/readAll` | Daftar notifikasi, badge unread, & tandai terbaca |

---

## Scheduler Otomatis (Cron Job)

Aplikasi memiliki perintah terjadwal harian pukul **00:05 WIB** (`routes/console.php` -> `membership:process-lifecycle`) yang berfungsi untuk:
1. Auto-expire membership yang melewati tanggal berlaku (`m_end_date`) atau saldo kreditnya habis.
2. Mengirim notifikasi pengingat otomatis **H-7** dan **H-3** sebelum masa aktif berakhir.
3. Membersihkan sesi login kadaluarsa pada `tbl_login_sessions`.

Jalankan manual untuk pengujian:
```bash
php artisan membership:process-lifecycle
```

Pasang cron job di server produksi (setiap menit):
```cron
* * * * * /usr/local/bin/php /path/to/gym-member-oa/artisan schedule:run >> /dev/null 2>&1
```

---

## Keamanan & Otorisasi

- **Single-Device Session & Idle Timeout**: Middleware `VerifySessionToken` dan `AutoLogoutIfIdle` otomatis mengeluarkan sesi admin yang tidak aktif selama 15 menit.
- **RBAC Dinamis & Data Scoping Cabang**: Hak akses per menu (`a_menu`, `a_read`, `a_create`, `a_update`, `a_delete`, `a_approve`) serta isolasi data Mitra/Staff berdasarkan penugasan di `tbl_gym_staffs`.
- **Anti-IDOR & Anti Privilege Escalation**: Customer di API hanya dapat mengakses/mengubah data miliknya sendiri; konfirmasi pembayaran, toggle status membership, dan moderasi review dikunci khusus Admin.
- **Proteksi Upload & Data Sensitif**: Blokir upload SVG (anti Stored XSS), validasi magic bytes APK, penyembunyian field sensitif pada `M_User::$hidden`, enkripsi ID pada endpoint sensitif, serta pencatatan seluruh aktivitas tulis ke `tbl_audit_logs`.

---

## Automated Testing

Seluruh pengujian menggunakan database in-memory SQLite (`phpunit.xml`) sehingga aman dijalankan tanpa memengaruhi database lokal MySQL:

```bash
php artisan test
```

Cakupan pengujian saat ini (**22 tests, 361 assertions**):
- `Tests\Unit\DomainServicesTest` — Alur end-to-end service pembayaran, profit sharing, dan absensi.
- `Tests\Feature\SystemSecurityAndFlowTest` — Login web, OTP & Sanctum API, anti-IDOR, landing page, profit transaction, notifikasi, QR scan, laporan, profil, setting, gym scoping, invoice PDF, dan sinkronisasi API mobile.
- `Tests\Feature\SecurityAndHardeningAuditTest` — Proteksi FK, penyembunyian field sensitif, blokir SVG, Intervention Image v3, DataTables helper, audit log read-only, dan pruning sesi.
- `Tests\Feature\DownloadApkTest` — Akses Admin vs Staff, validasi magic bytes APK, download MIME, anti path traversal, dan hapus APK.
- `Tests\Feature\DataTableOrderingTest` & `Tests\Feature\LoginShortcutsTest`.

---

## Deployment Produksi

Panduan lengkap instalasi ke **cPanel (subfolder `public_html/gym-member`)** maupun **VPS**, konfigurasi `.htaccess` untuk header `Authorization` Sanctum, SMTP OTP, symlink storage, cron job, hardening, serta prosedur update & rollback tersedia di:

- [docs/DEPLOYMENT_WEB.md](docs/DEPLOYMENT_WEB.md)

### Repository Terkait
- **Aplikasi Mobile (Flutter)**: https://github.com/farma98/gym-member-app-mobile-oa
