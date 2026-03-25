<?php
require_once 'config.php';
session_start();
$conn = Database::getConnection();


if (!isset($_SESSION['salon_id'])) {
    http_response_code(401);
    Database::sendJSON([
        'success' => false, 
        'error' => 'Unauthorized'
    ]);
    exit;
}

if (!isset($_FILES['payment_proof'])) {
    http_response_code(400);
    Database::sendJSON([
        'success' => false, 
        'error' => 'No file uploaded'
    ]);
    exit;
}

try {
    $file = $_FILES['payment_proof'];
    $fileName = uniqid() . '_' . basename($file['name']);
    $uploadDir = 'uploads/payment_proofs/';
    
    // Create directory if it doesn't exist
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    $uploadPath = $uploadDir . $fileName;
    
    // Check file type
    $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];
    if (!in_array($file['type'], $allowedTypes)) {
        throw new Exception('Invalid file type. Only JPG, JPEG and PNG are allowed.');
    }
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
        Database::sendJSON([
            'success' => true,
            'file_url' => $uploadPath
        ]);
    } else {
        throw new Exception('Failed to upload file');
    }
    
} catch(Exception $e) {
    http_response_code(500);
    Database::sendJSON([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>