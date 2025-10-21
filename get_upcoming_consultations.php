<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode([]);
    exit();
}

$lecturer_id = $_SESSION['user_id'];

// Get upcoming accepted bookings
$stmt = $pdo->prepare("
    SELECT b.*, u.full_name as student_name 
    FROM bookings b 
    JOIN users u ON b.student_id = u.id 
    WHERE b.lecturer_id = ? 
    AND b.status = 'accepted'
    AND (b.booking_date > CURDATE() OR (b.booking_date = CURDATE() AND b.booking_time > CURTIME()))
    ORDER BY b.booking_date ASC, b.booking_time ASC
    LIMIT 10
");

$stmt->execute([$lecturer_id]);
$consultations = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($consultations);
?>