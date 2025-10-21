<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

$lecturer_id = $_SESSION['user_id'];

if (!isset($_FILES['file']) || $_FILES['file']['error'] !== 0) {
    echo json_encode(['success' => false, 'message' => 'No file uploaded']);
    exit();
}

$upload_dir = 'uploads/materials/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

$file = $_FILES['file'];
$file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
$filename = 'material_' . $lecturer_id . '_' . time() . '.' . $file_extension;
$target_path = $upload_dir . $filename;

if (move_uploaded_file($file['tmp_name'], $target_path)) {
    $title = $_POST['title'] ?? $file['name'];
    $description = $_POST['description'] ?? '';
    $file_type = $file_extension;
    $file_size = round($file['size'] / 1024, 2); // KB
    
    $stmt = $pdo->prepare("
        INSERT INTO library_materials (lecturer_id, title, description, file_path, file_type, file_size) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    
    if ($stmt->execute([$lecturer_id, $title, $description, $target_path, $file_type, $file_size])) {
        $material_id = $pdo->lastInsertId();
        
        // Get lecturer name for notification
        $stmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ?");
        $stmt->execute([$lecturer_id]);
        $lecturer = $stmt->fetch();
        
        // Create notifications for ALL students
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, title, message, type) 
            SELECT id, 'New Study Material', ?, 'material' 
            FROM users WHERE role = 'student'
        ");
        $notification_message = "New material '{$title}' uploaded by {$lecturer['full_name']}";
        $stmt->execute([$notification_message]);
        
        echo json_encode([
            'success' => true,
            'material' => [
                'id' => $material_id,
                'title' => $title,
                'description' => $description,
                'file_path' => $target_path,
                'file_type' => $file_type,
                'file_size' => $file_size,
                'uploaded_at' => date('Y-m-d H:i:s')
            ]
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to save material to database']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to upload file']);
}
?>