<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode([]);
    exit();
}

$stmt = $pdo->prepare("
    SELECT id, full_name, email, profile_photo, specialization, consultation_status 
    FROM users 
    WHERE role = 'lecturer' 
    ORDER BY full_name
");
$stmt->execute();
$lecturers = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($lecturers);
?>