<?php
require_once 'config.php';
header('Content-Type: application/json');



try {
    $pdo = Database::getPDO();
   
} catch(PDOException $e) {
    error_log("Database connection error: " . $e->getMessage());
    Database::sendJSON(['success' => false, 'message' => 'Lỗi kết nối database']);
    exit;
}

// Log input để debug
error_log("Raw input: " . file_get_contents('php://input'));
error_log("POST data: " . print_r($_POST, true));

// Lấy dữ liệu từ POST
$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';

// Log cleaned data
error_log("Cleaned email: " . $email);
error_log("Cleaned phone: " . $phone);

// Validate input
if (empty($email) || empty($phone)) {
    Database::sendJSON(['success' => false, 'message' => 'Vui lòng điền đầy đủ thông tin']);
    exit;
}

try {
    // Prepare statement với binding parameters
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM customers WHERE email = :email AND phone = :phone");
    $stmt->bindParam(':email', $email, PDO::PARAM_STR);
    $stmt->bindParam(':phone', $phone, PDO::PARAM_STR);
    $stmt->execute();
    
    $count = $stmt->fetchColumn();
    
    // Log result
    error_log("Query result count: " . $count);
    
    if ($count > 0) {
        Database::sendJSON(['success' => true, 'message' => 'Xác thực thành công']);
    } else {
        Database::sendJSON(['success' => false, 'message' => 'Email hoặc số điện thoại không chính xác']);
    }
} catch(PDOException $e) {
    error_log("Database query error: " . $e->getMessage());
    Database::sendJSON(['success' => false, 'message' => 'Lỗi xác thực thông tin']);
}
?>