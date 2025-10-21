<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false]);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);
$student_id = $_SESSION['user_id'];
$lecturer_id = $input['lecturer_id'];

// Check if conversation already exists
$stmt = $pdo->prepare("
    SELECT c.id, u.full_name as lecturer_name 
    FROM conversations c 
    JOIN users u ON c.lecturer_id = u.id 
    WHERE c.student_id = ? AND c.lecturer_id = ?
");
$stmt->execute([$student_id, $lecturer_id]);
$conversation = $stmt->fetch();

if (!$conversation) {
    // Create new conversation
    $stmt = $pdo->prepare("
        INSERT INTO conversations (student_id, lecturer_id) 
        VALUES (?, ?)
    ");
    $stmt->execute([$student_id, $lecturer_id]);
    $conversation_id = $pdo->lastInsertId();
    
    // Get lecturer name
    $stmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ?");
    $stmt->execute([$lecturer_id]);
    $lecturer = $stmt->fetch();
    
    echo json_encode([
        'success' => true,
        'conversation_id' => $conversation_id,
        'lecturer_name' => $lecturer['full_name']
    ]);
} else {
    echo json_encode([
        'success' => true,
        'conversation_id' => $conversation['id'],
        'lecturer_name' => $conversation['lecturer_name']
    ]);
}
?>