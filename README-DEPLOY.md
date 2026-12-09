# Deploy Evaluasi MBG (hosting PHP biasa)

Syarat: PHP 8.1+ dengan ekstensi `pdo_pgsql` dan `mbstring`, PostgreSQL, Apache (atau Nginx).

1. Buat database + user di PostgreSQL, lalu: `psql -d evaluasi_mbg -f schema.sql`
2. Salin `config.local.example.php` menjadi `config.local.php`, isi password DB (atau set env DB_HOST/DB_PORT/DB_NAME/DB_USER/DB_PASS).
3. Buat admin pertama: `php tools/buat_admin.php`
4. Unggah semua file ke folder web. Jika di subfolder, ubah `BASE_URL` di `config.php`.
5. Setelah SSL aktif, buka komentar blok "Paksa HTTPS" di `.htaccess`.
6. Di Nginx: `.htaccess` tidak dipakai, blokir akses ke `config.local.php`, `schema.sql`, `tools/`, `includes/`.
Jika situs di belakang proxy/Cloudflare, batas percobaan login memakai IP proxy; sesuaikan pengambilan IP di `index.php`.
