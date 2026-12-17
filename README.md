# Sistem Informasi Koperasi Simpan Pinjam (KSP) Desa

Aplikasi web manajemen Koperasi Simpan Pinjam (KSP) desa yang dibangun menggunakan **Laravel 12**, **Livewire**, **Tailwind CSS**, dan **MySQL**. Sistem ini dikembangkan dengan arsitektur yang rapi agar mudah didokumentasikan untuk kebutuhan skripsi sekaligus tetap siap dikembangkan menuju operasional riil koperasi desa.

## Fitur Utama & Hak Akses

| Role | Cakupan Akses |
| :--- | :--- |
| **Admin / Bendahara** | Kelola data anggota, transaksi simpanan (pokok, wajib, sukarela), verifikasi pengajuan pinjaman, catat angsuran, kelola kas & pengaturan, cetak laporan. |
| **Ketua Koperasi** | Pantau ringkasan kas dan dashboard koperasi, persetujuan pinjaman, tinjauan laporan. |
| **Anggota Koperasi** | Lihat saldo simpanan, ajukan pinjaman, pantau jadwal dan riwayat angsuran, cek estimasi SHU. |

Catatan autentikasi: pendaftaran publik (`/register`) dinonaktifkan agar akun anggota hanya dapat dibuat dan diaktifkan oleh pengurus koperasi.

## Tech Stack

- **Backend:** Laravel 12 (PHP 8.2+)
- **Frontend & Interaktivitas:** Livewire (Volt Class API untuk auth), Alpine.js, Tailwind CSS
- **Autentikasi:** Laravel Breeze (dimodifikasi dengan multi-role & status `is_active`)
- **Database:** MySQL 8 (engine InnoDB, presisi uang menggunakan `DECIMAL(15,2)`)
- **Build Tool:** Vite & npm

## Struktur Database

1. `users` — Akun autentikasi dengan tambahan kolom `role` (`admin`, `ketua`, `anggota`) dan `is_active`.
2. `members` — Data master anggota (kode anggota, NIK, no. HP, alamat, foto KTP, tanggal gabung, status) dengan *soft delete*.
3. `savings_transactions` — Mutasi simpanan `pokok`, `wajib`, dan `sukarela` (setor/tarik), `balance_after`, periode, dan status *void*.
4. `loans` — Data induk pinjaman beserta *snapshot* suku bunga (`interest_rate`), pokok/bunga bulanan, total kewajiban, dan status pengajuan.
5. `loan_installments` — Jadwal dan riwayat pembayaran angsuran per bulan, jatuh tempo, denda, dan status bayar.
6. `cash_flows` — Buku kas keluar-masuk operasional yang terhubung ke referensi transaksi.
7. `settings` — Parameter aturan koperasi dinamis (bunga, denda, nominal simpanan, plafon, dan porsi SHU).
8. `activity_logs` — Pencatatan jejak aktivitas pengguna (*audit trail*) beserta alamat IP.

## Aturan Standar Default (`DatabaseSeeder`)

Semua nilai di bawah tersimpan di tabel `settings` sehingga dapat diubah sesuai AD/ART koperasi tanpa memodifikasi kode:

- **Simpanan Pokok:** Rp100.000 (1x saat daftar)
- **Simpanan Wajib:** Rp25.000 / bulan
- **Bunga Pinjaman (Flat):** 1,5% / bulan
- **Denda Keterlambatan:** 0,2% / hari
- **Plafon Maksimal Pinjaman:** 3x total simpanan
- **Alokasi SHU Jasa Modal:** 25%
- **Alokasi SHU Jasa Usaha:** 20%

## Instalasi Lokal

1. **Clone repository dan masuk ke folder proyek:**
   ```bash
   git clone [https://github.com/tangkasarya/koperasi-desa.git](https://github.com/tangkasarya/koperasi-desa.git)
   cd koperasi-desa
   ```

2. **Install dependency PHP dan JavaScript:**
   ```bash
   composer install
   npm install
   ```

3. **Siapkan file environment:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Konfigurasi koneksi MySQL di `.env`:**
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=koperasi_desa
   DB_USERNAME=root
   DB_PASSWORD=
   ```

5. **Jalankan migrasi dan seeder awal:**
   ```bash
   php artisan migrate --seed
   ```
   *(Jika database `koperasi_desa` belum ada, konfirmasi `yes` saat terminal menawarkan pembuatan database otomatis).*

6. **Build aset dan jalankan server lokal (gunakan 2 terminal terpisah):**
   ```bash
   php artisan serve
   ```
   ```bash
   npm run dev
   ```

   Akses aplikasi di `http://127.0.0.1:8000`.

## Akun Pengujian (Default Seeder)

| Role | Email | Password | Dashboard |
| :--- | :--- | :--- | :--- |
| Admin / Bendahara | `admin@koperasi.test` | `password` | `/admin/dashboard` |
| Ketua Koperasi | `ketua@koperasi.test` | `password` | `/ketua/dashboard` |
| Anggota | `anggota@koperasi.test` | `password` | `/anggota/dashboard` |

> **Peringatan Keamanan:** Kredensial di atas hanya untuk pengembangan dan demo lokal. Wajib ganti email, password, dan matikan `APP_DEBUG=false` sebelum deployment ke produksi.

## Status & Roadmap Pengerjaan

- [x] Setup Laravel 12, Breeze (Livewire), Tailwind CSS, dan koneksi MySQL
- [x] Skema database inti, relasi Eloquent Model, dan Seeder awal
- [x] Multi-role auth (`admin`, `ketua`, `anggota`), validasi `is_active`, `RoleMiddleware`, dan penutupan `/register` publik
- [ ] Service layer transaksi (`SavingService` & `LoanService`)
- [ ] Layout dashboard & CRUD Master Data Anggota
- [ ] Modul Transaksi Simpanan (setor, tarik, dan *void*)
- [ ] Modul Pengajuan, Approval, dan Pembayaran Angsuran Pinjaman
- [ ] Buku Kas, Pengaturan Dinamis, dan Log Aktivitas
- [ ] Export laporan PDF/Excel dan perhitungan SHU tahunan
- [ ] Persiapan deployment & dokumentasi penggunaan

## Pengembang

Dikembangkan oleh **Tangkas Dev** ([@tangkasarya](https://github.com/tangkasarya)).
