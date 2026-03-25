<?php
require_once 'config.php';
header('Content-Type: application/json');



// Tạo kết nối
$conn = Database::getConnection();



// Lấy district_id từ query parameters nếu có
$district_id = isset($_GET['district_id']) ? $_GET['district_id'] : '';

// Tạo truy vấn SQL để lấy danh sách salon
$query = "SELECT * FROM salons";
if ($district_id) {
    $query .= " WHERE district_id = ?";
}

$stmt = $conn->prepare($query);
if ($district_id) {
    $stmt->bind_param("i", $district_id);  // ràng buộc district_id vào câu truy vấn
}
$stmt->execute();
$result = $stmt->get_result();

$salons = [];
while ($row = $result->fetch_assoc()) {
    // Tách chuỗi dịch vụ dựa trên dấu phẩy, có hoặc không có khoảng trắng
    $services = preg_split('/\s*\|\s*/', $row['service_intro']);
    
    // Tách chuỗi notable_features dựa trên dấu phẩy, có hoặc không có khoảng trắng
    $notable_features = preg_split('/\s*\|\s*/', $row['notable_features']);
    
    // Thêm thông tin salon, mảng dịch vụ, notable_features và hình ảnh vào kết quả
    $discounts = array_filter(explode('|', $row['discount'])); // Lọc bỏ các phần tử rỗng
    $salons[] = [
        'id' => $row['id'],
        'name' => $row['name'],
        'address' => $row['address'],
        'opening_hours' => $row['opening_hours'],
        'service_intro' => $services, // Trả về mảng dịch vụ
        'notable_features' => $notable_features, // Trả về mảng notable_features
        'image_url' => json_decode($row['image_url']), // Giả sử image_url là một chuỗi JSON chứa mảng URL hình ảnh
         'discount' => !empty($discounts) ? $discounts : null
    ];
}

// Trả về dữ liệu dưới dạng JSON
Database::sendJSON($salons);

// Đóng kết nối
$conn->close();
?>