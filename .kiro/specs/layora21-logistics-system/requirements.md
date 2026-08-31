# Requirements Document

## Introduction

Sistem Informasi Logistik Berbasis Website untuk Brand Layora21 adalah aplikasi manajemen logistik internal berbasis web yang digunakan oleh Staff Gudang untuk mengelola data barang, mencatat transaksi barang masuk dan barang keluar, memantau stok secara real-time, serta menghasilkan laporan logistik. Sistem ini bukan aplikasi e-commerce atau marketplace, melainkan sistem informasi akademik yang berjalan di atas infrastruktur lokal XAMPP dengan frontend React.js (Vite) dan backend PHP Native yang berkomunikasi via REST API HTTP/JSON dengan database MySQL.

Sistem memiliki dua peran pengguna: **admin** dan **superadmin**. Seluruh antarmuka menggunakan bahasa Indonesia, mendukung tampilan dark mode, dan menampilkan branding "layora21 / ruang kerja logistik" pada sidebar kiri.

---

## Glossary

- **System**: Sistem Informasi Logistik Layora21 secara keseluruhan (frontend React.js + backend PHP Native + database MySQL)
- **Frontend**: Aplikasi React.js (Vite) yang berjalan di browser pengguna
- **Backend**: Aplikasi PHP Native yang berjalan di server XAMPP dan menyediakan REST API
- **Database**: Skema MySQL yang berjalan di XAMPP
- **Staff_Gudang**: Pengguna sistem dengan peran admin atau superadmin yang mengelola logistik gudang
- **Admin**: Peran pengguna dengan akses ke semua modul kecuali Kelola Admin
- **Superadmin**: Peran pengguna dengan akses penuh ke semua modul termasuk Kelola Admin
- **Barang**: Entitas produk dalam gudang yang memiliki kode unik, kategori, satuan, stok, dan harga
- **Supplier**: Entitas pemasok barang yang memiliki nama, alamat, dan nomor telepon
- **Barang_Masuk**: Transaksi pencatatan penerimaan barang ke gudang yang menambah stok
- **Barang_Keluar**: Transaksi pencatatan pengeluaran barang dari gudang yang mengurangi stok
- **Stok**: Jumlah unit barang yang tersedia di gudang pada waktu tertentu
- **Session**: Token autentikasi berbasis PHP session yang diterbitkan setelah login berhasil
- **API_Endpoint**: URL REST API di backend PHP yang menerima dan merespons permintaan HTTP/JSON dari Frontend
- **JWT_atau_Session**: Mekanisme autentikasi berbasis PHP session yang disimpan server-side
- **Dashboard**: Halaman beranda sistem yang menampilkan ringkasan statistik logistik
- **Laporan**: Dokumen ringkasan transaksi logistik dalam rentang tanggal tertentu
- **CSV**: Format file teks terpisah koma untuk ekspor data laporan
- **Dark_Mode**: Tema antarmuka dengan latar belakang gelap dan teks terang

---

## Requirements

---

### Requirement 1: Autentikasi Pengguna (Login)

**User Story:** Sebagai Staff Gudang, saya ingin dapat masuk ke sistem menggunakan username dan password, sehingga hanya pengguna yang berwenang yang dapat mengakses data logistik.

#### Acceptance Criteria

1. WHEN Staff_Gudang mengakses URL sistem tanpa Session aktif, THE Frontend SHALL mengarahkan Staff_Gudang ke halaman Login.
2. WHEN Staff_Gudang mengirimkan username dan password yang valid ke API_Endpoint `/api/auth/login`, THE Backend SHALL memverifikasi kredensial terhadap tabel `admin` di Database dan mengembalikan respons JSON berisi data pengguna serta Session yang berlaku selama 8 jam.
3. WHEN Staff_Gudang mengirimkan username atau password yang kosong, THE Backend SHALL mengembalikan respons HTTP 400 dengan pesan kesalahan dalam bahasa Indonesia.
4. IF kredensial yang dikirim oleh Staff_Gudang tidak cocok dengan data di tabel `admin`, THEN THE Backend SHALL mengembalikan respons HTTP 401 dengan pesan "Username atau password salah."
5. WHEN login berhasil, THE Frontend SHALL menyimpan Session dan mengarahkan Staff_Gudang ke halaman Dashboard dalam waktu maksimal 3 detik.
6. THE Backend SHALL menyimpan password di tabel `admin` menggunakan algoritma hashing bcrypt sebelum dibandingkan.
7. WHEN Staff_Gudang telah login dan mengakses halaman Login, THE Frontend SHALL mengarahkan Staff_Gudang ke halaman Dashboard.
8. WHEN Staff_Gudang melakukan tiga kali percobaan login yang gagal secara berurutan dalam jendela waktu 15 menit, THE Backend SHALL mengembalikan respons HTTP 429 dengan pesan "Terlalu banyak percobaan login. Coba lagi nanti." dan memblokir percobaan login dari sesi tersebut selama 15 menit.
9. IF panjang username melebihi 100 karakter atau panjang password melebihi 255 karakter, THEN THE Backend SHALL mengembalikan respons HTTP 400 dengan pesan validasi yang sesuai.

---

### Requirement 2: Dashboard / Beranda

**User Story:** Sebagai Staff Gudang, saya ingin melihat ringkasan statistik logistik di halaman beranda, sehingga saya dapat memantau kondisi gudang secara sekilas.

#### Acceptance Criteria

1. WHEN Staff_Gudang berhasil login dan membuka halaman Dashboard, THE Frontend SHALL menampilkan kartu ringkasan yang memuat: total jenis Barang (jumlah SKU unik), total Barang_Masuk berdasarkan tanggal kalender lokal server hari ini, total Barang_Keluar berdasarkan tanggal kalender lokal server hari ini, dan jumlah Barang dengan Stok di bawah ambang batas 10 unit.
2. WHEN Frontend memuat halaman Dashboard, THE Backend SHALL menyediakan API_Endpoint `GET /api/dashboard/summary` yang mengembalikan keempat nilai ringkasan tersebut dalam satu respons JSON dalam waktu maksimal 3 detik.
3. IF API_Endpoint `GET /api/dashboard/summary` mengembalikan error atau timeout setelah 10 detik, THEN THE Frontend SHALL menampilkan nilai "-" pada keempat kartu ringkasan beserta pesan "Gagal memuat data ringkasan."
4. WHILE Staff_Gudang berada di halaman Dashboard, THE Frontend SHALL menampilkan grafik batang transaksi Barang_Masuk dan Barang_Keluar dengan sumbu-X berisi label tanggal dan sumbu-Y berisi jumlah unit, dihitung mundur 7 hari dari tanggal hari ini.
5. WHEN Frontend memuat grafik Dashboard, THE Backend SHALL menyediakan API_Endpoint `GET /api/dashboard/chart` yang mengembalikan data agregat transaksi per hari untuk 7 hari terakhir dalam format JSON dalam waktu maksimal 3 detik.
6. IF API_Endpoint `GET /api/dashboard/chart` mengembalikan error atau timeout setelah 10 detik, THEN THE Frontend SHALL menampilkan area grafik kosong beserta pesan "Gagal memuat data grafik."
7. THE Frontend SHALL menampilkan daftar Barang dengan Stok di bawah 10 unit sebagai tabel peringatan pada halaman Dashboard dengan kolom nama Barang dan jumlah Stok, diurutkan dari stok terkecil ke terbesar.
8. WHILE Staff_Gudang berada di halaman Dashboard, THE Frontend SHALL menampilkan nama pengguna yang sedang login dan peran (admin/superadmin) di header halaman.

---

### Requirement 3: Data Barang

**User Story:** Sebagai Staff Gudang, saya ingin mengelola data barang di gudang, sehingga informasi produk selalu akurat dan terkini.

#### Acceptance Criteria

1. WHEN Staff_Gudang membuka halaman Data Barang, THE Frontend SHALL menampilkan tabel daftar semua Barang dari Database yang memuat kolom: kode_barang, nama_barang, kategori, satuan, stok, harga, dan nama Supplier.
2. WHEN Frontend memuat halaman Data Barang, THE Backend SHALL menyediakan API_Endpoint `GET /api/barang` yang mengembalikan daftar semua Barang beserta nama Supplier dalam format JSON.
3. WHEN Staff_Gudang mengisi formulir tambah Barang dengan kode_barang, nama_barang, kategori, satuan, stok awal, harga, dan id_supplier yang valid, lalu mengirimkan ke API_Endpoint `POST /api/barang`, THE Backend SHALL menyimpan data Barang baru ke tabel `barang` di Database dan mengembalikan respons HTTP 201 beserta data Barang baru dalam format JSON.
4. IF kode_barang yang dikirim oleh Staff_Gudang sudah ada di tabel `barang`, THEN THE Backend SHALL mengembalikan respons HTTP 409 dengan pesan "Kode barang sudah terdaftar." tanpa menyimpan data apapun.
5. IF salah satu field wajib (kode_barang, nama_barang, satuan, id_supplier) tidak disertakan atau bernilai kosong dalam permintaan tambah Barang, THEN THE Backend SHALL mengembalikan respons HTTP 400 dengan pesan field yang kosong tanpa menyimpan data apapun.
6. IF id_supplier yang dikirim tidak ditemukan di tabel `supplier`, THEN THE Backend SHALL mengembalikan respons HTTP 404 dengan pesan "Supplier tidak ditemukan." tanpa menyimpan data apapun.
7. WHEN Staff_Gudang mengirimkan data perubahan Barang yang valid ke API_Endpoint `PUT /api/barang/{id_barang}`, THE Backend SHALL memperbarui data Barang di tabel `barang` dan mengembalikan respons HTTP 200 beserta data Barang yang diperbarui dalam format JSON.
8. IF id_barang pada permintaan PUT tidak ditemukan di tabel `barang`, THEN THE Backend SHALL mengembalikan respons HTTP 404 dengan pesan "Barang tidak ditemukan."
9. WHEN Staff_Gudang mengirimkan permintaan hapus Barang ke API_Endpoint `DELETE /api/barang/{id_barang}`, THE Backend SHALL menghapus data Barang dari tabel `barang` dan mengembalikan respons HTTP 200.
10. IF Barang yang akan dihapus memiliki referensi di tabel `barang_masuk` atau `barang_keluar`, THEN THE Backend SHALL mengembalikan respons HTTP 409 dengan pesan "Barang tidak dapat dihapus karena memiliki riwayat transaksi." tanpa menghapus data apapun.
11. IF id_barang pada permintaan DELETE tidak ditemukan di tabel `barang`, THEN THE Backend SHALL mengembalikan respons HTTP 404 dengan pesan "Barang tidak ditemukan."
12. WHEN Staff_Gudang memasukkan teks di kolom pencarian pada halaman Data Barang, THE Frontend SHALL memfilter tampilan tabel Barang berdasarkan nama_barang atau kode_barang secara case-insensitive substring match secara real-time di sisi klien.
13. WHEN operasi tambah atau edit Barang berhasil, THE Frontend SHALL menutup modal dialog dan me-refresh data tabel secara otomatis.

---

### Requirement 4: Barang Masuk

**User Story:** Sebagai Staff Gudang, saya ingin mencatat setiap penerimaan barang dari supplier, sehingga stok di gudang bertambah secara akurat dan terdokumentasi.

#### Acceptance Criteria

1. WHEN Staff_Gudang membuka halaman Barang Masuk, THE Frontend SHALL menampilkan tabel daftar semua transaksi Barang_Masuk dari Database yang memuat kolom: tanggal, kode_barang, nama_barang, nama_supplier, jumlah, dan keterangan, diurutkan berdasarkan tanggal terbaru.
2. WHEN Frontend memuat halaman Barang Masuk, THE Backend SHALL menyediakan API_Endpoint `GET /api/barang-masuk` yang mengembalikan daftar transaksi Barang_Masuk beserta informasi Barang dan Supplier dalam format JSON, diurutkan berdasarkan tanggal terbaru.
3. WHEN Staff_Gudang mengisi formulir Barang Masuk dengan tanggal, id_barang, id_supplier, jumlah (antara 1 hingga 999.999), dan keterangan yang valid, lalu mengirimkan ke API_Endpoint `POST /api/barang-masuk`, THE Backend SHALL menyimpan catatan transaksi ke tabel `barang_masuk` dan menambahkan jumlah ke field `stok` pada tabel `barang` di dalam satu transaksi Database atomik, kemudian mengembalikan respons HTTP 201.
4. IF jumlah yang dikirim pada permintaan Barang Masuk kurang dari 1 atau melebihi 999.999, THEN THE Backend SHALL mengembalikan respons HTTP 400 dengan pesan "Jumlah barang masuk harus antara 1 dan 999.999."
5. IF salah satu field wajib (tanggal, id_barang, id_supplier, jumlah) tidak disertakan atau bernilai kosong pada permintaan Barang Masuk, THEN THE Backend SHALL mengembalikan respons HTTP 400 dengan pesan field yang kosong.
6. IF id_barang atau id_supplier yang dikirim tidak ditemukan di Database, THEN THE Backend SHALL mengembalikan respons HTTP 404 dengan pesan entitas yang tidak ditemukan tanpa menyimpan data apapun.
7. WHEN Staff_Gudang mengirimkan permintaan hapus transaksi Barang_Masuk ke API_Endpoint `DELETE /api/barang-masuk/{id_masuk}`, THE Backend SHALL menghapus catatan dari tabel `barang_masuk` dan mengurangi field `stok` pada tabel `barang` sebesar jumlah transaksi tersebut di dalam satu transaksi Database atomik, kemudian mengembalikan respons HTTP 200.
8. IF penghapusan transaksi Barang_Masuk akan menyebabkan nilai `stok` Barang menjadi negatif, THEN THE Backend SHALL menolak permintaan dan mengembalikan respons HTTP 422 dengan pesan "Penghapusan tidak dapat dilakukan karena akan menyebabkan stok negatif."
9. IF transaksi Database atomik untuk operasi Barang Masuk gagal di tengah jalan, THEN THE Backend SHALL melakukan rollback seluruh transaksi sehingga tidak ada perubahan yang tersimpan di Database.
10. THE Frontend SHALL menampilkan formulir tambah Barang Masuk dalam komponen modal dialog dengan dropdown untuk memilih Barang dan Supplier.
11. WHEN Staff_Gudang memasukkan teks di kolom pencarian pada halaman Barang Masuk, THE Frontend SHALL memfilter tampilan tabel berdasarkan nama_barang atau nama_supplier secara real-time dalam waktu kurang dari 300 milidetik setelah keystroke terakhir di sisi klien.

---

### Requirement 5: Barang Keluar

**User Story:** Sebagai Staff Gudang, saya ingin mencatat setiap pengeluaran barang dari gudang, sehingga stok berkurang secara akurat dan pengiriman terdokumentasi.

#### Acceptance Criteria

1. WHEN Staff_Gudang membuka halaman Barang Keluar, THE Frontend SHALL menampilkan tabel daftar semua transaksi Barang_Keluar dari Database yang memuat kolom: tanggal, kode_barang, nama_barang, jumlah, tujuan, dan keterangan.
2. WHEN Frontend memuat halaman Barang Keluar, THE Backend SHALL menyediakan API_Endpoint `GET /api/barang-keluar` yang mengembalikan daftar transaksi Barang_Keluar beserta informasi Barang dalam format JSON.
3. WHEN Staff_Gudang mengisi formulir Barang Keluar dengan tanggal, id_barang, jumlah (antara 1 hingga 999.999), tujuan (maksimal 255 karakter), dan keterangan (maksimal 500 karakter) yang valid, lalu mengirimkan ke API_Endpoint `POST /api/barang-keluar`, THE Backend SHALL memeriksa apakah `stok` Barang mencukupi, menyimpan catatan transaksi ke tabel `barang_keluar`, dan mengurangi field `stok` pada tabel `barang` sebesar jumlah di dalam satu transaksi Database atomik, kemudian mengembalikan respons HTTP 201.
4. IF nilai `stok` Barang pada Database lebih kecil dari jumlah yang diminta pada permintaan Barang Keluar, THEN THE Backend SHALL membatalkan seluruh transaksi Database tanpa mengubah data apapun dan mengembalikan respons HTTP 422 dengan pesan "Stok tidak mencukupi untuk transaksi barang keluar." beserta nilai stok saat ini.
5. IF jumlah yang dikirim pada permintaan Barang Keluar kurang dari 1 atau melebihi 999.999, THEN THE Backend SHALL mengembalikan respons HTTP 400 dengan pesan "Jumlah barang keluar harus antara 1 dan 999.999."
6. IF salah satu field wajib (tanggal, id_barang, jumlah, tujuan) tidak disertakan atau bernilai kosong pada permintaan Barang Keluar, THEN THE Backend SHALL mengembalikan respons HTTP 400 dengan pesan field yang kosong.
7. IF id_barang yang dikirim tidak ditemukan di tabel `barang`, THEN THE Backend SHALL mengembalikan respons HTTP 404 dengan pesan "Barang tidak ditemukan." tanpa menyimpan data apapun.
8. WHEN Staff_Gudang mengirimkan permintaan hapus transaksi Barang_Keluar ke API_Endpoint `DELETE /api/barang-keluar/{id_keluar}`, THE Backend SHALL menghapus catatan dari tabel `barang_keluar` dan menambahkan kembali field `stok` pada tabel `barang` sebesar jumlah transaksi tersebut di dalam satu transaksi Database atomik, kemudian mengembalikan respons HTTP 200.
9. IF id_keluar yang dikirim pada permintaan DELETE tidak ditemukan di tabel `barang_keluar`, THEN THE Backend SHALL mengembalikan respons HTTP 404 dengan pesan "Transaksi barang keluar tidak ditemukan."
10. THE Frontend SHALL menampilkan formulir tambah Barang Keluar dalam komponen modal dialog dengan dropdown untuk memilih Barang dan menampilkan nilai stok saat ini.
11. WHEN Staff_Gudang memasukkan teks di kolom pencarian pada halaman Barang Keluar, THE Frontend SHALL memfilter tampilan tabel berdasarkan nama_barang atau tujuan secara real-time dalam waktu kurang dari 300 milidetik setelah keystroke terakhir di sisi klien.

---

### Requirement 6: Monitoring Stok

**User Story:** Sebagai Staff Gudang, saya ingin memantau kondisi stok seluruh barang secara real-time, sehingga dapat mencegah kehabisan stok sebelum terjadi.

#### Acceptance Criteria

1. WHEN Staff_Gudang membuka halaman Monitoring Stok, THE Frontend SHALL menampilkan tabel seluruh Barang dari Database yang memuat kolom: kode_barang, nama_barang, kategori, satuan, stok, dan status stok.
2. WHEN Frontend memuat halaman Monitoring Stok, THE Backend SHALL menyediakan API_Endpoint `GET /api/monitoring-stok` yang mengembalikan daftar semua Barang beserta nilai stok terkini dalam format JSON dalam waktu maksimal 3 detik.
3. IF API_Endpoint `GET /api/monitoring-stok` mengembalikan error, THEN THE Frontend SHALL menampilkan tabel kosong beserta pesan kesalahan "Gagal memuat data stok." tanpa crash.
4. THE Frontend SHALL menampilkan label status stok setiap Barang sebagai "Aman" jika stok lebih dari atau sama dengan 10, "Hampir Habis" jika stok antara 1 sampai 9, dan "Habis" jika stok sama dengan nol.
5. THE Frontend SHALL membedakan tampilan visual baris tabel Monitoring Stok berdasarkan status stok: warna hijau untuk "Aman", warna kuning untuk "Hampir Habis", dan warna merah untuk "Habis".
6. WHEN Staff_Gudang memilih kategori dari dropdown filter pada halaman Monitoring Stok, THE Frontend SHALL memfilter tabel dalam waktu maksimal 500 milidetik untuk menampilkan hanya Barang dengan kategori yang dipilih.
7. WHEN Staff_Gudang memasukkan minimal 1 karakter di kolom pencarian pada halaman Monitoring Stok, THE Frontend SHALL memfilter tampilan tabel berdasarkan nama_barang atau kode_barang secara real-time dalam waktu kurang dari 500 milidetik per keystroke di sisi klien.
8. THE Frontend SHALL menampilkan jumlah total jenis Barang, jumlah Barang berstatus "Hampir Habis", dan jumlah Barang berstatus "Habis" sebagai kartu ringkasan di bagian atas halaman Monitoring Stok, yang diperbarui secara otomatis mengikuti hasil filter aktif.
9. IF tidak ada Barang yang cocok dengan filter atau pencarian aktif, THEN THE Frontend SHALL menampilkan pesan "Tidak ada barang yang sesuai dengan filter yang dipilih."

---

### Requirement 7: Laporan Logistik

**User Story:** Sebagai Staff Gudang, saya ingin menghasilkan laporan transaksi logistik berdasarkan rentang tanggal, sehingga data dapat digunakan untuk evaluasi dan dokumentasi akademik.

#### Acceptance Criteria

1. WHEN Staff_Gudang membuka halaman Laporan Logistik, THE Frontend SHALL menampilkan formulir filter dengan input tanggal mulai, tanggal selesai, dan pilihan jenis laporan dengan nilai default "Semua".
2. WHEN Staff_Gudang mengisi formulir filter dan mengklik tombol "Tampilkan Laporan", THE Frontend SHALL mengirimkan permintaan ke API_Endpoint `GET /api/laporan` dengan parameter query `tanggal_mulai`, `tanggal_selesai`, dan `jenis`, kemudian menampilkan hasil dalam tabel dengan kolom: nama Barang, total masuk, dan total keluar.
3. WHEN Backend menerima permintaan ke API_Endpoint `GET /api/laporan`, THE Backend SHALL mengembalikan data transaksi yang difilter sesuai parameter secara inklusif (termasuk tanggal_mulai dan tanggal_selesai) dalam format JSON, termasuk total jumlah masuk dan total jumlah keluar per Barang dalam rentang tanggal tersebut.
4. WHEN Staff_Gudang mengklik tombol "Ekspor CSV" pada halaman Laporan Logistik, THE Frontend SHALL mengirimkan permintaan ke API_Endpoint `GET /api/laporan/export-csv` dengan parameter filter yang sama.
5. WHEN Backend menerima permintaan ke API_Endpoint `GET /api/laporan/export-csv`, THE Backend SHALL mengembalikan file CSV dengan nama `laporan-logistik-YYYY-MM-DD.csv` yang dapat diunduh langsung oleh browser dengan header Content-Disposition yang sesuai.
6. WHEN Backend berhasil memproses permintaan laporan, THE Frontend SHALL menampilkan grafik batang yang menunjukkan total transaksi Barang_Masuk dan Barang_Keluar per Barang dalam rentang tanggal yang difilter.
7. IF tanggal_mulai yang dimasukkan lebih besar dari tanggal_selesai, THEN THE Frontend SHALL menampilkan pesan validasi "Tanggal mulai tidak boleh lebih besar dari tanggal selesai" dan tidak mengirimkan permintaan ke Backend.
8. IF API_Endpoint `GET /api/laporan` mengembalikan error, THEN THE Frontend SHALL menampilkan pesan "Gagal memuat data laporan. Silakan coba lagi." tanpa crash.
9. WHEN rentang tanggal yang difilter tidak menghasilkan data transaksi, THE Frontend SHALL menampilkan pesan "Tidak ada data transaksi untuk periode yang dipilih." dan tidak menampilkan tabel atau grafik.

---

### Requirement 8: Kelola Admin

**User Story:** Sebagai Superadmin, saya ingin mengelola akun pengguna sistem, sehingga hak akses Staff Gudang dapat diatur sesuai kebutuhan operasional.

#### Acceptance Criteria

1. WHILE Staff_Gudang yang sedang login memiliki peran superadmin, THE Frontend SHALL menampilkan menu "Kelola Admin" di sidebar navigasi.
2. WHILE Staff_Gudang yang sedang login memiliki peran selain superadmin, THE Frontend SHALL menyembunyikan menu "Kelola Admin" dari sidebar navigasi.
3. IF permintaan ke API_Endpoint `/api/admin` dikirim oleh pengguna dengan peran selain superadmin, THEN THE Backend SHALL mengembalikan respons HTTP 403 dengan pesan "Anda tidak memiliki akses ke modul ini."
4. WHEN Superadmin membuka halaman Kelola Admin, THE Frontend SHALL menampilkan tabel daftar semua akun Admin dari tabel `admin` yang memuat kolom: username, nama, peran, dan tanggal dibuat.
5. WHEN Backend menerima permintaan `GET /api/admin`, THE Backend SHALL mengembalikan daftar semua akun dari tabel `admin` dalam format JSON tanpa menyertakan field `password`.
6. WHEN Superadmin mengisi formulir tambah Admin dengan username (1–50 karakter), password (minimal 8 karakter), nama (1–100 karakter), dan peran yang valid, lalu mengirimkan ke API_Endpoint `POST /api/admin`, THE Backend SHALL meng-hash password menggunakan bcrypt, menyimpan data akun baru ke tabel `admin`, dan mengembalikan respons HTTP 201.
7. IF salah satu field wajib (username, password, nama, role) tidak disertakan atau tidak memenuhi batas karakter pada permintaan tambah Admin, THEN THE Backend SHALL mengembalikan respons HTTP 400 dengan pesan validasi yang sesuai tanpa menyimpan data apapun.
8. IF username yang dikirim pada permintaan tambah Admin sudah ada di tabel `admin`, THEN THE Backend SHALL mengembalikan respons HTTP 409 dengan pesan "Username sudah digunakan."
9. WHEN Superadmin mengirimkan data perubahan akun Admin yang valid ke API_Endpoint `PUT /api/admin/{id_admin}`, THE Backend SHALL memperbarui data akun di tabel `admin` dan mengembalikan respons HTTP 200.
10. IF field password tidak dikosongkan dalam permintaan pembaruan akun Admin, THEN THE Backend SHALL meng-hash password baru menggunakan bcrypt sebelum disimpan.
11. IF id_admin pada permintaan PUT atau DELETE tidak ditemukan di tabel `admin`, THEN THE Backend SHALL mengembalikan respons HTTP 404 dengan pesan "Admin tidak ditemukan."
12. WHEN Superadmin mengirimkan permintaan hapus akun Admin ke API_Endpoint `DELETE /api/admin/{id_admin}`, THE Backend SHALL menghapus akun dari tabel `admin` dan mengembalikan respons HTTP 200.
13. IF id_admin yang akan dihapus sama dengan id_admin dari Session yang sedang aktif, THEN THE Backend SHALL menolak permintaan dan mengembalikan respons HTTP 403 dengan pesan "Akun yang sedang aktif tidak dapat dihapus."
14. THE Frontend SHALL menampilkan formulir tambah dan edit Admin dalam komponen modal dialog.

---

### Requirement 9: Logout

**User Story:** Sebagai Staff Gudang, saya ingin dapat keluar dari sistem dengan aman, sehingga sesi saya tidak disalahgunakan oleh pihak lain.

#### Acceptance Criteria

1. WHEN Staff_Gudang mengklik tombol "Logout" di header atau sidebar, THE Frontend SHALL mengirimkan permintaan ke API_Endpoint `POST /api/auth/logout`.
2. WHEN Backend menerima permintaan ke API_Endpoint `POST /api/auth/logout`, THE Backend SHALL menghapus Session aktif di server dan mengembalikan respons HTTP 200.
3. WHEN Backend mengembalikan respons HTTP 200 untuk permintaan logout, THE Frontend SHALL menghapus data Session yang tersimpan di sisi klien dan mengarahkan Staff_Gudang ke halaman Login.
4. WHEN Staff_Gudang mencoba mengakses API_Endpoint yang terproteksi setelah Session dihapus, THE Backend SHALL mengembalikan respons HTTP 401 dan THE Frontend SHALL mengarahkan Staff_Gudang ke halaman Login.
5. IF API_Endpoint `POST /api/auth/logout` mengembalikan error, THEN THE Frontend SHALL tetap menghapus data Session di sisi klien dan mengarahkan Staff_Gudang ke halaman Login.

---

### Requirement 10: Antarmuka Pengguna dan Navigasi

**User Story:** Sebagai Staff Gudang, saya ingin antarmuka sistem yang konsisten dan mudah digunakan, sehingga produktivitas kerja meningkat dan kesalahan operasional berkurang.

#### Acceptance Criteria

1. THE Frontend SHALL menampilkan layout halaman utama dengan tiga area: sidebar navigasi di sisi kiri, header di bagian atas, dan area konten utama di tengah kanan.
2. THE Frontend SHALL menampilkan branding "layora21 / ruang kerja logistik" di bagian atas sidebar navigasi.
3. THE Frontend SHALL menampilkan menu navigasi sidebar yang berisi tautan ke: Dashboard, Data Barang, Barang Masuk, Barang Keluar, Monitoring Stok, Laporan Logistik, Kelola Admin (khusus Superadmin), dan tombol Logout.
4. THE Frontend SHALL menyorot item menu sidebar yang sesuai dengan halaman yang sedang aktif.
5. WHEN Staff_Gudang mengklik tombol toggle Dark Mode di header, THE Frontend SHALL mengganti tema antarmuka antara mode terang dan mode gelap dan menyimpan preferensi tema di localStorage browser.
6. WHEN Staff_Gudang membuka kembali aplikasi setelah menutup browser, THE Frontend SHALL memuat preferensi tema Dark Mode dari localStorage dan menerapkannya sebelum merender antarmuka. IF tidak ada preferensi yang tersimpan, THE Frontend SHALL menerapkan mode terang sebagai default.
7. THE Frontend SHALL menampilkan seluruh teks label, pesan, judul halaman, dan pesan kesalahan dalam bahasa Indonesia.
8. THE Frontend SHALL bersifat responsif sehingga pada lebar layar minimal 1024px (desktop) dan 768px (tablet) tidak terdapat elemen yang terpotong atau scrollbar horizontal yang tidak diinginkan.
9. WHEN operasi tambah, ubah, atau hapus data berhasil, THE Frontend SHALL menampilkan notifikasi toast berhasil kepada Staff_Gudang selama 3 hingga 5 detik.
10. WHEN Backend mengembalikan respons kesalahan untuk operasi apa pun, THE Frontend SHALL menampilkan pesan kesalahan yang diterima dari Backend kepada Staff_Gudang dalam notifikasi toast atau teks inline.
11. IF tidak ada preferensi tema yang tersimpan di localStorage, THE Frontend SHALL menerapkan mode terang sebagai tampilan default saat aplikasi pertama kali dimuat.

---

### Requirement 11: Manajemen Data Supplier

**User Story:** Sebagai Staff Gudang, saya ingin data supplier tersimpan dan dapat digunakan dalam pencatatan barang masuk, sehingga asal-usul barang terdokumentasi dengan benar.

#### Acceptance Criteria

1. THE Backend SHALL menyediakan API_Endpoint `GET /api/supplier` yang mengembalikan daftar semua Supplier dari tabel `supplier` dalam format JSON.
2. WHEN Staff_Gudang mengirimkan data Supplier baru yang valid ke API_Endpoint `POST /api/supplier` dengan field nama_supplier (maksimal 100 karakter, wajib), alamat, dan telepon (maksimal 20 karakter), THE Backend SHALL menyimpan data ke tabel `supplier` dan mengembalikan respons HTTP 201 beserta data Supplier baru dalam format JSON.
3. IF field nama_supplier kosong atau melebihi 100 karakter pada permintaan POST Supplier, THEN THE Backend SHALL mengembalikan respons HTTP 400 dengan pesan validasi yang sesuai tanpa menyimpan data apapun.
4. IF id_supplier pada permintaan GET detail, PUT, atau DELETE tidak ditemukan di tabel `supplier`, THEN THE Backend SHALL mengembalikan respons HTTP 404 dengan pesan "Supplier tidak ditemukan."
5. WHEN Staff_Gudang mengirimkan data perubahan Supplier yang valid ke API_Endpoint `PUT /api/supplier/{id_supplier}`, THE Backend SHALL memperbarui data di tabel `supplier` dan mengembalikan respons HTTP 200 beserta data Supplier yang diperbarui dalam format JSON.
6. WHEN Staff_Gudang mengirimkan permintaan hapus Supplier ke API_Endpoint `DELETE /api/supplier/{id_supplier}`, THE Backend SHALL menghapus data dari tabel `supplier` dan mengembalikan respons HTTP 200.
7. IF Supplier yang akan dihapus memiliki referensi di tabel `barang` atau `barang_masuk`, THEN THE Backend SHALL mengembalikan respons HTTP 409 dengan pesan "Supplier tidak dapat dihapus karena memiliki data terkait." tanpa menghapus data apapun.
8. THE Frontend SHALL menyediakan halaman atau komponen Kelola Supplier yang dapat diakses oleh Staff_Gudang untuk menampilkan, menambah, mengubah, dan menghapus data Supplier.

---

### Requirement 12: Keamanan dan Validasi API

**User Story:** Sebagai Staff Gudang, saya ingin sistem yang aman dari akses tidak sah, sehingga data logistik perusahaan terlindungi.

#### Acceptance Criteria

1. THE Backend SHALL mewajibkan Session yang valid untuk semua API_Endpoint kecuali `POST /api/auth/login`.
2. IF permintaan ke API_Endpoint yang terproteksi tidak menyertakan Session yang valid, THEN THE Backend SHALL mengembalikan respons HTTP 401 dengan pesan "Sesi tidak valid atau telah berakhir." dan tidak memproses permintaan lebih lanjut.
3. THE Backend SHALL memvalidasi semua input yang diterima dari Frontend terhadap tipe data, panjang maksimum, dan format yang diharapkan sebelum memproses permintaan.
4. IF validasi input gagal, THEN THE Backend SHALL mengembalikan respons HTTP 400 dengan informasi field yang tidak valid tanpa memproses permintaan lebih lanjut.
5. THE Backend SHALL menggunakan prepared statement untuk semua query Database guna mencegah SQL injection.
6. THE Backend SHALL mengembalikan header HTTP `Content-Type: application/json` untuk semua respons API.
7. THE Backend SHALL mengembalikan header CORS yang sesuai untuk mengizinkan permintaan dari origin Frontend React.js yang terdaftar.
8. IF jumlah pada transaksi Barang_Keluar menghasilkan nilai stok negatif akibat race condition, THEN THE Backend SHALL menggunakan kunci transaksi Database (SELECT ... FOR UPDATE) untuk memastikan atomisitas dan menolak transaksi yang melanggar invariant stok non-negatif.

---

### Requirement 13: Inisialisasi Database dan Data Demo

**User Story:** Sebagai pengembang sistem, saya ingin database diinisialisasi dengan skema yang benar dan data demo awal, sehingga sistem dapat langsung didemonstrasikan dan diuji.

#### Acceptance Criteria

1. THE Database SHALL memiliki tabel `admin` dengan kolom: `id_admin` (INT, AUTO_INCREMENT, PRIMARY KEY), `username` (VARCHAR 50, UNIQUE, NOT NULL), `password` (VARCHAR 255, NOT NULL), `nama` (VARCHAR 100, NOT NULL), `role` (ENUM 'admin','superadmin', NOT NULL), `created_at` (TIMESTAMP, DEFAULT CURRENT_TIMESTAMP).
2. THE Database SHALL memiliki tabel `supplier` dengan kolom: `id_supplier` (INT, AUTO_INCREMENT, PRIMARY KEY), `nama_supplier` (VARCHAR 100, NOT NULL), `alamat` (TEXT), `telepon` (VARCHAR 20).
3. THE Database SHALL memiliki tabel `barang` dengan kolom: `id_barang` (INT, AUTO_INCREMENT, PRIMARY KEY), `kode_barang` (VARCHAR 20, UNIQUE, NOT NULL), `nama_barang` (VARCHAR 100, NOT NULL), `kategori` (VARCHAR 50), `satuan` (VARCHAR 20, NOT NULL), `stok` (INT, DEFAULT 0, NOT NULL), `harga` (DECIMAL 15,2), `id_supplier` (INT, FOREIGN KEY ke `supplier`), `created_at` (TIMESTAMP), `updated_at` (TIMESTAMP).
4. THE Database SHALL memiliki tabel `barang_masuk` dengan kolom: `id_masuk` (INT, AUTO_INCREMENT, PRIMARY KEY), `tanggal` (DATE, NOT NULL), `jumlah` (INT, NOT NULL), `id_barang` (INT, FOREIGN KEY ke `barang`), `id_supplier` (INT, FOREIGN KEY ke `supplier`), `keterangan` (TEXT), `created_at` (TIMESTAMP, DEFAULT CURRENT_TIMESTAMP).
5. THE Database SHALL memiliki tabel `barang_keluar` dengan kolom: `id_keluar` (INT, AUTO_INCREMENT, PRIMARY KEY), `tanggal` (DATE, NOT NULL), `jumlah` (INT, NOT NULL), `id_barang` (INT, FOREIGN KEY ke `barang`), `tujuan` (VARCHAR 100), `keterangan` (TEXT), `created_at` (TIMESTAMP, DEFAULT CURRENT_TIMESTAMP).
6. THE Database SHALL memiliki constraint CHECK atau trigger yang memastikan nilai kolom `stok` pada tabel `barang` tidak dapat disimpan sebagai nilai negatif.
7. WHEN sistem pertama kali dijalankan pada instalasi baru, THE Database SHALL memuat data seed yang mencakup: minimal satu akun superadmin dengan username "admin" dan password yang di-hash menggunakan bcrypt, minimal tiga data Supplier, minimal lima data Barang dengan nilai stok lebih dari nol dan bervariasi, dan minimal tiga transaksi Barang_Masuk serta tiga transaksi Barang_Keluar yang mereferensikan data Barang dan Supplier yang ada.
8. IF skrip inisialisasi database dijalankan ulang pada database yang sudah memiliki data, THEN skrip tersebut SHALL tidak menimpa data yang sudah ada dan mengembalikan pesan yang sesuai.
