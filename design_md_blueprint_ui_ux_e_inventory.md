# DESIGN.md — E-Inventory (Laravel 13 • Kontainer, Alat Kelistrikan & Live Countdown)

## 1. Visual Philosophy & Aesthetic Direction
* **Concept:** *Industrial Precision meets Modern Enterprise SaaS*. Antarmuka bersih, tegas, terstruktur, dan sangat mudah dipindai (*high scannability*) baik untuk Kepala Divisi di layar desktop maupun teknisi/staf gudang menggunakan *smartphone* di area lapangan.
* **Status-First & Time-Aware UI:** Karena fitur inti adalah transparansi peminjaman dan hitung mundur (*countdown*) pengembalian, informasi ketersediaan stok, nama peminjam, dan urgensi waktu harus selalu menjadi titik fokus visual yang paling mudah ditangkap mata.
* **Theme Mode:** Light Mode sebagai *default* (keterbacaan optimal di gudang/lapangan terang) dipadukan dengan *Dark Slate Sidebar* (`#0F172A`) untuk kontras navigasi yang kuat.

---

## 2. Color Palette & Semantic Tokens

### Brand & Neutral Surfaces
| Token | Hex | Usage |
| :--- | :--- | :--- |
| `Primary` (Industrial Blue) | `#1E40AF` | Tombol aksi utama (CTA), link aktif, fokus input, aksen autentikasi |
| `Primary Hover` | `#1E3A8A` | State hover tombol utama |
| `Sidebar Surface` (Dark Slate) | `#0F172A` | Latar belakang sidebar navigasi desktop |
| `App Background` | `#F8FAFC` | Latar belakang kanvas halaman |
| `Card Surface` | `#FFFFFF` | Kartu, tabel, modal, dan notification dropdown |
| `Border Default` | `#E2E8F0` | Garis tepi kartu, pembatas tabel, dan input |
| `Text Primary` | `#0F172A` | Judul halaman, angka KPI, nama alat & peminjam |
| `Text Secondary` | `#475569` | Label tabel, lokasi proyek, metadata sekunder |
| `Text Muted` | `#94A3B8` | Placeholder, timestamp lama |

### Division Accents (Identitas Modul Gudang vs Elektrikal)
| Token | Hex | Soft Background | Usage |
| :--- | :--- | :--- | :--- |
| `Warehouse Accent` (Teal) | `#0D9488` | `#F0FDFA` | Badge, ikon, dan indikator modul **Gudang / Kontainer** |
| `Electrical Accent` (Amber) | `#D97706` | `#FFFBEB` | Badge, ikon, dan indikator modul **Alat Kelistrikan** |

### Semantic Status, Countdown & Alert Tokens
| Status / Level | Hex | Soft Background | Border | Usage |
| :--- | :--- | :--- | :--- | :--- |
| **Aman / Tersedia** ($> 24$ jam) | `#16A34A` | `#F0FDF4` | `#BBF7D0` | Stok tersedia, countdown aman, alat kembali baik |
| **Info / Dipinjam Aktif** | `#2563EB` | `#EFF6FF` | `#BFDBFE` | Status sedang dipinjam (normal), notifikasi informasi |
| **Mendekati Tenggat** ($\le 24$ jam / H-1) | `#D97706` | `#FFFBEB` | `#FDE68A` | Countdown H-1 / H-0, sticky warning banner, stok menipis |
| **Terlambat / Overdue** (Lewat Tenggat) | `#DC2626` | `#FEF2F2` | `#FECACA` | Countdown lewat batas, sticky danger banner, alert eskalasi Kadiv |

---

## 3. Typography
* **Primary UI Font:** `Plus Jakarta Sans` atau `Inter`.
* **Monospace Font:** `JetBrains Mono` — **wajib dipakai** untuk elemen data presisi:
  * **Live Countdown Timer** (`02h 05j 18m` / `TERLAMBAT 04j 12m`)
  * Nomor Kontainer (`MSKU-908214-2`)
  * Kode Alat / SKU (`ELK-FLK-004`)
  * Kode OTP 2FA (`482 910`)

### Type Scale
* **Page Title:** `24px` / Bold (`700`) / Tracking `-0.02em`
* **Section Heading:** `18px` / SemiBold (`600`)
* **Card / Modal Title:** `16px` / SemiBold (`600`)
* **Body & Table Cell:** `14px` / Regular (`400`) & Medium (`500`)
* **Countdown Badge & Metadata:** `12px` / SemiBold (`600`)

---

## 4. Layout, Spacing & Elevation
* **Desktop App Shell:**
  * **Left Sidebar:** Lebar `260px` (collapsible ke `72px`), latar `#0F172A`.
  * **Top Header Bar:** Tinggi `64px`, latar `#FFFFFF`, border bawah `1px solid #E2E8F0`. Berisi: *Global Search*, **Division Scope Switcher** (khusus Kadiv), tombol *Scan QR*, **Notification Center Bell** (dengan *red unread badge*), dan Profil User.
  * **Sticky Alert Banner Slot:** Terletak tepat di bawah Top Header Bar (full-width di dalam area konten) hanya muncul jika user yang login memiliki peminjaman yang mendekati tenggat ($\le 24$ jam) atau terlambat (*Overdue*).
* **Mobile Field Shell (`390x844px`):**
  * Top Bar ringkas dengan ikon Lonceng Notifikasi + Sticky Alert Banner tipis di atas konten + Bottom Navigation Bar 4 tab (*Beranda*, *Katalog*, *Dipinjam*, *Saya*) + tombol tengah **FAB Scan QR**.
* **Border Radius:** Cards/Modals `12px`, Buttons/Inputs `8px`, Badges/Pills `9999px`.

---

## 5. Core UI Components (Wajib Konsisten di Semua Layar)

1. **Live Countdown Badge (`CountdownBadge`):**
   * Pill badge berikon jam (`Clock` / `AlertTriangle`) dengan font `JetBrains Mono`.
   * **Varian Hijau ($> 24$ jam):** Latar `#F0FDF4`, teks `#16A34A` $\rightarrow$ `🕒 Sisa 2 Hari 5 Jam`
   * **Varian Kuning/Oranye ($\le 24$ jam):** Latar `#FFFBEB`, border `#FDE68A`, teks `#D97706` $\rightarrow$ `⏳ Sisa 3 Jam 45 Menit`
   * **Varian Merah (Overdue):** Latar `#FEF2F2`, border `#FECACA`, teks `#DC2626` (dengan animasi titik *pulse* halus) $\rightarrow$ `⚠️ Terlambat 1 Hari 2 Jam`

2. **Sticky Alert Banner (`DueAlertBanner`):**
   * Muncul otomatis di bagian atas layar peminjam saat ada alat berstatus *Mendekati Tenggat* atau *Overdue*.
   * **Varian Warning (H-1 / H-0):** Latar `#FFFBEB`, border kiri `4px solid #D97706`, teks: *"Pengingat: Tang Ampere Fluke 376 harus dikembalikan dalam 3 jam 20 menit."* + tombol **"Kembalikan Sekarang"** & **"Perpanjang"**.
   * **Varian Danger (Overdue):** Latar `#FEF2F2`, border kiri `4px solid #DC2626`, teks: *"Peminjaman Terlambat! Megger Tester MIT400 melewati batas waktu 4 jam (Kepala Divisi telah dinotifikasi)."* + tombol merah **"Kembalikan Sekarang"**.

3. **Notification Center Dropdown (`NotificationCenter`):**
   * Terbuka saat ikon lonceng di Top Bar diklik (lebar `380px`, elevasi shadow lembut).
   * Header: *"Notifikasi (3 Belum Dibaca)"* + link *"Tandai semua dibaca"*.
   * Daftar item dikelompokkan berdasarkan tingkat urgensi:
     * **Overdue / Eskalasi (Ikon Merah):** *"Eskalasi: Andi Pratama terlambat mengembalikan Tang Ampere (4 jam)."* (untuk Kadiv) atau *"Batas waktu peminjaman Anda telah berakhir!"* (untuk Peminjam).
     * **Pengingat H-1 / H-0 (Ikon Kuning):** *"Pengingat H-1: Multimeter Digital Fluke 117 jatuh tempo besok pukul 17:00."*
     * **Keamanan / Gudang (Ikon Biru/Teal):** *"Kontainer MSKU-908214-2 berhasil diverifikasi."*

4. **Division Scope Switcher (Segmented Control):**
   * Khusus Kepala Divisi Elektrikal & Gudang di Top Bar: `[ Semua Divisi ] | [ Gudang ] | [ Elektrikal ]`.

5. **Transparent Borrower Card / Row:**
   * Menampilkan Avatar inisial, Nama Lengkap, Divisi, Lokasi Proyek, tombol pintas hijau **"Chat WA"**, dan **Live Countdown Badge**.

6. **Stock Availability Bar:**
   * Mini progress bar + rasio tegas: **`3 / 5 Tersedia`** (hijau jika aman, oranye jika sisa 1, merah jika `0 / 5`).

---

## 6. Screen-by-Screen Blueprint (Panduan Generate di Stitch)

### Screen 1: Login & Autentikasi Maksimal (2FA + Passkey)
* **Layout:** Split-screen 50/50 Desktop.
* **Panel Kiri (`#0F172A`):** Pola grid industrial halus, logo **E-Inventory**, tagline *"Kontrol Gudang Kontainer & Transparansi Alat Kelistrikan"*, serta badge keamanan *"Laravel 13 Security • Wajib 2FA • Enkripsi Argon2id & TLS 1.3"*.
* **Panel Kanan (`#FFFFFF`):**
  * **Tampilan Login:** Input Email/NIP, Input Password + toggle mata, tombol biru **"Masuk"**, divider *"atau"*, tombol outline berikon sidik jari **"Masuk dengan Passkey"**.
  * **Tampilan 2FA Challenge (State 2):** Ikon perisai biru, judul *"Verifikasi Dua Langkah (2FA)"*, 6 kotak input OTP monospace berukuran besar (`48x56px`), dan link *"Gunakan Recovery Code"*.

### Screen 2: Dashboard Monitoring Lintas Divisi + Notification Center Terbuka (Tampilan Kepala Divisi)
* **Header:** Sapaan *"Selamat datang, Budi Santoso (Kadiv Elektrikal)"*, **Division Scope Switcher** aktif pada `Semua Divisi`, ikon Lonceng dengan badge angka `3` (tampilkan **Notification Center Dropdown** terbuka di pojok kanan atas menampilkan alert eskalasi keterlambatan & pengingat H-1), dan tombol **"Ekspor Laporan"**.
* **Row 1 — 4 Kartu KPI:**
  1. *Kontainer Bulan Ini:* `12 Kontainer` (aksen Teal, subteks: `2 Menunggu Verifikasi`).
  2. *Total Alat Kelistrikan:* `148 Unit` (aksen Amber, subteks: `112 Tersedia • 32 Dipinjam • 4 Maintenance`).
  3. *Peminjaman Mendekati Tenggat (H-1):* `5 Transaksi` (aksen Kuning/Oranye, subteks: `Notifikasi H-1 terkirim`).
  4. *Peminjaman Terlambat (Overdue):* `3 Alat` (aksen Merah dengan border `#FECACA`, tombol *"Lihat & Eskalasi"*).
* **Row 2 — Split Grid (65% Kiri / 35% Kanan):**
  * **Kiri (Prioritas Peminjaman & Live Countdown):** Tabel peminjaman yang paling mendesak (urut dari *Overdue* lalu H-0/H-1), menampilkan Alat, Peminjam + tombol *Chat WA*, **Countdown Badge**, dan status notifikasi (`Alert H-1 Terkirim` / `Eskalasi Aktif`).
  * **Kanan (Kontainer Masuk Terbaru):** Timeline ringkas nomor kontainer monospace, supplier, jumlah SKU, dan badge status.

### Screen 3: Direktori "Alat Sedang Dipinjam" (Halaman Transparansi Publik $\sim 50$ User)
* **Tujuan:** Layar publik bagi seluruh 50 pengguna untuk melacak alat yang sedang digunakan rekan kerja beserta hitung mundur pengembaliannya.
* **Filter Bar:** Kolom pencarian *"Cari nama alat, kode, nama peminjam, atau proyek..."*, filter chip cepat (`Semua (32)`, `Terlambat (3)`, `Tenggat < 24 Jam (5)`, `Aman (24)`), dan toggle `Grid / Tabel`.
* **Card Grid / Rich Table:** Setiap kartu menampilkan:
  * Foto thumbnail alat + Nama Alat (*Tang Ampere Fluke 376*) + Kode (`ELK-FLK-012`) + Qty (`1 Unit`).
  * **Blok Peminjam:** Avatar, Nama (*Andi Pratama — Teknisi Elektrikal*), Lokasi Proyek (*Panel LVMDP Gedung B*), tombol kecil **"Chat WA"**.
  * **Blok Waktu & Live Countdown:** `Pinjam: 28 Nov 08:30` $\rightarrow$ `Kembali: 30 Nov 17:00` + **Countdown Badge besar & mencolok** (`Sisa 4 Jam 12 Menit` warna kuning, atau `Terlambat 3 Jam` warna merah).

### Screen 4: Halaman "Peminjaman Saya" + Sticky Alert Banner (Tampilan Teknisi)
* **Top Area (Wajib Tampil):** **Sticky Alert Banner** berwarna kuning/merah di atas halaman yang memberi peringatan langsung kepada teknisi terkait alat yang mendekati tenggat atau sudah *Overdue*, lengkap dengan tombol **"Kembalikan Sekarang"**.
* **Daftar Pinjaman Aktif Saya:** Kartu-kartu alat yang sedang dipinjam oleh user yang login, menampilkan **Live Countdown Timer** berukuran besar, indikator status pengingat (*"Pengingat H-1 telah dikirim"*), serta dua tombol aksi utama: **"Kembalikan Alat"** (hijau) dan **"Perpanjang Waktu"** (outline).
* **Modal Pengembalian Cepat:** Pilihan kondisi alat (`Baik`, `Rusak`, `Hilang`), kolom catatan, dan area unggah foto bukti.

### Screen 5: Katalog Alat Kelistrikan & Drawer Form Peminjaman
* **Header:** Judul *"Katalog Alat Kelistrikan"*, tombol **"Scan QR Pinjam"**, **"Cetak Label QR"**, dan **"+ Tambah Alat"** (untuk Admin/Kadiv).
* **Tabel Katalog:** Foto alat, Kode Unik monospace, Nama & Merek, Kondisi, **Stock Availability Bar** (`3 / 5 Tersedia`), dan tombol aksi:
  * Stok $> 0$: Tombol **"Pinjam Alat"** + link *"Lihat 2 Peminjam"*.
  * Stok $= 0$: Badge *"Dipinjam Semua"* + tombol outline **"Lihat Peminjam & Countdown"**.
* **Slide-Over Drawer "Form Peminjaman":**
  * Ringkasan alat & sisa stok.
  * Stepper jumlah pinjam (`- 1 +`).
  * Input Lokasi Proyek / Keperluan.
  * Pemilih **Tanggal & Jam Pengembalian** (`return_due_at`) lengkap dengan tombol preset cepat (`Hari Ini 17:00`, `Besok 17:00`, `3 Hari`, `1 Minggu`) serta pratinjau otomatis: *"Sistem akan mengirim pengingat otomatis 24 jam & 2 jam sebelum tenggat."*

### Screen 6: Inventaris Gudang & Barang Kontainer
* **Header:** Judul *"Inventaris Kontainer & Stok Gudang"*, tombol **"Import Excel"**, dan tombol utama **"+ Input Kontainer Baru"**.
* **Tab Navigasi:** `[ Daftar Kontainer ]` | `[ Master Barang & Lokasi Rak ]` | `[ Riwayat Mutasi ]`.
* **Tabel Kontainer:** Nomor Kontainer (monospace tebal), Nomor Segel, Tanggal Kedatangan, Pemasok, Jumlah SKU, Manifest (ikon PDF), Status (`Draft` / `Verified` / `Completed`), dan aksi **"Kelola Barang"**.
* **Detail Kontainer:** Ringkasan info kontainer + tabel barang (SKU, Nama Barang, Qty Awal vs Sisa Stok, Satuan, **Badge Lokasi Rak** seperti `Rak A-02`, catatan kondisi).

### Screen 7: Mobile Field View (`390x844px` — Teknisi & Staf Gudang)
* **Top Bar:** Logo mini, judul *"E-Inventory"*, ikon Lonceng Notifikasi (dengan titik merah `2`), dan avatar.
* **Sticky Mobile Alert Card:** Kartu peringatan kompak berlatar `#FFFBEB` / `#FEF2F2` di paling atas: *"⏳ Fluke 376 jatuh tempo dalam 2j 15m — [Kembalikan]"*.
* **Quick Actions (2 Tombol Besar):** **"Scan QR Pinjam/Kembali"** (biru penuh) & **"Cek Peminjam"** (putih berborder).
* **Section "Pinjaman Aktif Saya":** Kartu alat dengan **Countdown Badge** menonjol dan tombol hijau **"Kembalikan"**.
* **Bottom Navigation Bar:** *Beranda*, *Katalog*, **FAB Scan QR (Tengah)**, *Dipinjam*, *Profil/2FA*.

### Screen 8: Audit Log Lintas Divisi & Pengaturan Keamanan
* **Tab 1 — Immutable Audit Log:** Filter Modul (`Auth`, `Gudang`, `Elektrikal`) & filter khusus **"Hanya Akses Lintas Divisi"**. Tabel menampilkan Timestamp monospace, Aktor + Role Badge + **Tag khusus `Lintas Divisi`** (misal saat Kadiv Gudang mengedit data Elektrikal), Aksi, IP Address, dan tombol *"Lihat Diff (Before/After)"*.
* **Tab 2 — Keamanan Akun:** Status 2FA (TOTP aktif/setup QR), daftar Passkeys terdaftar, dan daftar *Active Browser Sessions* dengan tombol merah **"Logout dari Semua Perangkat"**.

---

## 7. Prompt Rules untuk AI Generator (Stitch)
* Gunakan gaya ikon **Lucide Icons** (outline konsisten, stroke `1.75px`).
* Fokus pada desain **Enterprise Web App** yang bersih, data-rich, tajam, dan profesional (hindari ilustrasi kartun berlebihan).
* Seluruh teks antarmuka, tombol, label tabel, notifikasi, dan contoh *countdown* wajib menggunakan **Bahasa Indonesia** yang natural dan realistis untuk lingkungan operasional pabrik/gudang/teknisi.