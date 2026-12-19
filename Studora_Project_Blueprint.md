# STUDORA --- Product Requirements & Technical Blueprint

> **Status dokumen:** Blueprint awal untuk coding agent (Antigravity)\
> **Nama project:** Studora (nama kerja; nama final masih dapat
> diganti)\
> **Jenis aplikasi:** Personal academic, teaching-assistant,
> productivity, dan AI management system\
> **Pemilik/pengguna utama:** Satu pengguna pribadi yang merupakan
> mahasiswa Sistem Informasi sekaligus asisten praktikum\
> **Bahasa antarmuka awal:** Bahasa Indonesia\
> **Target:** Web responsif, dapat diakses dari laptop dan HP

------------------------------------------------------------------------

## 1. Instruksi utama untuk coding agent

Bangun aplikasi ini secara bertahap berdasarkan dokumen ini. Jangan
langsung membuat seluruh fitur dalam satu kali implementasi.

### Aturan wajib

1.  Baca dan pahami seluruh dokumen sebelum mengubah atau membuat kode.
2.  Gunakan **Laravel sebagai modular monolith**, bukan microservices.
3.  Gunakan **Laravel + Blade + Livewire + Tailwind CSS** sebagai stack
    utama.
4.  Gunakan **Supabase PostgreSQL** sebagai database utama.
5.  Gunakan **Laravel Breeze** untuk autentikasi. Aplikasi memiliki satu
    akun pemilik/admin saja.
6.  **Jangan membuat registrasi publik, multi-user, role management,
    RBAC, atau portal praktikan.**
7.  Semua data penilaian dan perhitungan harus ditangani secara
    deterministik oleh Laravel, bukan dihitung oleh AI.
8.  **Tidak ada fitur upload/import PDF.** Semua data dimasukkan secara
    manual melalui form.
9.  Sediakan export untuk kebutuhan asisten praktikum: XLSX, CSV, dan
    PDF.
10. Integrasi AI menggunakan OpenRouter API dari backend Laravel. API
    key wajib berada di `.env`, tidak boleh dikirim ke browser.
11. Jangan mengirim data pribadi praktikan (NIM, nama, nilai individual)
    ke AI kecuali benar-benar diperlukan dan telah dianonimkan. Utamakan
    statistik agregat.
12. Jangan membuat fitur destruktif atau mengubah nilai tanpa konfirmasi
    pengguna.
13. Gunakan migrations, seeders, form requests/validation, service
    classes, policies/gates bila diperlukan, dan database transactions.
14. Jangan menambahkan dependency atau fitur besar yang tidak diperlukan
    tanpa menjelaskan alasannya.
15. Pastikan setiap fase berjalan dan diuji sebelum melanjutkan ke fase
    berikutnya.
16. Jangan pernah commit `.env`, API keys, password, token, atau data
    pribadi ke GitHub.
17. Pertahankan kompatibilitas dengan lingkungan Windows + Laragon dan
    deployment Linux.
18. Jika ada requirement yang belum jelas, catat sebagai
    TODO/decision-needed. Jangan mengarang perilaku bisnis yang
    berdampak pada nilai atau data.

### Cara bekerja

-   Mulai dengan memeriksa repository dan lingkungan yang tersedia.
-   Jika repository masih kosong, siapkan fondasi project.
-   Buat `IMPLEMENTATION_PLAN.md` dan checklist fase sebelum coding.
-   Kerjakan satu fase per satu fase.
-   Setelah tiap fase: jalankan migration, test, lint/format yang
    tersedia, dan build frontend.
-   Laporkan file yang dibuat/diubah, command yang dijalankan, hasil
    test, serta pekerjaan yang belum selesai.
-   Jangan menghapus atau menimpa data pengguna saat migration atau
    testing.
-   Gunakan data dummy/factory untuk pengujian.

------------------------------------------------------------------------

## 2. Gambaran produk

Studora adalah dashboard pribadi yang menyatukan empat kebutuhan:

1.  **Academic Management** --- mengelola semester, mata kuliah, jadwal,
    nilai akademik, IPS, IPK, tugas, dan kalender.
2.  **Teaching Assistant Management** --- mengelola periode praktikum,
    mata praktikum, kelas, praktikan, modul, penilaian, kalkulasi nilai,
    analitik, dan laporan.
3.  **Productivity Management** --- mengelola to-do, kalender, Pomodoro,
    dan ringkasan aktivitas.
4.  **Studora AI** --- asisten AI yang memahami konteks data aplikasi
    melalui fungsi Laravel yang diizinkan.

Aplikasi digunakan oleh satu pemilik. Walaupun hanya satu pengguna,
login tetap wajib karena aplikasi dapat diakses melalui internet dan
menyimpan data akademik serta data praktikan.

### Tujuan produk

-   Mengurangi pencatatan akademik dan pekerjaan asprak yang tersebar.
-   Mempermudah pemantauan perkembangan akademik.
-   Mempercepat input, pengolahan, dan rekap nilai praktikum.
-   Menghasilkan laporan praktikum yang siap diekspor.
-   Memberikan insight dari data tanpa menyerahkan keputusan penting
    kepada AI.
-   Memiliki satu tempat untuk mengelola aktivitas akademik dan
    produktivitas.

### Bukan tujuan produk

-   Bukan Learning Management System publik.
-   Bukan portal login untuk mahasiswa/praktikan.
-   Bukan sistem multi-tenant atau multi-user.
-   Bukan aplikasi absensi kampus resmi.
-   Bukan sistem yang mengirim nilai ke sistem akademik universitas.
-   Bukan aplikasi yang mengandalkan AI untuk menghitung nilai atau IPK.

------------------------------------------------------------------------

## 3. Pengguna dan autentikasi

### 3.1 Pengguna

Hanya ada satu pengguna: pemilik aplikasi.

### 3.2 Fitur autentikasi

-   Login menggunakan email/username dan password.
-   Logout.
-   Password hashing menggunakan mekanisme Laravel.
-   Session aman dan regenerasi session saat login.
-   Rate limiting untuk percobaan login.
-   Lupa/reset password dapat disediakan jika mekanisme email tersedia;
    jika tidak, dokumentasikan prosedur reset manual yang aman.
-   Opsional: two-factor authentication pada tahap hardening.
-   Tidak ada halaman registrasi publik.
-   Akun pertama dibuat melalui seeder atau Artisan command yang aman.
-   Jangan menyimpan password default yang diketahui di repository.

### 3.3 Keamanan

-   HTTPS wajib pada deployment publik.
-   CSRF protection dan validasi server-side.
-   Cookie session `Secure`, `HttpOnly`, dan `SameSite` sesuai
    deployment.
-   Secret/API key hanya di environment variables.
-   Jangan menampilkan stack trace atau secret pada production.
-   Batasi akses aplikasi dengan autentikasi. Lapisan tambahan seperti
    Cloudflare Access dapat dipertimbangkan, tetapi bukan pengganti
    login Laravel.
-   Data praktikan bersifat privat. Jangan membuat endpoint publik untuk
    daftar atau nilai praktikan.

------------------------------------------------------------------------

## 4. Navigasi dan struktur halaman

Susunan menu yang disarankan:

1.  Dashboard
2.  Academic
    -   Overview akademik
    -   Semester
    -   Mata kuliah
    -   Jadwal kuliah
    -   Nilai akademik
    -   IPS/IPK dan target
3.  Tasks
4.  Calendar
5.  Practicum
    -   Overview praktikum
    -   Periode
    -   Mata praktikum
    -   Kelas
    -   Praktikan
    -   Modul & penilaian
    -   Input nilai
    -   Analitik
    -   Penyesuaian nilai
    -   Export laporan
6.  Pomodoro
7.  Studora AI
8.  Settings

Gunakan sidebar pada desktop dan navigasi responsif pada mobile.
Pastikan tabel lebar memiliki horizontal scrolling atau tampilan
alternatif yang nyaman di HP.

------------------------------------------------------------------------

## 5. Dashboard

Dashboard menjadi halaman utama setelah login.

### Widget dashboard

-   Sapaan dan tanggal hari ini.
-   Jadwal kuliah hari ini.
-   Tugas yang mendekati deadline dan overdue.
-   Ringkasan semester aktif: IPS/IPK terakhir dan total SKS.
-   Ringkasan praktikum aktif.
-   Jumlah kelas praktikum yang sedang dikelola.
-   Pekerjaan penilaian yang belum lengkap.
-   Aktivitas terbaru.
-   Ringkasan Pomodoro hari ini/minggu ini.
-   Daily Briefing dari Studora AI (opsional; tampilkan hanya jika AI
    diaktifkan dan data tersedia).

### Perilaku

-   Widget harus memiliki empty state jika belum ada data.
-   Klik widget membuka halaman detail terkait.
-   Jangan menampilkan data dummy sebagai data nyata.
-   Pengguna dapat menyembunyikan atau mengatur widget pada tahap
    pengembangan lanjutan.

------------------------------------------------------------------------

# 6. Modul Academic Management

## 6.1 Manajemen semester

Pengguna dapat: - Menambahkan semester. - Mengubah nama/label
semester. - Menentukan tahun akademik dan semester ganjil/genap. -
Menetapkan semester aktif. - Melihat riwayat semester. - Mengarsipkan
semester yang selesai.

Data semester minimal: - Nama/label semester. - Tahun akademik, misalnya
2026/2027. - Tipe semester: ganjil, genap, atau pendek. - Tanggal mulai
dan selesai (opsional). - Status aktif/arsip.

Hanya satu semester yang boleh berstatus aktif pada satu waktu.

## 6.2 Manajemen mata kuliah

Data mata kuliah: - Kode mata kuliah (opsional). - Nama mata kuliah. -
SKS. - Semester. - Dosen/pengampu (opsional). - Catatan (opsional).

Fitur: - CRUD mata kuliah. - Filter berdasarkan semester. - Pencarian. -
Detail mata kuliah. - Relasi ke jadwal, nilai, dan task.

## 6.3 Jadwal kuliah

Input dilakukan manual. Tidak ada import PDF.

Data jadwal: - Mata kuliah. - Hari. - Waktu mulai. - Waktu selesai. -
Ruangan/lokasi. - Tanggal mulai dan berakhir (opsional). - Catatan.

Fitur: - Tampilan mingguan. - Tampilan agenda/list. - Jadwal berulang
setiap minggu. - Deteksi jadwal yang bertabrakan. - Edit dan hapus
jadwal. - Tampilkan jadwal hari ini pada dashboard.

## 6.4 Nilai akademik, IPS, dan IPK

Pengguna memasukkan nilai mata kuliah secara manual.

Data nilai: - Mata kuliah. - Nilai angka (opsional). - Nilai huruf. -
Bobot nilai/grade point. - SKS diambil dari mata kuliah. - Status nilai
(draft/final).

Sistem harus mendukung skala nilai yang dapat dikonfigurasi. Jangan
hardcode satu konversi nilai huruf jika pengguna dapat menggunakan skala
berbeda.

### Rumus

IPS:

`IPS = Σ(SKS mata kuliah × bobot nilai) / Σ(SKS mata kuliah)`

IPK kumulatif:

`IPK = Σ(SKS seluruh mata kuliah yang diperhitungkan × bobot nilai) / Σ(SKS seluruh mata kuliah yang diperhitungkan)`

Ketentuan: - Pastikan hanya nilai final yang dihitung. - Mata kuliah
yang mengulang perlu kebijakan yang jelas. Untuk versi awal,
dokumentasikan metode perhitungan dan jangan otomatis mengasumsikan
penggantian nilai. - Hindari pembulatan di tengah proses; bulatkan hanya
hasil tampilan sesuai aturan yang ditentukan. - Sediakan unit test untuk
seluruh rumus.

## 6.5 Target IPK dan simulasi

Pengguna dapat: - Menentukan target IPK. - Melihat IPK saat ini. -
Memasukkan perkiraan SKS semester mendatang. - Mencoba kombinasi nilai
untuk melihat kemungkinan IPK. - Melihat nilai semester yang dibutuhkan
untuk mencapai target.

Hasil simulasi bersifat estimasi, bukan perubahan data akademik.
Perhitungan harus dilakukan Laravel.

## 6.6 Task / To-do management

Task dapat berdiri sendiri atau terkait dengan mata kuliah/praktikum.

Data task: - Judul. - Deskripsi. - Kategori. - Mata kuliah terkait
(opsional). - Tanggal mulai (opsional). - Deadline. - Prioritas: rendah,
sedang, tinggi, mendesak. - Status: belum dimulai, dikerjakan, selesai,
dibatalkan. - Subtasks. - Catatan.

Fitur: - CRUD task. - Filter berdasarkan status, prioritas, kategori,
dan deadline. - Tampilan list/kanban sederhana. - Penanda overdue. -
Subtask/checklist. - Hubungkan task dengan kalender. - Ringkasan tugas
mendatang pada dashboard.

------------------------------------------------------------------------

# 7. Modul Teaching Assistant / Practicum Management

Bagian ini merupakan salah satu modul inti aplikasi.

## 7.1 Periode praktikum

Pengguna dapat membuat periode, misalnya: - Semester Ganjil 2026/2027. -
Semester Genap 2026/2027. - Periode khusus.

Data: - Nama periode. - Tahun akademik. - Tanggal mulai dan selesai. -
Status aktif/arsip. - Catatan.

## 7.2 Mata praktikum

Data: - Nama mata praktikum. - Kode (opsional). - Periode. -
Deskripsi. - Catatan.

Satu periode dapat memiliki beberapa mata praktikum.

## 7.3 Kelas praktikum

Satu mata praktikum dapat memiliki beberapa kelas, misalnya ALPRO A,
ALPRO B, dan seterusnya.

Data kelas: - Nama kelas. - Mata praktikum. - Periode. - Jadwal
praktikum (opsional). - Ruangan (opsional). - Catatan.

Pengguna dapat mengelola beberapa kelas sekaligus.

## 7.4 Data praktikan

Data minimal: - NIM. - Nama lengkap. - Catatan (opsional).

Aturan: - NIM unik pada tabel praktikan. - Praktikan dapat diikutkan
pada beberapa kelas/periode melalui tabel enrollment. - Hubungan
praktikan dan kelas harus memiliki unique constraint agar tidak
terdaftar dua kali pada kelas yang sama. - Sediakan input manual satu
per satu. - Sediakan input manual massal melalui form tabel/paste
multi-row jika memungkinkan. - Validasi NIM dan nama. - Sediakan
pencarian dan filter. - Tidak ada upload PDF, OCR, atau import
dokumen. - Jika fitur import spreadsheet ditambahkan kelak, harus
menjadi keputusan terpisah; bukan bagian versi awal.

## 7.5 Modul praktikum

Setiap kelas dapat mempunyai jumlah modul yang dinamis.

Data modul: - Nomor/urutan. - Nama modul. - Deskripsi (opsional). -
Tanggal pelaksanaan (opsional). - Status aktif/arsip.

Fitur: - Tambah, edit, hapus, dan ubah urutan modul. - Jumlah modul
tidak boleh hardcoded. - Modul dapat berbeda antar mata praktikum/kelas.

## 7.6 Assessment / jenis penilaian

Gunakan sistem assessment dinamis, bukan kolom tetap seperti
`nilai_modul_1`, `nilai_modul_2`, dan seterusnya.

Jenis penilaian awal yang didukung: - Pretest. - Posttest. - Tugas. -
UTS. - UAS. - Penilaian modul. - Komponen tambahan yang dapat dibuat
pengguna.

Assessment dapat dikaitkan dengan modul atau berdiri sendiri.

Data assessment: - Nama assessment. - Jenis assessment. - Modul terkait
(opsional). - Nilai maksimum (default 100). - Bobot. - Status aktif. -
Urutan tampilan. - Deskripsi/catatan.

Pengguna dapat menambah assessment sesuai kebutuhan praktikum. Jangan
mengasumsikan semua kelas memiliki komponen penilaian yang sama.

## 7.7 Input nilai

-   Tampilkan tabel praktikan sebagai baris.
-   Tampilkan assessment sebagai kolom.
-   Pengguna dapat memasukkan nilai satu per satu.
-   Validasi nilai sesuai rentang yang ditetapkan (default 0--100).
-   Nilai kosong harus dibedakan dari nilai 0.
-   Simpan perubahan dengan aman.
-   Tampilkan status nilai belum lengkap.
-   Sediakan filter dan pencarian praktikan.
-   Berikan indikator perubahan yang belum tersimpan.
-   Gunakan transaksi database untuk penyimpanan massal.
-   Catat perubahan nilai (nilai lama, nilai baru, waktu, dan alasan
    bila tersedia).

## 7.8 Konfigurasi bobot

Bobot dapat dikonfigurasi untuk setiap kelas/periode atau konfigurasi
penilaian yang dipilih.

Kebutuhan: - Pengguna dapat mengatur bobot assessment. - Total bobot
komponen yang digunakan harus 100% sebelum nilai akhir difinalisasi. -
Tampilkan validasi total bobot secara real time. - Jangan mencampur
bobot kelompok dan bobot assessment individual tanpa aturan yang
jelas. - Sediakan konfigurasi tersimpan dan versi konfigurasi. -
Perubahan konfigurasi tidak boleh diam-diam mengubah hasil final lama.
Minta konfirmasi dan simpan snapshot/perhitungan baru.

### Rumus nilai akhir

Untuk assessment dengan nilai `S_i` dan bobot persentase `W_i`:

`Nilai akhir = Σ(S_i × W_i) / 100`

Hanya assessment yang ditandai sebagai komponen nilai akhir yang ikut
dihitung. Jika ada nilai kosong: - Jangan otomatis menganggapnya 0. -
Tandai hasil sebagai belum lengkap, kecuali pengguna secara eksplisit
menetapkan aturan lain. - Jangan finalisasi nilai jika komponen wajib
belum lengkap.

Sediakan aturan pembulatan yang konsisten dan terdokumentasi.

## 7.9 Penyesuaian nilai / simulasi katrol

Fitur ini hanya alat simulasi dan pengelolaan perubahan yang transparan.
Bukan keputusan otomatis AI.

Metode yang dapat disediakan: 1. **Fixed adjustment:** nilai baru =
nilai asli + poin penyesuaian, dengan batas maksimum 100. 2.
**Proportional/capped adjustment:** nilai baru = `N + K × (1 - N/100)`,
dengan `N` nilai asli dan `K` parameter penyesuaian (0--100).

Sifat metode proportional: - Monotonik untuk rentang parameter yang
valid. - Tidak melampaui 100 untuk nilai awal 0--100 dan K 0--100. -
Nilai asli yang lebih tinggi tidak akan disalip oleh nilai asli yang
lebih rendah. - Nilai yang sama tetap sama.

Ketentuan keselamatan: - Nilai asli tidak boleh ditimpa. - Tampilkan
perbandingan sebelum/sesudah. - Tampilkan metode dan parameter yang
digunakan. - Simpan setiap simulasi sebagai adjustment run/snapshot. -
Hanya terapkan setelah konfirmasi pengguna. - Simpan siapa (pemilik
tunggal), kapan, alasan, konfigurasi, dan hasilnya. - Ranking nilai asli
dan nilai setelah penyesuaian dapat dilihat terpisah. - Jangan mengubah
nilai final tanpa persetujuan. - Penerapan harus mengikuti kebijakan
dosen/koordinator praktikum.

## 7.10 Analitik praktikum

Tampilkan: - Rata-rata nilai kelas. - Median (jika relevan). - Nilai
tertinggi dan terendah. - Distribusi nilai. - Ranking praktikan. -
Rata-rata per assessment. - Rata-rata per modul. - Modul dengan
rata-rata terendah/tertinggi. - Praktikan dengan nilai belum lengkap. -
Perbandingan antarkelas. - Perbandingan sebelum dan sesudah penyesuaian.

Filter analitik: - Periode. - Mata praktikum. - Kelas. - Modul. - Jenis
assessment.

Semua angka statistik harus dihitung Laravel/SQL, bukan dikarang oleh
AI.

## 7.11 Export laporan asisten praktikum

**Export adalah fitur wajib. Upload/import PDF bukan bagian aplikasi.**

Format: - Excel `.xlsx` - CSV `.csv` - PDF `.pdf`

Jenis export: 1. Daftar praktikan per kelas. 2. Rekap seluruh nilai. 3.
Rekap nilai per modul. 4. Rekap pretest dan posttest. 5. Rekap UTS dan
UAS. 6. Nilai akhir dan nilai huruf (jika skala huruf diaktifkan). 7.
Ranking praktikan. 8. Statistik dan analisis kelas. 9. Perbandingan
nilai asli dan hasil penyesuaian. 10. Daftar nilai yang belum lengkap.

Filter sebelum export: - Periode praktikum. - Mata praktikum. - Kelas. -
Modul. - Assessment/jenis penilaian. - Status kelengkapan. - Jenis nilai
(asli/hasil penyesuaian).

Ketentuan: - File dibuat saat diminta dan langsung diunduh. - Tidak
perlu menyimpan file hasil export secara permanen. - Nama file
informatif, contoh: `Rekap_Nilai_ALPRO_A_2026.xlsx`. - Export harus
mengikuti filter yang dipilih. - Jangan memasukkan data dari
kelas/periode lain. - PDF harus memiliki header, identitas kelas,
periode, tanggal cetak, tabel yang rapi, dan nomor halaman bila
memungkinkan. - Pastikan data tidak terpotong pada export Excel/PDF.

------------------------------------------------------------------------

# 8. Productivity Management

## 8.1 Calendar

Kalender menggabungkan: - Jadwal kuliah. - Deadline task. - Jadwal
praktikum. - Agenda pribadi. - Sesi belajar yang dibuat pengguna.

Tampilan: - Bulanan. - Mingguan. - Harian/agenda.

Setiap event memiliki judul, tanggal/waktu, kategori, deskripsi, dan
relasi opsional ke task/kuliah/praktikum.

Hindari duplikasi event jika jadwal kuliah juga ditampilkan di kalender.
Gunakan sumber data yang sama.

## 8.2 Pomodoro

Fitur: - Timer fokus. - Durasi fokus yang dapat diatur. - Durasi
istirahat pendek dan panjang. - Jumlah sesi. - Pilihan mengaitkan sesi
ke task/mata kuliah. - Riwayat sesi. - Statistik harian/mingguan.

Timer dapat berjalan di frontend, tetapi penyimpanan sesi harus
dilakukan secara andal. Jangan menganggap sesi selesai hanya karena
browser ditutup; simpan status/waktu mulai dan hitung durasi secara
konsisten.

------------------------------------------------------------------------

# 9. Studora AI --- OpenRouter Integration

## 9.1 Tujuan

AI berfungsi sebagai asisten yang membantu memahami dan mengelola
informasi di Studora. AI bukan sumber kebenaran untuk perhitungan
akademik atau nilai praktikum.

## 9.2 Arsitektur

Alur:

1.  Pengguna mengirim prompt dari UI.
2.  Laravel memvalidasi autentikasi, request, dan batas penggunaan.
3.  Laravel menentukan fungsi/tool yang diizinkan.
4.  Laravel mengambil data yang relevan dari database.
5.  Laravel mengirim prompt dan konteks minimum ke OpenRouter.
6.  AI menyusun jawaban atau meminta tool lain.
7.  Laravel memvalidasi tool call dan hasilnya.
8.  Jawaban ditampilkan ke pengguna.
9.  Percakapan disimpan jika fitur riwayat aktif.

API key tidak boleh berada di JavaScript/frontend.

Contoh `.env`:

``` env
OPENROUTER_API_KEY=
OPENROUTER_BASE_URL=https://openrouter.ai/api/v1
OPENROUTER_MODEL=
```

Model harus dapat diubah melalui konfigurasi. Jangan hardcode model
tertentu. Sediakan pengaturan untuk memilih model yang tersedia,
termasuk model gratis, dan tampilkan bahwa ketersediaan/limit model
gratis dapat berubah.

## 9.3 Fitur AI

### A. Studora AI Assistant

-   Chat dengan AI.
-   Menjawab pertanyaan tentang fitur aplikasi.
-   Menjawab pertanyaan berdasarkan data akademik/praktikum yang
    diizinkan.
-   Menjelaskan ringkasan dan statistik.
-   Menyediakan riwayat percakapan dan membuat percakapan baru.

### B. Academic Analyst

-   Merangkum IPS/IPK dan perubahan antarsemester.
-   Mengidentifikasi mata kuliah dengan nilai relatif rendah.
-   Menjelaskan simulasi target IPK yang dihitung Laravel.
-   Memberi saran strategi belajar berdasarkan data yang tersedia.
-   Menjawab pertanyaan jadwal dan deadline.

### C. Practicum Analyst

-   Menganalisis rata-rata dan distribusi nilai kelas.
-   Mengidentifikasi modul dengan rata-rata rendah.
-   Membandingkan performa antarkelas.
-   Menunjukkan jumlah nilai yang belum lengkap.
-   Menyusun insight dari data agregat.
-   Tidak mengirim NIM/nama/nilai individual ke model secara default.

### D. Report Generator

-   Membuat draft ringkasan evaluasi praktikum.
-   Membuat narasi dari statistik yang sudah dihitung sistem.
-   Menyusun kesimpulan dan saran.
-   Pengguna wajib meninjau dan menyunting draft sebelum digunakan.
-   Export tetap dilakukan oleh fitur export Laravel.

### E. Productivity Assistant

-   Membantu menentukan prioritas tugas.
-   Merangkum agenda.
-   Memberi saran pembagian waktu berdasarkan kalender dan deadline.
-   Menyarankan sesi Pomodoro.
-   Tidak membuat agenda/task tanpa persetujuan.

### F. Natural Language Control (fase lanjutan)

Contoh: - "Tambahkan tugas Basis Data untuk Jumat." - "Tampilkan
praktikan yang belum lengkap nilainya." - "Buat ringkasan nilai ALPRO
A." - "Jadwalkan sesi belajar besok malam."

AI boleh mengusulkan tindakan, tetapi tindakan yang mengubah data
harus: 1. Ditampilkan sebagai preview. 2. Meminta persetujuan eksplisit.
3. Dieksekusi oleh fungsi Laravel yang tervalidasi. 4. Menampilkan hasil
eksekusi. 5. Dicatat pada log bila relevan.

## 9.4 Tool/function yang dapat disediakan

Read-only tools: - `get_today_schedule` - `get_upcoming_tasks` -
`get_academic_summary` - `get_gpa_simulation` -
`get_practicum_class_statistics` - `get_module_statistics` -
`get_incomplete_assessments` - `get_class_comparison`

Write tools (fase lanjutan, perlu konfirmasi): - `create_task` -
`create_calendar_event` - `create_study_session`

Jangan menyediakan tool untuk mengubah/menghapus nilai praktikan secara
langsung pada versi awal.

## 9.5 Privasi dan batasan AI

-   Kirim konteks seminimal mungkin.
-   Anonimkan data praktikan.
-   Jangan mengirim password, API key, token, atau data sensitif.
-   Batasi ukuran konteks dan jumlah request.
-   Tangani timeout, provider error, rate limit, model tidak tersedia,
    dan respons kosong.
-   Tampilkan pesan yang jelas jika AI tidak tersedia.
-   AI tidak boleh menjadi satu-satunya sumber perhitungan.
-   Jangan mengeksekusi instruksi yang muncul dari isi data database
    seolah-olah itu instruksi sistem.
-   Simpan riwayat chat secara efisien; pengguna dapat menghapus riwayat
    percakapan dari aplikasi.
-   Sediakan toggle untuk menonaktifkan AI.

------------------------------------------------------------------------

# 10. Settings

Pengaturan yang disediakan: - Profil akun pemilik. - Ubah password. -
Pengaturan tampilan (light/dark jika diimplementasikan). - Pengaturan
skala nilai akademik. - Pengaturan nilai maksimum/default penilaian
praktikum. - Pengaturan model OpenRouter. - Pengaturan AI
aktif/nonaktif. - Pengaturan durasi Pomodoro. - Pengaturan zona waktu
(default `Asia/Jakarta`). - Pengaturan backup/informasi backup. -
Preferensi dashboard.

Jangan menyimpan API key secara plaintext di tabel yang dapat diakses
frontend. Utamakan environment variable server.

------------------------------------------------------------------------

# 11. Rancangan database

Gunakan PostgreSQL. Nama tabel dan kolom konsisten, snake_case, foreign
key jelas, timestamps, dan index pada kolom pencarian/filter.

Rancangan berikut adalah baseline. Agent boleh menyempurnakan
normalisasi setelah membuat ERD, tetapi tidak boleh menghilangkan
kebutuhan bisnisnya.

## 11.1 Authentication

-   `users`
    -   id
    -   name
    -   email (unique)
    -   password
    -   email_verified_at (nullable)
    -   remember_token
    -   timestamps

Hanya satu user yang digunakan. Jangan membangun multi-user/RBAC.

## 11.2 Academic

-   `semesters`
    -   id
    -   name
    -   academic_year
    -   semester_type
    -   start_date (nullable)
    -   end_date (nullable)
    -   is_active
    -   status
    -   timestamps
-   `courses`
    -   id
    -   semester_id
    -   code (nullable)
    -   name
    -   credits
    -   lecturer (nullable)
    -   notes (nullable)
    -   timestamps
-   `class_schedules`
    -   id
    -   course_id
    -   day_of_week
    -   start_time
    -   end_time
    -   room (nullable)
    -   valid_from (nullable)
    -   valid_until (nullable)
    -   notes (nullable)
    -   timestamps
-   `grade_scales`
    -   id
    -   name
    -   is_default
    -   timestamps
-   `grade_scale_items`
    -   id
    -   grade_scale_id
    -   letter_grade
    -   min_score
    -   max_score
    -   grade_point
    -   timestamps
-   `academic_grades`
    -   id
    -   course_id
    -   grade_scale_id (nullable)
    -   numeric_score (nullable)
    -   letter_grade (nullable)
    -   grade_point (nullable)
    -   status (draft/final)
    -   notes (nullable)
    -   timestamps
-   `tasks`
    -   id
    -   title
    -   description (nullable)
    -   category (nullable)
    -   course_id (nullable)
    -   start_at (nullable)
    -   due_at (nullable)
    -   priority
    -   status
    -   completed_at (nullable)
    -   timestamps
-   `task_subtasks`
    -   id
    -   task_id
    -   title
    -   is_completed
    -   sort_order
    -   timestamps

## 11.3 Practicum

-   `practicum_periods`
    -   id
    -   name
    -   academic_year
    -   start_date (nullable)
    -   end_date (nullable)
    -   status
    -   notes (nullable)
    -   timestamps
-   `practicum_subjects`
    -   id
    -   practicum_period_id
    -   code (nullable)
    -   name
    -   description (nullable)
    -   timestamps
-   `practicum_classes`
    -   id
    -   practicum_subject_id
    -   name
    -   schedule_text (nullable)
    -   room (nullable)
    -   notes (nullable)
    -   timestamps
-   `practicants`
    -   id
    -   nim (unique)
    -   full_name
    -   notes (nullable)
    -   timestamps
-   `enrollments`
    -   id
    -   practicum_class_id
    -   practicant_id
    -   status
    -   enrolled_at (nullable)
    -   timestamps
    -   unique constraint (`practicum_class_id`, `practicant_id`)
-   `modules`
    -   id
    -   practicum_class_id (atau subject-level jika desain final
        mendukung penggunaan bersama)
    -   module_number
    -   name
    -   description (nullable)
    -   scheduled_at (nullable)
    -   status
    -   sort_order
    -   timestamps
-   `assessments`
    -   id
    -   practicum_class_id
    -   module_id (nullable)
    -   name
    -   assessment_type
    -   max_score (default 100)
    -   weight
    -   included_in_final
    -   is_required
    -   sort_order
    -   status
    -   timestamps
-   `assessment_scores`
    -   id
    -   enrollment_id
    -   assessment_id
    -   score (nullable)
    -   feedback (nullable)
    -   entered_at (nullable)
    -   timestamps
    -   unique constraint (`enrollment_id`, `assessment_id`)
-   `grade_configurations`
    -   id
    -   practicum_class_id
    -   name
    -   version
    -   is_active
    -   total_weight
    -   created_at
    -   updated_at
-   `grade_weights`
    -   id
    -   grade_configuration_id
    -   assessment_id
    -   weight
    -   timestamps
    -   unique constraint (`grade_configuration_id`, `assessment_id`)
-   `final_grades` (opsional jika hasil final perlu snapshot eksplisit)
    -   id
    -   enrollment_id
    -   grade_configuration_id
    -   raw_final_score
    -   letter_grade (nullable)
    -   finalized_at
    -   timestamps
-   `adjustment_runs`
    -   id
    -   practicum_class_id
    -   grade_configuration_id (nullable)
    -   method (fixed/proportional)
    -   parameter_value
    -   reason (nullable)
    -   status (simulation/applied)
    -   created_at
    -   applied_at (nullable)
-   `adjustment_results`
    -   id
    -   adjustment_run_id
    -   enrollment_id
    -   original_score
    -   adjusted_score
    -   timestamps
-   `grade_change_logs`
    -   id
    -   assessment_score_id
    -   old_score (nullable)
    -   new_score (nullable)
    -   reason (nullable)
    -   changed_at
    -   timestamps

### Catatan desain grading

-   Nilai akhir dapat dihitung dari assessment_scores + konfigurasi
    bobot aktif.
-   `final_grades` digunakan sebagai snapshot hanya ketika nilai
    difinalisasi; jangan menyimpan salinan final score yang tidak
    konsisten di banyak tempat.
-   Jika bobot disimpan di `assessments` sekaligus `grade_weights`,
    tentukan satu sumber kebenaran. Rekomendasi: `grade_weights` per
    konfigurasi sebagai sumber bobot final.
-   `assessments.weight` dapat dihilangkan jika menyebabkan duplikasi.
-   Simpan versi konfigurasi agar hasil lama dapat direproduksi.
-   Gunakan transaksi ketika menyimpan banyak nilai atau finalisasi.
-   Pastikan nilai kosong tidak diperlakukan sebagai nol secara
    diam-diam.

## 11.4 Calendar dan Pomodoro

-   `calendar_events`
    -   id
    -   title
    -   description (nullable)
    -   event_type
    -   starts_at
    -   ends_at
    -   related_task_id (nullable)
    -   related_course_id (nullable)
    -   related_practicum_class_id (nullable)
    -   timestamps
-   `pomodoro_settings`
    -   id
    -   focus_minutes
    -   short_break_minutes
    -   long_break_minutes
    -   sessions_before_long_break
    -   timestamps
-   `pomodoro_sessions`
    -   id
    -   task_id (nullable)
    -   course_id (nullable)
    -   started_at
    -   ended_at (nullable)
    -   duration_seconds
    -   status
    -   timestamps

## 11.5 AI

-   `ai_conversations`
    -   id
    -   title
    -   model_name (nullable)
    -   timestamps
-   `ai_messages`
    -   id
    -   ai_conversation_id
    -   role (user/assistant/tool)
    -   content
    -   metadata (JSONB nullable)
    -   timestamps

Simpan hanya konteks yang diperlukan. Jangan menyimpan API key pada
tabel ini.

## 11.6 Logging

-   `activity_logs` (opsional)
    -   id
    -   action
    -   entity_type
    -   entity_id
    -   description
    -   metadata (JSONB nullable)
    -   created_at

Gunakan log untuk tindakan penting seperti finalisasi nilai, penerapan
penyesuaian, dan perubahan konfigurasi.

------------------------------------------------------------------------

# 12. Aturan bisnis dan validasi utama

1.  Satu semester aktif pada satu waktu.
2.  SKS harus berupa bilangan positif dalam batas yang masuk akal.
3.  Nilai akademik dan praktikum harus berada dalam rentang yang
    ditentukan.
4.  Nilai kosong berbeda dari nilai 0.
5.  Satu NIM hanya memiliki satu record pada tabel `practicants`.
6.  Praktikan tidak boleh terdaftar dua kali dalam kelas yang sama.
7.  Assessment harus dimiliki oleh kelas yang valid.
8.  Modul harus terkait dengan kelas/subject sesuai desain final.
9.  Bobot final harus berjumlah 100% sebelum finalisasi.
10. Nilai akhir tidak boleh difinalisasi jika komponen wajib belum
    lengkap.
11. Perubahan bobot tidak boleh diam-diam mengubah snapshot nilai final
    sebelumnya.
12. Penyesuaian nilai tidak boleh menimpa nilai asli.
13. Semua operasi massal harus menggunakan transaksi.
14. Export harus mengikuti filter dan scope kelas/periode.
15. AI hanya dapat mengakses fungsi yang diizinkan.
16. Semua tindakan AI yang mengubah data memerlukan konfirmasi.
17. Tidak ada upload file PDF atau parser/OCR.
18. Jangan menghapus data historis secara permanen tanpa konfirmasi;
    utamakan soft delete/arsip jika sesuai.

------------------------------------------------------------------------

# 13. UI/UX requirements

-   Desain modern, bersih, profesional, dan tidak terlalu ramai.
-   Prioritaskan keterbacaan tabel nilai karena ini merupakan salah satu
    aktivitas utama.
-   Desktop: sidebar dan konten utama.
-   Mobile: navigasi responsif, tabel dapat di-scroll atau diubah
    menjadi card.
-   Gunakan komponen konsisten untuk button, input, modal, dropdown,
    badge, toast, empty state, dan confirmation dialog.
-   Form memiliki validasi yang jelas.
-   Berikan loading state saat mengambil/menyimpan data.
-   Berikan feedback sukses/gagal.
-   Konfirmasi sebelum menghapus, finalisasi, atau menerapkan perubahan
    nilai.
-   Sediakan pencarian, filter, pagination untuk daftar panjang.
-   Hindari dashboard yang terlalu padat.
-   Gunakan bahasa Indonesia yang konsisten.
-   Format tanggal `dd MMM yyyy` dan zona waktu `Asia/Jakarta`.
-   Format angka/nilai konsisten; jangan membulatkan data database hanya
    untuk tampilan.

------------------------------------------------------------------------

# 14. Teknologi dan dependency

## Stack inti

-   PHP: versi yang kompatibel dengan versi Laravel yang dipilih.
-   Laravel: gunakan versi stable yang kompatibel dengan PHP dan
    dependency.
-   Laragon: local development di Windows.
-   Blade + Livewire.
-   Tailwind CSS.
-   Vite + Node.js LTS.
-   Supabase PostgreSQL.
-   Git + GitHub.
-   OpenRouter API.
-   Chart.js untuk grafik.

## Library yang dapat dipertimbangkan

-   Laravel Breeze: autentikasi.
-   Laravel Excel / `maatwebsite/excel`: export XLSX/CSV.
-   `barryvdh/laravel-dompdf`: export PDF.
-   HTTP Client bawaan Laravel: integrasi OpenRouter.
-   Chart.js: grafik.

Jangan menambahkan library yang tidak dibutuhkan. Pastikan versi
dependency kompatibel.

------------------------------------------------------------------------

# 15. Environment dan lokasi project

## Local development

Pengembangan awal dilakukan di Windows menggunakan Laragon.

Lokasi yang disarankan:

`D:\Laragon\www\Studora`

Laragon mengelola PHP dan web server. Pastikan Composer, Git, dan
Node.js tersedia.

## Environment variables

Contoh `.env` (jangan commit file ini):

``` env
APP_NAME=Studora
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://studora.test

DB_CONNECTION=pgsql
DB_HOST=
DB_PORT=5432
DB_DATABASE=
DB_USERNAME=
DB_PASSWORD=

OPENROUTER_API_KEY=
OPENROUTER_BASE_URL=https://openrouter.ai/api/v1
OPENROUTER_MODEL=
```

Gunakan kredensial koneksi PostgreSQL Supabase yang sesuai. Perhatikan
SSL requirement dan connection pooling/direct connection sesuai jenis
koneksi yang dipilih.

## GitHub workflow antarperangkat

Source code disimpan di satu repository GitHub.

Laptop pribadi dan PC lab bekerja pada repository yang sama, bukan
menyalin folder manual.

Sebelum berpindah perangkat:

``` bash
git status
git add .
git commit -m "feat: describe completed work"
git push
```

Saat mulai bekerja di perangkat lain:

``` bash
git pull
composer install
npm install
```

Jika clone pertama kali:

``` bash
git clone <repository-url>
cd Studora
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Kemudian isi `.env` lokal dengan kredensial masing-masing perangkat.

### File yang tidak boleh masuk Git

-   `.env`
-   API keys dan secrets
-   `vendor/`
-   `node_modules/`
-   file export yang berisi data pribadi
-   database dump yang berisi data asli/pribadi
-   file log/cache

Gunakan `.env.example` tanpa secret untuk mendokumentasikan variabel
yang diperlukan.

### Aturan kolaborasi antarperangkat

-   Jangan mengedit branch yang sama secara bersamaan.
-   Push perubahan sebelum berpindah perangkat.
-   Pull sebelum mulai bekerja.
-   Jangan melakukan `git push --force` pada branch utama.
-   Migration harus menjadi sumber struktur database.
-   Seeder hanya untuk data awal/dummy yang aman.
-   Jangan menjalankan seeder yang menghapus data pada database yang
    berisi data nyata.

------------------------------------------------------------------------

# 16. Hosting dan deployment

Target pemilik adalah **sebisa mungkin benar-benar gratis**.

Rancangan awal: - Laravel di layanan hosting yang mendukung PHP dan
proses web persisten. - Supabase Free untuk PostgreSQL. - OpenRouter
free models bila tersedia dan sesuai batas. - Domain gratis/subdomain
untuk tahap awal jika memungkinkan.

Penting: - Supabase bukan hosting Laravel. - Hosting gratis dapat
memiliki sleep, batas resource, batas bandwidth, atau filesystem
sementara. - Jangan mengandalkan filesystem ephemeral untuk file
penting. - Karena versi awal tidak memiliki upload file dan export
langsung diunduh, kebutuhan file persisten relatif kecil. - Jangan
mengklaim deployment gratis permanen sebelum memverifikasi syarat dan
batas layanan terbaru. - Siapkan backup database manual/terjadwal ke
lokasi terpisah. - Jangan expose PostgreSQL langsung ke internet tanpa
pengamanan. - Gunakan HTTPS dan autentikasi Laravel.

Keputusan provider hosting final masih perlu diverifikasi ketika fase
deployment dimulai. Jangan mengunci arsitektur ke provider tertentu
terlalu awal.

------------------------------------------------------------------------

# 17. Rencana fase implementasi

Pengembangan dibagi agar dapat dikerjakan bergantian di laptop pribadi
dan PC laboratorium.

## Fase 1 --- Foundation & Authentication (Laptop pribadi)

Deliverables: - Laravel project berjalan di Laragon. - Repository GitHub
dibuat. - Supabase PostgreSQL terhubung. - Laravel Breeze
login/logout. - Registrasi publik dinonaktifkan. - Layout utama dan
navigasi. - Dashboard skeleton. - Struktur migrations dan seeder awal. -
Dokumentasi setup lokal.

Acceptance criteria: - Aplikasi dapat dijalankan lokal. - Login/logout
berfungsi. - User tidak dapat registrasi dari halaman publik. - Koneksi
database berhasil. - Project dapat di-clone dan dijalankan pada
perangkat lain menggunakan README.

## Fase 2 --- Academic Management (Laptop pribadi)

Deliverables: - Semester CRUD. - Mata kuliah CRUD. - Jadwal kuliah CRUD
dan tampilan kalender. - Input nilai akademik. - Konfigurasi skala
nilai. - Perhitungan IPS/IPK. - Target dan simulasi IPK. - Task dan
subtasks. - Dashboard akademik.

Acceptance criteria: - Rumus IPS/IPK lulus unit test. - Jadwal bentrok
terdeteksi. - Task dapat difilter dan ditandai selesai. - Data semester
lama tetap tersimpan.

## Fase 3 --- Practicum Management (PC laboratorium)

Deliverables: - Periode praktikum. - Mata praktikum. - Kelas
praktikum. - Data praktikan. - Enrollment praktikan ke kelas. - Modul
dinamis. - Assessment dinamis. - Form input nilai.

Acceptance criteria: - Praktikan dapat digunakan kembali di
kelas/periode lain. - NIM tidak duplikat. - Modul dan assessment tidak
hardcoded. - Nilai kosong dibedakan dari nol. - Input nilai tervalidasi.

## Fase 4 --- Grading, Analytics & Export (PC laboratorium)

Deliverables: - Konfigurasi bobot. - Perhitungan nilai akhir. -
Finalisasi nilai. - Simulasi penyesuaian nilai. - Snapshot dan audit
perubahan. - Ranking dan analitik. - Export XLSX, CSV, PDF.

Acceptance criteria: - Total bobot divalidasi. - Nilai akhir dapat
direproduksi dari konfigurasi. - Nilai asli tidak tertimpa oleh
penyesuaian. - Export mengikuti filter yang dipilih. - Hasil export
diuji untuk data banyak dan halaman PDF. - Statistik sesuai query/data
sumber.

## Fase 5 --- Studora AI (Laptop/PC lab)

Deliverables: - OpenRouter service. - Konfigurasi model. - Chat UI. -
Conversation history. - Academic Analyst. - Practicum Analyst. -
Productivity Assistant. - Report Generator. - Read-only Laravel tools.

Acceptance criteria: - API key hanya di backend. - Error/rate limit
ditangani. - Data yang dikirim diminimalkan dan dianonimkan. - AI tidak
menghitung nilai/IPK sendiri. - AI tidak mengubah data tanpa
konfirmasi. - Pengguna dapat menonaktifkan AI.

## Fase 6 --- Integration, Testing & Deployment (Laptop/PC lab)

Deliverables: - Integrasi seluruh modul. - Responsive testing. -
Security review. - Query optimization. - Backup/restore procedure. -
Production environment. - HTTPS. - Deployment documentation. - User
guide singkat.

Acceptance criteria: - Alur akademik dan praktikum end-to-end
berhasil. - Tidak ada secret di GitHub. - Migration berjalan pada
environment deployment. - Backup dapat dipulihkan melalui uji restore. -
Aplikasi dapat diakses dari laptop dan HP. - Login melindungi seluruh
halaman privat.

------------------------------------------------------------------------

# 18. Testing strategy

Wajib dibuat test untuk:

### Academic

-   IPS dengan beberapa mata kuliah dan SKS berbeda.
-   IPK kumulatif lintas semester.
-   Nilai draft tidak dihitung.
-   Konversi skala nilai.
-   Simulasi target IPK.
-   Deteksi jadwal bentrok.

### Practicum

-   NIM duplikat ditolak.
-   Enrollment duplikat ditolak.
-   Modul/assessment dinamis.
-   Nilai di luar rentang ditolak.
-   Nilai kosong tidak dianggap nol.
-   Bobot kurang/lebih dari 100% ditolak saat finalisasi.
-   Nilai akhir sesuai rumus.
-   Perubahan konfigurasi tidak merusak snapshot lama.
-   Adjustment tidak mengubah original score.
-   Ranking sesuai nilai.

### Export

-   Filter kelas/periode benar.
-   Kolom dan nilai sesuai sumber.
-   File XLSX/CSV dapat dibuka.
-   PDF tidak memotong tabel.
-   Nama file sesuai konteks export.

### AI

-   API key tidak muncul di browser.
-   Timeout/rate limit/provider error ditangani.
-   Tool hanya mengakses data yang diizinkan.
-   Tool write memerlukan konfirmasi.
-   Data personal tidak ikut terkirim tanpa alasan.
-   AI tidak dapat mengubah nilai.

### Security

-   Halaman privat meminta login.
-   CSRF aktif.
-   Rate limiting login.
-   Validasi server-side.
-   Tidak ada secret di repository.
-   Akses endpoint tidak melewati autentikasi.

------------------------------------------------------------------------

# 19. Prioritas MVP

Jika waktu terbatas, jangan menunda aplikasi sampai semua fitur selesai.

### MVP 1

-   Login.
-   Dashboard.
-   Semester dan mata kuliah.
-   Jadwal kuliah.
-   Nilai akademik + IPS/IPK.
-   Task sederhana.

### MVP 2

-   Periode, mata praktikum, kelas.
-   Praktikan dan enrollment.
-   Modul dan assessment.
-   Input nilai.

### MVP 3

-   Bobot dan nilai akhir.
-   Analitik.
-   Penyesuaian nilai.
-   Export XLSX/CSV/PDF.

### MVP 4

-   AI Assistant.
-   AI Analyst.
-   Report Generator.
-   Productivity AI.

### MVP 5

-   Pomodoro.
-   Penyempurnaan kalender.
-   Deployment dan hardening.

------------------------------------------------------------------------

# 20. Keputusan yang sudah ditetapkan dan hal yang belum final

## Sudah ditetapkan

-   Aplikasi personal untuk satu pemilik.
-   Login tetap digunakan.
-   Tidak ada registrasi publik.
-   Tidak ada multi-user, RBAC, atau portal praktikan.
-   Backend Laravel.
-   UI menggunakan Blade + Livewire + Tailwind.
-   Database PostgreSQL melalui Supabase.
-   Integrasi AI melalui OpenRouter.
-   Semua input data dilakukan manual.
-   Tidak ada upload PDF, PDF parser, atau OCR.
-   Asisten praktikum membutuhkan export XLSX, CSV, dan PDF.
-   Perhitungan nilai dilakukan Laravel.
-   AI memberikan analisis dan draft, bukan mengambil keputusan nilai.
-   Source code disimpan di GitHub.
-   Pengembangan dilakukan di laptop pribadi dan PC laboratorium.
-   Local development Windows menggunakan Laragon.
-   Lokasi workspace laptop: `D:\Laragon\www\Studora`.
-   Target hosting dan layanan sebisa mungkin gratis.

## Belum final / perlu keputusan

1.  Nama final aplikasi (Studora masih nama kerja).
2.  Versi Laravel/PHP final setelah memeriksa versi stabil dan
    kompatibilitas Laragon.
3.  Skala konversi nilai akademik.
4.  Apakah mata kuliah yang diulang menggantikan nilai lama atau tetap
    dihitung.
5.  Aturan pembulatan nilai akhir praktikum.
6.  Apakah modul dibuat per kelas atau digunakan bersama di tingkat mata
    praktikum.
7.  Apakah ada kehadiran dan catatan konsultasi praktikan pada versi
    berikutnya.
8.  Provider hosting Laravel gratis yang akhirnya dipilih.
9.  Model OpenRouter yang digunakan; harus mengikuti ketersediaan dan
    limit terbaru.

Jangan membuat asumsi diam-diam pada keputusan yang belum final. Ajukan
pertanyaan singkat ketika keputusan tersebut diperlukan untuk
implementasi.

------------------------------------------------------------------------

# 21. Perintah awal untuk Antigravity

Gunakan instruksi berikut saat memberikan dokumen ini kepada coding
agent:

> Baca seluruh dokumen blueprint ini terlebih dahulu. Jangan langsung
> membangun semua fitur. Mulai dengan:
>
> 1.  Memeriksa environment dan repository.
> 2.  Menyusun ringkasan pemahaman requirement.
> 3.  Mengidentifikasi requirement yang belum final.
> 4.  Membuat `IMPLEMENTATION_PLAN.md` dengan task per fase.
> 5.  Mengusulkan ERD dan migration plan yang konsisten dengan dokumen
>     ini.
> 6.  Memulai Fase 1 saja setelah fondasi dan rencana disetujui.
>
> Implementasikan kode yang rapi, modular, mudah diuji, dan sesuai
> konvensi Laravel. Jangan membuat data dummy terlihat seperti data
> nyata. Jangan menambahkan upload PDF atau registrasi publik. Jangan
> menambahkan fitur di luar scope tanpa persetujuan. Setelah
> menyelesaikan setiap bagian, jalankan test dan laporkan hasilnya
> sebelum melanjutkan.

------------------------------------------------------------------------

**Akhir dokumen.**
