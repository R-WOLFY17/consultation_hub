<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Not logged in']);
    exit();
}

$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT profile_completed FROM users WHERE id = ? AND role = 'lecturer'");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

echo json_encode(['status' => $user['profile_completed'] ? 'completed' : 'incomplete']);
?>