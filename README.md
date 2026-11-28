# Portal Alumni & Tracer Study
# SMK Pasundan 2 Bandung

## Git portal utama

Repositori Windows memakai cabang `main`. Tag `sebelum-edit-ui` menunjuk versi
yang dipulihkan pada 28 November 2026. Remote `origin` menunjuk ke
[Portal-Alumni-Pas2 di GitHub](https://github.com/Indra523/Portal-Alumni-Pas2).
Remote `lan` dapat dipakai untuk menyimpan salinan di server lokal.

```bash
git switch main
git pull --ff-only
git switch -c perbaikan/nama-perubahan
# Uji perubahan dan buat commit
git push -u origin HEAD
```

Untuk deployment berikutnya, ekspor commit yang sudah diuji ke direktori
staging dengan `git archive`. Bandingkan berkas dengan versi aktif dan
buat cadangan sebelum memasangnya. Simpan konfigurasi
`config/config.php`, unggahan, dan database di luar proses penyalinan sumber.
Commit dan push menyimpan kode ke Git. Deployment dijalankan terpisah.

Untuk lingkungan baru, salin `config/config.example.php` ke `config/config.php`
dan isi konfigurasi database melalui variabel lingkungan proses PHP.
Impor `database/schema.example.sql` untuk menyiapkan tabel tanpa data pengguna.
Berkas lokal, dump database, dan skrip penyiapan lama yang memuat kredensial
dikecualikan oleh `.gitignore`.

## 📋 Persyaratan Sistem

| Komponen | Minimum | Rekomendasi |
|----------|---------|------------|
| CPU | 1 Core | 2+ Cores |
| RAM | 1 GB | 2+ GB |
| Storage | 5 GB | 10+ GB |
| OS | Ubuntu 22.04 | Ubuntu 22.04 LTS |
| PHP | 8.0 | 8.1 / 8.2 |
| MySQL | 5.7 | 8.0 / MariaDB 10.6 |
| Nginx | 1.18 | Latest stable |

## Jurusan Beranda

Jalankan `database/migrations/20261129_jurusan_beranda.sql` pada database portal
sebagai administrator MySQL. Migrasi mengisi lima konsentrasi dari
[daftar sekolah](https://smkpasundan2bdg.org/jurusan/) dan
[kegiatan TKA sekolah](https://smkpasundan2bdg.org/4467-2/).

Admin dapat mengedit nama tampilan, singkatan, deskripsi, urutan, dan
visibilitas kartu melalui **Jurusan Beranda** di dasbor. Nilai filter
direktori bisa dipilih terpisah agar tautan tetap cocok dengan data alumni
yang tersimpan. Biarkan filter kosong untuk kartu tanpa tautan khusus.

## Kiprah Alumni

Di dasbor admin, buka **Kelola Kiprah Alumni**. Buat profil sebagai draf,
isi perjalanan alumni dan satu prestasi per baris, lalu ubah status menjadi
**Terbit** untuk menampilkannya pada halaman publik. Aktifkan **Tampilkan di beranda ketika terbit** agar profil dapat muncul
di antara tiga kartu beranda.
Status **Arsip** menyembunyikan profil dan foto unggahannya dari pengunjung.

Instal tabel dengan menjalankan `database/migrations/20261128_kiprah_alumni.sql`
sebagai administrator MySQL pada database portal. Siapkan direktori `kiprah/` di lokasi penyimpanan privat portal
agar dapat ditulis oleh proses PHP. Unggah hanya potret yang sudah disetujui
untuk dipublikasikan. Profil dapat menyertakan portofolio melalui tautan HTTP
atau HTTPS.

Untuk mengisi tiga profil fiktif, impor `database/seeds/kiprah_alumni_demo.sql`
setelah migrasi. Profil itu berlabel **Profil demo** pada beranda dan detail.
Seed aman dijalankan ulang dan mempertahankan suntingan pada profil yang
sudah ada. Gunakan **Arsip** untuk menyembunyikan profil contoh ketika data
asli tersedia.

## Penyiapan perbaikan portal KP

Untuk database yang sudah berjalan, buat cadangan lalu jalankan
`database/migrations/20261127_portal_prioritas.sql` di database portal.
Migrasi menambah kategori berita, membuat profil baru privat secara default,
dan membatalkan token reset lama. Skema awal sudah memuat perubahan struktur.
Akun yang sedang aktif masuk kembali setelah pembaruan.

Reset mandiri diarahkan ke BKK. Admin memverifikasi identitas, mengatur kata
sandi pengganti di **Kelola Pengguna**, lalu menyampaikannya melalui kanal privat.

PHP membutuhkan ekstensi PDO MySQL, mbstring, dan fileinfo. Lampiran baru
disimpan di `alumni-portal-private` di samping web root server. Tetapkan
`PORTAL_PRIVATE_DIR` bila perlu dan beri PHP izin tulis. Direktori itu harus
berada di luar web root. Terapkan aturan Apache `.htaccess` atau Nginx terbaru
agar berkas CV dan dokumen lama juga hanya tersedia melalui portal.

## 🚀 Instalasi

### Langkah 1: Install Dependencies

```bash
# Update sistem
sudo apt update && sudo apt upgrade -y

# Install Nginx, PHP-FPM, MySQL
sudo apt install -y nginx php8.1-fpm php8.1-mysql php8.1-cli php8.1-common \
    php8.1-curl php8.1-gd php8.1-mbstring php8.1-xml php8.1-zip php8.1-bcmath \
    mysql-server

# Start services
sudo systemctl enable nginx php8.1-fpm mysql
sudo systemctl start nginx php8.1-fpm mysql
```

### Langkah 2: Setup Database

```bash
sudo mysql
```

```sql
CREATE DATABASE alumni_portal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'alumni_user'@'localhost' IDENTIFIED BY 'GANTI_DENGAN_SANDI_ACAK';
GRANT ALL PRIVILEGES ON alumni_portal.* TO 'alumni_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### Langkah 3: Import Schema

```bash
mysql -u alumni_user -p alumni_portal < database/schema.example.sql
```

### Langkah 4: Copy Files

```bash
# Copy ke web directory
sudo install -d /var/www/portal-alumni
git archive main | sudo tar -x -C /var/www/portal-alumni
sudo chown -R www-data:www-data /var/www/portal-alumni
sudo chmod -R 755 /var/www/portal-alumni

# Buat direktori upload
sudo mkdir -p /var/www/portal-alumni/uploads/{cv,documents,avatars,others}
sudo chown -R www-data:www-data /var/www/portal-alumni/uploads
```

### Langkah 5: Konfigurasi Nginx

```bash
sudo cp nginx.conf /etc/nginx/sites-available/alumni-portal
sudo ln -s /etc/nginx/sites-available/alumni-portal /etc/nginx/sites-enabled/
sudo rm /etc/nginx/sites-enabled/default  # Hapus default jika ada
sudo nginx -t
sudo systemctl reload nginx
```

### Langkah 6: Update Konfigurasi

Edit `config/config.php`:

```php
'db_host' => 'localhost',
'db_name' => 'alumni_portal',
'db_user' => 'alumni_user',
'db_pass' => getenv('DB_PASS') ?: '',
'app_url' => 'https://alumni.smkpasundan2.sch.id',
'debug_mode' => false, // Set true hanya saat development
```

## Akses admin

Gunakan akun admin yang sudah disiapkan pengelola portal.

## 📁 Struktur Direktori

```
portal-alumni/
├── config/          # Konfigurasi aplikasi
├── lib/             # Library dan helper functions
├── templates/       # Template HTML (header, footer, sidebar)
├── pages/           # Halaman aplikasi
│   ├── public/      # Halaman publik
│   ├── alumni/      # Dashboard alumni
│   ├── perusahaan/  # Dashboard perusahaan
│   └── admin/       # Dashboard admin
├── api/             # REST API endpoints
├── assets/          # CSS, JS, images
├── uploads/         # File uploads
├── database/        # Schema SQL
├── index.php        # Front controller
└── SPEC.md          # Spesifikasi lengkap
```

## 🔧 Konfigurasi Tambahan

### Upload Size (PHP)
Edit `/etc/php/8.1/fpm/php.ini`:
```ini
upload_max_filesize = 2M
post_max_size = 8M
max_execution_time = 30
```

### Cron Jobs (untuk maintenance)
```bash
# Backup database harian
0 2 * * * mysqldump alumni_portal | gzip > /backup/alumni_$(date +\%Y\%m\%d).sql.gz

# Hapus file upload lama (30 hari)
0 3 * * * find /var/www/portal-alumni/uploads -type f -mtime +30 -delete

# Log rotation
0 0 * * * find /var/log/nginx/alumni-portal-*.log -mtime +30 -delete
```

## 🛡️ Keamanan

1. **HTTPS** - Wajib untuk production (gunakan Let's Encrypt)
2. **Password** - Password harus menggunakan bcrypt ( sudah default)
3. **CSRF** - Semua form menggunakan CSRF token
4. **SQL Injection** - Menggunakan PDO Prepared Statements
5. **XSS** - Output escaping dengan htmlspecialchars
6. **File Upload** - Validasi tipe dan ukuran file
7. **Session** - HttpOnly cookies, session timeout 8 jam

## 📊 Fitur

- [x] Sistem Multi-Role (Admin, Alumni, Perusahaan)
- [x] Pendaftaran dengan Approval
- [x] Tracer Study dengan Visualisasi
- [x] Portal Lowongan Kerja
- [x] Sistem Lamaran
- [x] Direktori Alumni
- [x] Pengajuan Dokumen Online
- [x] Manajemen Berita
- [x] Laporan dan Export
- [x] Sistem Notifikasi
- [x] Audit Trail / Log Aktivitas
- [x] Responsive Design (Tailwind CSS)
- [x] Chart.js Visualizations

## 🎨 Tech Stack

- **Backend**: PHP 8 Native (Procedural/OOP)
- **Database**: MySQL 8.0 / MariaDB 10.6
- **Frontend**: HTML5, Tailwind CSS 3.x, Alpine.js
- **Charts**: Chart.js 4.x
- **Server**: Nginx + PHP-FPM
- **OS**: Ubuntu 22.04 LTS

## 📞 Dukungan

Untuk bantuan teknis, hubungi:
- Email: it@smkpasundan2.sch.id
- Telepon: (022) 1234567

## 📄 Lisensi

Hak cipta © <?= date('Y') ?> SMK Pasundan 2 Bandung. Hak cipta dilindungi.
