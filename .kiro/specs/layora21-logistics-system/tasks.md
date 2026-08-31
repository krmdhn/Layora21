# Implementation Plan: Sistem Informasi Logistik Layora21

## Overview

Implementasi sistem logistik Layora21 dilakukan secara inkremental, dimulai dari fondasi infrastruktur (database schema, PHP helpers, React setup), lalu modul-modul fungsional (Auth, Data Barang, Barang Masuk, Barang Keluar, dst.), dan diakhiri dengan keamanan, seed data, serta pengujian. Setiap langkah membangun di atas langkah sebelumnya sehingga tidak ada kode yang terisolasi atau tidak terintegrasi.

Stack: **React.js (Vite) + PHP Native + MySQL (XAMPP)**

---

## Tasks

- [~] 1. Setup struktur proyek dan konfigurasi dasar
  - Buat struktur direktori: `frontend/` (Vite React app) dan `backend/` (PHP Native)
  - Inisialisasi proyek React dengan Vite: `npm create vite@latest frontend -- --template react`
  - Install dependensi frontend: `recharts`, `react-router-dom`, `axios` (atau gunakan Fetch API bawaan)
  - Konfigurasi `vite.config.js` dengan proxy `/api` ke `http://localhost` (Apache XAMPP)
  - Install Tailwind CSS dengan konfigurasi `darkMode: 'class'`
  - Buat struktur folder backend: `config/`, `middleware/`, `helpers/`, `api/`
  - Install PHPUnit via Composer untuk backend testing: `composer require --dev phpunit/phpunit`
  - Install Vitest dan React Testing Library untuk frontend testing: `npm install --save-dev vitest @testing-library/react @testing-library/jest-dom`
  - Install fast-check untuk property-based testing frontend: `npm install --save-dev fast-check`
  - _Requirements: 13.1–13.5_

- [x] 2. Buat skema database MySQL
  - [x] 2.1 Buat file `database/schema.sql` dengan DDL lengkap
    - Buat tabel `admin` dengan kolom: `id_admin`, `username` (UNIQUE), `password` (bcrypt), `nama`, `role` (ENUM), `created_at`
    - Buat tabel `supplier` dengan kolom: `id_supplier`, `nama_supplier`, `alamat`, `telepon`
    - Buat tabel `barang` dengan kolom: `id_barang`, `kode_barang` (UNIQUE), `nama_barang`, `kategori`, `satuan`, `stok` (CHECK >= 0), `harga`, `id_supplier` (FK), `created_at`, `updated_at`
    - Buat tabel `barang_masuk` dengan kolom: `id_masuk`, `tanggal`, `jumlah` (CHECK 1–999999), `id_barang` (FK), `id_supplier` (FK), `keterangan`, `created_at`
    - Buat tabel `barang_keluar` dengan kolom: `id_keluar`, `tanggal`, `jumlah` (CHECK 1–999999), `id_barang` (FK), `tujuan`, `keterangan`, `created_at`
    - Tambahkan constraint `CHECK (stok >= 0)` pada tabel `barang` sebagai garis pertahanan terakhir
    - _Requirements: 13.1, 13.2, 13.3, 13.4, 13.5, 13.6_

  - [x] 2.2 Buat file `database/seed.sql` dengan data demo
    - Generate bcrypt hash untuk password `password123` (cost 10) menggunakan `password_hash()`
    - Insert 2 akun: `admin` (superadmin) dan `karyawan` (admin)
    - Insert 3 supplier
    - Insert 5+ barang dengan stok bervariasi (termasuk 1–2 barang dengan stok < 10)
    - Insert minimal 3 transaksi `barang_masuk` dan 3 transaksi `barang_keluar` yang tersebar dalam 7 hari terakhir
    - Tambahkan guard `IF NOT EXISTS` atau cek data sudah ada sebelum INSERT untuk mencegah duplikasi saat re-run
    - _Requirements: 13.7, 13.8_

- [x] 3. Implementasi PHP backend — fondasi (helpers dan middleware)
  - [x] 3.1 Buat `backend/config/database.php`
    - Implementasi fungsi `getDB(): PDO` dengan konfigurasi lengkap
    - Set `PDO::ATTR_ERRMODE` → `PDO::ERRMODE_EXCEPTION`
    - Set `PDO::ATTR_DEFAULT_FETCH_MODE` → `PDO::FETCH_ASSOC`
    - Set `PDO::ATTR_EMULATE_PREPARES` → `false`
    - Kredensial: `host=localhost`, `dbname=layora21`, `user=root`, `pass=`
    - _Requirements: 12.5_

  - [x] 3.2 Buat `backend/helpers/response.php`
    - Implementasi `jsonSuccess($data, $message, $code)`: set `Content-Type: application/json`, `http_response_code`, `echo json_encode`, lalu `exit`
    - Implementasi `jsonError($message, $code, $data)`: set header, kode, lalu `echo json_encode(['success'=>false,...])` dan `exit`
    - _Requirements: 12.6_

  - [x] 3.3 Buat `backend/helpers/validation.php`
    - Implementasi `requireFields(array $fields, array $data): ?string` — kembalikan `null` jika valid, atau nama field pertama yang kosong
    - Implementasi `validateLength(string $value, int $max, string $fieldName): ?string`
    - Implementasi `validateInt(mixed $value, int $min, int $max, string $fieldName): ?string`
    - _Requirements: 12.3, 12.4_

  - [x] 3.4 Buat `backend/helpers/security.php`
    - Implementasi `setCorsHeaders()`: set `Access-Control-Allow-Origin`, `Access-Control-Allow-Credentials: true`, `Access-Control-Allow-Methods`, `Access-Control-Allow-Headers`
    - Handle preflight `OPTIONS` request dengan `http_response_code(204); exit;`
    - Implementasi `sanitizeInput(string $input): string` — hanya `trim()`
    - Implementasi `checkLoginRateLimit()`: cek `$_SESSION['login_attempts']` dan `$_SESSION['login_lockout_until']`; jika terkunci kirim HTTP 429 dan `exit`
    - _Requirements: 1.8, 12.7_

  - [x] 3.5 Buat `backend/helpers/csv.php`
    - Implementasi `generateCsv(array $headers, array $rows): void`
    - Tulis UTF-8 BOM (`\xEF\xBB\xBF`) sebelum konten
    - Set `Content-Type: text/csv; charset=UTF-8`
    - Set `Content-Disposition: attachment; filename="laporan-logistik-YYYY-MM-DD.csv"`
    - _Requirements: 7.5_

  - [x] 3.6 Buat `backend/middleware/auth.php`
    - Panggil `session_start()`, periksa `$_SESSION['user_id']`
    - Jika tidak ada, kembalikan HTTP 401 dengan pesan "Sesi tidak valid atau telah berakhir." dan `exit`
    - _Requirements: 12.1, 12.2_

  - [x] 3.7 Buat `backend/middleware/admin_only.php`
    - Harus di-require setelah `auth.php`
    - Periksa `$_SESSION['role'] === 'superadmin'`
    - Jika tidak, kembalikan HTTP 403 dengan pesan "Anda tidak memiliki akses ke modul ini." dan `exit`
    - _Requirements: 8.3_


- [x] 4. Implementasi endpoint autentikasi (Login & Logout)
  - [x] 4.1 Buat `backend/api/auth/login.php`
    - Panggil `setCorsHeaders()` dan `session_start()`
    - Validasi method `POST`, field `username` dan `password` tidak kosong (HTTP 400)
    - Validasi panjang: username ≤ 100 karakter, password ≤ 255 karakter (HTTP 400)
    - Panggil `checkLoginRateLimit()` sebelum query database
    - Query tabel `admin` menggunakan prepared statement berdasarkan `username`
    - Verifikasi password dengan `password_verify()` terhadap bcrypt hash
    - Jika gagal: increment `$_SESSION['login_attempts']`, jika ≥ 3 set lockout 15 menit, kembalikan HTTP 401
    - Jika berhasil: reset `login_attempts`, set `$_SESSION['user_id']`, `username`, `nama`, `role`, kembalikan HTTP 200 + data user
    - _Requirements: 1.2, 1.3, 1.4, 1.6, 1.8, 1.9_

  - [x] 4.2 Buat `backend/api/auth/logout.php`
    - Require `auth.php` middleware
    - Panggil `session_destroy()` untuk menghapus session server-side
    - Kembalikan HTTP 200 dengan pesan berhasil
    - _Requirements: 9.2_

- [~] 5. Checkpoint — Backend fondasi selesai
  - Pastikan semua helper dan middleware dapat di-require tanpa error PHP
  - Pastikan koneksi PDO berhasil ke database `layora21`
  - Pastikan endpoint login mengembalikan JSON yang benar
  - Pastikan semua unit test PHP lulus. Tanyakan kepada pengguna jika ada pertanyaan.

- [ ] 6. Implementasi React base layout, routing, dan auth context
  - [x] 6.1 Buat `src/hooks/useAuth.js`
    - Implementasi hook yang mengembalikan `{ user, loading, login, logout }`
    - `user`: objek `{ id, username, nama, role }` atau `null`
    - Saat mount, panggil API `GET /api/auth/check.php` (atau parsing session) untuk memverifikasi sesi aktif
    - `login(credentials)`: POST ke `/api/auth/login.php`, simpan user ke state
    - `logout()`: POST ke `/api/auth/logout.php`, hapus user dari state
    - _Requirements: 1.1, 1.5, 1.7, 9.3, 9.4, 9.5_

  - [x] 6.2 Buat `src/hooks/useDarkMode.js`
    - Implementasi hook yang mengembalikan `{ isDark, toggleDarkMode }`
    - Baca preferensi dari `localStorage['theme']` saat mount
    - Tambah/hapus class `dark` pada `document.documentElement`
    - Default ke mode terang jika tidak ada preferensi tersimpan
    - _Requirements: 10.5, 10.6, 10.11_

  - [x] 6.3 Buat `src/services/api.js`
    - Wrapper di atas `fetch` dengan `credentials: 'include'` untuk semua request
    - Tambahkan `Content-Type: application/json` pada POST/PUT
    - Pada respons non-2xx, lempar `Error` dengan pesan dari `response.message`
    - Pada HTTP 401, redirect ke `/login`
    - Export fungsi helper: `apiGet(url)`, `apiPost(url, data)`, `apiPut(url, data)`, `apiDelete(url)`
    - _Requirements: 9.4, 9.5, 12.1_

  - [-] 6.4 Buat komponen layout: `AppLayout.jsx`, `Sidebar.jsx`, `Header.jsx`
    - `AppLayout.jsx`: wrapper dengan sidebar 250px + header 64px + area konten utama
    - `Sidebar.jsx`: tampilkan branding "layora21 / ruang kerja logistik", menu navigasi berdasarkan role (sembunyikan "Kelola Admin" untuk role admin), sorot item aktif via `useLocation()`
    - `Header.jsx`: tampilkan nama dan role user yang login, tombol toggle dark mode, tombol logout
    - _Requirements: 10.1, 10.2, 10.3, 10.4, 8.1, 8.2_

  - [-] 6.5 Buat shared UI components: `SummaryCard.jsx`, `DataTable.jsx`, `Modal.jsx`, `Toast.jsx`, `ConfirmDialog.jsx`, `LoadingSpinner.jsx`, `EmptyState.jsx`
    - `SummaryCard`: props `title`, `value`, `icon`, `color`
    - `DataTable`: props `columns`, `data`, `loading`, `emptyMessage`; tampilkan `LoadingSpinner` saat loading
    - `Modal`: props `isOpen`, `onClose`, `title`, `children`; animasi slide-in
    - `Toast`: props `message`, `type` (`success`/`error`), `duration` (3–5 detik); slide-in dari kanan atas
    - `ConfirmDialog`: props `isOpen`, `onConfirm`, `onCancel`, `message`
    - _Requirements: 10.7, 10.8, 10.9, 10.10_

  - [-] 6.6 Buat `src/utils/stockStatus.js` dan `src/utils/formatDate.js`
    - `getStockStatus(stok)`: kembalikan `{ label, color }` — "Aman"/green (≥10), "Hampir Habis"/yellow (1–9), "Habis"/red (0)
    - `formatDate(dateString)`: konversi `YYYY-MM-DD` → `DD/MM/YYYY`
    - `formatDatetime(dateString)`: konversi ISO string → `DD/MM/YYYY HH:mm`
    - _Requirements: 6.4_

  - [~] 6.7 Setup routing React Router dan ProtectedRoute di `App.jsx`
    - Definisikan semua route: `/login`, `/dashboard`, `/items`, `/incoming`, `/outgoing`, `/stock-monitoring`, `/reports`, `/admins`
    - `ProtectedRoute`: cek `useAuth().user`, redirect ke `/login` jika null dan loading selesai
    - `SuperadminRoute`: cek `user.role === 'superadmin'`, redirect ke `/dashboard` jika tidak
    - Buat `backend/api/auth/check.php` (endpoint ringan yang mengembalikan data sesi aktif atau 401)
    - _Requirements: 1.1, 1.7, 8.1, 8.2_

- [ ] 7. Implementasi halaman Login
  - [~] 7.1 Buat `src/pages/Login.jsx`
    - Form dengan field `username` dan `password`
    - Submit memanggil `useAuth().login()` via `POST /api/auth/login.php`
    - Tampilkan pesan error dari backend jika login gagal (inline di form)
    - Redirect ke `/dashboard` setelah login berhasil
    - Jika sudah login dan buka `/login`, redirect ke `/dashboard`
    - Animasi fade-in pada transisi sukses
    - _Requirements: 1.1, 1.3, 1.4, 1.5, 1.7_


- [ ] 8. Implementasi modul Data Barang (backend + frontend)
  - [~] 8.1 Buat endpoint PHP untuk Data Barang
    - Buat `backend/api/barang/list.php` — `GET /api/barang`: query JOIN barang + supplier, kembalikan JSON
    - Buat `backend/api/barang/create.php` — `POST /api/barang`: validasi field wajib, cek duplikat kode (HTTP 409), cek supplier ada (HTTP 404), INSERT, kembalikan HTTP 201
    - Buat `backend/api/barang/update.php` — `PUT /api/barang/{id}`: validasi, cek ID ada (HTTP 404), UPDATE, kembalikan HTTP 200
    - Buat `backend/api/barang/delete.php` — `DELETE /api/barang/{id}`: cek ID ada (HTTP 404), cek referensi di barang_masuk/keluar (HTTP 409), DELETE, kembalikan HTTP 200
    - Semua endpoint: require `auth.php`, gunakan prepared statement, set CORS headers
    - _Requirements: 3.2, 3.3, 3.4, 3.5, 3.6, 3.7, 3.8, 3.9, 3.10, 3.11_

  - [~] 8.2 Buat `src/pages/Items.jsx`
    - Fetch data dari `GET /api/barang`, tampilkan di `DataTable` dengan kolom: kode_barang, nama_barang, kategori, satuan, stok, harga, nama Supplier
    - Tambah tombol "Tambah Barang" yang membuka `Modal` dengan form
    - Tambah tombol Edit per baris yang membuka `Modal` dengan form terisi
    - Tambah tombol Hapus per baris yang membuka `ConfirmDialog`
    - Filter pencarian real-time (case-insensitive substring) berdasarkan nama_barang atau kode_barang di sisi klien
    - Tampilkan `Toast` sukses/error setelah operasi
    - Refresh data tabel otomatis setelah tambah/edit/hapus berhasil
    - _Requirements: 3.1, 3.12, 3.13, 10.9, 10.10_

- [ ] 9. Implementasi modul Supplier (backend + frontend)
  - [~] 9.1 Buat endpoint PHP untuk Supplier
    - Buat `backend/api/supplier/list.php` — `GET /api/supplier`: query semua supplier, kembalikan JSON
    - Buat `backend/api/supplier/create.php` — `POST /api/supplier`: validasi `nama_supplier` (wajib, ≤100 karakter), INSERT, kembalikan HTTP 201
    - Buat `backend/api/supplier/update.php` — `PUT /api/supplier/{id}`: validasi, cek ID ada, UPDATE, kembalikan HTTP 200
    - Buat `backend/api/supplier/delete.php` — `DELETE /api/supplier/{id}`: cek ID ada (HTTP 404), cek referensi di barang/barang_masuk (HTTP 409), DELETE, kembalikan HTTP 200
    - Semua endpoint: require `auth.php`, prepared statement, CORS headers
    - _Requirements: 11.1, 11.2, 11.3, 11.4, 11.5, 11.6, 11.7_

  - [~] 9.2 Integrasikan komponen Kelola Supplier di frontend
    - Buat halaman atau komponen yang dapat diakses oleh semua Staff_Gudang
    - Tampilkan tabel supplier, form tambah/edit dalam Modal, konfirmasi hapus
    - _Requirements: 11.8_

- [ ] 10. Implementasi modul Barang Masuk (backend + frontend)
  - [~] 10.1 Buat endpoint PHP untuk Barang Masuk
    - Buat `backend/api/barang-masuk/list.php` — `GET /api/barang-masuk`: query JOIN barang_masuk + barang + supplier, urutkan berdasarkan tanggal terbaru, kembalikan JSON
    - Buat `backend/api/barang-masuk/create.php` — `POST /api/barang-masuk`: validasi field wajib, validasi jumlah (1–999999), cek barang + supplier ada, jalankan **transaksi atomik** (BEGIN → INSERT → UPDATE stok → COMMIT, atau ROLLBACK)
    - Buat `backend/api/barang-masuk/delete.php` — `DELETE /api/barang-masuk/{id}`: cek id_masuk ada, cek penghapusan tidak menyebabkan stok negatif (HTTP 422), jalankan transaksi atomik (BEGIN → DELETE → UPDATE stok - jumlah → COMMIT)
    - _Requirements: 4.2, 4.3, 4.4, 4.5, 4.6, 4.7, 4.8, 4.9_

  - [~] 10.2 Buat `src/pages/Incoming.jsx`
    - Fetch data dari `GET /api/barang-masuk`, tampilkan di `DataTable` dengan kolom: tanggal, kode_barang, nama_barang, nama_supplier, jumlah, keterangan
    - Tombol "Tambah Barang Masuk" membuka `Modal` dengan form
    - Form berisi dropdown pilih Barang (dari `/api/barang`) dan dropdown pilih Supplier (dari `/api/supplier`)
    - Filter pencarian real-time (debounce 300ms) berdasarkan nama_barang atau nama_supplier di sisi klien
    - Tombol hapus per baris dengan `ConfirmDialog`
    - _Requirements: 4.1, 4.10, 4.11_


- [~] 11. Checkpoint — Modul transaksi masuk selesai
  - Pastikan stok barang bertambah setelah POST Barang Masuk berhasil
  - Pastikan rollback bekerja jika terjadi error di tengah transaksi
  - Pastikan DELETE Barang Masuk ditolak jika akan menyebabkan stok negatif
  - Pastikan semua test lulus. Tanyakan kepada pengguna jika ada pertanyaan.

- [ ] 12. Implementasi modul Barang Keluar (backend + frontend)
  - [~] 12.1 Buat endpoint PHP untuk Barang Keluar
    - Buat `backend/api/barang-keluar/list.php` — `GET /api/barang-keluar`: query JOIN barang_keluar + barang, kembalikan JSON
    - Buat `backend/api/barang-keluar/create.php` — `POST /api/barang-keluar`: validasi field wajib + jumlah (1–999999) + tujuan (≤255) + keterangan (≤500), jalankan transaksi atomik dengan **`SELECT stok FROM barang WHERE id_barang = ? FOR UPDATE`**, cek stok mencukupi (HTTP 422 jika tidak), INSERT barang_keluar, UPDATE stok - jumlah, COMMIT
    - Buat `backend/api/barang-keluar/delete.php` — `DELETE /api/barang-keluar/{id}`: cek id_keluar ada (HTTP 404), jalankan transaksi atomik (DELETE + UPDATE stok + jumlah), kembalikan HTTP 200
    - _Requirements: 5.2, 5.3, 5.4, 5.5, 5.6, 5.7, 5.8, 5.9, 12.8_

  - [~] 12.2 Buat `src/pages/Outgoing.jsx`
    - Fetch data dari `GET /api/barang-keluar`, tampilkan di `DataTable` dengan kolom: tanggal, kode_barang, nama_barang, jumlah, tujuan, keterangan
    - Tombol "Tambah Barang Keluar" membuka `Modal` dengan form
    - Form berisi dropdown pilih Barang yang menampilkan nilai stok saat ini
    - Filter pencarian real-time (debounce 300ms) berdasarkan nama_barang atau tujuan di sisi klien
    - Tampilkan pesan error stok tidak mencukupi dari backend di form
    - _Requirements: 5.1, 5.10, 5.11_

- [ ] 13. Implementasi halaman Dashboard
  - [~] 13.1 Buat endpoint PHP untuk Dashboard
    - Buat `backend/api/dashboard/summary.php` — `GET /api/dashboard/summary`: query `total_sku` (COUNT barang), `masuk_hari_ini` (SUM barang_masuk.jumlah WHERE tanggal = CURDATE()), `keluar_hari_ini` (SUM barang_keluar.jumlah WHERE tanggal = CURDATE()), `stok_menipis` (COUNT barang WHERE stok < 10), kembalikan JSON dalam ≤3 detik
    - Buat `backend/api/dashboard/chart.php` — `GET /api/dashboard/chart`: query agregat transaksi per hari untuk 7 hari terakhir (dari 6 hari lalu hingga hari ini), kembalikan array `{ tanggal, masuk, keluar }` sebanyak 7 item
    - Require `auth.php` pada kedua endpoint
    - _Requirements: 2.2, 2.5_

  - [~] 13.2 Buat `src/pages/Dashboard.jsx`
    - Fetch dari `GET /api/dashboard/summary` dan `GET /api/dashboard/chart` secara paralel
    - Tampilkan 4 kartu `SummaryCard`: total jenis barang, barang masuk hari ini, barang keluar hari ini, jumlah stok di bawah 10
    - Tampilkan grafik batang Recharts dari data chart (sumbu-X: tanggal, sumbu-Y: jumlah unit, dua Bar: masuk dan keluar)
    - Tampilkan tabel peringatan stok < 10 dengan kolom nama_barang dan stok, diurutkan dari terkecil
    - Tampilkan nama dan role pengguna di header
    - Jika summary error: tampilkan nilai "-" pada semua kartu + pesan "Gagal memuat data ringkasan."
    - Jika chart error: tampilkan area kosong + pesan "Gagal memuat data grafik."
    - _Requirements: 2.1, 2.3, 2.4, 2.6, 2.7, 2.8_

- [ ] 14. Implementasi halaman Monitoring Stok
  - [~] 14.1 Buat endpoint PHP untuk Monitoring Stok
    - Buat `backend/api/monitoring-stok/list.php` — `GET /api/monitoring-stok`: query semua barang (id, kode, nama, kategori, satuan, stok), kembalikan JSON dalam ≤3 detik
    - Require `auth.php`
    - _Requirements: 6.2_

  - [~] 14.2 Buat `src/pages/StockMonitoring.jsx`
    - Fetch dari `GET /api/monitoring-stok`
    - Gunakan `getStockStatus()` untuk menghitung label dan warna setiap baris
    - Tampilkan tabel dengan kolom: kode_barang, nama_barang, kategori, satuan, stok, status stok (badge berwarna)
    - Color coding baris: hijau untuk "Aman", kuning untuk "Hampir Habis", merah untuk "Habis"
    - Dropdown filter kategori (filter sisi klien dalam ≤500ms)
    - Kolom pencarian real-time (≤500ms per keystroke) berdasarkan nama_barang atau kode_barang
    - Kartu ringkasan di atas tabel: total jenis barang, jumlah "Hampir Habis", jumlah "Habis" (diperbarui mengikuti filter aktif)
    - Jika tidak ada hasil filter: tampilkan "Tidak ada barang yang sesuai dengan filter yang dipilih."
    - Jika API error: tampilkan "Gagal memuat data stok."
    - _Requirements: 6.1, 6.3, 6.4, 6.5, 6.6, 6.7, 6.8, 6.9_

- [ ] 15. Implementasi halaman Laporan Logistik
  - [~] 15.1 Buat endpoint PHP untuk Laporan
    - Buat `backend/api/laporan/summary.php` — `GET /api/laporan`: terima query params `tanggal_mulai`, `tanggal_selesai`, `jenis`; query SUM barang_masuk.jumlah dan barang_keluar.jumlah per barang dalam rentang tanggal inklusif; kembalikan JSON dengan array summary + periode
    - Buat `backend/api/laporan/export-csv.php` — `GET /api/laporan/export-csv`: query sama dengan summary, panggil `generateCsv()` dengan kolom nama_barang, total_masuk, total_keluar; set `Content-Disposition: attachment; filename="laporan-logistik-YYYY-MM-DD.csv"`
    - Require `auth.php` pada kedua endpoint
    - _Requirements: 7.3, 7.5_

  - [~] 15.2 Buat `src/pages/Reports.jsx`
    - Form filter: input tanggal mulai, tanggal selesai, dropdown jenis laporan (default "Semua")
    - Validasi sisi klien: jika tanggal_mulai > tanggal_selesai, tampilkan pesan validasi dan jangan kirim request
    - Tombol "Tampilkan Laporan" → fetch dari `GET /api/laporan?tanggal_mulai=...&tanggal_selesai=...&jenis=...`
    - Tampilkan hasil di tabel dengan kolom: nama_barang, total_masuk, total_keluar
    - Tampilkan grafik batang Recharts (total masuk dan keluar per barang)
    - Tombol "Ekspor CSV" → request ke `GET /api/laporan/export-csv` dan trigger download file
    - Jika tidak ada data: tampilkan "Tidak ada data transaksi untuk periode yang dipilih."
    - Jika API error: tampilkan "Gagal memuat data laporan. Silakan coba lagi."
    - _Requirements: 7.1, 7.2, 7.4, 7.6, 7.7, 7.8, 7.9_

  - [ ]* 15.3 Tulis unit test dan property test untuk Laporan
    - Test filter tanggal inklusif: semua record hasil dalam rentang [mulai, selesai]
    - Test validasi sisi klien: tanggal_mulai > tanggal_selesai → tidak ada API call
    - Test ekspor CSV: jumlah baris sama dengan jumlah record JSON, nilai total_masuk dan total_keluar identik
    - **Property 10: Report Date Range Filtering**
    - Generator: arbitrary valid date range `[mulai, selesai]` dimana `mulai <= selesai`
    - Verifikasi: semua `tanggal` pada data hasil memenuhi `mulai <= tanggal <= selesai`
    - **Property 11: CSV Round-Trip Data Integrity**
    - Generator: arbitrary filtered dataset dengan N rows
    - Verifikasi: CSV berisi tepat N baris data, sama persis dengan response JSON
    - Jalankan minimal 100 iterasi per property
    - Tag: `Feature: layora21-logistics-system, Property 10/11`
    - **Validates: Requirements 7.3, 7.5**

- [ ] 16. Implementasi modul Kelola Admin
  - [~] 16.1 Buat endpoint PHP untuk Kelola Admin
    - Buat `backend/api/admin/list.php` — `GET /api/admin`: require `auth.php` + `admin_only.php`, query semua admin **tanpa field password**, kembalikan JSON
    - Buat `backend/api/admin/create.php` — `POST /api/admin`: require `admin_only.php`, validasi field wajib + panjang (username 1–50, password ≥8, nama 1–100), cek username duplikat (HTTP 409), hash password dengan bcrypt, INSERT, kembalikan HTTP 201
    - Buat `backend/api/admin/update.php` — `PUT /api/admin/{id}`: require `admin_only.php`, cek ID ada (HTTP 404), jika field password tidak kosong maka hash ulang, UPDATE, kembalikan HTTP 200
    - Buat `backend/api/admin/delete.php` — `DELETE /api/admin/{id}`: require `admin_only.php`, cek ID ada (HTTP 404), cek ID tidak sama dengan `$_SESSION['user_id']` (HTTP 403), DELETE, kembalikan HTTP 200
    - _Requirements: 8.3, 8.4, 8.5, 8.6, 8.7, 8.8, 8.9, 8.10, 8.11, 8.12, 8.13_

  - [~] 16.2 Buat `src/pages/Admins.jsx`
    - Hanya dapat diakses jika `user.role === 'superadmin'` (dilindungi `SuperadminRoute`)
    - Tampilkan tabel dengan kolom: username, nama, peran, tanggal dibuat
    - Form tambah/edit Admin dalam `Modal` dengan validasi panjang sisi klien
    - Konfirmasi hapus via `ConfirmDialog`
    - _Requirements: 8.1, 8.2, 8.4, 8.14_

  - [ ]* 16.3 Tulis unit test untuk Kelola Admin
    - Test akses dengan role bukan superadmin → HTTP 403
    - Test tambah admin sukses → HTTP 201, password tidak dikembalikan
    - Test tambah admin dengan username duplikat → HTTP 409
    - Test hapus akun diri sendiri → HTTP 403
    - Test update password baru → di-hash bcrypt sebelum disimpan
    - _Requirements: 8.3, 8.6, 8.8, 8.13_

  - [ ]* 16.4 Tulis property test untuk Authorization Guard
    - **Property 7: Role Authorization Guard**
    - Generator: arbitrary valid session dengan role `admin` (bukan superadmin)
    - Verifikasi: setiap request ke endpoint `/api/admin/*` mengembalikan HTTP 403
    - Jalankan minimal 100 iterasi
    - Tag: `Feature: layora21-logistics-system, Property 7: role authorization guard`
    - **Validates: Requirements 8.3**

- [ ] 17. Implementasi keamanan dan validasi API (hardening)
  - [~] 17.1 Verifikasi semua endpoint menggunakan prepared statements
    - Review seluruh file PHP di `backend/api/` untuk memastikan tidak ada query string concatenation
    - Pastikan `PDO::ATTR_EMULATE_PREPARES => false` aktif di semua koneksi
    - _Requirements: 12.5_

  - [~] 17.2 Verifikasi auth middleware dipasang di semua endpoint
    - Pastikan setiap file di `backend/api/` (kecuali `auth/login.php`) memiliki `require_once '../../middleware/auth.php'`
    - Test request tanpa session ke masing-masing endpoint → semua harus mengembalikan HTTP 401
    - _Requirements: 12.1, 12.2_

  - [~] 17.3 Verifikasi header CORS dan Content-Type
    - Pastikan `setCorsHeaders()` dipanggil di setiap file PHP API
    - Pastikan setiap respons memiliki `Content-Type: application/json`
    - _Requirements: 12.6, 12.7_

  - [ ]* 17.4 Tulis property test untuk Authentication Guard
    - **Property 6: Authentication Guard**
    - Generator: arbitrary HTTP request ke arbitrary endpoint selain `POST /api/auth/login.php` tanpa session cookie
    - Verifikasi: semua request mengembalikan HTTP 401 dan tidak mengembalikan data bisnis
    - Jalankan minimal 100 iterasi
    - Tag: `Feature: layora21-logistics-system, Property 6: authentication guard`
    - **Validates: Requirements 12.1, 12.2, 9.4**

- [ ] 18. Seed data, integrasi akhir, dan pengujian menyeluruh
  - [~] 18.1 Jalankan `database/schema.sql` dan `database/seed.sql` pada MySQL XAMPP
    - Verifikasi semua 5 tabel terbentuk dengan constraint yang benar
    - Verifikasi data seed: 2 akun admin, 3 supplier, 5+ barang, 3+ transaksi masuk dan keluar
    - Verifikasi password hash dapat diverifikasi dengan `password_verify('password123', $hash)`
    - _Requirements: 13.1–13.8_

  - [~] 18.2 Lakukan end-to-end smoke test via kode otomatis
    - Tulis integration test PHP yang menguji full flow: login → create barang masuk → verifikasi stok bertambah → create barang keluar → verifikasi stok berkurang → delete barang keluar → verifikasi stok pulih
    - Verifikasi constraint `CHECK (stok >= 0)` di level database aktif (coba INSERT stok negatif langsung → harus gagal)
    - Verifikasi responsif layout: tidak ada elemen yang overflow pada viewport 1024px
    - _Requirements: 4.3, 4.7, 5.3, 5.8, 10.8, 13.6_

  - [ ]* 18.3 Jalankan seluruh test suite dan pastikan semua lulus
    - Jalankan: `cd frontend && npx vitest --run`
    - Jalankan: `cd backend && ./vendor/bin/phpunit tests/`
    - Pastikan semua property test (Properties 1–12) lulus dengan minimal 100 iterasi masing-masing
    - _Requirements: semua_

- [~] 19. Checkpoint akhir — Sistem siap demo
  - Pastikan semua 9 modul (Login, Dashboard, Data Barang, Barang Masuk, Barang Keluar, Monitoring Stok, Laporan, Kelola Admin, Logout) berfungsi
  - Pastikan dark mode toggle berfungsi dan preferensi tersimpan
  - Pastikan notifikasi toast muncul untuk semua operasi CRUD
  - Pastikan semua test lulus. Tanyakan kepada pengguna jika ada pertanyaan.

---

## Notes

- Tasks ditandai dengan `*` adalah opsional dan dapat dilewati untuk implementasi MVP yang lebih cepat
- Setiap task mereferensikan nomor requirement spesifik untuk keterlacakan
- Checkpoint memastikan validasi inkremental di titik-titik kritis
- Property test memvalidasi properti kebenaran universal (tidak ada stok negatif, auth guard, dsb.)
- Unit test memvalidasi contoh spesifik dan edge case
- Semua kode PHP harus menggunakan prepared statement — tidak ada exception
- Semua perubahan stok harus atomik dengan transaksi PDO — tidak ada exception
- Frontend tidak boleh mengandung logika bisnis atau kalkulasi stok

## Task Dependency Graph

```json
{
  "waves": [
    { "id": 0, "tasks": ["2.1", "2.2"] },
    { "id": 1, "tasks": ["3.1", "3.2", "3.3", "3.4", "3.5"] },
    { "id": 2, "tasks": ["3.6", "3.7", "3.8"] },
    { "id": 3, "tasks": ["4.1", "4.2", "6.1", "6.2", "6.3"] },
    { "id": 4, "tasks": ["4.3", "6.4", "6.5", "6.6"] },
    { "id": 5, "tasks": ["6.7", "6.8", "6.9", "7.1"] },
    { "id": 6, "tasks": ["7.2", "8.1", "9.1"] },
    { "id": 7, "tasks": ["8.2", "8.3", "8.4", "9.2", "10.1"] },
    { "id": 8, "tasks": ["10.2", "10.3", "10.4", "10.5", "13.1"] },
    { "id": 9, "tasks": ["12.1", "13.2"] },
    { "id": 10, "tasks": ["12.2", "12.3", "12.4", "12.5", "12.6", "14.1"] },
    { "id": 11, "tasks": ["14.2", "15.1", "16.1"] },
    { "id": 12, "tasks": ["15.2", "15.3", "16.2", "16.3", "16.4"] },
    { "id": 13, "tasks": ["17.1", "17.2", "17.3"] },
    { "id": 14, "tasks": ["17.4", "18.1"] },
    { "id": 15, "tasks": ["18.2", "18.3"] }
  ]
}
```
