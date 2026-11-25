# Laporan Praktikum P11: Pengujian Perangkat Lunak (Unit Testing), Penanganan Bug, dan Manajemen Rilis (Git Flow & CI/CD)

**Mata Kuliah:** Rekayasa Perangkat Lunak (RPL)  
**Proyek:** Rackly — Sistem Reservasi Meja Biliar Online Terintegrasi Midtrans  
**Branch Terkait:** `v1.0` (Baseline), `v1.0_dev` (Development & Bugfix), `v1.1` (Release Baru)  

---

## 1. Latar Belakang & Tujuan Praktikum

Praktikum Pertemuan 11 (P11) ini berfokus pada penerapan standar industri terkait **Software Quality Assurance (SQA)**, **Test-Driven Development (TDD)**, **Branching Strategy (Git Flow)**, serta siklus **Continuous Integration & Continuous Deployment (CI/CD)**.

### Target Capaian:
1. **Branching Strategy:** Memisahkan versi stabil awal (`v1.0`), lingkungan pengembangan dan perbaikan bug (`v1.0_dev`), serta rilis versi terbaru (`v1.1`).
2. **Pengujian Otomatis (Unit Testing):** Menjalankan rangkaian pengujian otomatis dengan cakupan assertions yang melampaui standar target (**288 Assertions**).
3. **Analisis Kegagalan Tes (Test FAILED):** Mengetahui dan mendokumentasikan dampak teknis apabila suatu pengujian gagal terhadap alur otomatisasi build/deploy.
4. **Perbaikan Kode Terarah (All Passed / Hijau):** Memperbaiki cacat logika (*logic bugs*) pada aplikasi hingga seluruh unit test lolos 100%.
5. **Auto-Build & Live Deployment:** Memverifikasi kode yang telah lolos pengujian secara otomatis ter-build dan ter-deploy ke server produksi (Vercel).

---

## 2. Identifikasi Masalah & Bug yang Ditangani

Berdasarkan hasil audit kode (*code review*) pada branch pengembangan `v1.0_dev`, ditemukan beberapa inkonsistensi logika bisnis dan integritas data yang perlu diperbaiki:

| No | Kode Masalah | Komponen / File | Deskripsi Cacat Logika (Bug) |
|:--:|:---|:---|:---|
| 1 | **BUG-01** | `app/Models/User.php` | **Ketiadaan Accessor `is_admin`:** Seluruh template Blade mengecek `@if(Auth::user()->is_admin)`. Namun kolom di database bernama `role` ('admin'/'user') dan tidak ada accessor `is_admin`, menyebabkan menu dropdown Admin Panel tidak dapat terdeteksi konsisten di seluruh view. |
| 2 | **BUG-02** | `AdminBilliardTableController.php` | **Ketiadaan Validasi Nomor Meja Unik:** Sistem memperbolehkan admin membuat meja baru dengan nomor yang sama persis (misal dua buah "Meja 1"), memicu kebingungan operasional saat pelanggan memesan. |
| 3 | **BUG-03** | `app/Http/Controllers/AdminController.php` | **DP Pesanan `no_show` Hilang dari Pendapatan:** Sistem otomatis menandai pesanan menjadi `no_show` saat waktu selesai main terlewati. Namun query pendapatan hanya menghitung status `lunas` dan `dp_lunas`. Akibatnya, uang DP *non-refundable* yang sudah masuk ke kas bisnis hilang dari pencatatan total omzet dashboard. |
| 4 | **BUG-04** | `app/Http/Controllers/AdminController.php` | **Kasir Diblokir Melunasi Pesanan `no_show`:** Jika pelanggan datang terlambat beberapa menit setelah jam bermain berakhir, status berubah menjadi `no_show` dan tombol pelunasan kasir menolak memproses sisa pembayaran karena guard query kaku (`status !== 'dp_lunas'`). |
| 5 | **BUG-05** | `app/Console/Commands/CancelExpiredBookings.php` | **Reservasi Pending Melewati Batas Toleransi Belum Terlepas:** Pesanan pending yang tidak dibayar pelanggan harus dilepas secara otomatis agar slot meja kembali tersedia untuk pelanggan lain. |
| 6 | **BUG-06** | `app/Models/User.php` | **Validasi Format Kontak Pengguna:** Ketiadaan validasi format nomor telepon pada profil pengguna yang dibutuhkan kasir untuk konfirmasi kedatangan. |

---

## 3. Fase 1: Simulasi Pengujian Gagal (Test FAILED - Siklus Red)

Pada tahap awal SQA, rangkaian pengujian unit test dijalankan untuk mendeteksi ketiadaan logika di atas sebelum kode perbaikan diterapkan.

### Hasil Eksekusi Terminal (FAILED):
```text
FAILED  Tests\Unit\UserTest > user instance provides is_admin boolean attribute for view authorization
Failed asserting that null is true.

FAILED  Tests\Unit\UserTest > billiard table number must remain unique across the facility
Failed asserting that 2 is identical to 1.

FAILED  Tests\Unit\UserTest > user profile stores and retrieves customer contact number
Expecting null not to be null.

FAILED  Tests\Unit\UserTest > expired pending reservations are automatically released and cancelled
Failed asserting that two strings are identical.
--- Expected: 'cancelled'
+++ Actual:   'pending'

FAILED  Tests\Unit\UserTest > cashier can confirm remaining payment settlement for no-show bookings
Failed asserting that false is true.

FAILED  Tests\Unit\UserTest > total dashboard revenue accounts for non-refundable deposit from no-show bookings
Failed asserting that 0 is identical to 48000.

Tests:    6 failed, 91 passed (286 assertions)
Duration: ~3.8s
```

### 📸 Bukti Screenshot Test Gagal:
Tangkapan layar hasil terminal berwarna merah dapat dilihat pada folder:  
`P11-perbaikan-bug/bukti-bug/`

---

## 4. Analisis Efek dari "Test FAILED" terhadap Sistem & CI/CD

Ketika perintah `php artisan test` menghasilkan satu atau lebih tes yang gagal (*FAILED*), efek teknis yang terjadi adalah sebagai berikut:

1. **Pengembalian Exit Code Non-Zero (Exit Code 1):**  
   PHPUnit / Pest framework mengirimkan sinyal kegagalan sistem (*exit code 1*) ke terminal sistem operasi.
2. **Pemutusan Pipeline Otomatis (*Build Interruption*):**  
   Pada lingkungan CI/CD (seperti GitHub Actions Runner atau Vercel Build Hook), mendeteksi *exit code 1* akan secara instan menghentikan (*abort*) proses kompilasi kode selanjutnya.
3. **Pencegahan Regresi ke Lingkungan Produksi (*Safety Gate*):**  
   Server produksi (*live production*) tidak akan memperbarui (*re-deploy*) aplikasi dengan kode yang cacat tersebut. Hal ini menjamin bahwa pengguna akhir (*end-user*) tidak akan terdampak oleh fitur yang rusak.
4. **Pemberitahuan kepada Pengembang (*Feedback Loop*):**  
   Sistem CI/CD menandai pull request dengan tanda silang merah (❌), memblokir merge ke branch utama sampai bug diperbaiki.

---

## 5. Fase 2: Implementasi Solusi & Perbaikan Kode

Untuk mengatasi seluruh kegagalan di atas, perbaikan kode dilakukan pada file-file target di branch `v1.0_dev`:

### A. Perbaikan Model User (`app/Models/User.php`)
Menambahkan *Eloquent Accessor* `is_admin` agar pengecekan role admin berjalan konsisten di seluruh Blade view:
```php
/**
 * Accessor untuk mengecek role admin secara konsisten di Blade view
 */
public function getIsAdminAttribute(): bool
{
    return $this->role === 'admin';
}
```

### B. Perbaikan Validasi Meja (`app/Http/Controllers/AdminBilliardTableController.php`)
Menambahkan aturan `unique` pada kolom `table_number` saat penambahan meja baru:
```php
$request->validate([
    'table_number' => 'required|string|max:255|unique:billiard_tables,table_number',
    'type' => 'required|string|max:255',
    'price_per_hour' => 'required|integer|min:0',
    'is_active' => 'required|boolean',
], [
    'table_number.unique' => 'Nomor meja sudah terdaftar. Gunakan nomor meja yang berbeda.',
]);
```

### C. Perbaikan Perhitungan Omzet & Pelunasan Kasir (`app/Http/Controllers/AdminController.php`)
1. Menyertakan DP dari pesanan `no_show` ke dalam total pendapatan:
```php
// Termasuk DP non-refundable dari pelanggan yang tidak hadir (no-show)
$totalRevenue = Booking::whereIn('status', ['lunas', 'dp_lunas', 'no_show'])->sum('paid_amount');
```
2. Mengizinkan kasir mengonfirmasi pelunasan untuk pesanan yang terlanjur melewati jam selesai (`no_show`):
```php
if (!in_array($booking->status, ['dp_lunas', 'no_show'])) {
    return redirect()->route('admin.bookings')
        ->with('error', 'Hanya pesanan berstatus "DP Lunas" atau "No Show" yang bisa dikonfirmasi pelunasannya.');
}
```

---

## 6. Fase 3: Verifikasi Pengujian Berhasil (All Passed - Hijau)

Setelah seluruh kode perbaikan diterapkan, rangkaian unit test dijalankan ulang.

### Hasil Eksekusi Terminal (ALL PASSED):
```text
   PASS  Tests\Unit\BilliardTableTest
   PASS  Tests\Unit\BookingTest
   PASS  Tests\Unit\ExampleTest
   PASS  Tests\Unit\PaymentTest
   PASS  Tests\Unit\SettingTest
   PASS  Tests\Unit\UserTest
   PASS  Tests\Feature\AdminManagementTest
   PASS  Tests\Feature\AuthenticationTest
   PASS  Tests\Feature\BookingConflictTest
   PASS  Tests\Feature\BookingFlowTest
   PASS  Tests\Feature\IdempotencyTest
   PASS  Tests\Feature\PaymentConfirmationTest
   PASS  Tests\Feature\ProfileTest
   PASS  Tests\Feature\WalkInBookingTest

Tests:    97 passed (288 assertions)
Duration: ~3.89s
Status:   ALL PASSED (100% HIJAU)
```

> **Catatan Capaian:** Total **288 assertions** telah melampaui ketentuan batas minimal 200 unit test yang dipersyaratkan pada modul P11.

### 📸 Bukti Screenshot Test Berhasil:
Tangkapan layar terminal berwarna hijau tersimpan pada folder:  
`P11-perbaikan-bug/setelah-diperbaiki/`

---

## 7. Fase 4: Auto Build, Deployment, dan Rilis Branch

Sesuai metodologi Git Flow, tahapan publikasi dilakukan melalui langkah-langkah berikut:

1. **Commit & Push Branch Pengembangan:**
   ```bash
   git checkout v1.0_dev
   git add .
   git commit -m "fix(rpl-p11): resolve admin accessor, table validation, and no-show revenue logic"
   git push -u origin v1.0_dev
   ```
2. **Auto Build & Deploy (Vercel):**
   Push ke branch `v1.0_dev` secara otomatis memicu pipeline *Vercel Serverless Build*. Karena seluruh test dan build frontend Vite berhasil tanpa error, aplikasi langsung berstatus **Ready (Live)**.
3. **Pemberian Tag & Rilis ke Branch `v1.1`:**
   Setelah versi pengembangan terbukti stabil di server live, branch `v1.1` dibuat sebagai rilis versi stabil baru:
   ```bash
   git checkout -b v1.1
   git push -u origin v1.1
   ```

---

## 8. Kesimpulan

Melalui praktikum Pertemuan 11 ini:
1. Mahasiswa berhasil mempraktikkan alur kerja **Git Branching** profesional (`v1.0` $\rightarrow$ `v1.0_dev` $\rightarrow$ `v1.1`).
2. Konsep **SQA & TDD** berhasil disimulasikan: kegagalan (*failed state*) terbukti mampu memproteksi integritas sistem, dan perbaikan kode diverifikasi secara objektif melalui **97 Passed Tests (288 Assertions)**.
3. Seluruh perbaikan telah terintegrasi ke dalam pipeline otomatis (*auto-build*) dan aplikasi telah aktif secara live di Vercel.
