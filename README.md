# Studora

Personal Academic, Teaching-Assistant (Asprak), Productivity, and AI Management System — dibangun dengan **Laravel + Blade + Livewire + Tailwind CSS + Supabase PostgreSQL**.

> **Acuan spesifikasi:** [Studora_Project_Blueprint.md](./Studora_Project_Blueprint.md)  
> **Rencana & progres implementasi:** [IMPLEMENTATION_PLAN.md](./IMPLEMENTATION_PLAN.md)

---

## Fitur & Arsitektur Utama

- **Single-Owner Authentication:** Hanya satu akun pemilik tanpa registrasi publik, tanpa multi-user/RBAC, dan tanpa portal praktikan.
- **Modular Monolith:** Seluruh kalkulasi akademik (IPS/IPK) dan praktikum ditangani secara deterministik di backend Laravel.
- **Keamanan:** Proteksi autentikasi untuk semua rute privat, rate limiting login (5 percobaan), regenerasi session, dan penyimpanan secret/API key hanya di `.env`.
- **Bahasa & Format:** Antarmuka Bahasa Indonesia, zona waktu default `Asia/Jakarta`, format tanggal `dd MMM yyyy`.

---

## Prasyarat Lokal (Windows + Laragon / Linux)

- PHP `^8.3` (teruji di PHP `8.4.27`) dengan ekstensi `pdo_pgsql` dan `pgsql` aktif
- Composer `^2.x`
- Node.js LTS & npm
- Database PostgreSQL (Supabase)

---

## Setup Lokal (Clone Pertama Kali)

1. **Clone repository & masuk ke folder project:**
   ```bash
   git clone <repository-url>
   cd Studora
   ```

2. **Instal dependency PHP dan Node.js:**
   ```bash
   composer install
   npm install
   ```

3. **Siapkan file `.env`:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Isi kredensial Supabase PostgreSQL dan OpenRouter (opsional hingga Fase 5) pada `.env`:
   - `APP_NAME=Studora`
   - `APP_URL=http://studora.test` (atau URL lokal Laragon)
   - `APP_TIMEZONE=Asia/Jakarta`
   - `APP_LOCALE=id`
   - `DB_CONNECTION=pgsql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_SSLMODE=require`

4. **Jalankan migration & seeder preferensi awal:**
   ```bash
   php artisan migrate
   php artisan db:seed
   ```
   *(Seeder bersifat idempoten untuk preferensi dasar dan tidak menyimpan password bawaan di repository.)*

5. **Buat akun pemilik tunggal secara aman:**
   ```bash
   php artisan studora:create-owner
   ```
   Atau dengan password acak sementara yang dibuat otomatis:
   ```bash
   php artisan studora:create-owner --name="Nama Anda" --username="username" --email="email@anda.com" --generate-password
   ```

6. **Build aset frontend & jalankan server:**
   ```bash
   npm run build
   # Untuk development live reload:
   npm run dev
   ```
   Di Laragon, akses melalui `http://studora.test` atau jalankan `php artisan serve`.

---

## Reset Password Manual (Tanpa Email/SMTP)

Jika akses email/SMTP belum dikonfigurasi dan Anda lupa kata sandi, jalankan perintah berikut dari terminal lokal/server:

```bash
php artisan studora:reset-password
```

---

## Pengujian & Kualitas Kode

Pengujian PHPUnit menggunakan database SQLite `:memory:` sesuai konfigurasi `phpunit.xml`, sehingga tidak menyentuh atau menghapus data di Supabase PostgreSQL.

```bash
php artisan test
php vendor/bin/pint --test
npm run build
```

---

## Alur Git Antarperangkat

Sebelum berpindah perangkat:
```bash
git status
git add .
git commit -m "feat: deskripsi perubahan"
git push
```

Saat mulai bekerja di perangkat lain:
```bash
git pull
composer install
npm install
php artisan migrate
npm run build
```

> **Penting:** Jangan pernah commit `.env`, API keys, `vendor/`, `node_modules/`, database dump, atau file export data pribadi ke GitHub.
