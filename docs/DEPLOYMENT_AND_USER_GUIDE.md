# Studora — Panduan Deployment, Backup/Restore & Pengguna

## 1. Alur Kerja Multi-Perangkat (Laptop & PC Lab)

1. Setiap perangkat memiliki file `.env` masing-masing (tidak pernah di-commit ke Git).
2. Pastikan `.env` berisi konfigurasi Supabase PostgreSQL dan OpenRouter:
   - `DB_CONNECTION=pgsql`, `DB_HOST`, `DB_PORT=5432`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_SSLMODE=require`
   - `OPENROUTER_API_KEY`, `OPENROUTER_BASE_URL=https://openrouter.ai/api/v1`, `OPENROUTER_MODEL=openrouter/free`
3. Sinkronisasi antarperangkat:
   ```sh
   git pull origin main
   composer install
   npm install && npm run build
   php artisan migrate
   php artisan studora:verify-health
   ```

---

## 2. Backup & Uji Restore Database PostgreSQL

### A. Backup PostgreSQL Resmi (`pg_dump`)
Jika `pg_dump` terpasang di perangkat atau server:
```sh
pg_dump --format=custom --no-owner --no-acl --dbname="postgresql://<USER>:<PASSWORD>@<HOST>:5432/<DB>?sslmode=require" --file="studora-$(date +%Y%m%d).dump"
```

### B. Backup JSON Portabel (Artisan)
Jika bekerja di PC lab tanpa utilitas `pg_dump`:
```sh
php artisan studora:backup-json
```
Snapshot tersimpan di `storage/app/backups/` (tidak pernah masuk Git) dan berisi seluruh tabel aplikasi Studora tanpa data kredensial `users`.

### C. Prosedur Uji Restore
1. Siapkan database PostgreSQL uji (atau schema/instance terpisah, **jangan** jalankan `migrate:fresh` pada database produksi).
2. Pulihkan dump:
   ```sh
   pg_restore --clean --if-exists --no-owner --no-acl --dbname="postgresql://<USER>:<PASSWORD>@<HOST>:5432/<TEST_DB>?sslmode=require" studora-YYYYMMDD.dump
   ```
3. Verifikasi integritas tabel & jumlah data:
   ```sh
   php artisan studora:verify-health
   ```

---

## 3. Checklist Deployment & Production Hardening

- Set `APP_ENV=production` dan `APP_DEBUG=false`.
- Set `SESSION_SECURE_COOKIE=true` saat aplikasi berjalan di balik HTTPS.
- Registrasi publik (`/register`) dimatikan di level routing dan mengembalikan HTTP `404`.
- Akun pemilik dikelola lewat CLI:
  - Buat akun: `php artisan studora:create-owner`
  - Reset kata sandi: `php artisan studora:reset-password`
- Header keamanan HTTP (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, dan `Strict-Transport-Security` saat HTTPS) diterapkan otomatis via `SecurityHeadersMiddleware`.
- API key OpenRouter disimpan hanya di `.env` dan dipanggil eksklusif dari backend Laravel (`OpenRouterService`).
- Optimalkan cache konfigurasi/route sebelum melayani trafik produksi:
  ```sh
  php artisan config:cache
  php artisan route:cache
  php artisan view:cache
  ```

---

## 4. Panduan Pengguna Singkat

1. **Akademik & IPK**: Kelola semester di *Semester*, tambahkan mata kuliah + SKS, atur jadwal mingguan (dilengkapi deteksi jadwal bentrok), input nilai akademik (draft vs final), lalu simulasikan target IPS/IPK pada *Target IPK*.
2. **Tasks**: Catat tugas dengan prioritas, deadline, mata kuliah terkait, dan checklist subtask.
3. **Asisten Praktikum**:
   - Buat *Periode* → *Mata Praktikum* → *Kelas*.
   - Daftarkan *Praktikan* (unik berdasarkan NIM) ke kelas, buat *Modul* & *Assessment* dinamis (Pretest, Posttest, Laporan, Keaktifan, Responsi, Project, UTS, UAS).
   - Gunakan *Input Nilai* (sel kosong `null` dibedakan jelas dari nilai `0`).
   - Atur *Bobot & Finalisasi* (total harus 100%, komponen wajib terisi) untuk membuat snapshot `final_grades` tanpa merusak riwayat versi sebelumnya.
   - Uji skema katrol *Fixed* atau *Proportional* pada *Penyesuaian Nilai*, pantau *Analitik*, lalu unduh laporan `.xlsx`, `.csv`, atau `.pdf` di *Export Laporan*.
4. **Kalender & Pomodoro**: *Kalender Terpadu* otomatis menggabungkan jadwal kuliah, deadline tugas, jadwal praktikum, serta agenda/sesi belajar Anda. *Pomodoro* mencatat sesi fokus secara persisten di database.
5. **Studora AI**: Aktifkan di *Pengaturan* atau Workspace *Studora AI*, pilih mode asisten (Umum, Analis Akademik, Analis Praktikum teranonimisasi, Produktivitas, atau Draft Laporan), dan konfirmasi pratinjau sebelum AI mengeksekusi aksi pembuatan task/jadwal.
