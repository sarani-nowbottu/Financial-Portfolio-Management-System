<?php
        $host = "localhost"; 
        $dbname = "finance"; 
        $user = "root";  
        $password = "Harsha";  
        
        try {
            $conn = new PDO("mysql:host=$host;dbname=$dbname", $user, $password);
            $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException $e) {
            http_response_code(500);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'DB connection failed: ' . $e->getMessage()]);
            exit;
        }
?>