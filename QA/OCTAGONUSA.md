# QUALITY ASSURANCE (QA)
## OCTAGONUSA — Universal UMKM Business Ecosystem

**Proyek:** OCTAGONUSA  
**Framework:** Laravel 13  
**Jenis Aplikasi:** Aplikasi Manajemen Bisnis UMKM Berbasis Web  
**Dokumen:** Quality Assurance (QA)  
**Tanggal Pengujian:** 13 Desember 2026  
**Status Proyek:** Pengembangan dan pengujian fitur

---

## 1. Pendahuluan

Quality Assurance (QA) merupakan proses pengujian untuk memastikan bahwa aplikasi OCTAGONUSA berjalan sesuai dengan kebutuhan sistem yang telah dirancang.

OCTAGONUSA merupakan aplikasi berbasis web yang dikembangkan menggunakan framework Laravel untuk membantu pelaku Usaha Mikro, Kecil, dan Menengah (UMKM) dalam mengelola kegiatan operasional bisnis secara terintegrasi.

Pengujian dilakukan untuk memeriksa fungsionalitas aplikasi, hak akses pengguna, pengelolaan data, transaksi, inventaris, serta konsistensi proses bisnis.

## 2. Tujuan Pengujian

Tujuan pelaksanaan Quality Assurance pada aplikasi OCTAGONUSA adalah:

1. Memastikan fitur aplikasi berjalan sesuai dengan kebutuhan.
2. Memastikan setiap pengguna memperoleh hak akses sesuai perannya.
3. Memastikan proses pengelolaan produk dan inventaris berjalan dengan benar.
4. Memastikan proses transaksi dapat dilakukan dan dicatat dengan baik.
5. Memastikan data antarbisnis tidak saling tercampur.
6. Mengidentifikasi kesalahan atau bug yang mungkin terjadi.
7. Menilai kesesuaian aplikasi terhadap kebutuhan operasional UMKM.

## 3. Ruang Lingkup Pengujian

Pengujian mencakup beberapa modul utama aplikasi OCTAGONUSA.

| No. | Modul | Ruang Lingkup |
|---|---|---|
| 1 | Autentikasi | Login, registrasi, dan logout |
| 2 | Workspace Bisnis | Pembuatan dan pengelolaan workspace |
| 3 | Manajemen Karyawan | Undangan, pengelolaan anggota, dan status karyawan |
| 4 | Manajemen Role | Pengaturan peran dan hak akses |
| 5 | Produk | Tambah, lihat, ubah, dan hapus produk |
| 6 | Kategori | Pengelolaan kategori produk |
| 7 | Inventaris | Stok awal, stok masuk, stok keluar, dan penyesuaian |
| 8 | Kasir (POS) | Pemilihan produk dan proses transaksi |
| 9 | Transaksi | Pencatatan dan riwayat transaksi |
| 10 | Keuangan | Pengelolaan data keuangan |
| 11 | Laporan | Penyajian laporan bisnis |
| 12 | Audit Stok | Pemeriksaan dan penyesuaian hasil stok |
| 13 | Notifikasi | Pemberitahuan aktivitas sistem |
| 14 | Activity Log | Pencatatan aktivitas pengguna |
| 15 | Profil Bisnis | Pengelolaan informasi bisnis |

## 4. Lingkungan Pengujian

Pengujian dilakukan pada lingkungan pengembangan lokal.

| Komponen | Teknologi |
|---|---|
| Sistem Operasi | Windows |
| Backend Framework | Laravel 13 |
| Bahasa Pemrograman Backend | PHP 8.4 |
| Database | MySQL |
| Frontend Build Tool | Vite |
| CSS Framework | Tailwind CSS 4 |
| JavaScript | JavaScript |
| Code Editor | Visual Studio Code |
| Browser | Google Chrome |

**Catatan:** Versi database dan browser dapat disesuaikan dengan lingkungan yang digunakan saat pengujian.

## 5. Metode Pengujian

Metode pengujian yang digunakan meliputi:

### 5.1 Black Box Testing

Pengujian dilakukan dengan memeriksa masukan dan keluaran sistem tanpa memeriksa detail implementasi kode program.

Pengujian ini digunakan untuk memastikan setiap fungsi aplikasi memberikan hasil sesuai dengan kebutuhan.

### 5.2 Functional Testing

Pengujian dilakukan untuk memastikan setiap fitur utama aplikasi dapat berjalan sesuai fungsi yang dirancang.

### 5.3 Authorization Testing

Pengujian dilakukan untuk memastikan pengguna hanya dapat mengakses fitur sesuai dengan role dan permission yang dimiliki.

### 5.4 Automated Testing

Pengujian dilakukan menggunakan fitur testing Laravel untuk memeriksa fungsi aplikasi secara otomatis.

## 6. Hasil Pengujian Otomatis

Berdasarkan hasil pengujian yang telah dijalankan selama pengembangan, beberapa modul telah berhasil melewati automated testing.

| No. | Modul Pengujian | Hasil | Keterangan |
|---|---|---|---|
| 1 | Produk | Lulus | 9 test, 24 assertions |
| 2 | Inventaris | Lulus | 12 test, 20 assertions |
| 3 | Activity Log | Lulus | 5 test |
| 4 | Notifikasi | Lulus | 6 test |
| 5 | POS dan Transaksi | Lulus | Berdasarkan hasil pengujian yang dilaporkan selama pengembangan |

Hasil tersebut merupakan hasil pengujian modul yang telah dilaporkan berhasil selama proses pengembangan. Jumlah keseluruhan test aplikasi harus mengacu pada hasil eksekusi terakhir.

## 7. Skenario Pengujian Fungsional

Keterangan status:

- **Lulus:** Fitur telah diuji dan memberikan hasil sesuai harapan.
- **Belum diverifikasi:** Pengujian perlu dilakukan kembali dan dilengkapi bukti.
- **Gagal:** Fitur tidak memberikan hasil sesuai harapan.

### 7.1 Autentikasi

| ID | Skenario Pengujian | Hasil yang Diharapkan | Status |
|---|---|---|---|
| AUTH-01 | Pengguna melakukan registrasi | Akun berhasil dibuat | Belum diverifikasi |
| AUTH-02 | Pengguna login dengan data benar | Pengguna berhasil masuk | Belum diverifikasi |
| AUTH-03 | Pengguna login dengan data salah | Sistem menolak login | Belum diverifikasi |
| AUTH-04 | Pengguna melakukan logout | Sesi pengguna berakhir | Belum diverifikasi |

### 7.2 Workspace dan Karyawan

| ID | Skenario Pengujian | Hasil yang Diharapkan | Status |
|---|---|---|---|
| WRK-01 | Owner membuat bisnis | Workspace berhasil dibuat | Belum diverifikasi |
| WRK-02 | Pengguna membuka workspace | Dashboard bisnis ditampilkan | Belum diverifikasi |
| EMP-01 | Owner mengundang karyawan | Undangan berhasil dibuat | Belum diverifikasi |
| EMP-02 | Karyawan menerima undangan | Karyawan bergabung ke bisnis | Belum diverifikasi |
| EMP-03 | Owner mengubah role karyawan | Role berubah sesuai pilihan | Belum diverifikasi |

### 7.3 Produk dan Kategori

| ID | Skenario Pengujian | Hasil yang Diharapkan | Status |
|---|---|---|---|
| PRD-01 | Owner menambahkan produk | Produk tersimpan | Lulus (otomatis) |
| PRD-02 | Owner mengubah produk | Data produk diperbarui | Lulus (otomatis) |
| PRD-03 | Owner menghapus produk | Produk tidak lagi tampil sebagai data aktif | Lulus (otomatis) |
| PRD-04 | Sistem memeriksa SKU duplikat | SKU duplikat ditolak dalam bisnis yang sama | Lulus (otomatis) |
| PRD-05 | Kasir mencoba mengelola produk tanpa izin | Akses ditolak | Lulus (otomatis) |
| CAT-01 | Pengguna mengelola kategori | Data kategori diproses sesuai hak akses | Belum diverifikasi |

### 7.4 Inventaris

| ID | Skenario Pengujian | Hasil yang Diharapkan | Status |
|---|---|---|---|
| INV-01 | Pengguna mencatat stok awal | Stok awal tersimpan | Lulus (otomatis) |
| INV-02 | Pengguna mencatat stok masuk | Jumlah stok bertambah | Lulus (otomatis) |
| INV-03 | Pengguna mencatat stok keluar | Jumlah stok berkurang | Lulus (otomatis) |
| INV-04 | Pengguna melakukan penyesuaian stok | Stok diperbarui dengan catatan | Lulus (otomatis) |
| INV-05 | Pengguna mengelola produk tanpa fitur inventaris | Sistem menolak operasi stok | Lulus (otomatis) |
| INV-06 | Pengguna memasukkan jumlah pecahan | Kuantitas pecahan dapat diproses | Lulus (otomatis) |

### 7.5 POS dan Transaksi

| ID | Skenario Pengujian | Hasil yang Diharapkan | Status |
|---|---|---|---|
| POS-01 | Kasir membuka halaman POS | Halaman kasir ditampilkan | Belum diverifikasi |
| POS-02 | Kasir memilih produk | Produk masuk ke daftar transaksi | Belum diverifikasi |
| POS-03 | Kasir menyelesaikan transaksi | Transaksi tersimpan | Belum diverifikasi |
| POS-04 | Sistem memproses transaksi dengan inventaris | Stok diperbarui sesuai transaksi | Belum diverifikasi |
| TRX-01 | Pengguna membuka riwayat transaksi | Data transaksi ditampilkan | Belum diverifikasi |
| TRX-02 | Pengguna membuka detail transaksi | Detail transaksi ditampilkan | Belum diverifikasi |

### 7.6 Keuangan dan Laporan

| ID | Skenario Pengujian | Hasil yang Diharapkan | Status |
|---|---|---|---|
| FIN-01 | Pengguna membuka halaman keuangan | Informasi keuangan ditampilkan | Belum diverifikasi |
| FIN-02 | Pengguna mencatat pengeluaran | Data pengeluaran tersimpan | Belum diverifikasi |
| RPT-01 | Pengguna membuka laporan | Data laporan ditampilkan | Belum diverifikasi |

### 7.7 Audit Stok, Notifikasi, dan Activity Log

| ID | Skenario Pengujian | Hasil yang Diharapkan | Status |
|---|---|---|---|
| AUD-01 | Pengguna membuat audit stok | Audit berhasil dibuat | Belum diverifikasi |
| AUD-02 | Pengguna menyelesaikan proses audit | Hasil audit tercatat | Belum diverifikasi |
| NOT-01 | Sistem membuat notifikasi | Notifikasi tersimpan | Lulus (otomatis) |
| NOT-02 | Pengguna membaca notifikasi | Status notifikasi diperbarui | Lulus (otomatis) |
| LOG-01 | Pengguna melakukan aktivitas | Aktivitas tercatat dalam log | Lulus (otomatis) |

**Catatan:** Status pada skenario yang belum diverifikasi harus diperbarui setelah pengujian manual dilakukan. Status otomatis hanya merujuk pada cakupan test yang telah dilaporkan, bukan jaminan bahwa seluruh alur antarmuka telah diuji.

## 8. Pengujian Hak Akses

OCTAGONUSA menerapkan sistem role dan permission untuk membatasi akses pengguna.

| Role | Hak Akses Umum |
|---|---|
| Owner | Mengelola seluruh kebutuhan bisnis |
| Admin | Mengelola operasional bisnis sesuai permission |
| Manager | Mengakses dan mengelola fitur sesuai permission |
| Cashier | Mengakses fitur kasir dan transaksi sesuai permission |
| Inventory Staff | Mengelola inventaris sesuai permission |
| Auditor | Mengakses proses pemeriksaan dan audit sesuai permission |

Pengujian hak akses dilakukan untuk memastikan pengguna tidak dapat menjalankan tindakan yang berada di luar kewenangannya.

Salah satu hasil pengujian yang telah dilaporkan adalah akun kasir tidak memiliki akses untuk membuat, mengubah, atau menghapus produk tanpa permission yang sesuai.

## 9. Evaluasi Hasil Pengujian

Berdasarkan pengujian yang telah dilakukan selama pengembangan, aplikasi OCTAGONUSA telah memiliki sejumlah modul yang berhasil melewati pengujian otomatis.

Pengujian produk menunjukkan bahwa sistem dapat menangani pengelolaan produk, pembatasan SKU dalam satu bisnis, serta pembatasan akses berdasarkan role.

Pengujian inventaris menunjukkan bahwa sistem dapat menangani pencatatan stok awal, stok masuk, stok keluar, penyesuaian stok, dan kuantitas pecahan.

Pengujian notifikasi dan activity log menunjukkan bahwa sistem telah memiliki mekanisme pencatatan aktivitas serta pemberitahuan kepada pengguna.

Meskipun demikian, pengujian otomatis perlu dilengkapi dengan pengujian manual melalui antarmuka aplikasi agar seluruh alur penggunaan dapat dievaluasi secara menyeluruh.

## 10. Rekomendasi Pengembangan

Beberapa rekomendasi pengembangan aplikasi OCTAGONUSA selanjutnya adalah:

1. Menyempurnakan pengujian manual pada seluruh halaman aplikasi.
2. Mengembangkan dan menyempurnakan pengalaman pengguna pada tampilan desktop maupun perangkat mobile.
3. Mengembangkan fitur marketplace agar pelanggan dapat menemukan dan membeli produk dari berbagai bisnis.
4. Menyempurnakan pengelolaan foto dan informasi produk.
5. Mengembangkan dokumentasi penggunaan aplikasi untuk Owner, Admin, Karyawan, dan pelanggan.
6. Melakukan pengujian keamanan dan performa secara lebih mendalam.
7. Mengembangkan integrasi layanan eksternal sesuai kebutuhan UMKM.

## 11. Kesimpulan

Berdasarkan proses pengembangan dan pengujian yang telah dilakukan, OCTAGONUSA telah memiliki fondasi aplikasi manajemen bisnis UMKM berbasis web dengan fitur pengelolaan workspace, pengguna, produk, inventaris, transaksi, keuangan, laporan, audit stok, notifikasi, dan pencatatan aktivitas.

Sejumlah pengujian otomatis pada modul utama telah berhasil dijalankan. Hasil tersebut menunjukkan bahwa fungsi-fungsi yang tercakup dalam pengujian telah berjalan sesuai dengan skenario yang ditentukan.

Pengujian lanjutan secara manual tetap diperlukan untuk memastikan seluruh fitur dapat digunakan dengan baik melalui antarmuka aplikasi.

---

## 12. Lampiran Bukti Pengujian

Tambahkan tangkapan layar berikut sebagai bukti pelaksanaan QA:

| No. | Bukti | Keterangan |
|---|---|---|
| 1 | Screenshot terminal hasil `php artisan test` | Bukti pengujian otomatis |
| 2 | Screenshot halaman login | Tampilan autentikasi |
| 3 | Screenshot dashboard | Tampilan workspace bisnis |
| 4 | Screenshot halaman produk | Pengelolaan produk |
| 5 | Screenshot halaman inventaris | Pengelolaan stok |
| 6 | Screenshot halaman POS | Proses transaksi |
| 7 | Screenshot riwayat transaksi | Pencatatan transaksi |
| 8 | Screenshot halaman keuangan | Pengelolaan keuangan |
| 9 | Screenshot halaman laporan | Informasi laporan |
| 10 | Screenshot halaman audit stok | Pemeriksaan inventaris |
| 11 | Screenshot notifikasi dan activity log | Pencatatan aktivitas sistem |

**Repository GitHub:** [Masukkan URL repository OCTAGONUSA]

**Dokumentasi PDF:** [Masukkan nama atau tautan PDF setelah dibuat]

---

**Akhir Dokumen QA OCTAGONUSA**