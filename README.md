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
   git clone https://github.com/tangkasarya/koperasi-desa.git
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

5. **Jalankan migrasi, seeder awal, dan buat symlink storage (untuk foto KTP):**
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```
   *(Jika database `koperasi_desa` belum ada, konfirmasi `yes` saat terminal menawarkan pembuatan database otomatis).*

6. **Build aset dan jalankan server lokal (gunakan 2 terminal terpisah):**
   ```bash
   php artisan serve
   ```
   ```bash
   npm run dev
   ```
   *(Untuk produksi/testing tanpa Vite watcher, jalankan `npm run build`.)*

   Akses aplikasi di `http://127.0.0.1:8000`.

## Akun Pengujian (Default Seeder)

| Role | Email | Password | Dashboard |
| :--- | :--- | :--- | :--- |
| Admin / Bendahara | `admin@koperasi.test` | `password` | `/admin/dashboard` |
| Ketua Koperasi | `ketua@koperasi.test` | `password` | `/ketua/dashboard` |
| Anggota | `anggota@koperasi.test` | `password` | `/anggota/dashboard` |

> **Peringatan Keamanan:** Kredensial di atas hanya untuk pengembangan dan demo lokal. Wajib ganti email, password, dan matikan `APP_DEBUG=false` sebelum deployment ke produksi.

## Arsitektur Kode

Aplikasi menerapkan pemisahan 3 lapis agar mudah diuji dan dijelaskan:
- **Livewire Class (`app/Livewire/`):** menangani state UI, filter, pagination, modal (`<x-modal-dialog>`), validasi form, dan menangkap `DomainException` untuk ditampilkan lewat notifikasi pop-up `<x-toast />`.
- **Service Layer (`app/Services/`):** seluruh logika bisnis, perhitungan bunga flat, denda harian, plafon, SHU, penguncian baris (`lockForUpdate`), atomisitas `DB::transaction()`, pencatatan `CashFlow`, dan `ActivityLog::record()` berada di:
  - `DashboardService`, `MemberService`, `SavingService`, `LoanService`, `CashFlowService`, `SettingService`, `ActivityLogService`, dan `ReportService`.
- **Model (`app/Models/`):** definisi relasi Eloquent, casting `decimal:2`, dan `SoftDeletes` (khusus `Member`).

## Checklist Pengujian Skenario Ekstrem (Blackbox Testing)

| No | Skenario Uji | Ekspektasi Hasil Sistem |
| :--- | :--- | :--- |
| 1 | Akses `/register` publik | HTTP **404 Not Found**; tombol Register tidak muncul di halaman utama. |
| 2 | Akses lintas role (mis. Anggota buka `/admin/members` atau `/ketua/loans`) | HTTP **403 Forbidden** dari `RoleMiddleware`. |
| 3 | Nonaktifkan akun anggota (`is_active = false`) lalu anggota login / refresh halaman | Login ditolak; jika sedang login otomatis dipaksa logout ke `/login`. |
| 4 | Setor Simpanan Pokok kedua kali untuk anggota yang sudah memiliki pokok aktif | Ditolak (`DomainException` via toast error); database tidak berubah. |
| 5 | Setor Simpanan Wajib dua kali pada periode bulan & tahun yang sama | Ditolak (`DomainException` via toast error). |
| 6 | Tarik Simpanan Sukarela melebihi saldo sukarela tersedia | Ditolak dengan pesan saldo tersedia saat ini. |
| 7 | Void setoran sukarela yang saldonya sudah sempat ditarik sebagian/seluruhnya | Ditolak & di-rollback agar riwayat saldo sukarela tidak menjadi negatif. |
| 8 | Void transaksi simpanan valid dengan alasan | `is_void = true`, entri `cash_flows` terkait ikut void, `balance_after` seluruh transaksi aktif dihitung ulang kronologis. |
| 9 | Ajukan pinjaman melebihi plafon (`total simpanan × maks_plafon_kali_simpanan`) | Ditolak dengan informasi batas maksimal plafon anggota. |
| 10 | Ajukan pinjaman baru saat anggota masih memiliki pinjaman `pending`/`active` | Ditolak untuk mencegah pinjaman bertumpuk. |
| 11 | Pencairan pinjaman nominal tidak habis dibagi tenor (mis. Rp 1.000.000 / 3 bln) | Pokok bulan 1–2 `Rp 333.333,33`, bulan 3 dikoreksi `Rp 333.333,34` (total pokok tepat Rp 1.000.000,00) + tercatat di `cash_flows` keluar. |
| 12 | Bayar angsuran melompati urutan (bayar #2 sebelum #1) | Ditolak; sistem mewajibkan pelunasan berurutan. |
| 13 | Bayar angsuran melewati tanggal jatuh tempo (`due_date`) | Denda dihitung otomatis `(pokok + bunga) × (denda_harian_persen / 100) × hari_telat`; angsuran terakhir mengubah status pinjaman jadi `paid_off`. |
| 14 | Void entri otomatis simpanan/pinjaman langsung dari menu Buku Kas | Terkunci di UI & ditolak di `CashFlowService` agar integritas tetap terjaga. |
| 15 | Ubah bunga pinjaman di menu Pengaturan | Hanya berlaku untuk pengajuan baru; pinjaman lama tetap menggunakan *snapshot* bunga saat diajukan. |
| 16 | Export Laporan PDF Ber-Kop & Excel (`.xls`) + Simulasi SHU | Halaman cetak A4 menampilkan kop koperasi & kolom tanda tangan; file `.xls` terunduh rapi; estimasi SHU Anggota hanya menampilkan data milik sendiri. |

## Status & Roadmap Pengerjaan

### Fase 1: MVP Skripsi (Selesai)
- [x] Setup Laravel 12, Breeze (Livewire), Tailwind CSS, dan koneksi MySQL
- [x] Skema database inti, relasi Eloquent Model, dan Seeder awal
- [x] Multi-role auth (`admin`, `ketua`, `anggota`), validasi `is_active`, `RoleMiddleware`, dan penutupan `/register` publik
- [x] Service layer transaksi (`SavingService`, `LoanService`, `MemberService`, `DashboardService`, `CashFlowService`, `SettingService`, `ActivityLogService`, `ReportService`)
- [x] Layout dashboard responsif anti-slop & CRUD Master Data Anggota (foto KTP + toggle aktif + soft delete)
- [x] Modul Transaksi Simpanan (setor, tarik, filter periode, *void*, serta view read-only Ketua & Anggota)
- [x] Modul Pengajuan, Approval/Reject, dan Pembayaran Angsuran Pinjaman (bunga flat + denda harian otomatis)
- [x] Buku Kas Operasional, Pengaturan Dinamis, dan Log Aktivitas (*Audit Trail*)
- [x] Laporan ber-kop (Cetak/PDF A4 & Export Excel `.xls`) dan simulasi & perhitungan SHU tahunan
- [x] Dokumentasi `README.md` & checklist pengujian skenario ekstrem

### Fase 2: Go-Live Operasional (Tahap Lanjutan)
- [ ] Import saldo awal anggota dari Excel/buku lama
- [ ] Cetak kwitansi angsuran ukuran A5 / thermal
- [ ] Deployment shared hosting cPanel (domain, HTTPS, backup DB otomatis, `APP_DEBUG=false`, ganti kredensial seeder)

## Pengembang

Dikembangkan oleh **Tangkas Dev** ([@tangkasarya](https://github.com/tangkasarya)).
