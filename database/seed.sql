-- =============================================================
-- Layora21 Logistics System — Seed Data
-- Requirements: 13.7, 13.8
--
-- Aman untuk dijalankan ulang (idempotent).
-- Gunakan INSERT IGNORE agar data yang sudah ada tidak ditimpa.
-- =============================================================

USE layora21;

-- =============================================================
-- ADMIN ACCOUNTS
-- Password: password123 (bcrypt cost 10)
-- Hash: $2y$10$1iW6jRtO2vvf1vvvwI1JyODUjCPPLgVdjnKLNVLQX0S5b5wexgZ3i
-- =============================================================

INSERT IGNORE INTO admin (username, password, nama, role) VALUES
(
    'admin',
    '$2y$10$1iW6jRtO2vvf1vvvwI1JyODUjCPPLgVdjnKLNVLQX0S5b5wexgZ3i',
    'Administrator Utama',
    'superadmin'
),
(
    'karyawan',
    '$2y$10$1iW6jRtO2vvf1vvvwI1JyODUjCPPLgVdjnKLNVLQX0S5b5wexgZ3i',
    'Staff Gudang',
    'admin'
);

-- =============================================================
-- SUPPLIER (3 suppliers)
-- =============================================================

INSERT IGNORE INTO supplier (id_supplier, nama_supplier, alamat, telepon) VALUES
(1, 'PT. Sumber Makmur Jaya',    'Jl. Industri Raya No. 12, Tangerang, Banten',           '021-5551234'),
(2, 'CV. Berkah Abadi Sentosa',  'Jl. Pahlawan No. 45, Bekasi, Jawa Barat',               '021-8887654'),
(3, 'UD. Maju Bersama Nusantara','Jl. Pemuda No. 88, Surabaya, Jawa Timur',               '031-3339876');

-- =============================================================
-- BARANG (6 items: 2 with low stock < 10, 4 with normal stock)
-- Stok mencerminkan saldo akhir setelah semua transaksi demo:
--   BRG-001: +100 masuk, -20 keluar   = net +80  → stok 80
--   BRG-002: +50+30 masuk, -25 keluar = net +55  → stok 55
--   BRG-003: +200 masuk, -50 keluar   = net +150 → stok 150
--   BRG-004: +10 masuk, -3 keluar     = net +7   → stok 7  (low-stock)
--   BRG-005: +100 masuk, -30 keluar   = net +70  → stok 70
--   BRG-006: tidak ada transaksi demo → stok 5   (low-stock)
-- =============================================================

INSERT IGNORE INTO barang (id_barang, kode_barang, nama_barang, kategori, satuan, stok, harga, id_supplier) VALUES
(1, 'BRG-001', 'Karton Box Besar',       'Kemasan',    'pcs',   80,  12500.00,  1),
(2, 'BRG-002', 'Bubble Wrap Roll 50m',   'Kemasan',    'roll',  55,  45000.00,  1),
(3, 'BRG-003', 'Selotip Bening 48mm',    'Alat Bantu', 'pcs',  150,   8500.00,  2),
(4, 'BRG-004', 'Palet Kayu 120x100cm',   'Peralatan',  'pcs',    7,  85000.00,  2),
(5, 'BRG-005', 'Tali Rafia 1kg',         'Alat Bantu', 'kg',    70,  18000.00,  3),
(6, 'BRG-006', 'Strapping Band 19mm',    'Kemasan',    'roll',   5, 135000.00,  3);

-- =============================================================
-- BARANG MASUK (6 transactions spread across last 7 days)
-- Stok pada tabel barang mencerminkan hasil akhir setelah semua
-- transaksi masuk dan keluar, konsisten dengan Property 5.
-- =============================================================

INSERT IGNORE INTO barang_masuk (id_masuk, tanggal, jumlah, id_barang, id_supplier, keterangan) VALUES
(1, DATE_SUB(CURDATE(), INTERVAL 6 DAY),  100, 1, 1, 'Pengiriman pertama karton box besar'),
(2, DATE_SUB(CURDATE(), INTERVAL 5 DAY),   50, 2, 1, 'Restock bubble wrap'),
(3, DATE_SUB(CURDATE(), INTERVAL 4 DAY),  200, 3, 2, 'Pengadaan selotip bening bulanan'),
(4, DATE_SUB(CURDATE(), INTERVAL 2 DAY),   10, 4, 2, 'Pembelian palet kayu tambahan'),
(5, DATE_SUB(CURDATE(), INTERVAL 1 DAY),  100, 5, 3, 'Restock tali rafia'),
(6, DATE_SUB(CURDATE(), INTERVAL 0 DAY),   30, 2, 1, 'Tambahan bubble wrap hari ini');

-- =============================================================
-- BARANG KELUAR (5 transactions spread across last 7 days)
-- =============================================================

INSERT IGNORE INTO barang_keluar (id_keluar, tanggal, jumlah, id_barang, tujuan, keterangan) VALUES
(1, DATE_SUB(CURDATE(), INTERVAL 6 DAY),  20, 1, 'Divisi Pengiriman',    'Kebutuhan pengemasan order batch 1'),
(2, DATE_SUB(CURDATE(), INTERVAL 4 DAY),  25, 2, 'Gudang Cabang Selatan','Distribusi ke gudang cabang'),
(3, DATE_SUB(CURDATE(), INTERVAL 3 DAY),  50, 3, 'Divisi Produksi',      'Pemakaian rutin produksi'),
(4, DATE_SUB(CURDATE(), INTERVAL 2 DAY),   3, 4, 'Area Staging',         'Persiapan area staging gudang'),
(5, DATE_SUB(CURDATE(), INTERVAL 1 DAY),  30, 5, 'Divisi Logistik',      'Pengikatan kargo mingguan');
