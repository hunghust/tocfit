<?php
require_once 'config.php';

// Tạo kết nối MySQL
$conn = Database::getConnection();



// Thiết lập kiểu phản hồi là JSON
header('Content-Type: application/json; charset=utf-8');

// Câu lệnh SQL để lấy dữ liệu từ bảng salons
$sql = "SELECT id, name, discount FROM salons WHERE discount IS NOT NULL AND discount != ''";
$result = $conn->query($sql);

// Khởi tạo mảng để chứa dữ liệu
$salons = array();

if ($result->num_rows > 0) {
    // Duyệt qua từng dòng kết quả
    while($row = $result->fetch_assoc()) {
        $promotions = array_map('trim', explode('|', $row['discount']));
        $salons[] = array(
            'id' => $row['id'],
            'name' => $row['name'],
            'promotions' => $promotions
        );
    }
    // Trả về dữ liệu dưới dạng JSON với định dạng đẹp
    Database::sendJSON(array("salons" => $salons), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
} else {
    // Nếu không có salon nào có khuyến mãi
    Database::sendJSON(array("message" => "Không có chương trình khuyến mãi."));
}

// Đóng kết nối
$conn->close();
?>