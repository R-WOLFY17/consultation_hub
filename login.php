<?php
session_start();
require_once 'db_connect.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST['email']);
    $plainPassword = $_POST['password'];
    $role = $_POST['role']; // Added role selection

    // Check if user exists
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = ?");
    $stmt->execute([$email, $role]);
    $user = $stmt->fetch();

    if ($user) {
        // Verify password correctly
        if (password_verify($plainPassword, $user['password_hash'])) {
            // ✅ Start secure session
            session_regenerate_id(true);
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['email']     = $user['email'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role']      = $user['role'];

            // ✅ Redirect based on role
            if ($user['role'] === 'student') {
                header("Location: student.php");
            } else {
                header("Location: lecturer.php");
            }
            exit();
        } else {
            echo "<script>alert('Incorrect password!'); window.location='login.html';</script>";
            exit();
        }
    } else {
        // Create demo accounts if they don't exist
        createDemoAccounts();
        
        // Try login again with demo accounts
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = ?");
        $stmt->execute([$email, $role]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($plainPassword, $user['password_hash'])) {
            // ✅ Start secure session
            session_regenerate_id(true);
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['email']     = $user['email'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role']      = $user['role'];

            // ✅ Redirect based on role
            if ($user['role'] === 'student') {
                header("Location: student.php");
            } else {
                header("Location: lecturer.php");
            }
            exit();
        } else {
            echo "<script>alert('No account found with that email and role.'); window.location='login.html';</script>";
            exit();
        }
    }
}


?>