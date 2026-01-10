<?php
// Add Friend Handler
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/NotificationHelper.php';

if (!isStudent() || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit();
}

$current_user_id = $_SESSION['user_id'];
$friend_id = isset($_POST['friend_id']) ? (int) $_POST['friend_id'] : 0;

if ($friend_id && $friend_id != $current_user_id) {
    try {
        // Check if already exists
        $stmt = $pdo->prepare("SELECT id FROM friendships WHERE (user_id = ? AND friend_id = ?) OR (user_id = ? AND friend_id = ?)");
        $stmt->execute([$current_user_id, $friend_id, $friend_id, $current_user_id]);

        if (!$stmt->fetch()) {
            // Create friendship request
            $stmt = $pdo->prepare("INSERT INTO friendships (user_id, friend_id, status) VALUES (?, ?, 'pending')");
            $stmt->execute([$current_user_id, $friend_id]);

            // Send email notification
            NotificationHelper::init($pdo);
            NotificationHelper::notifyFriendRequest($friend_id, $current_user_id);
            $_SESSION['success'] = "Friend request terkirim!";
        } else {
            $_SESSION['error'] = "Friend request sudah ada!";
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Gagal menambah teman: " . $e->getMessage();
    }
}

header('Location: view_profile.php?user_id=' . $friend_id);
exit();
