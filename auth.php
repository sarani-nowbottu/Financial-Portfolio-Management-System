<?php
require_once 'db_config.php';

function registerUser($name, $email, $phone, $password) {
    global $conn;
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users (name, email, phone, password_hash) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $name, $email, $phone, $hashedPassword);
    if ($stmt->execute()) {
        return $conn->insert_id; // Return the new user ID
    } else {
        return false;
    }
    $stmt->close();
}

function loginUser($email, $password) {
    global $conn;
    $stmt = $conn->prepare("SELECT user_id, password_hash FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 1) {
        $row = $result->fetch_assoc();
        if (password_verify($password, $row['password_hash'])) {
            return $row['user_id']; // Return the user ID on successful login
        }
    }
    return false; // Login failed
    $stmt->close();
}

// Start session (you'll need this on pages that require login)
session_start();

// Example usage (you'd typically handle this in specific API endpoints)
// if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) { ... }
// if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) { ... }
?>