<?php 
require_once 'db_config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get and trim form data
    $name = trim($_POST["name"]);
    $email = trim($_POST["email"]);
    $phone = trim($_POST["phone"]);
    $password = trim($_POST["password"]);
    $confirm_password = trim($_POST["confirm-password"]);

    // Basic input validation
    if (empty($name) || empty($email) || empty($password) || empty($confirm_password)) {
        echo json_encode(['error' => 'All fields are required']);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['error' => 'Invalid email format']);
        exit;
    }

    if (strlen($password) < 6) {
        echo json_encode(['error' => 'Password must be at least 6 characters long']);
        exit;
    }

    if ($password !== $confirm_password) {
        echo json_encode(['error' => 'Passwords do not match']);
        exit;
    }

    // Check if email already exists (using PDO)
    try {
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = :email");
        $stmt->bindParam(':email', $email);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            echo json_encode(['error' => 'Email already exists']);
            exit;
        }
    } catch (PDOException $e) {
        echo json_encode(['error' => 'Error checking email: ' . $e->getMessage()]);
        exit;
    }

    // Hash the password for storage
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Insert new user into the database using PDO
    try {
        $insert_stmt = $conn->prepare("INSERT INTO users (name, email, phone, password_hash) VALUES (:name, :email, :phone, :password)");
        $insert_stmt->bindParam(':name', $name);
        $insert_stmt->bindParam(':email', $email);
        $insert_stmt->bindParam(':phone', $phone);
        $insert_stmt->bindParam(':password', $hashed_password);

        if ($insert_stmt->execute()) {
            echo json_encode(['success' => 'Registration successful! Redirecting to sign in...']);
        } else {
            echo json_encode(['error' => 'Registration failed. Please try again later.']);
        }
    } catch (PDOException $e) {
        echo json_encode(['error' => 'Error during registration: ' . $e->getMessage()]);
    }
} else {
    // If accessed directly without POST request
    http_response_code(405); // Method Not Allowed
    echo json_encode(['error' => 'Invalid request method']);
}
?>
