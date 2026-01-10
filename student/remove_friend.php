<?php
// Remove Friend Handler
require_once '../includes/auth_check.php';
require_once '../config/database.php';

if (!isStudent() || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit();
}

$current_user_id = $_SESSION['user_id'];
$friend_id = isset($_POST['friend_id']) ? (int) $_POST['friend_id'] : 0;

if ($friend_id) {
    try {
        $stmt = $pdo->prepare("DELETE FROM friendships WHERE (user_id = ? AND friend_id = ?) OR (user_id = ? AND friend_id = ?)");
        $stmt->execute([$current_user_id, $friend_id, $friend_id, $current_user_id]);
        $_SESSION['success'] = "Teman berhasil dihapus!";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Gagal menghapus teman: " . $e->getMessage();
    }
}

header('Location: view_profile.php?user_id=' . $friend_id);
exit();
