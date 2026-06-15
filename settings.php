<?php
require_once '../db_config.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Not logged in']);
    exit;
}
$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = basename($_SERVER['REQUEST_URI']); // Get the last part of the URL

    if ($action === 'profile') {
        $data = json_decode(file_get_contents('php://input'), true);
        if (isset($data['name'], $data['phone'])) {
            $name = trim($data['name']);
            $phone = trim($data['phone']);

            if (empty($name)) {
                http_response_code(400);
                echo json_encode(['error' => 'Name cannot be empty']);
                exit;
            }

            $sql = "UPDATE users SET name = ?, phone = ? WHERE user_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssi", $name, $phone, $user_id);
            if ($stmt->execute()) {
                echo json_encode(['message' => 'Profile updated successfully']);
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Failed to update profile']);
            }
            $stmt->close();
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Missing required fields']);
        }
    } elseif ($action === 'password') {
        $data = json_decode(file_get_contents('php://input'), true);
        if (isset($data['current_password'], $data['new_password'], $data['confirm_password'])) {
            $currentPassword = $data['current_password'];
            $newPassword = $data['new_password'];
            $confirmPassword = $data['confirm_password'];

            if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
                http_response_code(400);
                echo json_encode(['error' => 'All password fields are required']);
                exit;
            }

            if ($newPassword !== $confirmPassword) {
                http_response_code(400);
                echo json_encode(['error' => 'New password and confirm password do not match']);
                exit;
            }

            if (strlen($newPassword) < 6) {
                http_response_code(400);
                echo json_encode(['error' => 'New password must be at least 6 characters long']);
                exit;
            }

            $sql = "SELECT password_hash FROM users WHERE user_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 1) {
                $row = $result->fetch_assoc();
                if (password_verify($currentPassword, $row['password_hash'])) {
                    $hashedNewPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                    $updateSql = "UPDATE users SET password_hash = ? WHERE user_id = ?";
                    $updateStmt = $conn->prepare($updateSql);
                    $updateStmt->bind_param("si", $hashedNewPassword, $user_id);
                    if ($updateStmt->execute()) {
                        echo json_encode(['message' => 'Password updated successfully']);
                    } else {
                        http_response_code(500);
                        echo json_encode(['error' => 'Failed to update password']);
                    }
                    $updateStmt->close();
                } else {
                    http_response_code(400);
                    echo json_encode(['error' => 'Incorrect current password']);
                }
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'User not found']);
            }
            $stmt->close();
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Missing password fields']);
        }
    } elseif ($action === 'currency') {
        $data = json_decode(file_get_contents('php://input'), true);
        if (isset($data['default_currency'])) {
            $currency = trim(strtoupper($data['default_currency'])); // Store currency in uppercase

            if (empty($currency)) {
                http_response_code(400);
                echo json_encode(['error' => 'Currency cannot be empty']);
                exit;
            }

            // Basic validation for currency format (you might want more robust validation)
            if (!preg_match('/^[A-Z]{3}$/', $currency)) {
                http_response_code(400);
                echo json_encode(['error' => 'Invalid currency format (e.g., USD, EUR, INR)']);
                exit;
            }

            $sql = "UPDATE users SET default_currency = ? WHERE user_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("si", $currency, $user_id);
            if ($stmt->execute()) {
                echo json_encode(['message' => 'Currency updated successfully']);
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Failed to update currency']);
            }
            $stmt->close();
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Missing currency field']);
        }
    } elseif ($action === 'notifications') {
        $data = json_decode(file_get_contents('php://input'), true);
        if (isset($data['email_notifications'], $data['push_notifications'])) {
            $email_notify = isset($data['email_notifications']) && $data['email_notifications'] === 'true' ? 1 : 0;
            $push_notify = isset($data['push_notifications']) && $data['push_notifications'] === 'true' ? 1 : 0;

            $sql = "UPDATE users SET email_notifications = ?, push_notifications = ? WHERE user_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iii", $email_notify, $push_notify, $user_id);
            if ($stmt->execute()) {
                echo json_encode(['message' => 'Notification settings updated successfully']);
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Failed to update notification settings']);
            }
            $stmt->close();
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Missing notification fields']);
        }
    } elseif ($action === 'export_data') {
        // Implement data export logic (e.g., CSV, JSON)
        // This would typically involve querying the database and formatting the output
        // For a basic example, let's just return a message
        echo json_encode(['message' => 'Data export initiated (implementation pending)']);
    } elseif ($action === 'delete_account') {
        // Implement account deletion logic
        // This is a critical operation, ensure proper confirmation on the client-side
        // and consider data backups or irreversible consequences.
        // For a basic example, let's just return a message
        $sql = "DELETE FROM users WHERE user_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
        if ($stmt->execute()) {
            // Optionally clear session and redirect to logout/homepage
            session_destroy();
            echo json_encode(['message' => 'Account deleted successfully']);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to delete account']);
        }
        $stmt->close();
    } else {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid settings action']);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Handle GET requests to fetch user settings data for pre-filling forms
    $sql = "SELECT name, email, phone, default_currency, email_notifications, push_notifications FROM users WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $settings = $result->fetch_assoc();
        echo json_encode($settings);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'User settings not found']);
    }
    $stmt->close();
} else {
    http_response_code(405); // Method Not Allowed
    echo json_encode(['error' => 'Only GET and POST requests are allowed for this endpoint']);
}

$conn->close();
?>