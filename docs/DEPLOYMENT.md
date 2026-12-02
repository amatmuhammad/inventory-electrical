# Deployment & Go-Live (Fase 5)

Dokumen ini adalah runbook singkat untuk menaikkan aplikasi E-Inventory ke server produksi
(Linux/Ubuntu + Nginx/Apache + PHP 8.3+ + MySQL 8.0).

## 1. Prasyarat server

- PHP 8.3+ dengan ekstensi: `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`.
- MySQL 8.0+ (InnoDB) dan user database khusus aplikasi.
- Composer 2, Node.js 20+ (hanya untuk build aset), `mysqldump` tersedia.
- Nginx/Apache dengan HTTPS aktif (wajib untuk Passkey/WebAuthn).
  Untuk pengembangan lokal dengan Laragon, lihat `docs/LOCAL_HTTPS.md`.

## 2. Instalasi

```bash
git clone https://github.com/amatmuhammad/inventory-electrical.git /var/www/inventory-electrical
cd /var/www/inventory-electrical

cp .env.production.example .env
# isi DB_*, APP_KEY, APP_URL, MAIL_*, WHATSAPP_*, VAPID_*, TRUSTED_PROXIES
php artisan key:generate

composer install --no-dev --optimize-autoloader
npm ci && npm run build

php artisan migrate --force
php artisan db:seed --class=RolesAndPermissionsSeeder --force
# Buat akun Super Admin pertama melalui tinker/UserController, JANGAN jalankan DemoDataSeeder di production.

php artisan storage:link
php artisan optimize
```

> `DemoDataSeeder` otomatis dilewati saat `DEMO_MODE=false`, sehingga kredensial demo tidak
> pernah dibuat di production.

## 3. Permission direktori

```bash
sudo chown -R www-data:www-data storage bootstrap/cache
sudo find storage bootstrap/cache -type d -exec chmod 775 {} \;
sudo find storage bootstrap/cache -type f -exec chmod 664 {} \;
```

## 4. Scheduler (cron)

Tambahkan satu baris cron untuk user aplikasi (`www-data`):

```cron
* * * * * cd /var/www/inventory-electrical && php artisan schedule:run >> storage/logs/scheduler.log 2>&1
```

Cron ini menjalankan:

| Jadwal | Perintah | Fungsi |
| --- | --- | --- |
| Setiap 15 menit | `borrows:check-due-dates` | Pengingat H-1/H-0, penandaan overdue, eskalasi Kadiv |
| Setiap menit | `queue:work --stop-when-empty --timeout=60` | Fallback worker bila Supervisor tidak tersedia |
| Setiap hari 01:30 | `db:backup` | `mysqldump` harian + hapus backup > 30 hari |

Verifikasi: `php artisan schedule:list`.

## 5. Queue Worker (Supervisor)

```bash
sudo cp deploy/supervisor/inventory-worker.conf /etc/supervisor/conf.d/inventory-worker.conf
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl status inventory-worker:*
```

Jalankan minimal 2 proses. `--timeout=60` sengaja lebih kecil dari `DB_QUEUE_RETRY_AFTER=90`
agar job tidak dieksekusi ganda.

## 6. Notifikasi Web Push + Polling (pengganti Reverb)

Notifikasi memakai **Web Push** untuk peringatan OS saat aplikasi ditutup, ditambah
**polling ringan** untuk memperbarui badge dan daftar notifikasi di dalam aplikasi.
Tidak ada proses WebSocket yang perlu dijalankan, sehingga aman untuk shared cPanel.

Isi konfigurasi berikut di `.env` produksi:

```env
BROADCAST_CONNECTION=log
VAPID_SUBJECT=mailto:admin@example.com
VAPID_PUBLIC_KEY=<public-key>
VAPID_PRIVATE_KEY=<private-key>
```

Generate VAPID key satu kali:

```bash
php artisan webpush:vapid
```

Jangan mengganti pasangan VAPID setelah pengguna berlangganan; langganan lama akan
invalid. Simpan private key hanya di server. `VAPID_SUBJECT` harus `mailto:` atau URL.

Setelah mengubah `.env`, bersihkan cache konfigurasi:

```bash
php artisan optimize:clear
php artisan optimize
```

Persyaratan Web Push:

- Situs diakses melalui **HTTPS** (kecuali `localhost` saat pengembangan).
- Server dapat melakukan koneksi **outbound HTTPS** ke layanan push browser (FCM/Mozilla).
- `public/service-worker.js` dan `public/manifest.webmanifest` ikut ter-deploy.
- Pengguna menekan **Aktifkan Notifikasi Browser** di panel notifikasi, lalu mengizinkan
  notifikasi pada browser.
- Notifikasi `ShouldQueue` baru terkirim setelah queue worker/scheduler memproses job.

Perilaku polling in-app:

- Setiap **10 detik** saat tab terlihat.
- Setiap **60 detik** saat tab disembunyikan.
- Pemeriksaan langsung saat tab kembali fokus/terlihat.
- Backoff otomatis jika request gagal, serta throttling di server.

Tidak perlu `BROADCAST_CONNECTION=reverb`, kredensial `REVERB_*`, atau reverse proxy
WebSocket. Pada shared cPanel, pastikan cron `schedule:run` berjalan setiap menit agar
notifikasi queued dan pengingat peminjaman tetap diproses.

## 7. Backup database

Backup otomatis dijalankan scheduler. Uji manual:

```bash
php artisan db:backup
ls -lh storage/app/backups | tail
php artisan db:backup --prune-only
```

- Lokasi: `storage/app/backups/backup-<database>-<Y-m-d_His>.sql`
- Retensi: `BACKUP_RETENTION_DAYS` (default 30 hari)
- **Salin backup ke storage eksternal** (S3/NAS) minimal harian, karena backup di server
  yang sama tidak melindungi dari kehilangan server.
- Uji restore minimal sebulan sekali di database staging:
  `mysql -u user -p inventory_electrical < backup-....sql`

## 8. Setelah deploy

```bash
php artisan migrate --force
php artisan storage:link       # foto pinjam/kembali
php artisan optimize           # config + route + view cache
php artisan queue:restart      # worker memuat kode terbaru
```

Cek kesehatan:

- `GET https://<domain>/up` → 200
- Pastikan login email/password berfungsi untuk Super Admin.
- Passkey bersifat opsional. Untuk mendaftarkan passkey pertama Super Admin, jalankan
  `php artisan passkeys:enroll-link admin@domain.go.id`, buka link yang dihasilkan lewat HTTPS,
  lalu daftarkan passkey.
- Buat user nyata dengan password, lalu bagikan link passkey dari menu
  **Manajemen Pengguna → Link Passkey** bila pengguna ingin login tanpa password.
- Pastikan `APP_DEBUG=false`, `DEMO_MODE=false`, `SESSION_SECURE_COOKIE=true`.
- Pastikan `TRUSTED_PROXIES` hanya berisi IP load balancer/reverse proxy, bukan `*`.

## 9. Rollback

```bash
php artisan down
git checkout <tag-sebelumnya>
composer install --no-dev --optimize-autoloader
php artisan migrate:rollback --step=1   # hanya bila migrasi terakhir tidak kompatibel
php artisan optimize
php artisan queue:restart
php artisan up
```

## 10. Checklist go-live

- [ ] `.env` produksi terisi dan `APP_KEY` dibuat
- [ ] HTTPS aktif, cookie secure, Passkey berfungsi
- [ ] `php artisan migrate --force` sukses
- [ ] Roles & permissions ter-seed, akun Super Admin dibuat manual
- [ ] Cron `schedule:run` terpasang dan `schedule:list` benar
- [ ] Supervisor worker berjalan (2 proses) atau cron queue fallback aktif
- [ ] `VAPID_SUBJECT`, `VAPID_PUBLIC_KEY`, dan `VAPID_PRIVATE_KEY` terisi
- [ ] `php artisan storage:link` sudah dijalankan untuk foto pinjam/kembali
- [ ] Izin Web Push berhasil dan notifikasi OS muncul saat tab ditutup
- [ ] Badge/daftar notifikasi in-app berubah tanpa reload (polling)
- [ ] Backup harian terbukti membuat file dan retensi berjalan
- [ ] Salinan backup eksternal terjadwal
- [ ] Notifikasi email/WhatsApp/Web Push/polling teruji
- [ ] UAT dan pelatihan selesai (lihat `docs/TRAINING_HANDOVER.md`)
