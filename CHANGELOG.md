# Catatan Perubahan Proyek NERAFIN (Keuangan LSP)

Dokumen ini mencatat seluruh implementasi, migrasi, konfigurasi, controller, views, dan fitur ekspor yang telah diselesaikan sesuai dengan Product Requirement Document (PRD) dan desain UI/UX.

---

## 1. Arsitektur & Styling (Tailwind CSS & Blade Layouts)
- **Migrasi ke Tailwind CSS**:
  - Mengubah seluruh antarmuka yang sebelumnya menggunakan CSS inline kustom menjadi utilitas modern Tailwind CSS.
  - Skema warna, tata letak (layout), tipografi (Inter), kartu metrik, tabel, badge status, form input, dan modal disesuaikan 100% presisi dengan desain Figma / UI-UX mockups:
    - Navy Sidebar: `#0b1f3a` (active: `#133a58`, border: `#1b4168`, text-muted: `#8d9bb0`)
    - Primary Teal: `#0f9188` / `#108b83` (hover: `#0d8179`, soft: `#e8f7f5`)
    - Status Approved / Sukses: `#159570` (badge bg: `#e8f7f1`)
    - Status Pending / Menunggu: `#c78315` (badge bg: `#fff5df`)
    - Status Rejected / Error: `#dd4545` (badge bg: `#fdeeee`)
    - Background Halaman: `#f4f7fa`, Border: `#dce4ec`, Text: `#172033`
- **Penerapan `@extends`, `@yield`, `@stack`**:
  - `resources/views/layouts/app.blade.php`: Layout master dashboard dengan `@yield('title')`, `@yield('content')`, `@stack('styles')`, `@stack('scripts')`, navigasi sidebar responsif sesuai hak akses role (Bendahara vs Ketua), top navbar dengan identitas organisasi, badge Tahun Buku, lonceng notifikasi, dan profil user.
  - `resources/views/layouts/guest.blade.php`: Layout master autentikasi/login dengan sistem inheritance Blade.

---

## 2. Basis Data & Migrasi (`database/migrations`)
- **Migrasi `2026_11_16_125144_create_finance_system_tables.php`**:
  - `categories`: Penambahan kolom `code` (e.g. KAT-001) dan `description` (nullable).
  - `assessors`: Tabel master asesor (`id`, `code`, `name`, `no_registration`, `competency_field`, `is_active`, `timestamps`).
  - `fund_allocations`: Tabel alokasi dana (`id`, `code`, `year`, `name`, `description`, `budget_amount`, `is_active`, `timestamps`).
  - `opening_balances`: Tabel saldo awal pembukuan tahunan (`id`, `year`, `date`, `amount`, `description`, `timestamps`).
  - `assessor_savings`: Tabel tabungan asesor (`id`, `assessor_id`, `year`, `saved_amount`, `used_amount`, unique `['assessor_id', 'year']`, `timestamps`).
  - `transactions`: Tabel transaksi (`id`, `transaction_code` unique, `transaction_date`, `type` [Penerimaan/Pengeluaran], `description`, `amount`, `category_id`, `fund_allocation_id`, `assessor_id`, `assessor_saving_id`, `saving_used_amount`, `proof_document`, `status` [pending/approved/rejected], `rejection_note`, `created_by`, `approved_by`, `approved_at`, `timestamps`).

---

## 3. Model Eloquent (`app/Models`)
- `User`: Menambahkan helper method `isBendahara()` dan `isKetua()`.
- `Category`: Relasi `transactions()`, formatted code attribute `KAT-XXX`.
- `Assessor`: Relasi `savings()`, `transactions()`, formatted code attribute `ASR-XXX`, helper method `savingForYear($year)` dan `getBalanceAttribute()`.
- `FundAllocation`: Relasi `transactions()`, penghitungan otomatis `spent_amount`, `remaining_amount`, dan `percentage_used`.
- `OpeningBalance`: Casting tanggal dan desimal saldo awal.
- `AssessorSaving`: Relasi `assessor()`, `transactions()`, penghitungan otomatis `ending_balance` (`saved_amount - used_amount`).
- `Transaction`: Booted hook untuk auto-generate kode transaksi unik format `TRX-YYMMDD-XXX`, relasi ke `category`, `fundAllocation`, `assessor`, `assessorSaving`, `creator`, dan `approver`. Helper `isApproved()`, `isPending()`, `isRejected()`.

---

## 4. Seeder Data (`database/seeders/DatabaseSeeder.php`)
- Mengisi data awal sesuai tangkapan layar UI/UX:
  - User Bendahara (`bendahara@lsp-nusantara.id` / `dewi@lsp-nusantara.id`) dan Ketua (`ketua@lsp-nusantara.id`).
  - Data Master Kategori KAT-001 s.d. KAT-008.
  - Data Master Asesor ASR-001 s.d. ASR-005.
  - Data Tabungan Asesor tahun buku 2026.
  - Data Alokasi Dana AL-2026-001 s.d. AL-2026-004.
  - Saldo Awal Tahun Buku 2026 sebesar Rp 185.000.000.
  - Transaksi riil bulan September 2026 (status Approved, Pending untuk approval Ketua, dan Rejected).

---

## 5. Controller & Alur Bisnis (`app/Http/Controllers`)
1. **`Auth\LoginController`**:
   - Validasi email dan password dengan notifikasi error sesuai UI/UX 02.
   - Redirect otomatis berdasarkan role: Bendahara diarahkan ke `/dashboard`, Ketua diarahkan ke `/ketua/dashboard`.
   - Fitur logout aman dengan pembersihan session.
2. **`DashboardController`**:
   - `index()`: Dashboard Bendahara (Saldo saat ini, Penerimaan bulan berjalan, Pengeluaran bulan berjalan, Transaksi pending, tabel transaksi terbaru lintas status, alokasi dana 2026 progress bars, status proses).
   - `ketuaIndex()`: Dashboard Ketua (Saldo saat ini, Penerimaan YTD, Pengeluaran YTD, Perlu persetujuan, persetujuan terbaru dengan aksi Tinjau, rasio kesehatan arus kas, keputusan terbaru 7 hari).
3. **`CategoryController`**:
   - CRUD data master kategori, toggle status aktif/nonaktif, pencegahan hapus kategori yang telah dipakai transaksi.
4. **`AssessorController`**:
   - CRUD data master asesor, toggle status, pencarian identitas, dan fitur **Ekspor Data** (CSV).
5. **`FundAllocationController`**:
   - Pengelolaan alokasi dana per tahun anggaran, form pencatatan & pembaruan Saldo Awal tahun buku.
6. **`AssessorSavingController`**:
   - Pemantauan tabungan asesor, pencatatan penambahan tabungan & penggunaan tabungan, validasi saldo penggunaan, dan fitur **Unduh Rekap** (CSV).
7. **`TransactionController`**:
   - Form input transaksi dengan filter kategori dinamis sesuai jenis transaksi.
   - Live summary card preview ("Ringkasan pengajuan") di sisi kanan.
   - Validasi ketat: Kategori harus aktif dan bertipe sama dengan transaksi, nominal harus > 0, penggunaan tabungan asesor tidak boleh melebihi saldo tersedia.
   - Daftar riwayat transaksi lengkap dengan filter pencarian, jenis, status, periode bulanan, dan fitur **Ekspor** (CSV).
8. **`ApprovalController`**:
   - Daftar transaksi pending untuk Ketua, modal detail approval, aksi **Approve** (mengubah status menjadi approved, mencatat waktu dan approver, memotong saldo tabungan asesor jika ada), dan aksi **Reject** dengan alasan penolakan.
9. **`CashBookController`**:
   - Buku Kas mutasi kronologis khusus transaksi yang telah Approved.
   - Menghitung Saldo Awal periode, Penerimaan, Pengeluaran, dan Saldo Akhir periode.
   - Filter periode dan pos dana alokasi, serta fitur **Unduh Buku Kas** (CSV).
10. **`FinancialReportController`**:
    - Rekap transaksi Approved berdasarkan rentang tanggal dan pos alokasi.
    - Metrik Surplus periode dan Saldo akhir.
    - Rekap per kategori dengan porsi persentase.
    - Grafik batang tren bulanan (Penerimaan vs Pengeluaran).
    - Fitur **Ekspor Excel** (CSV) dan **Ekspor PDF** (audit print-ready view).

---

## 6. Fitur Ekspor yang Disediakan
1. **Master Asesor**: Tombol `Ekspor Data` mengunduh CSV berisi kode, nama, no registrasi, bidang kompetensi, saldo tabungan, dan status.
2. **Tabungan Asesor**: Tombol `Unduh Rekap` mengunduh CSV rekap tabungan, penggunaan, dan saldo akhir per tahun.
3. **Riwayat Transaksi**: Tombol `Ekspor` mengunduh CSV seluruh transaksi sesuai filter pencarian/status/periode.
4. **Buku Kas**: Tombol `Unduh Buku Kas` mengunduh CSV mutasi kas kronologis dan running saldo.
5. **Laporan Keuangan**:
   - Tombol `Ekspor Excel`: Mengunduh CSV rekap laporan keuangan lengkap dengan total dan surplus.
   - Tombol `Ekspor PDF`: Menampilkan dokumen cetak resmi berformat standar audit LSP lengkap dengan tanda tangan Bendahara dan Ketua.

---

## 7. Pengujian Otomatis (`tests/Feature`)
- `tests/Feature/FinanceSystemTest.php`:
  - 12 unit & feature test mencakup pengalihan hak akses, proteksi middleware, CRUD kategori, validasi kecocokan jenis transaksi, validasi limit tabungan asesor, siklus pengajuan & approval transaksi oleh Ketua, pembaruan saldo tabungan asesor otomatis, rejeksi transaksi, dan integritas 6 endpoint ekspor dokumen.
  - Seluruh pengujian berjalan 100% sukses (`OK (12 tests, 49 assertions)`).
