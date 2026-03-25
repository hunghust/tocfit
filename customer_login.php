<?php
require_once 'config.php';
// Thiết lập header cho phép CORS và định dạng JSON
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Access-Control-Allow-Headers, Content-Type, Access-Control-Allow-Methods, Authorization, X-Requested-With');
header('Access-Control-Allow-Credentials: true');


$conn = Database::getConnection();





// Lấy dữ liệu từ request
$data = json_decode(file_get_contents("php://input"));

// Kiểm tra dữ liệu đầu vào
if(!isset($data->email) || !isset($data->password)) {
    Database::sendJSON([
        'success' => false,
        'message' => 'Thiếu thông tin đăng nhập'
    ]);
    exit();
}

// Làm sạch dữ liệu đầu vào
$email = $conn->real_escape_string($data->email);
$password = $data->password;

// Query kiểm tra tài khoản
$sql = "SELECT id, name, email, password FROM customers WHERE email = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    
    // Verify password
    if(password_verify($password, $user['password'])) {
        // Tạo session
        session_start();
        $_SESSION['customer_id'] = $user['id'];
        $_SESSION['customer_name'] = $user['name'];
        $_SESSION['customer_email'] = $user['email'];
        
        // Trả về thông tin người dùng (không bao gồm password)
        Database::sendJSON([
            'success' => true,
            'message' => 'Đăng nhập thành công',
            'user' => [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email']
            ]
        ]);
    } else {
        Database::sendJSON([
            'success' => false,
            'message' => 'Email hoặc mật khẩu không đúng'
        ]);
    }
} else {
    Database::sendJSON([
        'success' => false,
        'message' => 'Email hoặc mật khẩu không đúng'
    ]);
}

$stmt->close();
$conn->close();
?>