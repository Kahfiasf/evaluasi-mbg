# Evaluasi MBG — Sistem Evaluasi Makan Bergizi Gratis

Evaluasi MBG merupakan aplikasi sistem informasi berbasis web yang dikembangkan untuk membantu proses evaluasi pelaksanaan program Makan Bergizi Gratis (MBG). Aplikasi ini menyediakan sarana bagi siswa dan guru untuk memberikan penilaian serta masukan terhadap pelaksanaan program MBG.

Selain itu, aplikasi menyediakan akses bagi Admin SPPG untuk mengelola data dan kebutuhan evaluasi. Hasil penilaian yang dikumpulkan dapat digunakan sebagai bahan informasi dan evaluasi untuk mendukung peningkatan kualitas pelaksanaan program MBG.

## Tautan Penting

- **Live Demo Aplikasi:** https://evaluasi-mbg.vercel.app/
- **Repository GitHub:** https://github.com/Kahfiasf/evaluasi-mbg

## Teknologi yang Digunakan

- **Bahasa Pemrograman:** PHP (Native PHP)
- **Markup dan Styling:** HTML dan CSS
- **Interaksi Antarmuka:** JavaScript
- **Basis Data:** PostgreSQL
- **Koneksi Database:** PDO PostgreSQL
- **Web Hosting:** Vercel
- **Database Hosting:** Neon
- **Repository:** GitHub
- **Version Control:** Git dan GitHub

## Fitur Utama

Aplikasi memiliki tiga hak akses pengguna dengan fungsi dan kebutuhan masing-masing.

### 1. Peran Siswa

- **Login Siswa:** Siswa masuk ke aplikasi menggunakan akun yang telah disediakan.
- **Pengisian Evaluasi:** Siswa dapat memberikan penilaian terhadap pelaksanaan program MBG melalui pertanyaan yang tersedia.
- **Penilaian Skala Rating:** Siswa dapat memberikan penilaian menggunakan skala 1 sampai 5.
- **Masukan dan Saran:** Siswa dapat menyampaikan pendapat atau masukan mengenai makanan MBG.

### 2. Peran Guru

- **Login Guru:** Guru masuk menggunakan akun sesuai hak aksesnya.
- **Pengisian Evaluasi Guru:** Guru dapat memberikan penilaian terhadap pelaksanaan program MBG berdasarkan pertanyaan yang disediakan.
- **Penyampaian Masukan:** Guru dapat memberikan tanggapan mengenai distribusi makanan, kesesuaian jumlah makanan, serta kendala pelaksanaan program.

### 3. Peran Admin SPPG

- **Login Admin:** Admin masuk menggunakan akun dengan hak akses administrator.
- **Dashboard Admin:** Menyediakan halaman pengelolaan aplikasi.
- **Manajemen Data Pengguna:** Mengelola data akun pengguna.
- **Manajemen Pertanyaan:** Mengelola pertanyaan evaluasi untuk siswa dan guru.
- **Pengelolaan Data Evaluasi:** Mengakses dan mengelola data hasil pengisian evaluasi.

## Struktur Basis Data

Basis data aplikasi menggunakan PostgreSQL dengan lima tabel utama:

1. **users** — Menyimpan informasi akun pengguna, meliputi username, password hash, role, nama, kelas, dan status akun.
2. **questions** — Menyimpan daftar pertanyaan evaluasi untuk siswa dan guru, termasuk jenis pertanyaan, urutan, tanggal berlaku, dan status aktif.
3. **evaluations** — Menyimpan data pengisian evaluasi oleh pengguna, termasuk tanggal pengisian dan masukan.
4. **answers** — Menyimpan jawaban pengguna terhadap pertanyaan evaluasi, baik berupa nilai rating maupun jawaban teks.
5. **login_attempts** — Menyimpan catatan percobaan login berdasarkan alamat IP, username, dan waktu.

Struktur basis data terdapat pada file `schema.sql`.

## Petunjuk Instalasi dan Penggunaan (Lokal)

### 1. Persiapan

Pastikan perangkat telah memiliki:
- XAMPP.
- PHP dengan ekstensi `pdo_pgsql`.
- PostgreSQL.
- Browser untuk mengakses aplikasi.

### 2. Unduh Source Code

Unduh repository atau clone melalui terminal:

```bash
git clone https://github.com/Kahfiasf/evaluasi-mbg.git
```

Letakkan folder project ke direktori web server lokal:

```text
C:\xampp\htdocs\evaluasi-mbg
```

### 3. Konfigurasi PHP

Aktifkan ekstensi PostgreSQL pada file `php.ini`:

```ini
extension=pdo_pgsql
extension=pgsql
```

Simpan perubahan, kemudian restart Apache melalui XAMPP Control Panel.

### 4. Konfigurasi Database

1. Jalankan PostgreSQL.
2. Buat database dengan nama `evaluasi_mbg`.
3. Import atau jalankan file `schema.sql` pada database tersebut.
4. Buat konfigurasi lokal `config.local.php` sesuai pengaturan koneksi database.
5. Sesuaikan host, port, nama database, username, dan password PostgreSQL.

### 5. Menjalankan Aplikasi

Pastikan Apache dan PostgreSQL sudah berjalan.

Buka browser, kemudian akses:

```text
http://localhost/evaluasi-mbg/
```

Halaman login Evaluasi MBG akan ditampilkan dan aplikasi siap digunakan setelah konfigurasi berhasil.

## Dokumentasi / Tangkapan Layar Aplikasi

Dokumentasi tampilan aplikasi:

| Halaman | Pratinjau |
|---|---|
| Halaman Login | ![Halaman Login](screenshots/login.png) |
| Dashboard Siswa | ![Dashboard Siswa](screenshots/dashboard-siswa.png) |
| Halaman Evaluasi Siswa | ![Evaluasi Siswa](screenshots/evaluasi-siswa.png) |
| Dashboard Guru | ![Dashboard Guru](screenshots/dashboard-guru.png) |
| Halaman Evaluasi Guru | ![Evaluasi Guru](screenshots/evaluasi-guru.png) |
| Dashboard Admin | ![Dashboard Admin](screenshots/dashboard-admin.png) |
| Manajemen Data dan Pertanyaan | ![Manajemen Data](screenshots/manajemen-data.png) |
| Hasil Evaluasi | ![Hasil Evaluasi](screenshots/hasil-evaluasi.png) |

## Sumber Pustaka dan Referensi

- PHP Documentation — https://www.php.net/docs.php
- PostgreSQL Documentation — https://www.postgresql.org/docs/
- MDN Web Docs — https://developer.mozilla.org/
- GitHub Documentation — https://docs.github.com/
- Vercel Documentation — https://vercel.com/docs/
- Neon Documentation — https://neon.com/docs/
