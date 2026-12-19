<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class ModulePlaceholderController extends Controller
{
    /**
     * Render a structured, auth-protected placeholder page for modules scheduled in upcoming phases.
     */
    public function __invoke(Request $request, string $module): View
    {
        $catalog = [
            'academic.overview' => [
                'section' => 'Academic Management',
                'title' => 'Overview Akademik',
                'phase' => 'Fase 2',
                'description' => 'Ringkasan semester aktif, mata kuliah, jadwal minggu ini, dan capaian IPS/IPK.',
                'items' => ['Ringkasan IPS & IPK kumulatif', 'Daftar mata kuliah semester aktif', 'Grafik tren nilai antarsemester'],
            ],
            'academic.semesters' => [
                'section' => 'Academic Management',
                'title' => 'Manajemen Semester',
                'phase' => 'Fase 2',
                'description' => 'Kelola daftar semester akademik, penetapan satu semester aktif, dan pengarsipan semester selesai.',
                'items' => ['Tambah dan ubah semester', 'Penetapan status aktif tunggal', 'Arsip semester historis'],
            ],
            'academic.courses' => [
                'section' => 'Academic Management',
                'title' => 'Mata Kuliah',
                'phase' => 'Fase 2',
                'description' => 'Kelola mata kuliah beserta SKS, kode, pengampu, dan keterkaitannya dengan jadwal serta tugas.',
                'items' => ['CRUD mata kuliah', 'Filter per semester & pencarian', 'Detail relasi jadwal, nilai, dan task'],
            ],
            'academic.schedules' => [
                'section' => 'Academic Management',
                'title' => 'Jadwal Kuliah',
                'phase' => 'Fase 2',
                'description' => 'Input jadwal kuliah manual dalam tampilan mingguan dan agenda dengan deteksi jadwal bentrok.',
                'items' => ['Tampilan mingguan & agenda', 'Deteksi tabrakan waktu otomatis', 'Integrasi ke jadwal hari ini di dashboard'],
            ],
            'academic.grades' => [
                'section' => 'Academic Management',
                'title' => 'Nilai Akademik & Skala Nilai',
                'phase' => 'Fase 2',
                'description' => 'Catat nilai angka/huruf (draft atau final) dengan skala nilai terkonfigurasi dan perhitungan IPS/IPK deterministik.',
                'items' => ['Skala konversi nilai fleksibel', 'Perbedaan status draft vs final', 'Perhitungan IPS & IPK di backend Laravel'],
            ],
            'academic.gpa-target' => [
                'section' => 'Academic Management',
                'title' => 'Target & Simulasi IPK',
                'phase' => 'Fase 2',
                'description' => 'Simulasikan skenario nilai semester mendatang untuk memperkirakan pencapaian target IPK tanpa mengubah data nyata.',
                'items' => ['Penentuan target IPK', 'Simulasi kombinasi nilai dan SKS', 'Estimasi IPS minimum yang dibutuhkan'],
            ],
            'tasks.index' => [
                'section' => 'Productivity',
                'title' => 'Tasks & To-Do',
                'phase' => 'Fase 2',
                'description' => 'Kelola tugas kuliah, tugas praktikum, maupun agenda pribadi lengkap dengan subtasks, prioritas, dan penanda overdue.',
                'items' => ['Tampilan list & kanban sederhana', 'Subtasks/checklist', 'Filter status, prioritas, kategori, dan deadline'],
            ],
            'calendar.index' => [
                'section' => 'Productivity',
                'title' => 'Kalender Terpadu',
                'phase' => 'Fase 5',
                'description' => 'Satukan jadwal kuliah, deadline task, jadwal praktikum, dan sesi belajar dalam satu tampilan kalender tanpa duplikasi.',
                'items' => ['Tampilan bulanan, mingguan, dan agenda harian', 'Sumber data tunggal dari modul terkait', 'Agenda pribadi & sesi belajar'],
            ],
            'practicum.overview' => [
                'section' => 'Practicum Management',
                'title' => 'Overview Praktikum',
                'phase' => 'Fase 3 & 4',
                'description' => 'Pusat kendali asisten praktikum untuk memantau periode aktif, kelas yang diampu, dan kelengkapan penilaian.',
                'items' => ['Ringkasan kelas praktikum aktif', 'Progres kelengkapan input nilai', 'Akses cepat ke input nilai & export'],
            ],
            'practicum.periods' => [
                'section' => 'Practicum Management',
                'title' => 'Periode Praktikum',
                'phase' => 'Fase 3',
                'description' => 'Kelola periode pelaksanaan praktikum (Ganjil, Genap, atau periode khusus) beserta status aktif dan arsipnya.',
                'items' => ['CRUD periode praktikum', 'Rentang tanggal pelaksanaan', 'Status aktif & arsip'],
            ],
            'practicum.subjects' => [
                'section' => 'Practicum Management',
                'title' => 'Mata Praktikum',
                'phase' => 'Fase 3',
                'description' => 'Kelola mata praktikum per periode beserta kode, deskripsi, dan kelas-kelas di bawahnya.',
                'items' => ['CRUD mata praktikum', 'Relasi ke periode', 'Daftar kelas terkait'],
            ],
            'practicum.classes' => [
                'section' => 'Practicum Management',
                'title' => 'Kelas Praktikum',
                'phase' => 'Fase 3',
                'description' => 'Kelola kelas praktikum (misalnya ALPRO A, ALPRO B), jadwal, ruangan, serta enrollment praktikan.',
                'items' => ['Multi-kelas per mata praktikum', 'Jadwal & ruangan praktikum', 'Manajemen peserta kelas'],
            ],
            'practicum.practicants' => [
                'section' => 'Practicum Management',
                'title' => 'Data Praktikan',
                'phase' => 'Fase 3',
                'description' => 'Master data praktikan dengan NIM unik yang dapat di-enroll ulang lintas kelas dan periode secara manual.',
                'items' => ['Validasi NIM unik', 'Input manual satuan maupun multi-row', 'Pencarian & filter cepat'],
            ],
            'practicum.modules' => [
                'section' => 'Practicum Management',
                'title' => 'Modul & Komponen Penilaian',
                'phase' => 'Fase 3',
                'description' => 'Susun modul praktikum dan komponen assessment dinamis (Pretest, Posttest, Tugas, UTS, UAS, dan kustom).',
                'items' => ['Jumlah & urutan modul dinamis', 'Assessment dinamis per kelas', 'Pengaturan nilai maksimum & komponen wajib'],
            ],
            'practicum.scores' => [
                'section' => 'Practicum Management',
                'title' => 'Input Nilai Praktikum',
                'phase' => 'Fase 3',
                'description' => 'Tabel matriks praktikan × assessment dengan pembedaan nilai kosong vs 0, indikator belum tersimpan, dan log perubahan.',
                'items' => ['Matriks input nilai interaktif', 'Penyimpanan transaksional aman', 'Audit trail perubahan nilai'],
            ],
            'practicum.analytics' => [
                'section' => 'Practicum Management',
                'title' => 'Analitik Praktikum',
                'phase' => 'Fase 4',
                'description' => 'Statistik kelas deterministik: rata-rata, median, min/max, distribusi nilai, ranking, serta perbandingan antar kelas.',
                'items' => ['Statistik per kelas, modul, dan assessment', 'Ranking praktikan', 'Visualisasi Chart.js'],
            ],
            'practicum.adjustments' => [
                'section' => 'Practicum Management',
                'title' => 'Penyesuaian Nilai / Simulasi Katrol',
                'phase' => 'Fase 4',
                'description' => 'Simulasikan penyesuaian nilai (Fixed & Proportional/Capped) dengan snapshot terpisah tanpa menimpa nilai asli.',
                'items' => ['Perbandingan sebelum & sesudah', 'Snapshot adjustment run transparan', 'Penerapan hanya setelah konfirmasi'],
            ],
            'practicum.exports' => [
                'section' => 'Practicum Management',
                'title' => 'Export Laporan Praktikum',
                'phase' => 'Fase 4',
                'description' => 'Unduh laporan praktikum terfilter dalam format XLSX, CSV, dan PDF yang rapi dan siap diserahkan ke koordinator/dosen.',
                'items' => ['10 jenis laporan asisten praktikum', 'Filter periode, kelas, modul, dan status', 'Format XLSX, CSV, dan PDF'],
            ],
            'pomodoro.index' => [
                'section' => 'Productivity',
                'title' => 'Pomodoro Focus Timer',
                'phase' => 'Fase 5',
                'description' => 'Timer fokus yang terhubung dengan task dan mata kuliah serta pencatatan riwayat sesi yang andal di database.',
                'items' => ['Durasi fokus & istirahat terkonfigurasi', 'Kaitkan sesi ke task/mata kuliah', 'Statistik fokus harian & mingguan'],
            ],
            'ai.index' => [
                'section' => 'Studora AI',
                'title' => 'Studora AI Assistant',
                'phase' => 'Fase 5',
                'description' => 'Asisten AI berbasis OpenRouter dari backend Laravel dengan tool read-only terkurasi dan privasi data praktikan.',
                'items' => ['Academic & Practicum Analyst', 'Drafting laporan evaluasi praktikum', 'Kontrol aktif/nonaktif & pemilihan model'],
            ],
        ];

        abort_unless(isset($catalog[$module]), 404);

        return view('modules.placeholder', [
            'meta' => $catalog[$module],
        ]);
    }
}
