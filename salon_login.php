<?php
require_once 'config.php';
session_start();



header('Content-Type: application/json');

try {
    $pdo = Database::getPDO();
   
} catch(PDOException $e) {
    Database::sendJSON([
        'success' => false, 
        'message' => 'Lỗi kết nối database'
    ]);
    exit;
}

// Nhận dữ liệu từ request
$data = json_decode(file_get_contents('php://input'), true);
$verificationCode = $data['verificationCode'] ?? '';
$password = $data['password'] ?? '';

// Kiểm tra xem có dữ liệu được gửi lên không
if (empty($verificationCode) || empty($password)) {
    Database::sendJSON([
        'success' => false,
        'message' => 'Vui lòng nhập đầy đủ thông tin'
    ]);
    exit;
}

// Kiểm tra đăng nhập
try {
    $stmt = $pdo->prepare("SELECT * FROM salons WHERE verification_code = ?");
    $stmt->execute([$verificationCode]);
    $salon = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($salon && password_verify($password, $salon['password'])) {
        // Đăng nhập thành công - Thiết lập session
        $_SESSION['salon_id'] = $salon['id'];
        $_SESSION['salon_name'] = $salon['name'];
        $_SESSION['verification_code'] = $salon['verification_code'];
        $_SESSION['logged_in'] = true;
        
        // Trả về response thành công
        Database::sendJSON([
            'success' => true,
            'message' => 'Đăng nhập thành công',
            'salonName' => $salon['name'],
            'data' => [
                'id' => $salon['id'],
                'name' => $salon['name'],
                'verification_code' => $salon['verification_code']
            ]
        ]);
        
    } else {
        // Đăng nhập thất bại
        Database::sendJSON([
            'success' => false,
            'message' => 'Mã xác thực hoặc mật khẩu không đúng'
        ]);
    }
    
} catch(PDOException $e) {
    // Xử lý lỗi database
    Database::sendJSON([
        'success' => false,
        'message' => 'Lỗi server, vui lòng thử lại sau'
    ]);
} catch(Exception $e) {
    // Xử lý các lỗi khác
    Database::sendJSON([
        'success' => false,
        'message' => 'Đã có lỗi xảy ra, vui lòng thử lại'
    ]);
}