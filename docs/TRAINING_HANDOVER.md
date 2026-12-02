# Pelatihan & Serah Terima (Go-Live)

Dokumen ini dipakai pada Fase 5 (minggu ke-10) untuk pelatihan singkat ±50 pengguna dan
serah terima sistem dari tim pengembang ke tim IT operasional.

## 1. Pembagian sesi pelatihan

| Sesi | Peserta | Durasi | Materi |
| --- | --- | --- | --- |
| A | Super Admin & IT | 90 menit | Manajemen user, role/permission, passkey & link pendaftaran, audit log, deployment, backup/restore |
| B | Kadiv Gudang & Staf Gudang | 90 menit | Kontainer, upload manifest, import Excel, rak, mutasi stok, laporan gudang |
| C | Kadiv Elektrikal & Teknisi | 90 menit | Master alat, label QR, peminjaman, perpanjangan, pengembalian, countdown & alert |
| D | Seluruh Kadiv | 60 menit | Dashboard, division switcher, ekspor PDF/Excel, eskalasi keterlambatan |

Setiap sesi diakhiri praktik langsung dengan akun masing-masing (bukan akun demo).

## 2. Poin wajib yang disampaikan

1. Login memakai email/password; passkey tersedia sebagai opsi login cepat. Tidak ada 2FA.
2. Pendaftaran passkey melalui link dari Super Admin, lalu passkey tambahan dari halaman Keamanan (butuh HTTPS).
3. Alur kontainer: DRAFT → VERIFIED → COMPLETED dan larangan melompati status.
4. Format import Excel: kolom SKU, Nama Barang, Kategori, Jumlah, Satuan, Rak, Catatan.
   SKU duplikat (termasuk data terhapus) ditolak — gunakan SKU baru atau pulihkan data lama.
5. Peminjaman alat: cek stok tersedia, isi lokasi pemakaian, pahami countdown dan sanksi overdue.
6. Arti warna notifikasi: kuning = mendekati jatuh tempo, merah = terlambat.
7. Ekspor laporan mengikuti divisi yang dipilih pada division switcher.
8. Siapa yang dihubungi saat error (helpdesk IT) dan jam layanan.

## 3. Materi pendukung

- [ ] Slide/video rekaman sesi
- [ ] Buku panduan singkat 1 halaman per role (PDF)
- [ ] Daftar akun & role yang sudah diverifikasi
- [ ] Kontak helpdesk dan jalur eskalasi

## 4. Checklist serah terima

- [ ] Seluruh akun pengguna dibuat dan role sesuai matriks RBAC
- [ ] Seluruh pengguna dapat login dengan password; passkey terdaftar untuk pengguna yang memilih opsi tersebut
- [ ] Data master (kontainer, alat, stok) sudah dimigrasikan/diverifikasi
- [ ] Laporan PDF & Excel sudah dicoba untuk setiap divisi
- [ ] Scheduler dan queue worker berjalan di production
- [ ] Backup harian terbukti dan salinan eksternal aktif
- [ ] Runbook deployment (`docs/DEPLOYMENT.md`) diserahkan ke IT
- [ ] Akses server, repository, dan kredensial diserahkan melalui password manager
- [ ] UAT (`docs/UAT_CHECKLIST.md`) ditandatangani

## 5. Berita acara serah terima

| Peran | Nama | Jabatan | Tanda tangan | Tanggal |
| --- | --- | --- | --- | --- |
| Pengembang |  |  |  |  |
| Perwakilan IT |  |  |  |  |
| Kadiv Gudang |  |  |  |  |
| Kadiv Elektrikal |  |  |  |  |
| Super Admin |  |  |  |  |

Catatan/hambatan saat go-live:

```
...
```
