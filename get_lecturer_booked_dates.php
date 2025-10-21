<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode([]);
    exit();
}

$lecturer_id = $_SESSION['user_id'];
$year = $_GET['year'] ?? date('Y');
$month = $_GET['month'] ?? date('m');

// Get accepted bookings for this lecturer in the specified month
$stmt = $pdo->prepare("
    SELECT booking_date 
    FROM bookings 
    WHERE lecturer_id = ? 
    AND status = 'accepted'
    AND YEAR(booking_date) = ? 
    AND MONTH(booking_date) = ?
    ORDER BY booking_date
");

$stmt->execute([$lecturer_id, $year, $month]);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Extract just the day numbers for the calendar
$bookedDays = [];
foreach ($bookings as $booking) {
    $day = date('j', strtotime($booking['booking_date']));
    $bookedDays[] = (int)$day;
}

// Remove duplicates and return
$bookedDays = array_unique($bookedDays);
echo json_encode($bookedDays);
?>