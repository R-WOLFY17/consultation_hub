<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode([]);
    exit();
}

$lecturer_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT c.id as conversation_id, u.id as student_id, u.full_name as student_name, 
           c.last_message, c.last_message_at
    FROM conversations c
    JOIN users u ON c.student_id = u.id
    WHERE c.lecturer_id = ?
    ORDER BY c.last_message_at DESC
");
$stmt->execute([$lecturer_id]);
$chats = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($chats);
?>