<?php
session_start();
require_once 'db_config.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

header('Content-Type: application/json');
$user_id = $_SESSION['user_id'];

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        if (isset($_GET['category']) && isset($_GET['period'])) {
            // Get spending data for specific budget
            $category = filter_input(INPUT_GET, 'category', FILTER_SANITIZE_STRING);
            $period = filter_input(INPUT_GET, 'period', FILTER_SANITIZE_STRING);
            
            $sql = "SELECT COALESCE(SUM(amount), 0) as spent 
                    FROM transactions 
                    WHERE user_id = ? AND category = ? 
                    AND DATE(transaction_date) BETWEEN 
                        CASE ? 
                            WHEN 'weekly' THEN DATE_SUB(CURDATE(), INTERVAL 1 WEEK) 
                            ELSE DATE_SUB(CURDATE(), INTERVAL 1 MONTH) 
                        END 
                        AND CURDATE()";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$user_id, $category, $period]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            echo json_encode(['spent' => $result['spent']]);
        } else {
            // Get all budgets (modified to include remaining_amount)
            $sql = "SELECT budget_id, category, limit_amount, remaining_amount, period 
                    FROM budgets 
                    WHERE user_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$user_id]);
            $budgets = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($budgets);
        }
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = file_get_contents('php://input');
        $data = json_decode($input, true);
        
        // Validate required fields
        $required = ['category', 'limit_amount', 'period'];
        $missing = array_diff($required, array_keys($data));
        if (!empty($missing)) {
            http_response_code(400);
            echo json_encode(['error' => 'Missing fields: ' . implode(', ', $missing)]);
            exit;
        }
        
        // Sanitize and validate inputs
        $category = trim($data['category']);
        $limit_amount = (float)$data['limit_amount'];
        $period = in_array(strtolower($data['period']), ['weekly', 'monthly']) 
                    ? strtolower($data['period']) 
                    : 'monthly';
        
        try {
            // Check for existing budget first
            $checkStmt = $conn->prepare("
                SELECT COUNT(*) 
                FROM budgets 
                WHERE user_id = ? 
                  AND LOWER(category) = LOWER(?)
                  AND period = ?
            ");
            $checkStmt->execute([$user_id, $category, $period]);
            $exists = $checkStmt->fetchColumn();
            
            if ($exists > 0) {
                http_response_code(400);
                echo json_encode(['error' => 'Budget already exists for this category and period']);
                exit;
            }
            
            if ($limit_amount <= 0) {
                http_response_code(400);
                echo json_encode(['error' => 'Budget limit must be positive']);
                exit;
            }
            
            // Insert new budget
            $insertStmt = $conn->prepare("
                INSERT INTO budgets (user_id, category, limit_amount, period, remaining_amount)
                VALUES (?, ?, ?, ?, ?)
            ");
            $success = $insertStmt->execute([
                $user_id, 
                $category, 
                $limit_amount, 
                $period, 
                $limit_amount  // Set remaining_amount = limit_amount initially
            ]);
            
            if ($success && $insertStmt->rowCount() > 0) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Budget added successfully',
                    'budget_id' => $conn->lastInsertId()
                ]);
            } else {
                throw new PDOException('Failed to insert budget');
            }
        } catch (PDOException $e) {
            error_log("Budget creation error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                'error' => 'Failed to add budget',
                'details' => $e->getMessage()
            ]);
        }
    } else {
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
