# SPEC.md - Portal Alumni & Tracer Study SMK Pasundan 2 Bandung

## 1. Concept & Vision
Sistem informasi alumni terintegrasi untuk SMK Pasundan 2 Bandung. Menghubungkan alumni dengan dunia kerja, melacak keberhasilan karir pasca-lulus, dan menyediakan layanan administrative digital.

## 2. Tech Stack
- **Backend:** PHP 8 Native (Procedural/OOP, no framework)
- **Database:** MySQL 8.0 dengan PDO Prepared Statements
- **Frontend:** HTML5, Tailwind CSS 3.x (CDN), Alpine.js
- **Charts:** Chart.js 4.x
- **Server:** Nginx + PHP-FPM
- **OS:** Ubuntu 22.04 LTS

## 3. Database Schema (MySQL)
- users (id, email, password, role, status, last_login, timestamps)
- alumni (id, user_id, nisn, nik, nama_lengkap, tahun_lulus, jurusan, status_utama, tracer fields, timestamps)
- perusahaan (id, user_id, nama_perusahaan, bidang_usaha, alamat, status, timestamps)
- lowongan (id, user_id, perusahaan_id, judul, deskripsi, posisi, lokasi, tipe_kerja, gaji, deadline, status, views, timestamps)
- lamaran (id, lowongan_id, alumni_id, surat_lamaran, cv_path, status, timestamps)
- tracer_study_forms (id, tahun_ajaran, judul, status, timestamps)
- tracer_study_responses (id, alumni_id, form_id, response_data JSON, timestamps)
- pengajuan_dokumen (id, alumni_id, jenis_dokumen, keperluan, file_pendukung, status, timestamps)
- berita (id, user_id, judul, slug, konten, excerpt, gambar, status, views, timestamps)
- notifikasi (id, user_id, judul, pesan, tipe, is_read, link, timestamps)
- log_aktivitas (id, user_id, aktivitas, detail, ip_address, user_agent, timestamps)

## 4. Role-Based Access Control
| Role | Akses |
|------|-------|
| Admin | Semua fitur |
| Alumni | Profil sendiri, tracer study, lamar kerja, ajukan dokumen |
| Perusahaan | Posting lowongan, lihat pelamar |
| Public | Lihat lowongan (ringkas), lihat direktori alumni |

## 5. Security Measures
- PDO Prepared Statements (semua query DB)
- password_hash() dengan BCRYPT untuk password
- CSRF token pada setiap form
- Session regeneration after login
- Input sanitization + output escaping
- Role-based access control middleware
- File upload validation (type + size + extension whitelist)

## 6. Page Structure
### Public Pages
- / (Landing page)
- /login
- /logout
- /register
- /lowongan
- /lowongan/detail?id=X
- /alumni (Direktori)
- /berita
- /berita/detail?slug=X
- /tentang

### Alumni Pages (Auth)
- /alumni/dashboard
- /alumni/profil
- /alumni/tracer-study
- /alumni/tracer-study/hasil
- /alumni/lamaran
- /alumni/dokumen

### Perusahaan Pages (Auth)
- /perusahaan/dashboard
- /perusahaan/profil
- /perusahaan/lowongan
- /perusahaan/lowongan/tambah
- /perusahaan/lowongan/edit?id=X
- /perusahaan/lamaran

### Admin Pages (Auth)
- /admin/dashboard
- /admin/alumni
- /admin/alumni/detail?id=X
- /admin/perusahaan
- /admin/tracer-study
- /admin/lowongan
- /admin/dokumen
- /admin/berita
- /admin/berita/tambah
- /admin/berita/edit?id=X
- /admin/laporan
- /admin/pengguna
- /admin/notifikasi

## 7. File Structure
portal-alumni/
├── config/           # Konfigurasi aplikasi
├── lib/              # Library dan helper
├── templates/        # Template HTML
├── pages/            # Halaman aplikasi
├── api/              # REST API
├── assets/           # CSS, JS
├── uploads/          # File uploads
├── database/         # Schema SQL
├── index.php         # Front controller
├── setup.sh          # Setup wizard
├── nginx.conf        # Konfigurasi Nginx
└── README.md         # Dokumentasi
