<?php

require __DIR__ . '/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$mail = new PHPMailer(true);

$mail->SMTPDebug = 2;

try {
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;

    // EMAIL DAN APP PASSWORD
    $mail->Username = 'elmsmanda121@gmail.com';
    $mail->Password = 'zdvcvzjszecpudyt';

    // PORT + ENKRIPSI
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS; // 465
    $mail->Port = 587;

    // PENTING: samakan dengan username Gmail
    $mail->setFrom('elmsmanda121@gmail.com', 'Tes LMS');

    $mail->addAddress('ferdian.akbar1609@gmail.com');

    $mail->isHTML(true);
    $mail->Subject = 'Tes SMTP Gmail + Composer';
    $mail->Body = 'Kalau email ini sampai, berarti SMTP kamu berhasil 🎉';

    $mail->send();
    echo 'BERHASIL TERKIRIM 🎉';

} catch (Exception $e) {
    echo "GAGAL: {$mail->ErrorInfo}";
}
