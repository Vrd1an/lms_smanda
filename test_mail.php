<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

$mail = new PHPMailer(true);

$mail->SMTPDebug = 2; // supaya tau error detail

try {
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;

    $mail->Username   = 'elmsmand121@gmail.com';
    $mail->Password   = 'ppjtxykegbnpyhwq';

    // gunakan salah satu (TES SATU SATU)

    // *** TEST 1 ***
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    $mail->Port       = 465;

    // *** TEST 2 jika test1 gagal ***
    // $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    // $mail->Port       = 587;

    $mail->setFrom('elmsmanda1212@gmail.com', 'Tes LMS');
    $mail->addAddress('ferdian.akbar1609@gmail.com');

    $mail->isHTML(true);
    $mail->Subject = 'Tes SMTP dari Localhost';
    $mail->Body    = 'Berhasil 🎉 berarti SMTP sudah jalan';

    // BYPASS SSL LOCALHOST (untuk dev saja)
    $mail->SMTPOptions = [
        'ssl' => [
            'verify_peer' => false,
            'verify_peer_name' => false,
            'allow_self_signed' => true
        ]
    ];

    $mail->send();
    echo 'BERHASIL TERKIRIM 🎉';

} catch (Exception $e) {
    echo "GAGAL: {$mail->ErrorInfo}";
}
