<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);
$student_id = $_SESSION['user_id'];
$lecturer_id = $input['lecturer_id'];

$stmt = $pdo->prepare("
    INSERT INTO bookings (student_id, lecturer_id, booking_type, duration, booking_date, booking_time, subject, message) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
");

if ($stmt->execute([
    $student_id, 
    $lecturer_id, 
    $input['booking_type'], 
    $input['duration'], 
    $input['booking_date'], 
    $input['booking_time'], 
    $input['subject'], 
    $input['message']
])) {
    // Create notification for lecturer
    $stmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ?");
    $stmt->execute([$student_id]);
    $student = $stmt->fetch();
    
    $stmt = $pdo->prepare("
        INSERT INTO notifications (user_id, title, message, type) 
        VALUES (?, 'New Booking Request', ?, 'booking')
    ");
    $stmt->execute([$lecturer_id, "New booking request from {$student['full_name']} for {$input['subject']}"]);
    
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to submit booking']);
}
?>