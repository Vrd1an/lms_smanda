<?php
// AJAX endpoint for fetching messages
require_once '../includes/auth_check.php';
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isStudent()) {
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$current_user_id = $_SESSION['user_id'];
$friend_id = isset($_GET['friend_id']) ? (int) $_GET['friend_id'] : 0;
$last_message_id = isset($_GET['last_id']) ? (int) $_GET['last_id'] : 0;

// Verify friendship
$stmt = $pdo->prepare("
    SELECT 1 FROM friendships 
    WHERE ((user_id = ? AND friend_id = ?) OR (user_id = ? AND friend_id = ?)) 
    AND status = 'accepted'
");
$stmt->execute([$current_user_id, $friend_id, $friend_id, $current_user_id]);
if (!$stmt->fetch()) {
    echo json_encode(['error' => 'Not friends']);
    exit();
}

// Get new messages since last_message_id
$stmt = $pdo->prepare("
    SELECT m.*, u.full_name as sender_name 
    FROM messages m
    JOIN users u ON u.id = m.sender_id
    WHERE ((m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?))
      AND m.id > ?
    ORDER BY m.created_at ASC
");
$stmt->execute([$current_user_id, $friend_id, $friend_id, $current_user_id, $last_message_id]);
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Mark received messages as read
if (!empty($messages)) {
    $stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE receiver_id = ? AND sender_id = ? AND id > ?");
    $stmt->execute([$current_user_id, $friend_id, $last_message_id]);
}

echo json_encode(['messages' => $messages]);
?>