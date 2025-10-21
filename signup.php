<?php
session_start();
require_once 'db_connect.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $full_name        = trim($_POST['username']);
    $email            = trim($_POST['email']);
    $plainPassword    = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role             = $_POST['role']; // Added role selection

    // Validate role
    if (!in_array($role, ['student', 'lecturer'])) {
        echo "<script>alert('Please select a valid role!'); window.history.back();</script>";
        exit();
    }

    // Check password match
    if ($plainPassword !== $confirm_password) {
        echo "<script>alert('Passwords do not match!'); window.history.back();</script>";
        exit();
    }

    // Validate password strength
    if (strlen($plainPassword) < 6) {
        echo "<script>alert('Password must be at least 6 characters long!'); window.history.back();</script>";
        exit();
    }

    // Check if email already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    
    if ($stmt->fetch()) {
        echo "<script>alert('Email already registered! Please log in.'); window.location='login.html';</script>";
        exit();
    }

    // Hash the password
    $hashedPassword = password_hash($plainPassword, PASSWORD_DEFAULT);
    
    // Set consultation status (only for lecturers)
    $consultationStatus = ($role === 'lecturer') ? 1 : 0;

    // Insert new user
    $stmt = $pdo->prepare("
        INSERT INTO users (full_name, email, password_hash, role, profile_completed, consultation_status) 
        VALUES (?, ?, ?, ?, FALSE, ?)
    ");
    
    if ($stmt->execute([$full_name, $email, $hashedPassword, $role, $consultationStatus])) {
        echo "<script>alert('Account created successfully! Please log in.'); window.location='login.html';</script>";
    } else {
        echo "<script>alert('Error creating account. Please try again.'); window.history.back();</script>";
    }
}
?>