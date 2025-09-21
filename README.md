# Smart Hotel - Aplikasi Web Manajemen Hotel

Aplikasi web manajemen hotel sederhana yang dirancang untuk membantu staf hotel (Kasir dan Manajer) dalam mengelola operasi sehari-hari, mulai dari pengecekan kamar, check-in pelanggan, hingga pelaporan.

## Fitur Utama

### Untuk Kasir
- **Login & Dashboard**: Halaman login yang aman dan dashboard yang informatif.
- **Cek Ketersediaan Kamar**: Melihat daftar semua kamar beserta statusnya (Ready/Booked) secara real-time.
- **Filter Kamar**: Memfilter kamar berdasarkan status (Ready/Booked) dan tipe kamar.
- **Proses Check-in**: Melakukan proses check-in untuk pelanggan baru (fungsionalitas akan datang).
- **Cetak Struk**: Mencetak struk pembayaran untuk transaksi (fungsionalitas akan datang).

### Untuk Manajer
- **Login & Dashboard**: Halaman login terpisah dengan dashboard khusus manajer.
- **Laporan**: Melihat laporan harian, bulanan, dan tahunan (fungsionalitas akan datang).

## Teknologi yang Digunakan

- **Frontend**: HTML, CSS, JavaScript, Bootstrap 5
- **Backend**: PHP (Procedural)
- **Database**: MySQL
- **Web Server**: Apache (via Laragon/XAMPP)

## Instalasi dan Setup

1.  **Clone Repositori**
    ```bash
    git clone [URL_REPOSITORI_ANDA]
    cd smart-hotel
    ```

2.  **Setup Database**
    - Buat database baru di MySQL dengan nama `smart_hotel`.
    - Impor file `smart_hotel.sql` yang ada di root proyek ke dalam database yang baru Anda buat. Ini akan membuat semua tabel yang diperlukan beserta data sampel.

3.  **Konfigurasi Koneksi Database**
    - Buka file `config/db.php`.
    - Sesuaikan nilai `DB_HOST`, `DB_USER`, `DB_PASS`, dan `DB_NAME` jika diperlukan, agar sesuai dengan konfigurasi server database lokal Anda.

4.  **Jalankan Aplikasi**
    - Tempatkan folder proyek di dalam direktori `htdocs` (untuk XAMPP) atau `www` (untuk Laragon).
    - Buka browser dan akses aplikasi melalui `http://localhost/smart-hotel`.

## Cara Menggunakan

- **Login sebagai Kasir**:
  - **Username**: kasir
  - **Password**: kasir123
- **Login sebagai Manajer**:
  - **Username**: manajer
  - **Password**: manajer123

## Struktur Folder

```
/smart-hotel
|-- assets/                # File statis (CSS, JS, gambar)
|   |-- css/
|   |-- img/
|   `-- js/
|-- config/                # File konfigurasi
|   `-- db.php             # Koneksi database
|-- kasir/                 # Halaman khusus kasir
|   |-- cek_kamar.php
|   |-- dashboard.php
|   `-- ...
|-- layout/                # Komponen layout (navbar, footer)
|   |-- footer.php
|   `-- navbar.php
|-- manajer/               # Halaman khusus manajer
|   `-- dashboard.php
|-- login.php              # Halaman login utama
|-- index.php              # Halaman utama (redirect ke login)
|-- smart_hotel.sql        # File dump database
`-- README.md              # Dokumentasi proyek
```


## Deskripsi Proyek

Smart Hotel adalah aplikasi web yang dirancang untuk membantu manajemen operasional sebuah hotel. Aplikasi ini memfasilitasi proses check-in, check-out, manajemen kamar, dan pelaporan. Terdapat dua peran utama dalam sistem ini: **Kasir** dan **Manager**, masing-masing dengan dashboard dan fungsionalitas yang disesuaikan.

Proyek ini dibangun dengan fokus pada antarmuka yang bersih, modern, dan ramah pengguna, terutama untuk kasir yang mungkin tidak terlalu akrab dengan teknologi.

## Teknologi yang Digunakan

*   **Backend:** PHP (Native/Procedural)
*   **Frontend:** HTML, CSS, JavaScript
*   **Framework CSS:** Bootstrap 5
*   **Database:** MySQL / MariaDB
*   **Web Server:** Apache (via Laragon)

## Struktur Folder

Struktur folder proyek diatur sebagai berikut untuk memisahkan logika, aset, dan tampilan.

```
c:\laragon\www\smart-hotel\
├── assets/
│   ├── css/
│   │   └── kasir-dashboard.css
│   └── img/
│       └── illustration.svg
├── config/
│   └── db.php
├── kasir/
│   ├── dashboard.php
│   ├── cek_kamar.php
│   ├── tambah_customer.php
│   ├── checkin.php
│   └── cetak_struk.php
├── layout/
│   ├── navbar.php
│   └── footer.php
├── manager/
│   └── dashboard.php
├── login.php
├── logout.php
└── README.md
```

-   `assets/`: Menyimpan semua file statis seperti CSS, JavaScript, dan gambar.
-   `config/`: Berisi file konfigurasi, terutama untuk koneksi database (`db.php`).
-   `kasir/`: Halaman-halaman yang dapat diakses oleh kasir.
-   `layout/`: Komponen UI yang dapat digunakan kembali seperti navbar dan footer.
-   `manager/`: Halaman-halaman yang dapat diakses oleh manager.
-   File di root: File utama seperti `login.php` dan `logout.php`.

## Setup Database

1.  Buat database baru di MySQL/phpMyAdmin dengan nama `smart_hotel`.
2.  Impor file skema SQL (`database.sql` - *perlu disediakan*) ke dalam database `smart_hotel` untuk membuat semua tabel yang diperlukan (`kamar`, `customer`, `transaksi`, `users`, dll.).
3.  Konfigurasikan detail koneksi database (host, username, password, nama database) di dalam file `config/db.php`.

## Cara Menjalankan Proyek

1.  Pastikan Anda memiliki lingkungan server lokal seperti **Laragon**, **XAMPP**, atau **WAMP** yang sudah terinstal dan berjalan.
2.  Clone atau letakkan folder proyek `smart-hotel` di dalam direktori `www` atau `htdocs` server lokal Anda.
3.  Akses proyek melalui browser Anda, biasanya di alamat `http://localhost/smart-hotel/` atau `http://smart-hotel.test/` jika menggunakan virtual host di Laragon.
4.  Anda akan diarahkan ke halaman login.

## Role dan Akun Pengguna

Aplikasi ini memiliki dua peran dengan kredensial login default sebagai berikut:

1.  **Kasir**
    -   **Username:** kasir
    -   **Password:** kasir123
    -   **Fungsi:** Mengelola operasional harian, termasuk check-in, check-out, melihat status kamar, dan mencetak struk.

2.  **Manager**
    -   **Username:** manager
    -   **Password:** manager123
    -   **Fungsi:** Melihat laporan pendapatan dan statistik hotel secara keseluruhan (harian, bulanan, tahunan).
