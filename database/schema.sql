-- =============================================================
-- Layora21 Logistics System — Database Schema (DDL)
-- Requirements: 13.1, 13.2, 13.3, 13.4, 13.5, 13.6
--
-- Sistem Informasi Logistik Layora21
-- Stack: MySQL 8.0+ via XAMPP
--
-- Tabel:
--   1. admin          — akun pengguna sistem (admin & superadmin)
--   2. supplier       — data pemasok barang
--   3. barang         — master data produk/barang di gudang
--   4. barang_masuk   — transaksi penerimaan barang (stok bertambah)
--   5. barang_keluar  — transaksi pengeluaran barang (stok berkurang)
--
-- Catatan desain:
--   - Constraint CHECK (stok >= 0) pada tabel barang adalah garis
--     pertahanan terakhir di level database. Logika SELECT ... FOR UPDATE
--     di backend PHP adalah garis pertahanan pertama.
--   - Semua foreign key menggunakan ON DELETE RESTRICT untuk menjaga
--     integritas referensial.
--   - Constraint CHECK (jumlah >= 1 AND jumlah <= 999999) pada
--     barang_masuk dan barang_keluar mencerminkan batas bisnis valid.
-- =============================================================

CREATE DATABASE IF NOT EXISTS layora21;

USE layora21;

-- =============================================================
-- Tabel: admin
-- Menyimpan akun pengguna sistem dengan dua peran: admin dan superadmin.
-- Password disimpan sebagai bcrypt hash (PASSWORD_BCRYPT, cost 10).
-- Requirements: 13.1
-- =============================================================

CREATE TABLE IF NOT EXISTS admin (
    id_admin    INT AUTO_INCREMENT PRIMARY KEY,
    username    VARCHAR(50)  NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    nama        VARCHAR(100) NOT NULL,
    role        ENUM('admin', 'superadmin') NOT NULL DEFAULT 'admin',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =============================================================
-- Tabel: supplier
-- Menyimpan data pemasok/supplier barang.
-- Requirements: 13.2
-- =============================================================

CREATE TABLE IF NOT EXISTS supplier (
    id_supplier   INT AUTO_INCREMENT PRIMARY KEY,
    nama_supplier VARCHAR(100) NOT NULL,
    alamat        TEXT,
    telepon       VARCHAR(20)
);

-- =============================================================
-- Tabel: barang
-- Master data produk di gudang. Stok tidak boleh negatif (CHECK stok >= 0).
-- Terhubung ke supplier via foreign key.
-- Requirements: 13.3, 13.6
-- =============================================================

CREATE TABLE IF NOT EXISTS barang (
    id_barang   INT AUTO_INCREMENT PRIMARY KEY,
    kode_barang VARCHAR(20)    NOT NULL UNIQUE,
    nama_barang VARCHAR(100)   NOT NULL,
    kategori    VARCHAR(50),
    satuan      VARCHAR(20)    NOT NULL,
    stok        INT            NOT NULL DEFAULT 0 CHECK (stok >= 0),
    harga       DECIMAL(15, 2) DEFAULT 0.00,
    id_supplier INT,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_supplier) REFERENCES supplier(id_supplier) ON DELETE RESTRICT
);

-- =============================================================
-- Tabel: barang_masuk
-- Mencatat setiap penerimaan barang dari supplier.
-- Setiap INSERT harus diikuti UPDATE stok barang (atomik via PDO transaction).
-- Requirements: 13.4
-- =============================================================

CREATE TABLE IF NOT EXISTS barang_masuk (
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

-- =============================================================
-- Tabel: barang_keluar
-- Mencatat setiap pengeluaran barang dari gudang.
-- Setiap INSERT harus diikuti UPDATE stok barang (atomik via PDO transaction).
-- Field tujuan maksimal 255 karakter sesuai Requirement 5.3.
-- Requirements: 13.5
-- =============================================================

CREATE TABLE IF NOT EXISTS barang_keluar (
    id_keluar  INT AUTO_INCREMENT PRIMARY KEY,
    tanggal    DATE         NOT NULL,
    jumlah     INT          NOT NULL CHECK (jumlah >= 1 AND jumlah <= 999999),
    id_barang  INT          NOT NULL,
    tujuan     VARCHAR(255),
    keterangan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_barang) REFERENCES barang(id_barang) ON DELETE RESTRICT
);
