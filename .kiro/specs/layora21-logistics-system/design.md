# Design Document — Sistem Informasi Logistik Layora21

## Overview

Sistem Informasi Logistik Layora21 adalah aplikasi web internal untuk manajemen gudang yang dibangun dengan arsitektur **decoupled SPA + REST API**. Frontend berupa aplikasi React.js (Vite) yang bertugas murni sebagai UI renderer, sementara seluruh logika bisnis, validasi, kalkulasi stok, dan autentikasi dijalankan di sisi backend PHP Native yang berjalan di atas XAMPP/Apache dengan database MySQL.

Sistem ini bukan aplikasi e-commerce. Cakupannya terbatas pada operasi logistik internal: pencatatan barang masuk/keluar, pemantauan stok real-time, dan pelaporan transaksi. Target pengguna adalah Staff Gudang dengan dua level akses: **admin** dan **superadmin**.

### Tujuan Desain

- **Kebenaran transaksi stok**: Setiap perubahan stok harus atomik dan konsisten. Stok tidak boleh bernilai negatif dalam kondisi apapun.
- **Pemisahan tanggung jawab ketat**: Frontend tidak boleh memiliki logika bisnis; semua validasi dan kalkulasi ada di backend PHP.
- **Keamanan berbasis sesi**: Semua endpoint (kecuali login) dilindungi oleh PHP session. Tidak ada JWT.
- **Kemudahan deployment lokal**: Sistem harus berjalan di XAMPP tanpa konfigurasi server yang kompleks.

### Technology Stack

| Layer | Teknologi | Versi Target |
|---|---|---|
| Frontend | React.js + Vite | React 18, Vite 5 |
| Backend | PHP Native | PHP 8.1+ |
| Database | MySQL | 8.0+ via XAMPP |
| HTTP Client (FE) | Axios atau Fetch API | — |
| Charts | Recharts | 2.x |
| Web Server | Apache via XAMPP | — |
| Package Manager | npm | — |

---

## Architecture

### High-Level Architecture Diagram

```mermaid
graph TB
    subgraph Browser["Browser (localhost:5173 dev / localhost prod)"]
        FE["React.js SPA\n(Vite)"]
    end

    subgraph XAMPP["XAMPP / Apache (localhost:80)"]
        PHP["PHP Native REST API\n/api/**/*.php"]
        SESS["PHP Session Store\n(Server-side)"]
        PHP --> SESS
    end

    subgraph DB["MySQL (localhost:3306)"]
        T1["admin"]
        T2["supplier"]
        T3["barang"]
        T4["barang_masuk"]
        T5["barang_keluar"]
    end

    FE -- "HTTP/JSON + credentials\n(withCredentials: true)" --> PHP
    PHP -- "PDO Prepared Statements" --> DB
```

### Request Lifecycle

```mermaid
sequenceDiagram
    participant FE as React Frontend
    participant MW as PHP Middleware (auth.php)
    participant API as PHP API Handler
    participant DB as MySQL

    FE->>MW: HTTP Request + Cookie (PHPSESSID)
    MW->>MW: session_start(), check $_SESSION['user_id']
    alt Session tidak valid
        MW-->>FE: HTTP 401 { success: false, message: "Sesi tidak valid." }
    else Session valid
        MW->>API: Lanjutkan ke handler
        API->>DB: PDO Prepared Statement
        DB-->>API: Result Set
        API-->>FE: HTTP 200 { success: true, data: {...} }
    end
```

### Vite Proxy Configuration

Selama development, Vite dikonfigurasi untuk mem-proxy semua permintaan `/api/*` ke `http://localhost` (XAMPP), sehingga frontend dapat menggunakan URL relatif dan tidak ada masalah CORS di lingkungan development.

```js
// vite.config.js
export default defineConfig({
  server: {
    proxy: {
      '/api': {
        target: 'http://localhost',
        changeOrigin: true,
        secure: false,
      }
    }
  }
})
```

Di production (keduanya di XAMPP), frontend di-build ke folder `frontend/dist/` yang di-serve langsung oleh Apache, dan tidak perlu proxy.

### CORS Strategy

Backend mengizinkan CORS dari dua origin:
- `http://localhost:5173` — Vite dev server
- `http://localhost` — Apache production

Header yang dikirim:
```
Access-Control-Allow-Origin: http://localhost:5173
Access-Control-Allow-Credentials: true
Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS
Access-Control-Allow-Headers: Content-Type
```

Setiap file PHP API memanggil fungsi `setCorsHeaders()` dari `helpers/security.php` di baris pertama.

---

## Components and Interfaces

### Backend Components

#### `backend/config/database.php`

Menyediakan satu fungsi `getDB(): PDO` yang mengembalikan instance PDO dengan konfigurasi:
- `PDO::ATTR_ERRMODE` → `PDO::ERRMODE_EXCEPTION`
- `PDO::ATTR_DEFAULT_FETCH_MODE` → `PDO::FETCH_ASSOC`
- `PDO::ATTR_EMULATE_PREPARES` → `false` (mencegah SQL injection melalui type juggling)

Koneksi menggunakan kredensial MySQL default XAMPP: `host=localhost`, `dbname=layora21`, `user=root`, `pass=`.

#### `backend/middleware/auth.php`

```php
// Pola penggunaan:
require_once __DIR__ . '/auth.php'; // di atas setiap API handler

// Logika internal:
session_start();
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Sesi tidak valid atau telah berakhir.', 'data' => null]);
    exit;
}
```

#### `backend/middleware/admin_only.php`

Dipanggil setelah `auth.php`. Memeriksa `$_SESSION['role'] === 'superadmin'`. Jika tidak, mengembalikan HTTP 403.

#### `backend/helpers/response.php`

```php
function jsonSuccess($data, $message = 'Berhasil', $code = 200): void
function jsonError($message, $code = 400, $data = null): void
```

Kedua fungsi mengatur `Content-Type: application/json`, `http_response_code($code)`, lalu `echo json_encode(...)` dan `exit`.

#### `backend/helpers/validation.php`

```php
function requireFields(array $fields, array $data): ?string
// Returns null jika valid, string nama field yang kosong jika tidak valid

function validateLength(string $value, int $max, string $fieldName): ?string
// Returns null jika valid, pesan error jika melebihi panjang

function validateInt(mixed $value, int $min, int $max, string $fieldName): ?string
// Returns null jika valid
```

#### `backend/helpers/security.php`

```php
function setCorsHeaders(): void
// Set Access-Control-Allow-* headers

function sanitizeInput(string $input): string
function checkLoginRateLimit(): void


#### `backend/helpers/csv.php`

```php
function generateCsv(array $headers, array $rows): void

### Frontend Components

#### Layout Components

**`AppLayout.jsx`**
- Wrapper layout utama: `<Sidebar>` (250px) + `<Header>` (64px) + `<main>` (flex-1)
- Menerima `children` prop untuk konten halaman
- Meng-consume `useAuth` hook untuk mendapatkan data user yang login

**`Sidebar.jsx`**
- Menampilkan branding "layora21 / ruang kerja logistik"
- Render menu navigasi berdasarkan role: semua item untuk superadmin, semua kecuali "Kelola Admin" untuk admin
- Menyorot item aktif berdasarkan `useLocation()` dari React Router

**`Header.jsx`**
- Menampilkan nama dan role pengguna yang login
- Tombol toggle dark mode (memanggil `useDarkMode` hook)
- Tombol logout

#### Shared UI Components

| Komponen | Props Utama | Deskripsi |
|---|---|---|
| `SummaryCard.jsx` | `title`, `value`, `icon`, `color` | Kartu metrik dashboard |
| `DataTable.jsx` | `columns`, `data`, `loading`, `emptyMessage` | Tabel data generik dengan loading state |
| `Modal.jsx` | `isOpen`, `onClose`, `title`, `children` | Dialog modal dengan backdrop dan slide-in animation |
| `Toast.jsx` | `message`, `type`, `duration` | Notifikasi toast (success/error) slide-in dari kanan atas |
| `ConfirmDialog.jsx` | `isOpen`, `onConfirm`, `onCancel`, `message` | Dialog konfirmasi hapus |
| `LoadingSpinner.jsx` | `size` | Spinner loading |
| `EmptyState.jsx` | `message`, `icon` | Tampilan empty state |

#### Page Components

Setiap halaman (page) bertanggung jawab untuk:
1. Fetch data dari API via `services/api.js`
2. Mengelola state lokal (loading, error, data list, modal open/close)
3. Merender komponen UI
4. Tidak mengandung logika bisnis (validasi ada di backend)

| Halaman | Route | Deskripsi |
|---|---|---|
| `Login.jsx` | `/login` | Form login, animasi fade on success |
| `Dashboard.jsx` | `/dashboard` | 4 kartu + grafik 7 hari + tabel low-stock |
| `Items.jsx` | `/items` | CRUD barang dengan modal |
| `Incoming.jsx` | `/incoming` | Daftar + tambah barang masuk |
| `Outgoing.jsx` | `/outgoing` | Daftar + tambah barang keluar |
| `StockMonitoring.jsx` | `/stock-monitoring` | Tabel stok dengan color coding |
| `Reports.jsx` | `/reports` | Filter tanggal + tab Ringkasan/Rincian + CSV export |
| `Admins.jsx` | `/admins` | Kelola admin (superadmin only) |

#### Services dan Hooks

**`services/api.js`**

Wrapper tipis di atas `fetch` (atau Axios) yang:
- Selalu menyertakan `credentials: 'include'` untuk mengirim cookie sesi
- Menambahkan `Content-Type: application/json` pada POST/PUT
- Pada respons non-200, melempar `Error` dengan pesan dari `response.message`
- Pada HTTP 401, melakukan redirect ke `/login`

**`hooks/useAuth.js`**


**`hooks/useDarkMode.js`**


**`utils/stockStatus.js`**

```js
export function getStockStatus(stok) {
  if (stok === 0) return { label: 'Habis', color: 'red' }
  if (stok <= 9) return { label: 'Hampir Habis', color: 'yellow' }
  return { label: 'Aman', color: 'green' }
}
```

**`utils/formatDate.js`**

```js
export function formatDate(dateString) // 'YYYY-MM-DD' → 'DD/MM/YYYY'
export function formatDatetime(dateString) // ISO → 'DD/MM/YYYY HH:mm'
```

---

## Data Models

### Database Schema

#### Tabel `admin`

```sql
CREATE TABLE admin (
    id_admin    INT AUTO_INCREMENT PRIMARY KEY,
    username    VARCHAR(50)  NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,           -- bcrypt hash
    nama        VARCHAR(100) NOT NULL,
    role        ENUM('admin', 'superadmin') NOT NULL DEFAULT 'admin',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

#### Tabel `supplier`

```sql
CREATE TABLE supplier (
    id_supplier  INT AUTO_INCREMENT PRIMARY KEY,
    nama_supplier VARCHAR(100) NOT NULL,
    alamat        TEXT,
    telepon       VARCHAR(20)
);
```

#### Tabel `barang`

```sql
CREATE TABLE barang (
    id_barang    INT AUTO_INCREMENT PRIMARY KEY,
    kode_barang  VARCHAR(20)    NOT NULL UNIQUE,
    nama_barang  VARCHAR(100)   NOT NULL,
    kategori     VARCHAR(50),
    satuan       VARCHAR(20)    NOT NULL,
    stok         INT            NOT NULL DEFAULT 0 CHECK (stok >= 0),
    harga        DECIMAL(15, 2) DEFAULT 0.00,
    id_supplier  INT,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_supplier) REFERENCES supplier(id_supplier) ON DELETE RESTRICT
);
```

**Catatan penting**: Constraint `CHECK (stok >= 0)` adalah garis pertahanan terakhir di level database. Logika `SELECT ... FOR UPDATE` di backend adalah garis pertahanan pertama.

#### Tabel `barang_masuk`

```sql
CREATE TABLE barang_masuk (
    id_masuk    INT AUTO_INCREMENT PRIMARY KEY,
    tanggal     DATE NOT NULL,
    jumlah      INT  NOT NULL CHECK (jumlah >= 1 AND jumlah <= 999999),
    id_barang   INT  NOT NULL,
    id_supplier INT  NOT NULL,
    keterangan  TEXT,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_barang)   REFERENCES barang(id_barang)     ON DELETE RESTRICT,
    FOREIGN KEY (id_supplier) REFERENCES supplier(id_supplier) ON DELETE RESTRICT
);
```

#### Tabel `barang_keluar`

```sql
CREATE TABLE barang_keluar (
    id_keluar  INT AUTO_INCREMENT PRIMARY KEY,
    tanggal    DATE         NOT NULL,
    jumlah     INT          NOT NULL CHECK (jumlah >= 1 AND jumlah <= 999999),
    id_barang  INT          NOT NULL,
    tujuan     VARCHAR(100),
    keterangan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_barang) REFERENCES barang(id_barang) ON DELETE RESTRICT
);
```

### API Request / Response Models

#### Auth

```
POST /api/auth/login.php
Request:  { "username": string, "password": string }
Response 200: { "success": true, "message": "Login berhasil.", "data": { "id_admin": int, "username": string, "nama": string, "role": "admin"|"superadmin" } }
Response 400: { "success": false, "message": "Username dan password wajib diisi.", "data": null }
Response 401: { "success": false, "message": "Username atau password salah.", "data": null }
Response 429: { "success": false, "message": "Terlalu banyak percobaan login. Coba lagi nanti.", "data": null }
```

#### Barang Masuk — Create (Transaksi Atomik)

```
POST /api/barang-masuk/create.php
Request:  { "tanggal": "YYYY-MM-DD", "id_barang": int, "id_supplier": int, "jumlah": int, "keterangan": string }
Response 201: { "success": true, "message": "Barang masuk berhasil dicatat.", "data": { "id_masuk": int, ... } }
Response 400: { "success": false, "message": "...", "data": null }
Response 404: { "success": false, "message": "Barang tidak ditemukan.", "data": null }
Response 422: { "success": false, "message": "Transaksi gagal.", "data": null }  -- jika rollback
```

#### Barang Keluar — Create (Transaksi Atomik)

```
POST /api/barang-keluar/create.php
Request:  { "tanggal": "YYYY-MM-DD", "id_barang": int, "jumlah": int, "tujuan": string, "keterangan": string }
Response 201: { "success": true, "message": "Barang keluar berhasil dicatat.", "data": { "id_keluar": int, ... } }
Response 422: { "success": false, "message": "Stok tidak mencukupi untuk transaksi barang keluar.", "data": { "stok_saat_ini": int } }
```

#### Dashboard Summary

```
GET /api/dashboard/summary.php
Response 200: {
  "success": true,
  "data": {
    "total_sku": int,
    "masuk_hari_ini": int,       -- SUM(jumlah) WHERE tanggal = CURDATE()
    "keluar_hari_ini": int,      -- SUM(jumlah) WHERE tanggal = CURDATE()
    "stok_menipis": int          -- COUNT(*) WHERE stok < 10
  }
}
```

#### Dashboard Chart

```
GET /api/dashboard/chart.php
Response 200: {
  "success": true,
  "data": [
    { "tanggal": "YYYY-MM-DD", "masuk": int, "keluar": int },
    ... (7 items, dari 6 hari lalu hingga hari ini)
  ]
}
```

#### Stock Monitoring

```
GET /api/monitoring-stok/list.php
Response 200: {
  "success": true,
  "data": [
    { "id_barang": int, "kode_barang": string, "nama_barang": string,
      "kategori": string, "satuan": string, "stok": int }
  ]
}
```

#### Laporan

```
GET /api/laporan/summary.php?tanggal_mulai=YYYY-MM-DD&tanggal_selesai=YYYY-MM-DD&jenis=semua
Response 200: {
  "success": true,
  "data": {
    "summary": [
      { "nama_barang": string, "total_masuk": int, "total_keluar": int }
    ],
    "periode": { "mulai": string, "selesai": string }
  }
}

GET /api/laporan/export-csv.php?tanggal_mulai=YYYY-MM-DD&tanggal_selesai=YYYY-MM-DD
Response: text/csv file download
```

### PHP Session Structure

```php
$_SESSION = [
    'user_id'            => int,        // id_admin
    'username'           => string,
    'nama'               => string,
    'role'               => 'admin' | 'superadmin',
    'login_attempts'     => int,        // jumlah gagal login
    'login_lockout_until' => int|null,  // Unix timestamp, null jika tidak terkunci
];
```

---

## Correctness Properties

*A property is a characteristic or behavior that should hold true across all valid executions of a system — essentially, a formal statement about what the system should do. Properties serve as the bridge between human-readable specifications and machine-verifiable correctness guarantees.*

---

### Property 1: Stock Non-Negativity — Barang Masuk

*For any* barang with an initial stock value `s`, and any incoming transaction with `jumlah = n` where `n ∈ [1, 999999]`, after the atomic transaction completes successfully, the stock of that barang SHALL equal `s + n` and SHALL be non-negative.

**Validates: Requirements 4.3, 12.8**

---

### Property 2: Stock Non-Negativity — Barang Keluar

*For any* barang with stock `s` and any outgoing transaction with `jumlah = n`: if `s >= n`, the transaction SHALL succeed and the resulting stock SHALL equal `s - n` (never negative); if `s < n`, the transaction SHALL be rejected with HTTP 422 and stock SHALL remain unchanged at `s`.

**Validates: Requirements 5.3, 5.4, 12.8**

---

### Property 3: Delete Barang Masuk Reversal

*For any* existing `barang_masuk` record with `jumlah = n` referencing a barang with current stock `s`, if deleting that record would not result in negative stock (i.e., `s - n >= 0`), then after deletion the barang's stock SHALL equal `s - n`. If `s - n < 0`, the deletion SHALL be rejected with HTTP 422.

**Validates: Requirements 4.7, 4.8**

---

### Property 4: Delete Barang Keluar Reversal

*For any* existing `barang_keluar` record with `jumlah = n` referencing a barang with current stock `s`, after successful deletion the barang's stock SHALL equal `s + n`.

**Validates: Requirements 5.8**

---

### Property 5: Stock Consistency Invariant

*For any* barang, at any point in time, its current stock SHALL equal its initial stock plus the sum of all `barang_masuk.jumlah` referencing it, minus the sum of all `barang_keluar.jumlah` referencing it.

Formally: `stok = stok_awal + Σ(masuk.jumlah) - Σ(keluar.jumlah)`

**Validates: Requirements 4.3, 4.7, 5.3, 5.8**

---

### Property 6: Authentication Guard

*For any* HTTP request to any API endpoint other than `POST /api/auth/login.php`, if the request does not carry a valid PHP session cookie, the backend SHALL return HTTP 401 with a session error message and SHALL NOT process the request further or return any business data.

**Validates: Requirements 12.1, 12.2, 9.4**

---

### Property 7: Role Authorization Guard

*For any* HTTP request to any endpoint under `/api/admin/`, if the session's `role` field is not `superadmin`, the backend SHALL return HTTP 403 with an authorization error message and SHALL NOT process the request or return any admin data.

**Validates: Requirements 8.3**

---

### Property 8: Unique Item Code Constraint

*For any* existing barang with `kode_barang = k`, any attempt to create a new barang with the same `kode_barang = k` SHALL be rejected with HTTP 409, and the database SHALL contain exactly one barang record with that kode.

**Validates: Requirements 3.4**

---

### Property 9: Stock Status Classification

*For any* barang with integer stock value `s`, the `getStockStatus(s)` utility function SHALL return exactly:
- `"Aman"` when `s >= 10`
- `"Hampir Habis"` when `1 <= s <= 9`
- `"Habis"` when `s == 0`

These three cases are exhaustive and mutually exclusive for all non-negative integer stock values.

**Validates: Requirements 6.4**

---

### Property 10: Report Date Range Filtering

*For any* date range `[tanggal_mulai, tanggal_selesai]`, every transaction record returned by `GET /api/laporan/summary.php` or `GET /api/laporan/detail.php` SHALL have a `tanggal` value that falls within the range `[tanggal_mulai, tanggal_selesai]` inclusive. No transaction outside this range SHALL appear in the response.

**Validates: Requirements 7.3**

---

### Property 11: CSV Round-Trip Data Integrity

*For any* filtered report data set returned by the JSON API, the CSV export of the same dataset SHALL contain all the same records (same number of rows, same barang names, same total masuk and keluar values), ensuring no data is lost or corrupted during CSV generation.

**Validates: Requirements 7.5**

---

### Property 12: Invalid Credential Rejection

*For any* (username, password) pair where either the username does not exist in the `admin` table or the password does not match the bcrypt hash stored for that username, the login endpoint SHALL return HTTP 401 and SHALL NOT create a session.

**Validates: Requirements 1.4**

---

## Error Handling

### Backend Error Handling Strategy

Semua error handling di backend mengikuti pola yang konsisten:

#### 1. Validation Errors (HTTP 400)
Field kosong, tipe salah, panjang melebihi batas, format tidak valid. Respons menyertakan nama field yang bermasalah.

```php
// Contoh pola:
$error = requireFields(['tanggal', 'id_barang', 'jumlah'], $data);
if ($error) {
    jsonError("Field wajib tidak boleh kosong: $error", 400);
}
```

#### 2. Authentication Errors (HTTP 401)
Session tidak ada atau tidak valid. Ditangani di `middleware/auth.php` sebelum handler dijalankan.

#### 3. Authorization Errors (HTTP 403)
Role tidak cukup. Ditangani di `middleware/admin_only.php`. Juga digunakan saat superadmin mencoba menghapus dirinya sendiri.

#### 4. Not Found Errors (HTTP 404)
Entitas tidak ditemukan berdasarkan ID yang dikirim. Dihasilkan setelah query `SELECT` mengembalikan nol baris.

#### 5. Conflict Errors (HTTP 409)
Duplikat data (kode_barang, username) atau constraint referential integrity (menghapus barang yang memiliki transaksi).

#### 6. Business Logic Errors (HTTP 422)
- Stok tidak mencukupi untuk barang keluar
- Penghapusan barang masuk akan menyebabkan stok negatif

#### 7. Transaction Rollback (HTTP 500 / mapped to 422)
Semua operasi yang melibatkan INSERT + UPDATE stok dibungkus dalam:
```php
$pdo->beginTransaction();
try {
    // INSERT transaksi
    // UPDATE stok
    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    jsonError("Transaksi gagal. Silakan coba lagi.", 500);
}
```

#### 8. Rate Limiting (HTTP 429)
Diimplementasikan di level sesi PHP untuk endpoint login. Setelah 3 kali gagal dalam satu sesi, lockout selama 15 menit. Tidak bergantung pada database atau Redis; cukup menggunakan `$_SESSION['login_attempts']` dan `$_SESSION['login_lockout_until']`.

### Frontend Error Handling Strategy

Frontend menangani semua error respons API dengan:

1. **Toast error** untuk operasi CRUD yang gagal (tambah, edit, hapus)
2. **Inline error message** untuk validasi form sebelum submit
3. **Empty state component** untuk halaman yang gagal memuat data
4. **Redirect ke `/login`** untuk HTTP 401 (ditangani di `services/api.js`)
5. **Validasi tanggal mulai > tanggal selesai** dilakukan di sisi klien di halaman Laporan sebelum request dikirim

Pola validasi tanggal di `Reports.jsx`:
```js
if (tanggalMulai > tanggalSelesai) {
  setError("Tanggal mulai tidak boleh lebih besar dari tanggal selesai");
  return; // tidak lanjut ke API call
}
```

---

## Testing Strategy

### Overview

Strategi pengujian sistem ini menggunakan dua pendekatan komplementer:

1. **Unit tests / Example-based tests**: Memverifikasi perilaku spesifik dengan input konkret, termasuk edge case dan error condition.
2. **Property-based tests**: Memverifikasi properti universal yang harus berlaku untuk semua input valid, terutama untuk logika transaksi stok dan klasifikasi status.

### Backend Testing (PHP)

**Framework**: PHPUnit 10+

**Unit Tests — Cakupan Utama:**
- Fungsi helper: `validation.php`, `response.php`, `security.php`, `csv.php`
- Logika rate limiting login (3 percobaan → lockout)
- Logika pengecekan stok sebelum barang keluar (stok < jumlah → reject)
- Logika pengecekan stok sebelum hapus barang masuk (stok < jumlah → reject)
- CSV generation dengan karakter UTF-8 dan BOM

**Integration Tests:**
- Endpoint autentikasi (login sukses, gagal, rate limit)
- Endpoint CRUD barang (create, read, update, delete dengan semua error path)
- Endpoint barang masuk dan keluar (termasuk transaksi atomik)
- Endpoint laporan dengan parameter filter tanggal

### Frontend Testing (JavaScript)

**Framework**: Vitest + React Testing Library

**Unit Tests — Cakupan Utama:**
- `utils/stockStatus.js`: `getStockStatus()` function
- `utils/formatDate.js`: `formatDate()` dan `formatDatetime()`
- Komponen `SummaryCard`, `DataTable`, `Toast`

**Example Tests:**
- `Login.jsx`: submit form sukses → redirect ke dashboard
- `Login.jsx`: submit form gagal → tampilkan pesan error
- `Reports.jsx`: tanggal mulai > tanggal selesai → pesan validasi ditampilkan, tidak ada API call
- `StockMonitoring.jsx`: filter kategori memfilter tabel dengan benar
- `useAuth.js`: logout menghapus session dan redirect

### Property-Based Tests

**Library (Frontend/JS)**: `fast-check` (npm)
**Library (Backend/PHP)**: `PHPUnit` dengan generator manual atau `eris/eris`

Setiap property test harus:
- Dijalankan minimal **100 iterasi**
- Diberi komentar referensi property dari design document
- Menggunakan tag format: `Feature: layora21-logistics-system, Property N: <property_text>`

**Property 1 — Stock Non-Negativity (Barang Masuk)**
```
Tag: Feature: layora21-logistics-system, Property 1: stock after incoming = s + n
Generator: arbitrary integer s >= 0, arbitrary n in [1, 999999]
Test: given item with stock s, after valid incoming of n, stock === s + n
```

**Property 2 — Stock Non-Negativity (Barang Keluar)**
```
Tag: Feature: layora21-logistics-system, Property 2: outgoing respects stock
Generator: arbitrary s >= 0, arbitrary n in [1, 999999]
Test (branch a): if n <= s → transaction succeeds, stock === s - n
Test (branch b): if n > s → HTTP 422, stock unchanged === s
```

**Property 3 — Delete Masuk Reversal**
```
Tag: Feature: layora21-logistics-system, Property 3: delete masuk reverses stock
Generator: arbitrary item with stock s >= n, incoming record with jumlah n
Test: after delete, stock === s - n
```

**Property 4 — Delete Keluar Reversal**
```
Tag: Feature: layora21-logistics-system, Property 4: delete keluar reverses stock
Generator: arbitrary item with stock s, outgoing record with jumlah n
Test: after delete, stock === s + n
```

**Property 9 — Stock Status Classification**
```
Tag: Feature: layora21-logistics-system, Property 9: stock status is exhaustive
Generator (fast-check): fc.integer({ min: 0, max: 1_000_000 })
Test: getStockStatus(s).label is one of ["Aman", "Hampir Habis", "Habis"],
      and: s >= 10 ↔ "Aman", 1..9 ↔ "Hampir Habis", 0 ↔ "Habis"
```

**Property 10 — Report Date Range**
```
Tag: Feature: layora21-logistics-system, Property 10: report filter inclusive
Generator: arbitrary date range [mulai, selesai] where mulai <= selesai
Test: all returned transaction dates d satisfy mulai <= d <= selesai
```

**Property 12 — Invalid Credential Rejection**
```
Tag: Feature: layora21-logistics-system, Property 12: invalid credentials rejected
Generator: arbitrary (username, password) NOT matching any DB record
Test: login returns 401, no session cookie set
```

### Test Execution Commands

```bash
# Frontend (single run, no watch mode)
cd frontend && npx vitest --run

# Backend
cd backend && ./vendor/bin/phpunit tests/

# Property-based tests are included in the above commands
# Each property test runs 100 iterations by default
```

### Coverage Targets

| Area | Target |
|---|---|
| `helpers/*.php` | 90%+ |
| Stock transaction logic | 100% |
| Auth middleware | 100% |
| `utils/stockStatus.js` | 100% |
| API response models | 80%+ |

---

## Implementation Notes

### Stock Transaction PHP Implementation Pattern

Berikut adalah pola implementasi yang harus diikuti secara konsisten untuk semua endpoint yang mengubah stok:

#### Barang Masuk — Create

```php
// backend/api/barang-masuk/create.php
require_once '../../middleware/auth.php';
require_once '../../config/database.php';
require_once '../../helpers/response.php';
require_once '../../helpers/validation.php';
require_once '../../helpers/security.php';

setCorsHeaders();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonError('Method tidak diizinkan.', 405);
}

$data = json_decode(file_get_contents('php://input'), true);

// Validasi field wajib
$error = requireFields(['tanggal', 'id_barang', 'id_supplier', 'jumlah'], $data);
if ($error) jsonError("Field wajib kosong: $error", 400);

$jumlah = (int) $data['jumlah'];
if ($jumlah < 1 || $jumlah > 999999) {
    jsonError('Jumlah barang masuk harus antara 1 dan 999.999.', 400);
}

$pdo = getDB();

// Verifikasi barang dan supplier ada
$stmtBarang = $pdo->prepare('SELECT id_barang FROM barang WHERE id_barang = ?');
$stmtBarang->execute([$data['id_barang']]);
if (!$stmtBarang->fetch()) jsonError('Barang tidak ditemukan.', 404);

$stmtSupplier = $pdo->prepare('SELECT id_supplier FROM supplier WHERE id_supplier = ?');
$stmtSupplier->execute([$data['id_supplier']]);
if (!$stmtSupplier->fetch()) jsonError('Supplier tidak ditemukan.', 404);

// Transaksi atomik
$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare(
        'INSERT INTO barang_masuk (tanggal, jumlah, id_barang, id_supplier, keterangan)
         VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([$data['tanggal'], $jumlah, $data['id_barang'], $data['id_supplier'], $data['keterangan'] ?? '']);
    $idMasuk = $pdo->lastInsertId();

    $pdo->prepare('UPDATE barang SET stok = stok + ? WHERE id_barang = ?')
        ->execute([$jumlah, $data['id_barang']]);

    $pdo->commit();
    jsonSuccess(['id_masuk' => $idMasuk], 'Barang masuk berhasil dicatat.', 201);
} catch (Exception $e) {
    $pdo->rollBack();
    jsonError('Transaksi gagal. Silakan coba lagi.', 500);
}
```

#### Barang Keluar — Create (dengan SELECT FOR UPDATE)

```php
// Transaksi atomik dengan lock baris
$pdo->beginTransaction();
try {
    // Kunci baris barang untuk menghindari race condition
    $stmt = $pdo->prepare('SELECT stok FROM barang WHERE id_barang = ? FOR UPDATE');
    $stmt->execute([$data['id_barang']]);
    $barang = $stmt->fetch();

    if (!$barang) {
        $pdo->rollBack();
        jsonError('Barang tidak ditemukan.', 404);
    }

    if ($barang['stok'] < $jumlah) {
        $pdo->rollBack();
        jsonError('Stok tidak mencukupi untuk transaksi barang keluar.', 422,
            ['stok_saat_ini' => $barang['stok']]);
    }

    $pdo->prepare(
        'INSERT INTO barang_keluar (tanggal, jumlah, id_barang, tujuan, keterangan) VALUES (?, ?, ?, ?, ?)'
    )->execute([$data['tanggal'], $jumlah, $data['id_barang'], $data['tujuan'], $data['keterangan'] ?? '']);

    $pdo->prepare('UPDATE barang SET stok = stok - ? WHERE id_barang = ?')
        ->execute([$jumlah, $data['id_barang']]);

    $pdo->commit();
    jsonSuccess(['id_keluar' => $pdo->lastInsertId()], 'Barang keluar berhasil dicatat.', 201);
} catch (Exception $e) {
    $pdo->rollBack();
    jsonError('Transaksi gagal. Silakan coba lagi.', 500);
}
```

### React Router dan Protected Routes

```jsx
// src/main.jsx atau App.jsx
<BrowserRouter>
  <Routes>
    <Route path="/login" element={<Login />} />
    <Route element={<ProtectedRoute />}>
      <Route element={<AppLayout />}>
        <Route path="/dashboard" element={<Dashboard />} />
        <Route path="/items" element={<Items />} />
        <Route path="/incoming" element={<Incoming />} />
        <Route path="/outgoing" element={<Outgoing />} />
        <Route path="/stock-monitoring" element={<StockMonitoring />} />
        <Route path="/reports" element={<Reports />} />
        <Route path="/admins" element={<SuperadminRoute><Admins /></SuperadminRoute>} />
      </Route>
    </Route>
    <Route path="*" element={<Navigate to="/dashboard" replace />} />
  </Routes>
</BrowserRouter>
```

`ProtectedRoute` memeriksa `useAuth().user`. Jika null dan loading selesai, redirect ke `/login`.
`SuperadminRoute` memeriksa `user.role === 'superadmin'`. Jika tidak, redirect ke `/dashboard`.

### Dark Mode Implementation

Tailwind CSS dikonfigurasi dengan `darkMode: 'class'`. `useDarkMode` hook menambah/hapus class `dark` pada `document.documentElement` dan menyimpan preferensi ke `localStorage['theme']`.

```jsx
// Setiap komponen menggunakan class Tailwind seperti:
<div className="bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100">
```

### CSV Export dengan UTF-8 BOM

CSV yang dihasilkan oleh PHP menggunakan UTF-8 BOM (`\xEF\xBB\xBF`) agar Microsoft Excel dapat membaca karakter Indonesia dengan benar.

```php
// backend/helpers/csv.php
function generateCsv(array $headers, array $rows): void {
    $filename = 'laporan-logistik-' . date('Y-m-d') . '.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    fputs($output, "\xEF\xBB\xBF"); // UTF-8 BOM
    fputcsv($output, $headers);
    foreach ($rows as $row) {
        fputcsv($output, $row);
    }
    fclose($output);
}
```

### Recharts Integration

Grafik di Dashboard dan Laporan menggunakan library `recharts`. Contoh penggunaan di `Dashboard.jsx`:

```jsx
import { BarChart, Bar, XAxis, YAxis, CartesianGrid, Tooltip, Legend, ResponsiveContainer } from 'recharts';

<ResponsiveContainer width="100%" height={300}>
  <BarChart data={chartData}>
    <CartesianGrid strokeDasharray="3 3" />
    <XAxis dataKey="tanggal" />
    <YAxis />
    <Tooltip />
    <Legend />
    <Bar dataKey="masuk" fill="#4F46E5" name="Barang Masuk" />
    <Bar dataKey="keluar" fill="#10B981" name="Barang Keluar" />
  </BarChart>
</ResponsiveContainer>
```

### Demo Seed Data

File `database/seed.sql` harus menghasilkan state yang dapat langsung didemonstrasikan:
- 2 akun: `admin` (superadmin) dan `karyawan` (admin), keduanya dengan password `password123` yang di-hash bcrypt
- 3 supplier
- 5+ barang dengan stok bervariasi (termasuk 1-2 barang dengan stok < 10 untuk menguji fitur monitoring)
- Beberapa transaksi masuk dan keluar yang menghasilkan grafik 7 hari non-kosong

```sql
-- seed.sql (password 'password123' di-hash dengan bcrypt cost 10)
INSERT INTO admin (username, password, nama, role) VALUES
('admin', '$2y$10$...hash...', 'Administrator Utama', 'superadmin'),
('karyawan', '$2y$10$...hash...', 'Staff Gudang', 'admin');
```

**Catatan**: Hash bcrypt harus di-generate saat pembuatan seed file menggunakan `password_hash('password123', PASSWORD_BCRYPT)`. Jangan simpan plain text.
