<?php
require_once 'db_config.php';
session_start(); // Start the session

// Enable all error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set default timezone (important for date/time functions)
date_default_timezone_set('UTC'); // Or your preferred timezone

// Function to safely get POST data
function get_post_data($key, $default = "") {
    return isset($_POST[$key]) ? trim($_POST[$key]) : $default;
}

// Function to send JSON responses and exit
function send_json_response($data, $http_code = 200) {
    http_response_code($http_code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}


if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = get_post_data("email");
    $password = get_post_data("password");

    if (empty($email) || empty($password)) {
        send_json_response(['error' => 'Email and password are required'], 400);
    }

    try {
        // Retrieve user data based on email
        // Use PDO's prepared statements:
        $stmt = $conn->prepare("SELECT user_id, password_hash FROM users WHERE email = ?");
        if (!$stmt) {
            error_log("Signin: Prepare failed: (" . $conn->errorCode() . ") " . print_r($conn->errorInfo(), true));
            send_json_response(['error' => 'Database error: Prepare failed'], 500);
        }

        if (!$stmt->execute([$email])) { // Execute with an array of parameters
            error_log("Signin: Execute failed: (" . $stmt->errorCode() . ") " . print_r($stmt->errorInfo(), true));
            send_json_response(['error' => 'Database error: Execute failed'], 500);
        }

        $result = $stmt->fetchAll(PDO::FETCH_ASSOC); // Fetch all results

        if (count($result) == 1) {
            $row = $result[0]; // Access the first row
            if (password_verify($password, $row["password_hash"])) {
                // Password is correct, log in the user
                $_SESSION["user_id"] = $row["user_id"];
                send_json_response(['success' => 'Sign in successful! Redirecting to dashboard...']);
            } else {
                // Incorrect password
                send_json_response(['error' => 'Incorrect password'], 401); // Use 401 for authentication failures
            }
        } else {
            // User not found or multiple users found (unexpected)
            send_json_response(['error' => 'Invalid email or password'], 401);
        }

    } catch (PDOException $e) {
        error_log("Signin: PDOException: " . $e->getMessage());
        send_json_response(['error' => 'Database error: ' . $e->getMessage()], 500);
    }

} else {
    send_json_response(['error' => 'Invalid request method'], 405); // Method Not Allowed
}
?>