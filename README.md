# DINDA — Digital Intelligent Document Administration

**Sistem Penentuan Prioritas Pencetakan Dokumen** berbasis web (PHP + MySQL) yang memakai **logika fuzzy metode Mamdani** untuk menentukan urutan pengerjaan pesanan cetak.

Project Akhir Mata Kuliah Logika Fuzzy — Program Studi Teknologi Informasi, Universitas Islam Negeri Mataram, 2026.

## Latar Belakang Singkat

Pesanan cetak biasanya dikerjakan menurut urutan datang, padahal setiap pesanan berbeda tingkat urgensi dan beban cetaknya. DINDA menghitung **nilai prioritas (0–100)** setiap pesanan dari dua masukan: **tingkat urgensi** dan **jumlah salinan**, sehingga admin dapat melihat urutan pengerjaan yang disarankan.

## Fitur

**Pelanggan**
- Daftar akun, login, dan logout
- Buat pesanan: unggah berkas (PDF, DOC/DOCX, XLS/XLSX, PPT/PPTX, JPG/JPEG, PNG), skor urgensi 0–10 dengan penggeser (langkah 0,5), jenis cetak, jumlah salinan (1–100), ukuran kertas (A4/F4/A3), penjilidan, catatan
- Halaman **Konfirmasi Pesanan** sebelum pesanan dikirim
- Nilai dan kategori prioritas langsung tampil setelah pesanan berhasil dibuat
- Pesanan Saya (dengan detail pesanan), notifikasi, dan pengaturan akun

**Admin**
- Beranda, Kelola Pesanan (cari, filter, ubah status), Pelanggan, Manajemen Layanan
- **Prioritas Fuzzy**: ringkasan, diagram komposisi, diagram nilai per pesanan, daftar pesanan terurut, tombol *Hitung Prioritas / Hitung Ulang*
- Laporan pesanan, pembayaran, dan prioritas fuzzy (ekspor CSV dan cetak)
- Pengaturan akun dan keamanan

## Sistem Fuzzy Mamdani

| Variabel | Jenis | Semesta | Himpunan (parameter) |
|---|---|---|---|
| Tingkat Urgensi | Input | 0–10 | Rendah (0,0,2,5) · Sedang (2,5,8) · Tinggi (5,8,10,10) |
| Jumlah Salinan | Input | 1–100 | Sedikit (1,1,10,40) · Sedang (20,50,80) · Banyak (60,90,100,100) |
| Prioritas | Output | 0–100 | Rendah (0,0,20,50) · Sedang (25,50,75) · Tinggi (50,80,100,100) |

Bentuk: trapesium `(a,b,c,d)` dan segitiga `(a,b,c)`.

**Basis aturan (9 aturan)**

| Urgensi \ Salinan | Sedikit | Sedang | Banyak |
|---|---|---|---|
| **Rendah** | Rendah | Rendah | Sedang |
| **Sedang** | Sedang | Sedang | Tinggi |
| **Tinggi** | Tinggi | Tinggi | Tinggi |

**Tahapan:** fuzzifikasi → evaluasi aturan (AND = MIN) → implikasi (MIN) → agregasi (MAX) → defuzzifikasi **centroid diskret** (y = 0…100).

**Kategori hasil:** Rendah (< 36,36), Sedang (36,36–63,64), Tinggi (> 63,64).

Seluruh perhitungan ada di satu berkas: `config/fuzzy.php` (fungsi utama `dindaHitungPrioritas($skor_urgensi, $jumlah_salin)`).

### Contoh hasil

| Urgensi | Salinan | Nilai prioritas | Kategori |
|---|---|---|---|
| 2,0 | 1 | 18,3052 | Rendah |
| 4,0 | 1 | 39,0419 | Sedang |
| 5,0 | 1 | 50,0000 | Sedang |
| 6,0 | 65 | 62,2873 | Sedang |
| 10,0 | 100 | 81,6948 | Tinggi |

> Skor adalah nilai relatif untuk pengurutan, bukan persentase. Karena memakai centroid, nilai terendah yang mungkin 18,3052 dan tertinggi 81,6948.

## Teknologi

- PHP 7.4 atau lebih baru (mysqli, prepared statements, sesi)
- MySQL / MariaDB (dikelola lewat phpMyAdmin)
- HTML, CSS, dan JavaScript (tanpa framework)
- Server lokal Apache (mis. XAMPP/WAMP)

## Struktur Folder

```
dinda/
├── admin/
│   ├── includes/navbar.php
│   ├── buat_akun.php, cek_login_admin.php, login.php
│   ├── reset_password_admin.php, verifikasi_password.php
│   ├── dashboard.php
│   ├── pesanan.php, detail_pesanan.php
│   ├── pelanggan.php
│   ├── layanan.php, tambah_layanan.php, edit_layanan.php
│   ├── prioritas.php
│   ├── laporan.php, export_laporan.php
│   └── pengaturan.php, navbar.php, uji_admin.php
├── config/
│   ├── fuzzy.php        # mesin fuzzy Mamdani (satu-satunya sumber perhitungan)
│   └── koneksi.php      # koneksi database
├── pelanggan/
│   ├── dashboard.php
│   ├── buat_pesanan.php, konfirmasi_pesanan.php, simpan_pesanan.php
│   ├── pesanan_saya.php, detail_pesanan.php
│   └── notifikasi.php, pengaturan.php, navbar.php
├── uploads/             # berkas dokumen yang diunggah (uploads/documents/)
├── index.php            # halaman utama: pilih peran
├── login.php, register.php, logout.php
```

## Basis Data

Tabel yang berkaitan dengan pemesanan dan fuzzy:

| Tabel | Kolom utama |
|---|---|
| `orders` | id, user_id, nomor_pesanan, nama_dokumen, jenis_dokumen, tingkat_urgensi, skor_urgensi, jenis_cetak, jumlah_salin, jumlah_halaman, jenis_kertas, catatan, total_biaya, status, created_at |
| `order_files` | order_id, nama_file_asli, nama_file_simpan, tipe_file, ukuran_file |
| `fuzzy_results` | id, order_id, nilai_prioritas, kategori_prioritas, calculated_at |
| `payments` | order_id, metode_pembayaran, jumlah_bayar, status_pembayaran |

Selain itu terdapat tabel pengguna, layanan, notifikasi, dan lainnya.

## Cara Menjalankan

1. Pasang paket server lokal (Apache, PHP, MySQL), lalu jalankan Apache dan MySQL.
2. Salin folder `dinda` ke direktori web server (mis. `htdocs`).
3. Pastikan folder `uploads/documents/` ada dan dapat ditulis.
4. Buka **phpMyAdmin**, buat basis data bernama `dinda`, lalu impor berkas SQL melalui tab **Import**:
   `database/dinda.sql` *(sesuaikan nama dan lokasi berkas)*.
5. Sesuaikan koneksi basis data pada `config/koneksi.php` (host, user, password, nama database).
6. Buka `http://localhost/dinda` di peramban.
7. **Pelanggan:** daftar melalui halaman pendaftaran, lalu masuk dan buat pesanan.
   **Admin:** masuk melalui halaman login admin dengan akun yang tersimpan di basis data *(isi akun uji)*, lalu buka menu **Prioritas Fuzzy**.

## Alur Pemesanan

1. Pelanggan mengisi formulir **Buat Pesanan** dan mengunggah berkas.
2. Data ditampilkan di halaman **Konfirmasi Pesanan**.
3. Setelah dikonfirmasi, `simpan_pesanan.php` memvalidasi data dan menyimpan `orders`, `order_files`, `fuzzy_results`, dan `payments` dalam satu transaksi.
4. Prioritas fuzzy dihitung otomatis dan ditampilkan ke pelanggan.
5. Admin melihat daftar pesanan terurut (nilai tertinggi lebih dulu; nilai sama → pesanan lebih awal) dan dapat menghitung ulang.

Pembayaran dilakukan **tunai saat pesanan diambil**. Jumlah halaman dan total biaya ditentukan admin setelah dokumen diperiksa.

## Catatan Teknis

- Skor urgensi di luar 0–10 atau jumlah salinan di luar 1–100 ditolak dengan pengecualian (`InvalidArgumentException`).
- Label urgensi pada formulir: Rendah (< 3,5), Sedang (3,5–6,5), Tinggi (> 6,5). Batas ini sama dengan titik potong himpunan fuzzy urgensi.
- Pesanan lama yang hanya punya kategori urgensi dikonversi menjadi skor: rendah = 2, sedang = 5, tinggi = 9 (`dindaKonversiUrgensi()`).
- Halaman admin memakai token CSRF dan pemeriksaan peran; kueri memakai prepared statements.

## Keterbatasan

- Hanya dua variabel masukan (belum memakai tenggat, jenis cetak, atau jumlah halaman).
- Urgensi dinilai sendiri oleh pelanggan.
- Parameter dan aturan belum dikalibrasi dengan data nyata atau pakar.
- Antarmuka menampilkan skor dengan tanda "%" walaupun bukan persentase.

## Tim Pengembang

- Nurdinda — 240306039
- *(nama anggota 2 — NIM)*
- *(nama anggota 3 — NIM)*

Dosen pengampu: *(isi)*