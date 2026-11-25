# Inventory IconPlus

Aplikasi manajemen inventaris barang berbasis web menggunakan Laravel dan MySQL untuk membantu pengelolaan data barang dan lokasi penyimpanan di gudang.

## Tentang Project

Inventory IconPlus merupakan aplikasi inventaris yang dikembangkan untuk membantu proses pengelolaan barang di gudang. Aplikasi ini dirancang agar admin dan petugas dapat mengelola informasi barang, kategori, satuan, supplier, serta lokasi penyimpanan secara lebih terstruktur.

## Teknologi yang Digunakan

- **Backend:** PHP dan Laravel
- **Database:** MySQL
- **Frontend:** HTML, CSS, Blade Template
- **Framework CSS:** Bootstrap 5.3.3
- **Icons:** Bootstrap Icons
- **Development Environment:** Laragon
- **Code Editor:** Visual Studio Code

## Fitur yang Sudah Dikembangkan

### 1. Autentikasi
- Halaman login.
- Proses logout.
- Pengelolaan akses berdasarkan role pengguna.

### 2. Dashboard
- Halaman dashboard aplikasi.
- Layout admin dengan sidebar dan navbar.

### 3. Data Kategori
- Menampilkan kategori barang.
- Menambahkan kategori.
- Mengubah kategori.
- Menghapus kategori.
- Pencarian kategori.

### 4. Data Satuan
- Menampilkan satuan barang.
- Menambahkan satuan.
- Mengubah satuan.
- Menghapus satuan.

### 5. Data Supplier
- Menampilkan supplier.
- Menambahkan supplier.
- Mengubah supplier.
- Menghapus supplier.

### 6. Data Barang
- Menampilkan data barang.
- Menambahkan barang.
- Mengubah barang.
- Menghapus barang.
- Pencarian berdasarkan nama, SKU, dan barcode.
- Pengelolaan kategori, satuan, dan supplier.
- Perhitungan total stok berdasarkan catatan stok.

### 7. Data Lokasi Gudang
- Menampilkan lokasi penyimpanan.
- Menambahkan lokasi.
- Mengubah lokasi.
- Menghapus lokasi dengan pemeriksaan relasi data.
- Pencarian berdasarkan kode dan nama lokasi.
- Struktur lokasi bertingkat:
  - Warehouse (Gudang)
  - Area
  - Rack (Rak)
  - Shelf
  - Bin

### 8. Log Aktivitas
- Pencatatan aktivitas pengguna pada beberapa proses pengelolaan data.

## Struktur Database

Beberapa tabel utama yang digunakan:

- users
- categories
- suppliers
- units
- locations
- items
