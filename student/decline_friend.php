<?php
// Decline Friend Request Handler
require_once '../includes/auth_check.php';
require_once '../config/database.php';

if (!isStudent() || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: friends.php');
    exit();
}

$friendship_id = isset($_POST['friendship_id']) ? (int) $_POST['friendship_id'] : 0;

if ($friendship_id) {
    try {
        $stmt = $pdo->prepare("DELETE FROM friendships WHERE id = ? AND friend_id = ?");
        $stmt->execute([$friendship_id, $_SESSION['user_id']]);
        $_SESSION['success'] = "Friend request declined!";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
}

header('Location: friends.php');
exit();
