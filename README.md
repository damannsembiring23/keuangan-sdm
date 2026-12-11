# Keuangan & SDM (Staf Keuangan)

Portal staf keuangan dan SDM kampus: tagihan UKT dengan beasiswa, cicilan, denda, dan QRIS; buku kas & bank dengan laporan arus kas; penggajian dosen dan staf dengan slip PDF; serta rekrutmen pegawai dari lowongan publik sampai diterima.

> Proyek portofolio. Kampus **Universitas Cendekia Nusantara** beserta seluruh nama orang, NIM, nominal, dan dokumen di dalamnya **fiktif**. Fitur dimodelkan dari layanan umum perguruan tinggi di Indonesia, tanpa memakai nama, logo, atau identitas kampus nyata.

![20-dash](docs/screenshots/20-dash.png)
![10-tagihan](docs/screenshots/10-tagihan.png)

## Fitur

| Modul | Isi |
| --- | --- |
| **Tagihan UKT** | Terbit per semester sesuai kelompok UKT, biaya cuti, potongan beasiswa otomatis |
| **Cicilan & denda** | Mahasiswa mengajukan cicilan 2–3 kali, staf menyetujui; denda keterlambatan harian otomatis (bisa dihapus kepala keuangan) |
| **Pembayaran** | QRIS mandiri, transfer, atau tunai di loket; bukti bayar tercetak; otomatis masuk buku kas |
| **Buku kas & bank** | Saldo per rekening, transaksi manual dengan bukti, laporan arus kas per kategori & bulan, piutang UKT, PDF/Excel |
| **Penggajian** | Gaji pokok, tunjangan, honor kelebihan SKS, lembur, BPJS, perkiraan PPh 21; draf → disetujui orang berbeda → dibayar |
| **Slip gaji** | Pegawai mengunduh slip PDF setelah gaji dibayar; daftar transfer bank & rekap Excel |
| **Rekrutmen** | Lowongan publik, lamar + buat akun, seleksi berurutan (berkas → tes → wawancara → penawaran), diterima menjadi pegawai |
| **Inti bersama** | Login + 2FA, peran & izin yang bisa diubah dari layar, audit log, profil kampus, website publik + pengumuman + sitemap, pencarian cepat Ctrl K, ekspor Excel/PDF |

## Teknologi

PHP 8.3 · Laravel 13 · Livewire 4 · Fortify · spatie/laravel-permission 7 · dompdf · OpenSpout · Tailwind CSS 4 (Vite) · PostgreSQL 16.

**37 test (258 assertion)** lulus di SQLite **dan** PostgreSQL.

## Instalasi (Windows PowerShell)

```powershell
.\install.ps1
```

Pemasang akan: membuat proyek Laravel 13, memasang paket, menyalin kode, **menanyakan kata sandi PostgreSQL lalu membuat database `kampus_keuangan` sendiri**, membangun aset, mengisi data contoh, dan menjalankan test.

Nyalakan dengan `php artisan serve --port=8007` (atau `2-NYALAKAN-SEMUA.bat` untuk semua aplikasi), lalu buka **http://localhost:8007**. macOS/Linux: `bash install.sh`.

### Akun contoh (kata sandi semua: `password`)

| Email | Peran |
| --- | --- |
| `keuangan@kampus.test` | Staf keuangan |
| `kabag.keuangan@kampus.test` | Kepala keuangan |
| `sdm@kampus.test` | Staf SDM |
| `mahasiswa@kampus.test` | Mahasiswa |
| `dosen@kampus.test` | Pegawai |
| `pelamar@kampus.test` | Pelamar |
| `admin@kampus.test` | Admin |

## Sebelum dipakai sungguhan

1. Ubah `KAMPUS_DEMO=false` di `.env`, lalu `php artisan migrate:fresh --force` (tanpa data contoh) dan `php artisan kampus:admin` untuk membuat admin pertama.
2. Ganti semua kata sandi contoh; jangan memasukkan data asli ke server demo.
3. Isi profil kampus dan rekening di menu **Profil Kampus**.
4. Untuk QRIS sungguhan isi `PAYMENT_GATEWAY_MODE` dan `MIDTRANS_SERVER_KEY`.
5. Jangan pernah meng-commit berkas `.env`.

## Test

```powershell
php vendor/bin/phpunit
```

Dikembangkan oleh **Daman Sembiring**.
