<?php
require_once 'config.php';

// Kết nối đến cơ sở dữ liệu
$conn = Database::getConnection();





// Lấy salon_id từ URL
if (!isset($_GET['salon_id'])) {
    die(json_encode(array('error' => 'ID salon không hợp lệ'))); 
}

$salon_id = $_GET['salon_id'];  

// Truy vấn thông tin salon và dịch vụ từ cả hai bảng, bao gồm thêm trường discount
$sql = "SELECT s.name, s.address, s.opening_hours, s.notable_features, 
               s.salon_intro, s.image_url, s.discount,
                GROUP_CONCAT(sl1.name SEPARATOR '||') as service_names
        FROM salons s
        LEFT JOIN servicelist1 sl1 ON sl1.service_id = s.id
        WHERE s.id = ?
        GROUP BY s.id";

$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $salon_id);
$stmt->execute();
$result = $stmt->get_result();  

// Kiểm tra nếu có kết quả
if ($result->num_rows > 0) {
    // Lấy dữ liệu salon
    $row = $result->fetch_assoc();
        
    // Xử lý trường image_url
    $image_url = $row['image_url'];
        
    try {
        // Xử lý image_url
        if (!empty($image_url)) {
            $images = json_decode($image_url, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $image_array = $images;
            } else {
                $image_array = [];
            }
        } else {
            $image_array = [];
        }
        
        // Xử lý danh sách dịch vụ
        $services = [];
        if (!empty($row['service_names'])) {
            $services = explode('||', $row['service_names']);
            // Loại bỏ khoảng trắng thừa
            $services = array_map('trim', $services);
        }
        
        // Xử lý chương trình khuyến mãi
        $promotions = [];
        if (!empty($row['discount'])) {
            $promotions = explode('|', $row['discount']);
            // Loại bỏ khoảng trắng thừa
            $promotions = array_map('trim', $promotions);
            // Loại bỏ các mục rỗng
            $promotions = array_filter($promotions);
        }
        
        // Trả về dữ liệu dưới dạng JSON
        Database::sendJSON(array(
            'salon_name' => $row['name'],
            'address' => $row['address'],
            'opening_hours' => $row['opening_hours'],
            'services' => $services, // Trả về mảng các dịch vụ từ bảng servicelist
            'notable_features' => $row['notable_features'],
            'salon_intro' => $row['salon_intro'],
            'image_url' => $image_array,
            'promotions' => $promotions
        ));
    } catch (Exception $e) {
        Database::sendJSON(array('error' => 'Lỗi xử lý dữ liệu: ' . $e->getMessage()));
    }
} else {
    Database::sendJSON(array('error' => 'Không tìm thấy salon với ID này.'));
}

// Đóng kết nối
$stmt->close();
$conn->close();
?>