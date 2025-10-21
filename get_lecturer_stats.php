<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode([]);
    exit();
}

$lecturer_id = $_SESSION['user_id'];

// Weekly consultations
$stmt = $pdo->prepare("
    SELECT COUNT(*) as count 
    FROM bookings 
    WHERE lecturer_id = ? 
    AND status = 'accepted' 
    AND booking_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)
");
$stmt->execute([$lecturer_id]);
$weekly_consultations = $stmt->fetch()['count'];

// Students helped
$stmt = $pdo->prepare("
    SELECT COUNT(DISTINCT student_id) as count 
    FROM bookings 
    WHERE lecturer_id = ? 
    AND status = 'accepted'
");
$stmt->execute([$lecturer_id]);
$students_helped = $stmt->fetch()['count'];

// Materials uploaded
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM library_materials WHERE lecturer_id = ?");
$stmt->execute([$lecturer_id]);
$materials_uploaded = $stmt->fetch()['count'];

// Recent bookings
$stmt = $pdo->prepare("
    SELECT b.*, u.full_name as student_name 
    FROM bookings b 
    JOIN users u ON b.student_id = u.id 
    WHERE b.lecturer_id = ? 
    ORDER BY b.created_at DESC 
    LIMIT 5
");
$stmt->execute([$lecturer_id]);
$recent_bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Recent messages
$stmt = $pdo->prepare("
    SELECT m.*, u.full_name as student_name,
           TIMESTAMPDIFF(HOUR, m.created_at, NOW()) as hours_ago
    FROM messages m
    JOIN conversations c ON m.conversation_id = c.id
    JOIN users u ON c.student_id = u.id
    WHERE c.lecturer_id = ?
    ORDER BY m.created_at DESC
    LIMIT 5
");
$stmt->execute([$lecturer_id]);
$recent_messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Format time ago
foreach ($recent_messages as &$message) {
    if ($message['hours_ago'] < 1) {
        $message['time_ago'] = 'Just now';
    } elseif ($message['hours_ago'] < 24) {
        $message['time_ago'] = $message['hours_ago'] . ' hours ago';
    } else {
        $message['time_ago'] = floor($message['hours_ago'] / 24) . ' days ago';
    }
}

echo json_encode([
    'weekly_consultations' => $weekly_consultations,
    'students_helped' => $students_helped,
    'materials_uploaded' => $materials_uploaded,
    'recent_bookings' => $recent_bookings,
    'recent_messages' => $recent_messages
]);
?>