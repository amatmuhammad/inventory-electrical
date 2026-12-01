# Deployment & Go-Live (Fase 5)

Dokumen ini adalah runbook singkat untuk menaikkan aplikasi E-Inventory ke server produksi
(Linux/Ubuntu + Nginx/Apache + PHP 8.3+ + MySQL 8.0).

## 1. Prasyarat server

- PHP 8.3+ dengan ekstensi: `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`.
- MySQL 8.0+ (InnoDB) dan user database khusus aplikasi.
- Composer 2, Node.js 20+ (hanya untuk build aset), `mysqldump` tersedia.
- Nginx/Apache dengan HTTPS aktif (wajib untuk Passkey/WebAuthn).

## 2. Instalasi

```bash
git clone https://github.com/amatmuhammad/inventory-electrical.git /var/www/inventory-electrical
cd /var/www/inventory-electrical

cp .env.production.example .env
# isi DB_*, APP_KEY, APP_URL, MAIL_*, WHATSAPP_*, REVERB_*, VITE_REVERB_*, TRUSTED_PROXIES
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

## 6. Reverb WebSocket (notifikasi realtime)

Notifikasi realtime memakai **Laravel Reverb**. Isi kredensial berikut di `.env` produksi:

```env
BROADCAST_CONNECTION=reverb
REVERB_APP_ID=<app-id>
REVERB_APP_KEY=<app-key>
REVERB_APP_SECRET=<app-secret>
REVERB_HOST=example.com
REVERB_PORT=443
REVERB_SCHEME=https
VITE_REVERB_APP_KEY="${REVERB_APP_KEY}"
VITE_REVERB_HOST="${REVERB_HOST}"
VITE_REVERB_PORT="${REVERB_PORT}"
VITE_REVERB_SCHEME="${REVERB_SCHEME}"
```

`REVERB_*` dipakai server Laravel untuk mengirim event. `VITE_REVERB_*` dibaca saat
`npm run build`, jadi **build ulang aset** setelah mengubah nilainya.

Jalankan service Reverb melalui Supervisor:

```bash
sudo cp deploy/supervisor/inventory-reverb.conf /etc/supervisor/conf.d/inventory-reverb.conf
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl status inventory-reverb
```

Reverb mendengarkan di `0.0.0.0:8080` (internal). Pasang reverse proxy Nginx/Apache
untuk WebSocket. Contoh Nginx pada domain yang sama:

```nginx
location /app {
    proxy_pass http://127.0.0.1:8080;
    proxy_http_version 1.1;
    proxy_set_header Upgrade $http_upgrade;
    proxy_set_header Connection "upgrade";
    proxy_set_header Host $host;
    proxy_set_header X-Real-IP $remote_addr;
    proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    proxy_set_header X-Forwarded-Proto $scheme;
}
```

Pastikan HTTPS aktif (`wss://`). Notifikasi yang memakai `ShouldQueue` baru
di-broadcast setelah queue worker memproses job, jadi worker pada bagian 5 juga wajib
berjalan. Verifikasi melalui console browser (koneksi WebSocket ke `/app`) dan
`storage/logs/reverb.log`.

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
php artisan optimize        # config + route + view cache
php artisan queue:restart   # worker memuat kode terbaru
sudo supervisorctl restart inventory-reverb
```

Cek kesehatan:

- `GET https://<domain>/up` → 200
- Login Super Admin, aktifkan 2FA, buat user nyata.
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
- [ ] Supervisor worker berjalan (2 proses)
- [ ] Reverb berjalan dan koneksi `wss://` berhasil di browser
- [ ] `BROADCAST_CONNECTION=reverb` serta kredensial `REVERB_*`/`VITE_REVERB_*` terisi
- [ ] Backup harian terbukti membuat file dan retensi berjalan
- [ ] Salinan backup eksternal terjadwal
- [ ] Notifikasi email/WhatsApp/realtime teruji
- [ ] UAT dan pelatihan selesai (lihat `docs/TRAINING_HANDOVER.md`)
