# Checklist UAT

UAT dilakukan bersama perwakilan pengguna (±50 user) sebelum go-live. Setiap skenario diberi
status **Lulus / Gagal** dan catatan. Bug yang ditemukan dicatat pada issue repository.

## A. Keamanan & Akun

| # | Skenario | Peran | Hasil |
| --- | --- | --- | --- |
| A1 | Login hanya dengan passkey, logout | Semua |  |
| A2 | Email/password tidak dapat dipakai untuk login | Semua |  |
| A3 | Link pendaftaran passkey dari Super Admin berhasil membuka halaman aktivasi | Super Admin |  |
| A4 | Pendaftaran passkey pertama berhasil melalui HTTPS/localhost | Super Admin |  |
| A5 | Pendaftaran passkey tambahan dari halaman Keamanan berhasil | Semua |  |
| A6 | Akun nonaktif/tanpa passkey tidak bisa masuk | Semua |  |
| A7 | Audit log mencatat aksi sensitif dan tidak dapat diubah/dihapus | Super Admin |  |
| A8 | Staf tidak dapat membuka menu user/audit log | Staf |  |

## B. Gudang

| # | Skenario | Peran | Hasil |
| --- | --- | --- | --- |
| B1 | Buat kontainer baru dan upload manifest | Staf Gudang |  |
| B2 | Import Excel barang valid | Staf Gudang |  |
| B3 | Import dengan SKU duplikat/negatif ditolak dengan pesan jelas | Staf Gudang |  |
| B4 | Verifikasi lalu selesaikan kontainer | Kadiv Gudang |  |
| B5 | Mutasi stok masuk/keluar dan riwayatnya | Staf Gudang |  |
| B6 | Pindah rak dan stok opname tampil benar | Staf Gudang |  |

## C. Elektrikal

| # | Skenario | Peran | Hasil |
| --- | --- | --- | --- |
| C1 | Tambah alat dan cetak label QR | Staf Elektrikal |  |
| C2 | Peminjaman mengurangi stok tersedia | Teknisi |  |
| C3 | Dua peminjaman bersamaan tidak membuat stok minus (race condition) | Teknisi |  |
| C4 | Countdown dan notifikasi H-1/H-0 muncul | Teknisi |  |
| C5 | Overdue menandai status dan mengirim eskalasi ke Kadiv | Kadiv Elektrikal |  |
| C6 | Perpanjangan dan pengembalian alat | Teknisi |  |
| C7 | Halaman transparansi peminjam menampilkan data sesuai | Semua |  |
| C8 | Foto alat saat meminjam tersimpan dan bisa dilihat | Teknisi |  |
| C9 | Web Push muncul saat tab ditutup dan badge in-app ter-update tanpa reload | Semua |  |

## D. Monitoring & Laporan

| # | Skenario | Peran | Hasil |
| --- | --- | --- | --- |
| D1 | Dashboard menampilkan data sesuai divisi | Kadiv |  |
| D2 | Division switcher mengubah cakupan dashboard/laporan | Kadiv |  |
| D3 | Ekspor PDF dan Excel berisi data yang benar | Kadiv |  |
| D4 | Filter tanggal tidak valid ditolak dengan pesan | Kadiv |  |
| D5 | Staf tanpa permission tidak bisa mengakses laporan | Staf |  |

## Ringkasan

| Total skenario | Lulus | Gagal | Diterima dengan catatan |
| --- | --- | --- | --- |
| 28 |  |  |  |

Disetujui oleh:

| Nama | Jabatan | Tanda tangan | Tanggal |
| --- | --- | --- | --- |
|  |  |  |  |
