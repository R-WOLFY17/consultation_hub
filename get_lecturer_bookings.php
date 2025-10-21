<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode([]);
    exit();
}

$lecturer_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT b.*, u.full_name as student_name 
    FROM bookings b 
    JOIN users u ON b.student_id = u.id 
    WHERE b.lecturer_id = ? 
    AND b.status = 'pending'
    ORDER BY b.created_at DESC
");
$stmt->execute([$lecturer_id]);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($bookings);
?>