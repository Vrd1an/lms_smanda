<?php
// Cancel Friend Request Handler
require_once '../includes/auth_check.php';
require_once '../config/database.php';

if (!isStudent()) {
    header('Location: ../login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['friend_id'])) {
    $current_user_id = $_SESSION['user_id'];
    $friend_id = (int) $_POST['friend_id'];

    try {
        // Delete pending friend request (only if current user is the sender)
        $stmt = $pdo->prepare("
            DELETE FROM friendships 
            WHERE user_id = ? AND friend_id = ? AND status = 'pending'
        ");
        $stmt->execute([$current_user_id, $friend_id]);

        $_SESSION['success'] = "Friend request dibatalkan";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Gagal membatalkan request";
    }
}

// Redirect back
header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'search_users.php'));
exit();
?>