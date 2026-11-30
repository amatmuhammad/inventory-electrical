# Product Requirements Document (PRD) & Perancangan Sistem
## Aplikasi Manajemen Inventaris Kontainer & Peminjaman Alat Kelistrikan (E-Inventory)

| Informasi Dokumen | Detail |
| :--- | :--- |
| **Nama Proyek** | Sistem Manajemen Inventaris Gudang & Alat Kelistrikan (E-Inventory) |
| **Versi Dokumen** | 2.2 (Laravel 13 • MySQL 8.0+ Native tanpa Redis) |
| **Tanggal** | 30 November 2026 |
| **Tech Stack Utama** | Laravel 13 (PHP 8.3/8.4+), MySQL 8.0+ (InnoDB • DB + Session/Cache/Queue), Tailwind CSS |
| **Skala Pengguna** | $\sim 50$ Pengguna Aktif (Teknisi/Staf, Admin, & Kepala Divisi) |
| **Stakeholder Utama** | Kepala Divisi Elektrikal & Kepala Divisi Gudang |

---

# BAGIAN 1: PRODUCT REQUIREMENTS DOCUMENT (PRD)

## 1.1 Latar Belakang & Tujuan
Operasional perusahaan mencakup dua alur pengelolaan aset utama: pendataan barang masuk dari kontainer (domain **Gudang**) serta pengelolaan dan peminjaman alat kelistrikan oleh sekitar $50$ teknisi/staf (domain **Elektrikal**).

Permasalahan yang ingin diselesaikan:
1. **Kurangnya transparansi pemakaian alat:** Pengguna lain kesulitan mengetahui apakah alat tersedia, siapa yang sedang meminjamnya, di mana alat digunakan, dan kapan alat akan kembali.
2. **Keterlambatan pengembalian alat:** Tidak adanya hitung mundur (*countdown*) waktu kembali dan pengingat otomatis menyebabkan alat sering melewati batas waktu peminjaman tanpa disadari.
3. **Pencatatan kontainer tidak terpusat:** Risiko selisih stok barang masuk dari kontainer dan kesulitan melacak lokasi rak penyimpanan.
4. **Kebutuhan fleksibilitas kepemimpinan (Rangkap Jabatan):** Kepala Divisi Elektrikal dan Kepala Divisi Gudang sewaktu-waktu perlu memantau atau merangkap tugas divisi lain tanpa terhambat batasan akses sistem.
5. **Keamanan akses:** Diperlukan standar autentikasi maksimal untuk mencegah penyalahgunaan akun dan menjamin akuntabilitas setiap perubahan stok.

**Tujuan Aplikasi:**
* Menyediakan platform terpadu berbasis **Laravel 13** dan **MySQL** untuk inventaris kontainer gudang dan alat kelistrikan.
* Menghadirkan transparansi penuh peminjaman alat bagi seluruh $\sim 50$ pengguna beserta **countdown tanggal kembali** dan **alert notifikasi bertahap**.
* Memberikan akses penuh lintas divisi bagi Kepala Divisi Elektrikal dan Kepala Divisi Gudang dengan pencatatan *Audit Trail* yang ketat.
* Menerapkan lapisan autentikasi dan keamanan tingkat enterprise dengan infrastruktur yang ringkas dan mudah dipelihara.

---

## 1.2 Ruang Lingkup (Scope)

### Dalam Ruang Lingkup (In-Scope)
* **Autentikasi & Keamanan Maksimal:** Login aman (Argon2id), Multi-Factor Authentication (2FA/TOTP via Laravel Fortify), dukungan Passkeys/WebAuthn, *Brute-Force Lockout*, *Session Timeout*, RBAC dinamis, dan *Immutable Audit Log*.
* **Inventaris Barang Kontainer (Gudang):** Input data kontainer, nomor segel, unggah dokumen manifest, input/import (Excel) daftar barang kontainer, pemetaan lokasi rak, dan mutasi stok.
* **Inventaris Alat Kelistrikan:** Master data alat, kode unik/QR Code, manajemen stok total vs tersedia, dan status kondisi (*Baik*, *Perlu Kalibrasi/Maintenance*, *Rusak*).
* **Sistem Peminjaman Transparan & Countdown:** Peminjaman berbasis stok *real-time*, direktori publik peminjam aktif, **hitung mundur (countdown) otomatis**, serta **alert notifikasi bertahap** (H-1, H-0/2 jam sebelum tenggat, dan eskalasi *Overdue*).
* **Monitoring Lintas Divisi:** Dashboard eksekutif terpadu dengan *Division Scope Switcher* untuk Kepala Divisi Elektrikal & Gudang, serta ekspor laporan PDF/Excel.

### Di Luar Ruang Lingkup (Out-of-Scope - Fase 1)
* Integrasi akuntansi/ERP eksternal atau pembayaran vendor ekspedisi kontainer.
* Pelacakan GPS fisik (*IoT hardware tracker*) pada masing-masing alat.

---

## 1.3 User Personas & Matriks Hak Akses (RBAC Lintas Divisi)

Sistem menggunakan pendekatan **Permission-Based Access Control** (`spatie/laravel-permission`) sehingga Kepala Divisi Elektrikal dan Kepala Divisi Gudang sama-sama memiliki izin penuh ke kedua modul guna mendukung pengawasan silang maupun skenario **rangkap jabatan**.

| Role | Estimasi User | Deskripsi & Hak Akses Utama |
| :--- | :---: | :--- |
| **Super Admin (IT)** | $1 - 2$ Orang | Mengelola konfigurasi sistem, manajemen user & role, reset 2FA, dan akses penuh seluruh *Audit Log*. |
| **Kepala Divisi Elektrikal** | $1$ Orang | Default dashboard fokus Elektrikal, namun **memiliki akses penuh ke seluruh menu Elektrikal DAN Gudang** (dapat beralih mode tampilan atau mengeksekusi aksi di kedua divisi). Menerima eskalasi notifikasi *Overdue*. |
| **Kepala Divisi Gudang** | $1$ Orang | Default dashboard fokus Gudang, namun **memiliki akses penuh ke seluruh menu Gudang DAN Elektrikal** untuk mendukung pengawasan silang dan skenario rangkap jabatan. Menerima eskalasi notifikasi *Overdue*. |
| **Staf Gudang** | $\sim 5 - 10$ Orang | Menginput/mengedit data kontainer, barang rak, mutasi gudang, serta dapat meminjam alat kelistrikan dan melihat direktori peminjam aktif. |
| **Teknisi / Staf Elektrikal** | $\sim 35 - 42$ Orang | Melihat katalog alat & barang, meminjam/mengembalikan alat kelistrikan, menerima alert countdown pribadi, serta melihat detail lengkap peminjam lain dan sisa waktunya. |

### Matriks Izin Akses (Access Control Matrix)

| Modul / Fitur | Super Admin | Kadiv Elektrikal | Kadiv Gudang | Staf Gudang | Teknisi / User Umum |
| :--- | :---: | :---: | :---: | :---: | :---: |
| Dashboard Monitoring (Gudang & Elektrikal) | Penuh | Penuh | Penuh | Terbatas | Terbatas |
| Input & Edit Kontainer / Barang Gudang | Penuh | Penuh | Penuh | Input & Edit | Hanya Lihat |
| Input & Edit Master Alat Kelistrikan | Penuh | Penuh | Penuh | Hanya Lihat | Hanya Lihat |
| Peminjaman & Pengembalian Alat | Penuh | Penuh | Penuh | Pinjam/Kembali | Pinjam/Kembali |
| Lihat Detail Peminjam, Kontak & Countdown | Ya | Ya | Ya | Ya | Ya |
| Terima Alert Countdown Pribadi | Ya | Ya | Ya | Ya | Ya |
| Terima Eskalasi Alert *Overdue* (Semua User) | Ya | Ya | Ya | Tidak | Tidak |
| Approval / Override & Hapus Data | Penuh | Penuh | Penuh | Tidak | Tidak |
| Audit Log & Manajemen Keamanan User | Penuh | Lihat Log Semua Divisi | Lihat Log Semua Divisi | Tidak | Akun Sendiri |

> **Akuntabilitas Rangkap Jabatan:** Setiap aksi yang dilakukan oleh Kepala Divisi pada modul di luar `primary_division`-nya akan secara otomatis diberi penanda `is_cross_division = true` di tabel `activity_log`.

---

## 1.4 Kebutuhan Fungsional (Functional Requirements)

### A. Modul Autentikasi & Keamanan Maksimal
* **FR-AUTH-01 (Login & Kebijakan Password Ketat):** Login menggunakan Email/NIP + Password. Password wajib minimal $10$ karakter dengan kombinasi huruf besar, huruf kecil, angka, simbol, dan pengecekan *uncompromised password* (HaveIBeenPwned API).
* **FR-AUTH-02 (Enforced 2FA & Passkeys):** Wajib mengaktifkan 2FA (TOTP Authenticator seperti Google Authenticator/Authy) untuk **Super Admin, Kadiv Elektrikal, dan Kadiv Gudang**, serta sangat direkomendasikan untuk seluruh staf. Mendukung login cepat dan aman menggunakan **Passkey / Biometrik** (WebAuthn).
* **FR-AUTH-03 (Brute-Force & Rate Limiting):** Akun terkunci otomatis selama $15$ menit setelah $5$ kali percobaan login gagal berturut-turut, disertai pengiriman email peringatan keamanan ke pemilik akun.
* **FR-AUTH-04 (Manajemen Sesi & Auto-Logout):** *Idle session timeout* otomatis setelah $30$ menit tidak aktif, daftar perangkat aktif (berbasis tabel `sessions`), dan tombol **"Logout dari Semua Perangkat"**.
* **FR-AUTH-05 (Immutable Audit Log):** Mencatat seluruh aktivitas krusial (Login, Gagal Login, Input Kontainer, Perubahan Stok, Peminjaman, Pengembalian, Akses Lintas Divisi) lengkap dengan Timestamp, IP Address, User Agent, dan JSON *Before/After*.

### B. Modul Inventaris Barang Kontainer (Gudang)
* **FR-GDG-01 (Pencatatan Kontainer Masuk):** Input Nomor Kontainer, Nomor Segel, Tanggal Kedatangan, Pemasok/Asal, Nomor Surat Jalan, Status (`DRAFT`, `VERIFIED`, `COMPLETED`), dan unggah file PDF/foto manifest.
* **FR-GDG-02 (Pendataan Barang dalam Kontainer):** Input SKU, Nama Barang, Kategori, Jumlah Awal, Sisa Stok, Satuan, Lokasi Rak/Zona (misal `Rak A-02`), dan catatan kondisi saat bongkar. Mendukung **Bulk Import Excel/CSV**.
* **FR-GDG-03 (Mutasi Stok Gudang):** Pencatatan barang keluar/masuk rak beserta penanggung jawab dan tujuan penggunaan.

### C. Modul Inventaris Alat Kelistrikan
* **FR-ELK-01 (Master Alat):** Input Kode Unik, Nama Alat, Merek/Tipe, Nomor Seri, Kategori, Total Stok, Stok Tersedia, Kondisi (`AVAILABLE`, `MAINTENANCE`, `RETIRED`), jadwal kalibrasi, dan foto alat.
* **FR-ELK-02 (QR Code Generator & Scanner):** Setiap alat memiliki QR Code siap cetak untuk mempercepat proses peminjaman dan pengembalian melalui kamera *smartphone*.

### D. Modul Peminjaman Transparan, Countdown & Alert Notifikasi
* **FR-PJM-01 (Transaksi Peminjaman Real-Time):** Pengguna memilih alat (atau scan QR), menentukan jumlah, mengisi keperluan/lokasi proyek, serta menetapkan **Tanggal & Jam Estimasi Kembali** (`return_due_at`). Stok tersedia otomatis berkurang secara atomik.
* **FR-PJM-02 (Visibilitas Publik Peminjam):** Seluruh $\sim 50$ pengguna dapat melihat halaman **"Alat Sedang Dipinjam"** maupun *drawer* detail alat yang memuat:
  * Nama lengkap peminjam & Divisi.
  * Nomor HP/WhatsApp (dengan tombol pintas *Chat WA* untuk koordinasi lapangan).
  * Lokasi penggunaan / Nama proyek.
  * Waktu mulai pinjam, batas kembali, dan **Hitung Mundur (*Countdown*) Sisa Waktu**.
* **FR-PJM-03 (Logika Hitung Mundur / Countdown Otomatis):** Sistem menghitung dan menampilkan sisa waktu peminjaman secara dinamis berdasarkan selisih `return_due_at` terhadap waktu saat ini dengan 3 kategori visual:
  * **Aman (Hijau):** Sisa waktu $> 24$ jam (contoh: `Sisa 2 Hari 5 Jam`).
  * **Mendekati Tenggat (Kuning/Oranye):** Sisa waktu $\le 24$ jam (contoh: `Sisa 5 Jam 20 Menit`).
  * **Terlambat / Overdue (Merah):** Melewati batas waktu kembali (contoh: `Terlambat 1 Hari 3 Jam`).
* **FR-PJM-04 (Sistem Alert & Notifikasi Bertahap):** Sistem secara otomatis mengirimkan pengingat ke peminjam (dan eskalasi ke Kepala Divisi) melalui **In-App Notification Center**, **Sticky Alert Banner** di dashboard peminjam, serta **Email / WhatsApp Gateway (opsional)**:
  1. **Tahap 1 — Pengingat H-1 ($24$ jam sebelum tenggat):** Alert warna kuning ke peminjam agar bersiap mengembalikan atau mengajukan perpanjangan waktu.
  2. **Tahap 2 — Pengingat H-0 ($2$ jam sebelum tenggat):** Alert prioritas tinggi ke peminjam.
  3. **Tahap 3 — Alert Keterlambatan (*Overdue*):** Saat melewati `return_due_at`, status transaksi otomatis berubah menjadi `OVERDUE`. Peminjam menerima peringatan merah (*Sticky Banner* tidak dapat dihilangkan sampai alat dikembalikan), dan **Kepala Divisi Elektrikal serta Kepala Divisi Gudang** otomatis menerima notifikasi eskalasi.
* **FR-PJM-05 (Pengembalian & Perpanjangan):** Pengembalian alat mencatat kondisi akhir (*Baik*, *Rusak*, *Hilang*), foto bukti opsional, dan mengembalikan stok secara otomatis jika kondisi baik. Peminjam juga dapat mengajukan perpanjangan waktu (*Extend Due Date*) sebelum/saat mendekati tenggat.

### E. Modul Monitoring & Pelaporan (Kepala Divisi)
* **FR-MON-01 (Dashboard Terpadu Lintas Divisi):** Menampilkan KPI Kontainer Bulan Ini, Total Alat Kelistrikan, Peminjaman Aktif, dan Daftar Peminjaman Mendekati Tenggat / *Overdue*.
* **FR-MON-02 (Division Scope Switcher):** Tombol sakelar cepat (`Semua Divisi | Gudang | Elektrikal`) bagi Kepala Divisi.
* **FR-MON-03 (Ekspor Laporan):** Ekspor laporan inventaris kontainer, stok opname, dan histori peminjaman/keterlambatan ke `.xlsx` dan `.pdf`.

---

## 1.5 Kebutuhan Non-Fungsional (NFR)
* **Keamanan:** Wajib HTTPS (TLS 1.3), password hash **Argon2id**, proteksi CSRF (`PreventRequestForgery` Laravel 13), proteksi XSS, dan enkripsi kolom sensitif (`two_factor_secret`).
* **Integritas Data:** Wajib menggunakan engine **InnoDB** pada MySQL dengan *Database Transaction* + *Pessimistic Row Locking* (`lockForUpdate()`) untuk mencegah *race condition* pada pengurangan stok.
* **Performa:** Waktu muat halaman utama dan pencarian $\le 2$ detik untuk $50$ pengguna bersamaan.
* **Mobile-First:** Antarmuka peminjaman, *countdown*, dan scan QR optimal di *smartphone* teknisi lapangan.
* **Backup:** Backup database otomatis harian (`mysqldump`) dengan retensi minimal $30$ hari.

---

# BAGIAN 2: PERANCANGAN SISTEM (LARAVEL 13 • MYSQL 8.0+ TANPA REDIS)

## 2.1 Arsitektur & Tech Stack
Untuk skala $\sim 50$ pengguna, menggunakan **Database Driver bawaan Laravel 13** di atas **MySQL 8.0+ (InnoDB)** sangat efisien, hemat sumber daya server, kompatibel dengan hampir semua VPS maupun shared hosting, dan minim *overhead* pemeliharaan tanpa perlu Redis.

* **Framework Backend:** **Laravel 13** (PHP 8.3 / 8.4+).
* **Frontend:** **Laravel + Inertia.js (React/Vue) + Tailwind CSS** atau **Livewire 3 + Alpine.js + Tailwind CSS**.
* **Database Utama:** **MySQL 8.0+ (Engine InnoDB, Charset `utf8mb4_unicode_ci`)** — mendukung penuh transaksi ACID, tipe kolom `JSON` untuk audit log, serta *row-level locking*.
* **Session, Cache, Rate Limiter & Queue (Tanpa Redis):**
  * `SESSION_DRIVER=database` — Menggunakan tabel `sessions` di MySQL untuk manajemen sesi aktif dan *Logout Other Browser Sessions*.
  * `CACHE_STORE=database` — Menggunakan tabel `cache` & `cache_locks` di MySQL untuk *Rate Limiting* (Brute-Force Protection) dan *atomic lock* Scheduler.
  * `QUEUE_CONNECTION=database` — Menggunakan tabel `jobs` & `failed_jobs` di MySQL untuk memproses pengiriman notifikasi alert secara asinkron.
* **Storage:** Local Private Storage / MinIO / S3 (untuk dokumen manifest kontainer dan foto bukti alat).
* **Paket Ekosistem Utama:**
  * `laravel/fortify` — Autentikasi headless, 2FA (TOTP), Recovery Codes, dan konfirmasi password.
  * `spatie/laravel-permission` — RBAC dinamis & izin lintas divisi.
  * `spatie/laravel-activitylog` — *Immutable Audit Trail*.
  * `maatwebsite/excel` & `barryvdh/laravel-dompdf` — Import kontainer & ekspor laporan.
  * `simplesoftwareio/simple-qrcode` — Generator QR Code alat kelistrikan.

---

## 2.2 Arsitektur Keamanan Maksimal di Laravel 13
1. **Proteksi Request & Sesi (MySQL-Backed):** Menggunakan middleware bawaan Laravel 13 `PreventRequestForgery`, cookie sesi bertipe `HttpOnly`, `Secure`, `SameSite=Lax/Strict`, dan penyimpanan sesi di tabel `sessions` MySQL agar pengguna dapat melihat daftar perangkat aktif (IP & Browser) serta melakukan *Logout dari Semua Perangkat*.
2. **Brute-Force Protection:** Konfigurasi `RateLimiter::for('login')` di `AppServiceProvider` (berjalan di atas `CACHE_STORE=database`) membatasi maksimal $5$ percobaan per kombinasi Email + IP dalam $15$ menit.
3. **Middleware Wajib 2FA (`EnsureTwoFactorEnabled`):** Memaksa pengguna dengan role `super_admin`, `kadiv_elektrikal`, dan `kadiv_gudang` menyelesaikan aktivasi 2FA sebelum dapat mengakses dashboard operasional.
4. **Concurrency Control pada Peminjaman (MySQL InnoDB Row Lock):**
   ```php
   DB::transaction(function () use ($toolId, $qty, $data) {
       // InnoDB mengunci baris alat ini sampai transaksi selesai (SELECT ... FOR UPDATE)
       $tool = ElectricalTool::where('id', $toolId)->lockForUpdate()->firstOrFail();
       if ($tool->available_stock < $qty) {
           throw new InsufficientStockException('Stok alat tidak mencukupi.');
       }
       $tool->decrement('available_stock', $qty);
       return BorrowTransaction::create($data);
   });
   ```

---

## 2.3 Perancangan Mekanisme Countdown & Scheduler Alert

Agar sistem alert berjalan akurat tanpa mengirim notifikasi ganda (*anti-spam*), tabel `borrow_transactions` dilengkapi kolom pencatat status pengingat (`reminded_h1_at`, `reminded_h0_at`, `reminded_overdue_at`).

* **Laravel Scheduler (`routes/console.php`):**
  Menjalankan command `php artisan borrows:check-due-dates` setiap **15 menit** melalui cron job server (`* * * * * php artisan schedule:run`).
* **Pemrosesan Queue (MySQL Database Queue):**
  Dijalankan menggunakan Supervisor (`php artisan queue:work database --sleep=3 --tries=3`) atau untuk server sederhana/shared hosting dapat dijadwalkan setiap menit melalui Scheduler dengan `php artisan queue:work --stop-when-empty`.
* **Alur Eksekusi Scheduler:**
  1. **Cek H-1:** Cari transaksi `status = 'BORROWED'` di mana `return_due_at <= now()->addHours(24)` DAN `reminded_h1_at IS NULL`. Kirim `BorrowDueSoonNotification` (Database + Email/WA) ke peminjam, lalu isi `reminded_h1_at = now()`.
  2. **Cek H-0 (2 Jam):** Cari transaksi `status = 'BORROWED'` di mana `return_due_at <= now()->addHours(2)` DAN `reminded_h0_at IS NULL`. Kirim `BorrowUrgentDueNotification` ke peminjam, lalu isi `reminded_h0_at = now()`.
  3. **Cek Overdue:** Cari transaksi `status = 'BORROWED'` di mana `return_due_at < now()`. Ubah `status = 'OVERDUE'`, kirim `BorrowOverdueNotification` ke peminjam, serta kirim `BorrowOverdueEscalationNotification` ke seluruh user dengan role `kadiv_elektrikal` & `kadiv_gudang`, lalu isi `reminded_overdue_at = now()`.
* **Live Countdown di Frontend:** Browser menerima timestamp ISO-8601 `return_due_at` dari server dan menjalankan interval kalkulasi per menit/detik di sisi klien (Alpine.js/React) agar tampilan hitung mundur selalu *real-time* tanpa membebani MySQL.

---

## 2.4 Perancangan Basis Data (ERD & Skema Tabel MySQL 8.0+)

> **Catatan Optimasi MySQL InnoDB:** Seluruh Primary Key menggunakan **`CHAR(36)`** dengan **UUIDv7** (atau `CHAR(26)` ULID melalui trait `HasUuids` / `HasUlids` Laravel 13) yang bersifat *time-ordered* agar *clustered index* MySQL InnoDB tetap cepat dan tidak terfragmentasi.

### Entity Relationship Diagram (ERD)
```mermaid
erDiagram
    USERS ||--o{ MODEL_HAS_ROLES : memiliki
    ROLES ||--o{ MODEL_HAS_ROLES : ditetapkan_ke
    ROLES ||--o{ ROLE_HAS_PERMISSIONS : memiliki
    PERMISSIONS ||--o{ ROLE_HAS_PERMISSIONS : terhubung
    
    USERS ||--o{ CONTAINERS : menginput
    CONTAINERS ||--o{ CONTAINER_ITEMS : berisi
    
    USERS ||--o{ BORROW_TRANSACTIONS : meminjam
    ELECTRICAL_TOOLS ||--o{ BORROW_TRANSACTIONS : dipinjam_dalam
    
    USERS ||--o{ NOTIFICATIONS : menerima
    USERS ||--o{ ACTIVITY_LOG : melakukan
```

### Struktur Tabel Utama (MySQL 8.0+ / InnoDB)

#### 1. `users`
| Kolom | Tipe Data (MySQL) | Keterangan |
| :--- | :--- | :--- |
| `id` | `CHAR(36)` (PK) | UUIDv7 (`HasUuids` Laravel 13) |
| `employee_id` | `VARCHAR(30)` UNIQUE | NIP / ID Karyawan |
| `name` | `VARCHAR(100)` | Nama lengkap (ditampilkan di info peminjam) |
| `email` | `VARCHAR(100)` UNIQUE | Email login |
| `phone_number` | `VARCHAR(20)` | Nomor HP/WhatsApp untuk koordinasi |
| `password` | `VARCHAR(255)` | Hash Argon2id |
| `two_factor_secret` | `TEXT` (Encrypted) | Secret TOTP (Laravel Fortify) |
| `two_factor_recovery_codes` | `TEXT` (Encrypted) | Kode pemulihan 2FA |
| `two_factor_confirmed_at` | `TIMESTAMP` NULL | Waktu aktivasi 2FA |
| `primary_division` | `ENUM('ELEKTRIKAL','GUDANG','UMUM')` | Divisi utama pengguna |
| `is_active` | `TINYINT(1)` DEFAULT 1 | Status aktif akun |

#### 2. `containers` & `container_items`
* **`containers`**: `id` (`CHAR(36)` PK), `container_number` (`VARCHAR(50)` UNIQUE), `seal_number` (`VARCHAR(50)`), `arrival_date` (`DATETIME`), `supplier_name` (`VARCHAR(150)`), `manifest_doc_path` (`TEXT`), `status` (`ENUM('DRAFT','VERIFIED','COMPLETED')`), `created_by` (`CHAR(36)` FK `users`).
* **`container_items`**: `id` (`CHAR(36)` PK), `container_id` (`CHAR(36)` FK), `sku_code` (`VARCHAR(50)` INDEX), `item_name` (`VARCHAR(150)`), `category` (`VARCHAR(100)`), `quantity_initial` (`INT UNSIGNED`), `quantity_current` (`INT UNSIGNED`), `unit` (`VARCHAR(20)`), `rack_location` (`VARCHAR(50)`), `condition_note` (`TEXT`).

#### 3. `electrical_tools`
| Kolom | Tipe Data (MySQL) | Keterangan |
| :--- | :--- | :--- |
| `id` | `CHAR(36)` (PK) | ID Alat |
| `tool_code` | `VARCHAR(50)` UNIQUE | Kode unik / isi QR Code (misal `ELK-FLK-001`) |
| `tool_name` | `VARCHAR(150)` | Nama alat kelistrikan |
| `brand_model` | `VARCHAR(100)` | Merek & tipe |
| `total_stock` | `INT UNSIGNED` | Total stok dimiliki |
| `available_stock` | `INT UNSIGNED` | Stok tersedia saat ini |
| `status` | `ENUM('AVAILABLE','MAINTENANCE','RETIRED')` | Status operasional alat |
| `next_calibration_date` | `DATE` NULL | Jadwal kalibrasi berikutnya |
| `image_path` | `TEXT` NULL | Path foto alat |

#### 4. `borrow_transactions`
| Kolom | Tipe Data (MySQL) | Keterangan |
| :--- | :--- | :--- |
| `id` | `CHAR(36)` (PK) | ID Transaksi Peminjaman |
| `tool_id` | `CHAR(36)` (FK, INDEX) | Referensi ke `electrical_tools` |
| `borrower_id` | `CHAR(36)` (FK, INDEX) | Referensi ke `users` |
| `quantity` | `INT UNSIGNED` | Jumlah unit dipinjam |
| `purpose_location` | `VARCHAR(255)` | Keperluan / Lokasi proyek |
| `borrowed_at` | `DATETIME` | Waktu mulai pinjam |
| `return_due_at` | `DATETIME` (INDEX) | Batas jangka waktu kembali (acuan Countdown) |
| `returned_at` | `DATETIME` NULL | Waktu aktual pengembalian |
| `status` | `ENUM('BORROWED','RETURNED','OVERDUE')` (INDEX) | Status peminjaman |
| `return_condition` | `ENUM('GOOD','DAMAGED','LOST')` NULL | Kondisi saat kembali |
| `return_photo_path` | `TEXT` NULL | Foto bukti saat dikembalikan |
| `reminded_h1_at` | `DATETIME` NULL | Penanda alert H-1 sudah terkirim |
| `reminded_h0_at` | `DATETIME` NULL | Penanda alert H-0 (2 jam) sudah terkirim |
| `reminded_overdue_at` | `DATETIME` NULL | Penanda alert Overdue & eskalasi terkirim |

> **Index Komposit Disarankan (MySQL):** `INDEX idx_borrow_scheduler (status, return_due_at)` pada `borrow_transactions` agar query Laravel Scheduler berjalan sangat cepat dalam hitungan milidetik.

#### 5. Tabel Sistem Bawaan Laravel 13 (Pengganti Redis & Pendukung)
* **`sessions`**: Menyimpan sesi login aktif, IP address, dan User Agent untuk fitur *Logout Other Browser Sessions*.
* **`cache` & `cache_locks`**: Menyimpan counter *Rate Limiter* login (Brute-Force) dan *atomic locks* Scheduler (`withoutOverlapping()`).
* **`jobs` & `failed_jobs`**: Antrean pengiriman notifikasi email/WA agar tidak memperlambat respon aplikasi.
* **`notifications`**: Tabel bawaan Laravel Notification (kolom `data` bertipe `JSON`/`TEXT`) untuk *Notification Center*.
* **`activity_log`**: Tabel `spatie/laravel-activitylog` (kolom `properties` bertipe `JSON`) ditambah metadata `ip_address`, `user_agent`, `module`, dan `is_cross_division`.

---

## 2.5 Alur Kerja Countdown & Eskalasi Notifikasi

```mermaid
sequenceDiagram
    participant Cron as Laravel 13 Scheduler (Tiap 15 Menit)
    participant DB as MySQL 8.0+ (InnoDB)
    participant Queue as Laravel DB Queue (jobs)
    actor User as Peminjam (Teknisi)
    actor Kadiv as Kadiv Elektrikal & Gudang

    Cron->>DB: Query transaksi BORROWED mendekati / lewat return_due_at
    alt Sisa Waktu <= 24 Jam (H-1) & belum diingatkan
        Cron->>Queue: Dispatch BorrowDueSoonNotification
        Queue-->>User: In-App Alert (Kuning) + Email/WA Pengingat H-1
        Cron->>DB: Update reminded_h1_at = now()
    else Sisa Waktu <= 2 Jam (H-0) & belum diingatkan
        Cron->>Queue: Dispatch BorrowUrgentDueNotification
        Queue-->>User: Sticky Banner Peringatan + Notifikasi Prioritas
        Cron->>DB: Update reminded_h0_at = now()
    else Melewati return_due_at (OVERDUE)
        Cron->>DB: Update status = OVERDUE & reminded_overdue_at = now()
        Cron->>Queue: Dispatch BorrowOverdueNotification & Escalation
        Queue-->>User: Sticky Alert Merah (Wajib Kembalikan)
        Queue-->>Kadiv: Notifikasi Eskalasi Keterlambatan (Nama, Alat, Kontak)
    end
```

---

## 2.6 Struktur Direktori Laravel 13 (Action Pattern)
```text
app/
├── Actions/
│   ├── Auth/          # Setup2FA, VerifyPasskey
│   ├── Warehouse/     # StoreContainerAction, ImportContainerItemsAction
│   └── Electrical/    # BorrowToolAction, ReturnToolAction, ExtendBorrowDueDateAction
├── Console/
│   └── Commands/      # CheckBorrowDueDatesCommand.php
├── Enums/             # DivisionEnum, BorrowStatusEnum, ToolConditionEnum
├── Http/
│   ├── Controllers/   # Warehouse/, Electrical/, Monitoring/, Security/
│   ├── Middleware/    # EnsureTwoFactorEnabled, LogCrossDivisionAccess
│   └── Requests/      # Validasi ketat form request
├── Models/            # User, Container, ContainerItem, ElectricalTool, BorrowTransaction
└── Notifications/     # BorrowDueSoonNotification, BorrowUrgentDueNotification, BorrowOverdueNotification, BorrowOverdueEscalationNotification
```

---

## 2.7 Roadmap Implementasi (8–10 Minggu)
| Fase | Durasi | Fokus Pengembangan |
| :--- | :---: | :--- |
| **Fase 1: Fondasi & Keamanan** | Minggu 1–2 | Setup Laravel 13, MySQL 8.0+ InnoDB (termasuk Database Driver untuk Session/Cache/Queue), Laravel Fortify (2FA & Passkeys), RBAC lintas divisi (`spatie/laravel-permission`), dan Audit Log. |
| **Fase 2: Modul Gudang Kontainer** | Minggu 3–4 | CRUD Kontainer, upload manifest, bulk import Excel barang kontainer, manajemen rak, dan mutasi stok. |
| **Fase 3: Elektrikal, Countdown & Alert** | Minggu 5–7 | Master alat & QR Code, transaksi peminjaman dengan `lockForUpdate()`, halaman transparansi peminjam, **Live Countdown**, dan **Laravel Scheduler + MySQL DB Queue Notification**. |
| **Fase 4: Monitoring & Pengujian** | Minggu 8–9 | Dashboard Kepala Divisi + *Division Switcher*, ekspor PDF/Excel, uji keamanan (*brute-force*, *race condition*), dan UAT bersama $\sim 50$ user. |
| **Fase 5: Deployment & Go-Live** | Minggu 10 | Setup cron job Scheduler, Queue Worker, dan backup `mysqldump` harian di server produksi, pelatihan singkat, serta serah terima. |