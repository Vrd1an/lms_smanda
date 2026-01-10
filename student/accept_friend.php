<?php
// Accept Friend Request Handler
require_once '../includes/auth_check.php';
require_once '../config/database.php';
require_once '../includes/NotificationHelper.php';

if (!isStudent() || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: friends.php');
    exit();
}

$friendship_id = isset($_POST['friendship_id']) ? (int) $_POST['friendship_id'] : 0;

if ($friendship_id) {
    try {
        // Get friendship details for notification
        $stmt = $pdo->prepare("SELECT user_id FROM friendships WHERE id = ? AND friend_id = ?");
        $stmt->execute([$friendship_id, $_SESSION['user_id']]);
        $friendship = $stmt->fetch();

        if ($friendship) {
            // Accept friend request
            $stmt = $pdo->prepare("UPDATE friendships SET status = 'accepted' WHERE id = ?");
            $stmt->execute([$friendship_id]);

            // Send email notification to requester
            NotificationHelper::init($pdo);
            NotificationHelper::notifyFriendAccepted($friendship['user_id'], $_SESSION['user_id']);

            $_SESSION['success'] = "Friend request accepted!";
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
}

header('Location: friends.php');
exit();
