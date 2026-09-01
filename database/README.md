# Database Setup — Layora21 Logistics System

## Prerequisites
- XAMPP installed with MySQL running on port 3306
- phpMyAdmin accessible at http://localhost/phpmyadmin

## Setup Steps

### Step 1: Run Schema
In phpMyAdmin (or MySQL CLI), execute:
```
source /path/to/database/schema.sql
```
Or via MySQL CLI:
```bash
mysql -u root -p < database/schema.sql
```

### Step 2: Run Seed Data
```bash
mysql -u root -p < database/seed.sql
```

### Step 3: Verify Setup
Run these verification queries in phpMyAdmin:

```sql
-- Verify 5 tables exist
SHOW TABLES FROM layora21;
-- Expected: admin, supplier, barang, barang_masuk, barang_keluar

-- Verify admin accounts (2 rows)
SELECT id_admin, username, nama, role FROM layora21.admin;
-- Expected: admin (superadmin), karyawan (admin)

-- Verify password hash works
SELECT password_verify('password123', password) AS hash_valid FROM layora21.admin WHERE username = 'admin';
-- Expected: hash_valid = 1

-- Verify suppliers (3 rows)
SELECT COUNT(*) AS supplier_count FROM layora21.supplier;
-- Expected: 3

-- Verify barang (6 rows, 2 with stok < 10)
SELECT kode_barang, nama_barang, stok FROM layora21.barang ORDER BY stok ASC;
-- Expected: BRG-006 (5), BRG-004 (7), then others with stok >= 10

-- Verify barang_masuk (6 rows)
SELECT COUNT(*) AS masuk_count FROM layora21.barang_masuk;
-- Expected: 6

-- Verify barang_keluar (5 rows)
SELECT COUNT(*) AS keluar_count FROM layora21.barang_keluar;
-- Expected: 5

-- Verify CHECK constraint (stok >= 0) — this should fail
INSERT INTO layora21.barang (kode_barang, nama_barang, satuan, stok) VALUES ('TEST', 'Test', 'pcs', -1);
-- Expected: Error 3819 (HY000): Check constraint 'barang_chk_1' is violated.
```

## Demo Accounts

| Username | Password | Role |
|----------|----------|------|
| admin | password123 | superadmin |
| karyawan | password123 | admin |

## Notes
- The `seed.sql` uses `INSERT IGNORE` so it is safe to run multiple times
- All transactions use `DATE_SUB(CURDATE(), ...)` so data is always within the last 7 days
- Requirements validated: 13.1–13.8
