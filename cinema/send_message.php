<?php
// send_message.php
header('Content-Type: application/json');
include 'db_connect.php';

// Check if the request is POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Get and clean data
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $message = isset($_POST['message']) ? trim($_POST['message']) : '';

    // Validate that fields are not empty
    if (empty($name) || empty($email) || empty($message)) {
        echo json_encode(['status' => 'error', 'message' => 'All fields are required']);
        exit;
    }

    try {
        // Prepare SQL to insert the message
        // Ensure you have a table named 'messages' with columns: name, email, message
        $sql = "INSERT INTO contact_messages (name, email, message, created_at) VALUES (:name, :email, :message, NOW())";
        $stmt = $pdo->prepare($sql);
        
        $result = $stmt->execute([
            'name' => $name,
            'email' => $email,
            'message' => $message
        ]);

        if ($result) {
            echo json_encode(['status' => 'success', 'message' => 'Message saved successfully']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to save message']);
        }

    } catch (PDOException $e) {
        // Log error and return error message
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method']);
}