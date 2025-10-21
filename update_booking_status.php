<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false]);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);
$booking_id = $input['booking_id'];
$status = $input['status'];

$stmt = $pdo->prepare("UPDATE bookings SET status = ? WHERE id = ?");
if ($stmt->execute([$status, $booking_id])) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false]);
}
?>