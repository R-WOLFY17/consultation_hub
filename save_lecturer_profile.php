<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Not logged in']);
    exit();
}

$user_id = $_SESSION['user_id'];
$full_name = $_POST['full_name'];
$email = $_POST['email'];
$phone = $_POST['phone'];
$specialization = $_POST['specialization'];
$office_location = $_POST['office_location'];
$bio = $_POST['bio'];

// Handle file upload
$profile_photo = null;
if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === 0) {
    $upload_dir = 'uploads/profiles/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $file_extension = pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION);
    $filename = 'profile_' . $user_id . '_' . time() . '.' . $file_extension;
    $target_path = $upload_dir . $filename;
    
    if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $target_path)) {
        $profile_photo = $target_path;
    }
}

$stmt = $pdo->prepare("
    UPDATE users 
    SET full_name = ?, email = ?, phone = ?, specialization = ?, 
        office_location = ?, bio = ?, profile_photo = ?, profile_completed = TRUE 
    WHERE id = ? AND role = 'lecturer'
");

if ($stmt->execute([$full_name, $email, $phone, $specialization, $office_location, $bio, $profile_photo, $user_id])) {
    $_SESSION['full_name'] = $full_name;
    $_SESSION['email'] = $email;
    echo json_encode(['status' => 'success', 'message' => 'Profile saved successfully']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Failed to save profile']);
}
?>