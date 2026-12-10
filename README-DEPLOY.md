# Deploy Evaluasi MBG — Vercel + Neon

## Struktur
- `api/index.php` : router tunggal (semua halaman PHP lewat sini)
- `includes/session.php` : session cookie bertanda tangan (tanpa database)
- `config.php` : koneksi PostgreSQL (Neon)
- `vercel.json` : runtime `vercel-php`, region, cache aset

## Environment Variables (Vercel → Settings → Environment Variables)
| Nama | Isi |
|---|---|
| `DB_HOST` | host **pooled** Neon, berakhiran `-pooler.<region>.aws.neon.tech` |
| `DB_PORT` | `5432` |
| `DB_NAME` | nama database Neon |
| `DB_USER` / `DB_PASS` | dari Neon |
| `APP_SECRET` | string acak panjang (`openssl rand -hex 32`) — **wajib** |

## Kecepatan: 3 hal yang harus cocok
1. **Region Vercel = region Neon.** Database di Sydney (`ap-southeast-2`) → `"regions": ["syd1"]` di `vercel.json`
   (sudah diset). Jika Neon di region lain, ubah (mis. Frankfurt → `fra1`, N. Virginia → `iad1`).
2. **Pakai host `-pooler`** di `DB_HOST`.
3. Neon gratis tidur setelah ±5 menit tanpa trafik; request pertama setelahnya lambat (cold start).
   Itu normal untuk paket gratis.

## Database
Jalankan `schema.sql` sekali di Neon SQL Editor. Tabel `php_sessions` tidak dipakai lagi (dihapus oleh schema.sql).

## Lokal
Salin kredensial ke `config.local.php` (di-.gitignore). File ini tidak ikut ter-deploy.
