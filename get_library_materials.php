<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode([]);
    exit();
}

$stmt = $pdo->prepare("
    SELECT lm.*, u.full_name as lecturer_name 
    FROM library_materials lm 
    JOIN users u ON lm.lecturer_id = u.id 
    ORDER BY lm.uploaded_at DESC
");
$stmt->execute();
$materials = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($materials);
?>