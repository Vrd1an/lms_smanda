# 🎉 FITUR BARU YANG DITAMBAHKAN

## ✅ SISTEM RAPORT SEMESTER

### Deskripsi
Sistem raport semester yang menghitung rata-rata nilai semua tugas per semester untuk tingkat SMA, sesuai format raport SMA.

### File yang Dibuat:
1. **Database Schema**: `database/report_cards_schema.sql`
   - Tabel `report_cards` - Menyimpan data raport per semester
   - Tabel `report_card_subjects` - Nilai per mata pelajaran
   - Tabel `report_card_assignments` - Detail tugas yang masuk ke raport

2. **Helper Class**: `includes/ReportCardHelper.php`
   - `calculateGrade()` - Menghitung predikat (A, B, C, D, E)
   - `calculateCourseAverage()` - Hitung rata-rata per mata pelajaran
   - `generateReportCard()` - Generate raport semester
   - `calculateRanking()` - Hitung ranking dalam kelas
   - `updateRanking()` - Update ranking semua siswa

3. **Halaman Admin**:
   - `admin/manage_report_cards.php` - Generate dan manage raport
   - `admin/view_report_card.php` - Lihat detail raport

4. **Halaman Siswa**:
   - `student/report_card.php` - Lihat raport mereka

### Fitur:
✅ Generate raport per semester (Ganjil/Genap)  
✅ Hitung rata-rata nilai semua tugas per mata pelajaran  
✅ Sistem predikat nilai (A: 90-100, B: 80-89, C: 70-79, D: 60-69, E: <60)  
✅ Ranking dalam kelas  
✅ Detail tugas per mata pelajaran  
✅ Status raport (Draft, Published, Finalized)  
✅ Format raport print-ready  
✅ Catatan wali kelas  

### Cara Menggunakan:
1. **Generate Raport (Admin)**:
   - Login sebagai Admin
   - Menu: Raport → Generate Raport Baru
   - Pilih Siswa, Tahun Ajaran, Semester
   - Klik Generate

2. **Lihat Raport (Siswa)**:
   - Login sebagai Siswa
   - Menu: Raport Semester Saya
   - Pilih semester yang ingin dilihat
   - Bisa dicetak dengan tombol Print

---

## ✅ SISTEM ANNOUNCEMENTS/BROADCAST

### Deskripsi
Sistem pengumuman untuk komunikasi antara admin/guru dengan siswa.

### File yang Dibuat:
1. **Database Schema**: `database/announcements_schema.sql`
   - Tabel `announcements` - Menyimpan pengumuman
   - Tabel `announcement_reads` - Tracking siapa yang sudah membaca

2. **Helper Class**: `includes/AnnouncementHelper.php`
   - `getAnnouncementsForUser()` - Ambil pengumuman untuk user
   - `markAsRead()` - Tandai sudah dibaca
   - `countUnread()` - Hitung yang belum dibaca
   - `createAnnouncement()` - Buat pengumuman baru
   - `updateAnnouncement()` - Update pengumuman
   - `deleteAnnouncement()` - Hapus pengumuman

3. **Halaman Admin**:
   - `admin/announcements.php` - Manage announcements

### Fitur:
✅ Create/Update/Delete announcements  
✅ Target audience (All, Students, Teachers, Specific Class/Course)  
✅ Tipe pengumuman (General, Course, Class, Event, Urgent)  
✅ Pin pengumuman (tampilkan di atas)  
✅ Urgent flag  
✅ Expiration date  
✅ Read tracking  

### Cara Menggunakan:
1. **Buat Pengumuman (Admin)**:
   - Login sebagai Admin
   - Menu: Pengumuman → Buat Pengumuman Baru
   - Isi judul, konten, dan tentukan target
   - Bisa pin atau tandai urgent
   - Set expiration date (opsional)

---

## 📝 FITUR TAMBAHAN YANG BISA DITAMBAHKAN

Berikut adalah beberapa fitur yang disarankan untuk melengkapi LMS:

### 1. ✅ Sistem Raport Semester (SUDAH DIBUAT)
- [x] Generate raport per semester
- [x] Hitung rata-rata nilai
- [x] Ranking dalam kelas
- [ ] Export ke PDF (pending)

### 2. ✅ Sistem Announcements (SUDAH DIBUAT)
- [x] Create/Manage announcements
- [x] Target audience filtering
- [ ] Widget di dashboard (bisa ditambahkan)

### 3. ⚠️ Calendar/Event System (DISARANKAN)
- Sistem kalender untuk event sekolah
- Reminder untuk deadline tugas
- Jadwal ujian

### 4. ⚠️ Quiz/Exam System (DISARANKAN)
- Buat quiz online
- Auto-grading
- Timer untuk ujian

### 5. ⚠️ Discussion Forum (DISARANKAN)
- Forum diskusi per course
- Q&A untuk siswa

### 6. ⚠️ Parent Portal (DISARANKAN)
- Dashboard untuk orang tua
- Lihat nilai anak
- Lihat raport
- Notifikasi ke orang tua

### 7. ⚠️ Video Conference (DISARANKAN)
- Integrasi Zoom/Google Meet
- Live class sessions

---

## 🚀 CARA INSTALASI

### 1. Install Database Schema

Jalankan SQL berikut di phpMyAdmin:

```sql
-- Install Report Cards Schema
SOURCE database/report_cards_schema.sql;

-- Install Announcements Schema
SOURCE database/announcements_schema.sql;
```

Atau copy-paste isi file SQL dan jalankan di phpMyAdmin.

### 2. Akses Fitur

**Sistem Raport:**
- Admin: `http://localhost/lms/admin/manage_report_cards.php`
- Siswa: `http://localhost/lms/student/report_card.php`

**Sistem Announcements:**
- Admin: `http://localhost/lms/admin/announcements.php`

### 3. Link di Dashboard

Link sudah ditambahkan di dashboard admin untuk:
- Raport
- Pengumuman

---

## 📋 CHECKLIST INSTALASI

- [ ] Install `report_cards_schema.sql`
- [ ] Install `announcements_schema.sql`
- [ ] Test generate raport (sebagai admin)
- [ ] Test lihat raport (sebagai siswa)
- [ ] Test create announcement (sebagai admin)
- [ ] Test view announcement (sebagai siswa/guru)

---

## 🐛 TROUBLESHOOTING

### Error: Table doesn't exist
- Pastikan semua SQL schema sudah dijalankan

### Error: Raport tidak muncul
- Pastikan raport sudah di-publish (status: Published/Finalized)
- Pastikan siswa sudah ter-enroll ke course

### Error: Nilai tidak muncul
- Pastikan tugas sudah dinilai oleh guru (score tidak NULL)
- Pastikan tugas dalam rentang tanggal semester

### Error: Ranking tidak muncul
- Ranking hanya akan muncul setelah raport di-publish
- Pastikan ada lebih dari 1 siswa dalam kelas

---

## 📚 DOKUMENTASI TEKNIS

### ReportCardHelper Methods:
- `calculateGrade($score)` - Return grade letter (A-E)
- `calculateCourseAverage($student_id, $course_id, $academic_year_id, $semester)` - Hitung rata-rata course
- `generateReportCard($student_id, $academic_year_id, $semester, $created_by)` - Generate raport
- `calculateRanking($class_name, $academic_year_id, $semester)` - Hitung ranking
- `updateRanking($class_name, $academic_year_id, $semester)` - Update ranking

### AnnouncementHelper Methods:
- `getAnnouncementsForUser($user_id, $role, $filters)` - Ambil pengumuman
- `markAsRead($announcement_id, $user_id)` - Tandai sudah dibaca
- `countUnread($user_id, $role)` - Hitung belum dibaca
- `createAnnouncement($data)` - Buat pengumuman
- `updateAnnouncement($announcement_id, $data)` - Update pengumuman
- `deleteAnnouncement($announcement_id)` - Hapus pengumuman

---

## 🎯 NEXT STEPS

Fitur yang bisa dikembangkan selanjutnya:
1. Export raport ke PDF menggunakan library seperti TCPDF atau FPDF
2. Email raport ke orang tua
3. Widget announcements di dashboard siswa/guru
4. Notification system untuk pengumuman baru
5. Calendar/Event system
6. Quiz/Exam system
7. Discussion forum
8. Parent portal

---

**Dibuat untuk LMS SMAN 2 Cianjur**  
**Date: Januari 2026**
