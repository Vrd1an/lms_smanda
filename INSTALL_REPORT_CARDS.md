# INSTALASI SISTEM RAPORT SEMESTER & ANNOUNCEMENTS

## Langkah-langkah Instalasi

### 1. Install Database Schema

Jalankan SQL berikut di phpMyAdmin atau MySQL client:

```sql
-- Install Report Cards Schema
SOURCE database/report_cards_schema.sql;

-- Install Announcements Schema  
SOURCE database/announcements_schema.sql;
```

Atau copy-paste isi file SQL tersebut dan jalankan di phpMyAdmin.

### 2. File-file yang Sudah Dibuat

#### Sistem Raport Semester:
- `database/report_cards_schema.sql` - Database schema untuk raport
- `includes/ReportCardHelper.php` - Helper class untuk perhitungan raport
- `admin/manage_report_cards.php` - Halaman admin untuk generate dan manage raport
- `admin/view_report_card.php` - Halaman detail raport (admin)
- `student/report_card.php` - Halaman siswa untuk melihat raport mereka

#### Sistem Announcements:
- `database/announcements_schema.sql` - Database schema untuk announcements
- `includes/AnnouncementHelper.php` - Helper class untuk announcements
- `admin/announcements.php` - Halaman admin untuk manage announcements

### 3. Fitur Sistem Raport Semester

✅ Generate raport per semester (Ganjil/Genap)
✅ Hitung rata-rata nilai per mata pelajaran
✅ Sistem predikat nilai (A, A-, B+, B, B-, C+, C, C-, D, E)
✅ Ranking dalam kelas
✅ Detail tugas per mata pelajaran
✅ Status raport (Draft, Published, Finalized)
✅ Print-ready format

### 4. Cara Menggunakan

#### Generate Raport:
1. Login sebagai Admin
2. Buka menu "Raport" atau langsung ke `admin/manage_report_cards.php`
3. Pilih Siswa, Tahun Ajaran, dan Semester
4. Klik "Generate"
5. Sistem akan menghitung semua nilai tugas dalam semester tersebut

#### Melihat Raport (Siswa):
1. Login sebagai Siswa
2. Buka menu "Raport Semester Saya" atau `student/report_card.php`
3. Pilih semester yang ingin dilihat
4. Raport akan menampilkan:
   - Nilai per mata pelajaran
   - Rata-rata keseluruhan
   - Predikat
   - Ranking di kelas (jika sudah dipublish)
   - Catatan wali kelas (jika ada)

#### Manage Announcements:
1. Login sebagai Admin
2. Buka menu "Pengumuman" atau `admin/announcements.php`
3. Buat pengumuman baru dengan menentukan:
   - Judul dan konten
   - Tipe (General, Course, Class, Event, Urgent)
   - Target audience (All, Students, Teachers, Specific Class/Course)
   - Pin atau Urgent flag
   - Tanggal kedaluwarsa (opsional)

### 5. Fitur Tambahan yang Disarankan

Beberapa fitur yang bisa ditambahkan di masa depan:
- Export raport ke PDF
- Email raport ke orang tua
- Dashboard untuk orang tua (parent portal)
- Calendar/Event system
- Quiz/Exam system
- Discussion forum
- Video conference integration

### 6. Catatan Penting

- Pastikan data `academic_years` sudah diisi dengan benar
- Raport hanya menghitung tugas yang sudah dinilai (score tidak NULL)
- Sistem ranking hanya akan terupdate setelah raport di-publish
- Announcements akan otomatis kedaluwarsa sesuai `expires_at`

### 7. Troubleshooting

Jika ada error:
1. Pastikan semua file SQL sudah dijalankan
2. Cek apakah ada foreign key constraints yang tidak terpenuhi
3. Pastikan `ReportCardHelper::init($pdo)` dan `AnnouncementHelper::init($pdo)` dipanggil
4. Check error log PHP untuk detail error

## Kontributor
- Sistem dikembangkan untuk LMS SMAN 2 Cianjur
- Date: 2026
