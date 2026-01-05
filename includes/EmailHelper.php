<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/database.php';

class EmailHelper
{
    // KONFIGURASI SMTP
    // PENTING: Ganti dengan App Password Gmail Anda
    // PENTING: Ganti dengan App Password Gmail Anda
    private static $SMTP_HOST = 'tls://smtp.gmail.com'; // Memaksa transport TLS
    private static $SMTP_USER = 'elmsmanda121@gmail.com';
    private static $SMTP_PASS = 'ppjtxykegbnpyhwq'; // Spasi dihapus
    private static $SMTP_PORT = 587; // Ubah ke 587 (TLS)
    private static $SENDER_NAME = 'LMS SMAN 2 Cianjur';

    /**
     * Get PHPMailer instance
     */
    private static function getMailer()
    {
        $mail = new PHPMailer(true);
        try {
            // DEBUG MODE AKTIF
            $mail->SMTPDebug = 3;
            $mail->Debugoutput = 'html';

            $mail->isSMTP();
            $mail->Host = self::$SMTP_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = self::$SMTP_USER;
            $mail->Password = self::$SMTP_PASS;

            // Konfigurasi TLS Port 587 (Lebih stabil di XAMPP/Local)
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = self::$SMTP_PORT;

            // Timeout agar tidak hang
            $mail->Timeout = 15;

            // Debugging: Disable SSL Verification (fix untuk masalah local certificate)
            $mail->SMTPOptions = array(
                'ssl' => array(
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true
                )
            );

            $mail->setFrom(self::$SMTP_USER, self::$SENDER_NAME);
            $mail->isHTML(true);
            return $mail;
        } catch (Exception $e) {
            echo "Mailer Setup Error: " . $e->getMessage();
            return null;
        }
    }

    /**
     * Log notification to database
     */
    private static function logNotification($recipientId, $recipientEmail, $type, $subject, $status, $error = null, $refType = null, $refId = null)
    {
        global $pdo; // Menggunakan koneksi global dari config/database.php

        try {
            if (!$pdo) {
                error_log("Database connection not available for logging email.");
                return;
            }

            $stmt = $pdo->prepare("INSERT INTO email_notifications (recipient_id, recipient_email, notification_type, subject, status, error_message, reference_type, reference_id, sent_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
            $stmt->execute([$recipientId, $recipientEmail, $type, $subject, $status, $error, $refType, $refId]);
        } catch (Exception $e) {
            error_log("Failed to log notification: " . $e->getMessage());
        }
    }

    /**
     * Helper to wrap content in a nice HTML template
     */
    private static function getEmailTemplate($title, $content)
    {
        return "
        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e3e6f0; border-radius: 10px; background-color: #ffffff;'>
            <div style='text-align: center; margin-bottom: 20px; padding-bottom: 20px; border-bottom: 2px solid #4e73df;'>
                <h2 style='color: #4e73df; margin: 0;'>$title</h2>
                <p style='color: #858796; margin: 5px 0 0;'>LMS SMAN 2 Cianjur</p>
            </div>
            
            <div style='padding: 10px; color: #5a5c69; line-height: 1.6;'>
                $content
            </div>
            
            <div style='text-align: center; margin-top: 30px; padding-top: 20px; border-top: 1px solid #e3e6f0; font-size: 12px; color: #858796;'>
                <p>Email ini dikirim otomatis oleh sistem LMS.</p>
                <p>&copy; " . date('Y') . " SMAN 2 Cianjur</p>
            </div>
        </div>
        ";
    }

    /**
     * 1. Notifikasi Materi Baru
     */
    public static function sendNewMaterialNotification($studentEmail, $studentName, $courseName, $materialTitle, $teacherName, $loginLink, $studentId, $materialId)
    {
        $mail = self::getMailer();
        $status = 'failed';
        $error = null;

        if ($mail) {
            try {
                $mail->addAddress($studentEmail, $studentName);
                $subject = "Materi Baru: $courseName";
                $mail->Subject = $subject;

                $content = "
                    <p>Halo <strong>$studentName</strong>,</p>
                    <p>Guru <strong>$teacherName</strong> baru saja mengunggah materi baru di kelas <strong>$courseName</strong>.</p>
                    
                    <div style='background-color: #f8f9fc; padding: 15px; border-left: 4px solid #4e73df; margin: 20px 0;'>
                        <strong>Judul Materi:</strong><br>
                        <span style='font-size: 16px; color: #2e59d9;'>$materialTitle</span>
                    </div>

                    <div style='text-align: center; margin-top: 20px;'>
                        <a href='$loginLink' style='background-color: #4e73df; color: white; padding: 12px 25px; text-decoration: none; border-radius: 5px; font-weight: bold;'>Buka Materi</a>
                    </div>
                ";

                $mail->Body = self::getEmailTemplate("Materi Baru Tersedia", $content);
                $mail->AltBody = "Materi baru '$materialTitle' telah diunggah di pelajaran '$courseName' oleh $teacherName.";

                $mail->send();
                $status = 'sent';
            } catch (Exception $e) {
                $error = $mail->ErrorInfo;
            }
        } else {
            $error = "Mailer initialization failed";
        }

        self::logNotification($studentId, $studentEmail, 'new_material', "Materi Baru: $courseName", $status, $error, 'material', $materialId);
        return $status === 'sent';
    }

    /**
     * 2. Notifikasi Tugas Baru
     */
    public static function sendNewAssignmentNotification($studentEmail, $studentName, $courseName, $assignmentTitle, $teacherName, $dueDate, $loginLink, $studentId, $assignmentId)
    {
        $mail = self::getMailer();
        $status = 'failed';
        $error = null;

        if ($mail) {
            try {
                $mail->addAddress($studentEmail, $studentName);
                $subject = "Tugas Baru: $courseName";
                $mail->Subject = $subject;

                // Format tanggal deadline
                $formattedDate = date('d M Y H:i', strtotime($dueDate));

                $content = "
                    <p>Halo <strong>$studentName</strong>,</p>
                    <p>Tugas baru telah ditambahkan di kelas <strong>$courseName</strong> oleh <strong>$teacherName</strong>.</p>
                    
                    <div style='background-color: #fff3cd; padding: 15px; border-left: 4px solid #f6c23e; margin: 20px 0;'>
                        <strong>Judul Tugas:</strong><br>
                        <span style='font-size: 16px; color: #856404;'>$assignmentTitle</span><br><br>
                        <strong>Tenggat Waktu:</strong><br>
                        <span style='color: #e74a3b; font-weight: bold;'>$formattedDate</span>
                    </div>

                    <p>Segera kerjakan sebelum tenggat waktu berakhir!</p>

                    <div style='text-align: center; margin-top: 20px;'>
                        <a href='$loginLink' style='background-color: #f6c23e; color: #fff; padding: 12px 25px; text-decoration: none; border-radius: 5px; font-weight: bold; text-shadow: 0 1px 1px rgba(0,0,0,0.2);'>Lihat Tugas</a>
                    </div>
                ";

                $mail->Body = self::getEmailTemplate("Tugas Baru", $content);
                $mail->AltBody = "Tugas baru '$assignmentTitle' di course '$courseName'. Deadline: $formattedDate.";

                $mail->send();
                $status = 'sent';
            } catch (Exception $e) {
                $error = $mail->ErrorInfo;
            }
        } else {
            $error = "Mailer initialization failed";
        }

        self::logNotification($studentId, $studentEmail, 'new_assignment', "Tugas Baru: $courseName", $status, $error, 'assignment', $assignmentId);
        return $status === 'sent';
    }

    /**
     * 3. Notifikasi Submission (Siswa Mengumpulkan Tugas) -> Ke Guru
     */
    public static function sendSubmissionNotification($teacherEmail, $teacherName, $studentName, $courseName, $assignmentTitle, $submittedAt, $loginLink, $teacherId, $submissionId)
    {
        $mail = self::getMailer();
        $status = 'failed';
        $error = null;

        if ($mail) {
            try {
                $mail->addAddress($teacherEmail, $teacherName);
                $subject = "Pengumpulan Tugas: $studentName";
                $mail->Subject = $subject;

                $formattedDate = date('d M Y H:i', strtotime($submittedAt));

                $content = "
                    <p>Halo <strong>$teacherName</strong>,</p>
                    <p>Siswa <strong>$studentName</strong> telah mengumpulkan tugas untuk <strong>$courseName</strong>.</p>
                    
                    <div style='background-color: #e8fadd; padding: 15px; border-left: 4px solid #1cc88a; margin: 20px 0;'>
                        <strong>Tugas:</strong> $assignmentTitle<br>
                        <strong>Waktu Submit:</strong> $formattedDate
                    </div>

                    <div style='text-align: center; margin-top: 20px;'>
                        <a href='$loginLink' style='background-color: #1cc88a; color: white; padding: 12px 25px; text-decoration: none; border-radius: 5px; font-weight: bold;'>Periksa Jawaban</a>
                    </div>
                ";

                $mail->Body = self::getEmailTemplate("Siswa Mengumpulkan Tugas", $content);
                $mail->AltBody = "$studentName telah mengumpulkan tugas '$assignmentTitle'.";

                $mail->send();
                $status = 'sent';
            } catch (Exception $e) {
                $error = $mail->ErrorInfo;
            }
        } else {
            $error = "Mailer initialization failed";
        }

        self::logNotification($teacherId, $teacherEmail, 'submission', "Submission: $studentName", $status, $error, 'submission', $submissionId);
        return $status === 'sent';
    }

    /**
     * 4. Notifikasi Enrollment (Siswa Masuk Kelas)
     */
    public static function sendEnrollmentNotification($studentEmail, $studentName, $courseName, $teacherName, $loginLink, $studentId, $courseId)
    {
        $mail = self::getMailer();
        $status = 'failed';
        $error = null;

        if ($mail) {
            try {
                $mail->addAddress($studentEmail, $studentName);
                $subject = "Enrollment: Selamat Datang di $courseName";
                $mail->Subject = $subject;

                $content = "
                    <p>Halo <strong>$studentName</strong>,</p>
                    <p>Anda telah terdaftar ke dalam kelas baru!</p>
                    
                    <div style='background-color: #f8f9fc; padding: 15px; border: 1px solid #ddd; border-radius: 5px; margin: 20px 0; text-align: center;'>
                        <h3 style='margin: 0; color: #4e73df;'>$courseName</h3>
                        <p style='margin: 5px 0 0; color: #666;'>Guru Pengampu: <strong>$teacherName</strong></p>
                    </div>

                    <p>Silakan login untuk melihat materi dan tugas di kelas ini.</p>

                    <div style='text-align: center; margin-top: 20px;'>
                        <a href='$loginLink' style='background-color: #36b9cc; color: white; padding: 12px 25px; text-decoration: none; border-radius: 5px; font-weight: bold;'>Masuk Kelas</a>
                    </div>
                ";

                $mail->Body = self::getEmailTemplate("Anda Terdaftar di Kelas Baru", $content);
                $mail->AltBody = "Anda telah terdaftar di kelas '$courseName' oleh $teacherName.";

                $mail->send();
                $status = 'sent';
            } catch (Exception $e) {
                $error = $mail->ErrorInfo;
            }
        } else {
            $error = "Mailer initialization failed";
        }

        self::logNotification($studentId, $studentEmail, 'enrollment', "Enrollment: $courseName", $status, $error, 'course', $courseId);
        return $status === 'sent';
    }

    /**
     * 5. Notifikasi Deadline Reminder (H-2)
     */
    public static function sendDeadlineReminderNotification($studentEmail, $studentName, $courseName, $assignmentTitle, $dueDate, $loginLink, $studentId, $assignmentId)
    {
        $mail = self::getMailer();
        $status = 'failed';
        $error = null;

        if ($mail) {
            try {
                $mail->addAddress($studentEmail, $studentName);
                $subject = "Reminder: Deadline Tugas Mendekat!";
                $mail->Subject = $subject;

                $formattedDate = date('d M Y H:i', strtotime($dueDate));

                $content = "
                    <p>Halo <strong>$studentName</strong>,</p>
                    <p>Ini adalah pengingat ramah bahwa tenggat waktu untuk tugas berikut sudah dekat:</p>
                    
                    <div style='background-color: #fee2e2; padding: 15px; border-left: 4px solid #e74a3b; margin: 20px 0;'>
                        <strong>Mata Pelajaran:</strong> $courseName<br>
                        <strong>Judul Tugas:</strong> $assignmentTitle<br>
                        <strong>Tenggat Waktu:</strong> <span style='color: #e74a3b; font-weight: bold;'>$formattedDate</span>
                    </div>

                    <p>Mohon segera kumpulkan tugas Anda sebelum terlambat.</p>

                    <div style='text-align: center; margin-top: 20px;'>
                        <a href='$loginLink' style='background-color: #e74a3b; color: white; padding: 12px 25px; text-decoration: none; border-radius: 5px; font-weight: bold;'>Kumpulkan Sekarang</a>
                    </div>
                ";

                $mail->Body = self::getEmailTemplate("Deadline Reminder", $content);
                $mail->AltBody = "Reminder: Tugas '$assignmentTitle' deadline pada $formattedDate.";

                $mail->send();
                $status = 'sent';
            } catch (Exception $e) {
                $error = $mail->ErrorInfo;
            }
        } else {
            $error = "Mailer initialization failed";
        }

        self::logNotification($studentId, $studentEmail, 'deadline_reminder', "Reminder: $assignmentTitle", $status, $error, 'assignment', $assignmentId);
        return $status === 'sent';
    }

    /**
     * 6. OTP Reset Password
     */
    public static function sendOTPEmail($toEmail, $name, $otp, $userId)
    {
        $mail = self::getMailer();
        $status = 'failed';
        $error = null;

        if ($mail) {
            try {
                $mail->addAddress($toEmail, $name);
                $subject = 'Kode OTP Reset Password';
                $mail->Subject = $subject;

                $content = "
                    <p>Halo <strong>$name</strong>,</p>
                    <p>Kami menerima permintaan untuk mereset password akun LMS Anda.</p>
                    <p>Gunakan kode OTP berikut untuk melanjutkan proses reset password:</p>
                    
                    <div style='background-color: #f8f9fc; padding: 20px; text-align: center; border-radius: 10px; margin: 20px 0;'>
                        <span style='font-size: 32px; font-weight: bold; letter-spacing: 5px; color: #4e73df;'>$otp</span>
                    </div>
                    
                    <p style='text-align: center; color: #888;'>Kode ini berlaku selama 10 menit.<br>Jika ini bukan Anda, abaikan email ini.</p>
                ";

                $mail->Body = self::getEmailTemplate("Lupa Password?", $content);
                $mail->AltBody = "Kode OTP Anda: $otp";

                $mail->send();
                $status = 'sent';
            } catch (Exception $e) {
                $error = $mail->ErrorInfo;
            }
        } else {
            $error = "Mailer initialization failed";
        }

        self::logNotification($userId, $toEmail, 'otp', "OTP Reset Password", $status, $error, 'user', $userId);
        return $status === 'sent';
    }

    /**
     * Send Profile Update Confirmation
     */
    public static function sendProfileUpdateNotification($toEmail, $name, $role, $userId)
    {
        $mail = self::getMailer();
        $status = 'failed';
        $error = null;

        if ($mail) {
            try {
                $mail->addAddress($toEmail);
                $mail->Subject = "Profil Berhasil Diperbarui - LMS SMAN 2 Cianjur";

                $roleText = $role === 'student' ? 'Siswa' : 'Guru';
                $content = "
                    <p>Halo <strong>$name</strong>,</p>
                    <p>Profil akun <strong>$roleText</strong> Anda di LMS SMAN 2 Cianjur telah berhasil diperbarui.</p>
                    
                    <div style='background-color: #d4edda; padding: 15px; border-radius: 8px; border-left: 4px solid #28a745; margin: 20px 0;'>
                        <strong style='color: #155724;'>✓ Email baru Anda:</strong><br>
                        <span style='font-size: 16px; color: #155724;'>$toEmail</span>
                    </div>
                    
                    <p style='font-size: 13px; color: #888; margin-top: 20px;'>
                        Jika Anda tidak melakukan perubahan ini, segera hubungi administrator sekolah.
                    </p>
                ";

                $mail->Body = self::getEmailTemplate("Konfirmasi Update Profil", $content);
                $mail->AltBody = "Profil Anda berhasil diperbarui. Email baru: $toEmail";

                $mail->send();
                $status = 'sent';
            } catch (Exception $e) {
                $error = $mail->ErrorInfo;
            }
        } else {
            $error = "Mailer initialization failed";
        }

        self::logNotification($userId, $toEmail, 'profile_update', "Konfirmasi Update Profil", $status, $error, 'user', $userId);
        return $status === 'sent';
    }
}
