# IMPLEMENTATION PLAN — Studora

> **Acuan utama:** [Studora_Project_Blueprint.md](./Studora_Project_Blueprint.md)  
> **Stack:** Laravel 13.45 (PHP 8.4) • Blade + Livewire v4 • Tailwind CSS v4 • Vite • Supabase PostgreSQL  
> **Prinsip arsitektur:** Modular Monolith, single-owner authentication (tanpa registrasi publik/multi-user/RBAC), kalkulasi deterministik di backend Laravel, tidak ada upload/import PDF, API key & kredensial hanya di `.env`.

---

## 1. Ringkasan Pemahaman Requirement

Studora adalah dashboard produktivitas, manajemen akademik, manajemen asisten praktikum, dan asisten AI pribadi untuk satu pengguna pemilik (mahasiswa Sistem Informasi sekaligus asisten praktikum) dengan antarmuka **Bahasa Indonesia**, format tanggal `dd MMM yyyy`, dan zona waktu default `Asia/Jakarta`.

Empat modul utama:
1. **Academic Management:** Semester, Mata Kuliah, Jadwal Kuliah (deteksi bentrok), Nilai Akademik & Skala Nilai terkonfigurasi, IPS/IPK deterministik, Target & Simulasi IPK, Tasks & Subtasks.
2. **Teaching Assistant / Practicum Management:** Periode, Mata Praktikum, Kelas, Praktikan (NIM unik), Enrollment (unik per kelas+praktikan), Modul dinamis, Assessment dinamis, Input nilai (kosong ≠ 0, transaksi DB, audit log), Konfigurasi bobot berversi (total 100% sebelum finalisasi), Finalisasi snapshot, Simulasi/Penyesuaian nilai katrol (Fixed & Proportional tanpa menimpa nilai asli), Analitik, Export XLSX/CSV/PDF.
3. **Productivity Management:** Calendar terpadu (kuliah, deadline task, jadwal praktikum, agenda pribadi, sesi belajar) dan Pomodoro timer dengan pencatatan sesi persisten.
4. **Studora AI (OpenRouter):** Asisten AI backend-only dengan tool read-only terkurasi, anonimisasi data praktikan, preview+konfirmasi untuk aksi tulis lanjutan, dan toggle aktif/nonaktif.

---

## 2. Keputusan Teknis & Item yang Dicatat

| Area | Keputusan / Pendekatan | Status |
| :--- | :--- | :--- |
| Runtime & Framework | PHP 8.4.27 + Laravel 13.45.0 + Livewire 4.4.13 + Tailwind CSS 4 | Ditetapkan |
| Database | Supabase PostgreSQL (`pgsql`, SSL required) untuk runtime; SQLite `:memory:` untuk unit/feature test terisolasi | Ditetapkan |
| Autentikasi | Laravel Breeze (Blade/Tailwind) dengan registrasi publik dinonaktifkan (`register` route disabled) & single owner via Artisan command | Ditetapkan |
| Skala Nilai Akademik | Tabel `grade_scales` & `grade_scale_items` (editable di Settings Fase 2, seeded skala standar Indonesia) | Baseline siap dikonfigurasi |
| Kebijakan MK Mengulang | Hanya nilai berstatus `final` dihitung; kebijakan penggantian nilai tidak dilakukan otomatis secara diam-diam (didokumentasikan & opsional pada Fase 2) | Perlu konfirmasi saat Fase 2 |
| Modul Praktikum | Terikat ke `practicum_class_id` agar tiap kelas dapat berbeda, dengan fitur salin/duplikasi struktur antar kelas di Fase 3 | Ditetapkan sesuai Section 7.5 |
| Pembulatan Nilai Akhir | Nilai mentah/desimal disimpan akurat di DB; pembulatan konsisten (2 desimal) pada tampilan & laporan Fase 4 | Ditetapkan sesuai Section 13 |

---

## 3. Rancangan ERD & Migration Plan

### Fase 1 (Fondasi & Auth + Settings Dasar)
- `users` (bawaan Laravel, single owner)
- `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `sessions` (bawaan Laravel)
- `app_settings` (`id`, `key` unique, `value` text/json nullable, `type`, `timestamps`) — menyimpan preferensi non-rahasia (zona waktu, status AI aktif/nonaktif, preferensi tampilan, dll; **tidak** menyimpan API key/secret)
- `activity_logs` (`id`, `action`, `entity_type` nullable, `entity_id` nullable, `description`, `metadata` jsonb nullable, `created_at`) — audit trail untuk aksi penting

### Fase 2 (Academic Management & Tasks)
- `semesters` (`id`, `name`, `academic_year`, `semester_type`, `start_date`, `end_date`, `is_active`, `status`, `timestamps`)
- `courses` (`id`, `semester_id` FK, `code`, `name`, `credits`, `lecturer`, `notes`, `timestamps`)
- `class_schedules` (`id`, `course_id` FK, `day_of_week`, `start_time`, `end_time`, `room`, `valid_from`, `valid_until`, `notes`, `timestamps`)
- `grade_scales` (`id`, `name`, `is_default`, `timestamps`)
- `grade_scale_items` (`id`, `grade_scale_id` FK, `letter_grade`, `min_score`, `max_score`, `grade_point`, `timestamps`)
- `academic_grades` (`id`, `course_id` FK, `grade_scale_id` FK nullable, `numeric_score`, `letter_grade`, `grade_point`, `status`, `notes`, `timestamps`)
- `tasks` (`id`, `title`, `description`, `category`, `course_id` FK nullable, `start_at`, `due_at`, `priority`, `status`, `completed_at`, `timestamps`)
- `task_subtasks` (`id`, `task_id` FK, `title`, `is_completed`, `sort_order`, `timestamps`)

### Fase 3 (Practicum Management)
- `practicum_periods` (`id`, `name`, `academic_year`, `start_date`, `end_date`, `status`, `notes`, `timestamps`)
- `practicum_subjects` (`id`, `practicum_period_id` FK, `code`, `name`, `description`, `timestamps`)
- `practicum_classes` (`id`, `practicum_subject_id` FK, `name`, `schedule_text`, `room`, `notes`, `timestamps`)
- `practicants` (`id`, `nim` unique, `full_name`, `notes`, `timestamps`)
- `enrollments` (`id`, `practicum_class_id` FK, `practicant_id` FK, `status`, `enrolled_at`, `timestamps`, unique `practicum_class_id + practicant_id`)
- `modules` (`id`, `practicum_class_id` FK, `module_number`, `name`, `description`, `scheduled_at`, `status`, `sort_order`, `timestamps`)
- `assessments` (`id`, `practicum_class_id` FK, `module_id` FK nullable, `name`, `assessment_type`, `max_score`, `included_in_final`, `is_required`, `sort_order`, `status`, `description`, `timestamps`)
- `assessment_scores` (`id`, `enrollment_id` FK, `assessment_id` FK, `score` nullable, `feedback` nullable, `entered_at` nullable, `timestamps`, unique `enrollment_id + assessment_id`)
- `grade_change_logs` (`id`, `assessment_score_id` FK, `old_score` nullable, `new_score` nullable, `reason` nullable, `changed_at`, `timestamps`)

### Fase 4 (Grading, Analytics & Export)
- `grade_configurations` (`id`, `practicum_class_id` FK, `name`, `version`, `is_active`, `total_weight`, `timestamps`)
- `grade_weights` (`id`, `grade_configuration_id` FK, `assessment_id` FK, `weight`, `timestamps`, unique `grade_configuration_id + assessment_id`)
- `final_grades` (`id`, `enrollment_id` FK, `grade_configuration_id` FK, `raw_final_score`, `letter_grade`, `finalized_at`, `timestamps`)
- `adjustment_runs` (`id`, `practicum_class_id` FK, `grade_configuration_id` FK nullable, `method`, `parameter_value`, `reason`, `status`, `created_at`, `applied_at`)
- `adjustment_results` (`id`, `adjustment_run_id` FK, `enrollment_id` FK, `original_score`, `adjusted_score`, `timestamps`)

### Fase 5 (Calendar, Pomodoro & Studora AI)
- `calendar_events` (`id`, `title`, `description`, `event_type`, `starts_at`, `ends_at`, `related_task_id`, `related_course_id`, `related_practicum_class_id`, `timestamps`)
- `pomodoro_settings` (`id`, `focus_minutes`, `short_break_minutes`, `long_break_minutes`, `sessions_before_long_break`, `timestamps`)
- `pomodoro_sessions` (`id`, `task_id`, `course_id`, `started_at`, `ended_at`, `duration_seconds`, `status`, `timestamps`)
- `ai_conversations` (`id`, `title`, `model_name`, `timestamps`)
- `ai_messages` (`id`, `ai_conversation_id` FK, `role`, `content`, `metadata` jsonb, `timestamps`)

---

## 4. Roadmap & Checklist Fase

### Fase 1 — Foundation & Authentication *(Selesai & Teruji)*
- [x] Verifikasi PHP 8.4, Composer, Node.js, dan koneksi Supabase PostgreSQL
- [x] Instalasi `laravel/boost` dan `livewire/livewire`
- [x] Instalasi & konfigurasi Laravel Breeze (Blade)
- [x] Nonaktifkan route registrasi publik (single-owner only)
- [x] Konfigurasi `Asia/Jakarta`, locale Indonesia (`id`), dan keamanan session/rate limiting
- [x] Buat migration awal (`add_username_to_users_table`, `app_settings`, `activity_logs`) & jalankan ke Supabase PostgreSQL
- [x] Buat Artisan command `studora:create-owner` & `studora:reset-password` (aman, tanpa hardcoded password di repo) + `AppSettingsSeeder` idempoten
- [x] Bangun layout utama responsif (sidebar desktop, drawer mobile, komponen UI dasar konsisten) dengan navigasi lengkap sesuai Section 4
- [x] Bangun Dashboard skeleton dengan empty state dan widget terstruktur
- [x] Bangun halaman Settings dasar (profil, ubah password, zona waktu, preferensi, status sistem)
- [x] Buat halaman placeholder terproteksi auth untuk modul Fase 2–5 agar seluruh navigasi aktif dan bersih
- [x] Tulis & jalankan feature/unit tests (auth, login email/username, blokir registrasi publik, rate limiting, proteksi route, layout/dashboard, settings, command create-owner/reset-password, formatters)
- [x] Jalankan `laravel/pint` dan `npm run build` (perbaiki urutan plugin `@tailwindcss/vite` pada Vite 8)
- [x] Update dokumentasi (`README.md` setup lokal & `IMPLEMENTATION_PLAN.md` progres)

### Fase 2 — Academic Management & Tasks *(Selesai & Teruji)*
- [x] Migrations & Models: `semesters`, `courses`, `class_schedules`, `grade_scales`, `grade_scale_items`, `academic_grades`, `tasks`, `task_subtasks`
- [x] Service layer: `GpaCalculatorService`, `ScheduleConflictService`, `AcademicSummaryService`
- [x] CRUD Semester (hanya 1 aktif, arsip), Mata Kuliah (filter, pencarian, detail), Jadwal Kuliah (mingguan & agenda + deteksi bentrok)
- [x] Konfigurasi skala nilai (`GradeScaleSeeder` + manajemen skala di UI) & input nilai akademik (draft vs final) + kalkulasi IPS/IPK deterministik
- [x] Target IPK & simulasi estimasi (`GpaTargetController` + Livewire `GpaSimulator`)
- [x] Task & Subtasks (list/kanban, filter status/prioritas/deadline, pencarian, penanda overdue, checklist subtasks)
- [x] Integrasi widget Academic & Tasks ke Dashboard dan Overview Akademik
- [x] Unit & Feature tests lengkap untuk seluruh rumus, konflik jadwal, CRUD, dan validasi

### Fase 3 — Practicum Management *(Implementasi Selesai — Menunggu Migrasi Supabase Aktif)*
- [x] Migrations & Models: `practicum_periods`, `practicum_subjects`, `practicum_classes`, `practicants`, `enrollments`, `modules`, `assessments`, `assessment_scores`, `grade_change_logs`
- [x] Services: `PracticumOverviewService`, `ScoreEntryService`
- [x] CRUD Periode, Mata Praktikum, Kelas Praktikum (multi-kelas per mata praktikum)
- [x] Manajemen Praktikan (NIM unik, reuse lintas kelas/periode, input manual satuan & massal multi-row tanpa upload PDF) & Enrollment unik
- [x] Modul dinamis (urutan naik/turun, aktif/arsip) & Assessment dinamis + salin struktur antarkelas
- [x] Matriks Input Nilai (`Livewire\Practicum\ScoreMatrix`: kosong ≠ 0, transaksi DB, indikator belum tersimpan, filter kelengkapan, audit `grade_change_logs`)
- [x] Integrasi Overview Praktikum & Dashboard
- [x] Unit & Feature tests lengkap Fase 3

### Fase 4 — Grading, Analytics & Export ✅
- [x] Migrations & Models: `grade_configurations`, `grade_weights`, `final_grades`, `adjustment_runs`, `adjustment_results`
- [x] Konfigurasi bobot berversi (real-time validasi 100%, blokir finalisasi jika komponen wajib kosong)
- [x] Finalisasi snapshot `final_grades` tanpa merusak versi konfigurasi lama
- [x] Simulasi & penerapan penyesuaian katrol (Fixed & Proportional/Capped) dengan konfirmasi & preservasi nilai asli
- [x] Analitik praktikum (mean, median, min/max, distribusi, ranking, per modul, per assessment, antar kelas) + Chart.js
- [x] Export `.xlsx` (`shuchkin/simplexlsxgen` tanpa membutuhkan `ext-zip`), `.csv`, dan `.pdf` (`barryvdh/laravel-dompdf`) sesuai filter
- [x] Unit & Feature tests perhitungan, snapshot, adjustment, dan export

### Fase 5 — Productivity (Calendar & Pomodoro) & Studora AI ✅
- [x] Migrations & Models: `calendar_events`, `pomodoro_settings`, `pomodoro_sessions`, `ai_conversations`, `ai_messages`
- [x] Kalender terpadu (bulanan, mingguan, harian/agenda, sumber tunggal tanpa duplikasi jadwal kuliah)
- [x] Pomodoro timer + sesi persisten di DB + statistik harian/mingguan
- [x] OpenRouter Service (backend-only, error/timeout/rate-limit handling, model selector, toggle aktif/nonaktif)
- [x] Read-only Laravel tools & anonimisasi data praktikan
- [x] Studora AI Chat UI, Conversation History, Academic Analyst, Practicum Analyst, Productivity Assistant, Report Generator
- [x] Write tools lanjutan dengan preview + konfirmasi eksplisit
- [x] Unit & Feature tests AI, privasi, Calendar, Pomodoro

### Fase 6 — Integration, Testing & Deployment ✅
- [x] Audit keamanan menyeluruh (CSRF, auth, secret scanning, security headers middleware, session cookies, registration lock)
- [x] Optimasi & verifikasi integrasi end-to-end serta `studora:verify-health`
- [x] Pengujian responsivitas UI sesuai `DESIGN_GUIDELINES.md`
- [x] Prosedur backup (`pg_dump` + `studora:backup-json`) & uji restore PostgreSQL terdokumentasi
- [x] Dokumentasi deployment & user guide ringkas (`docs/DEPLOYMENT_AND_USER_GUIDE.md`)
