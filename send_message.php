<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

$user_id = $_SESSION['user_id'];
$conversation_id = $_POST['conversation_id'];
$message = $_POST['message'];

$stmt = $pdo->prepare("
    INSERT INTO messages (conversation_id, sender_id, message) 
    VALUES (?, ?, ?)
");

if ($stmt->execute([$conversation_id, $user_id, $message])) {
    // Update conversation last message
    $stmt = $pdo->prepare("
        UPDATE conversations 
        SET last_message = ?, last_message_at = NOW() 
        WHERE id = ?
    ");
    $stmt->execute([$message, $conversation_id]);
    
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to send message']);
}
?>