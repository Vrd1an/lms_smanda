<?php
session_start();
require_once 'config/database.php';
// require_once 'includes/EmailHelper.php'; // Removed for now

$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Logic dikosongkan untuk reset fitur email step-by-step
    $error_message = "Fitur lupa password sedang dalam perbaikan/maintenance.";
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - LMS SMAN 2 Cianjur</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light d-flex align-items-center justify-content-center vh-100">
    <div class="card p-4 shadow text-center" style="max-width: 400px;">
        <h3>Fitur Dalam Perbaikan</h3>
        <p>Fitur lupa password sedang kami atur ulang. Silakan hubungi admin jika Anda lupa password.</p>
        <a href="login.php" class="btn btn-primary">Kembali ke Login</a>
    </div>
</body>

</html>