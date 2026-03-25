<?php
require_once 'config.php';
$conn = Database::getConnection();



// Danh sách các từ đặc thù cần bỏ qua
$COMMON_WORDS = [
    'salon',
    'hair',
    'beauty',
    'spa',
    'hairdresser',
    'barbershop',
    'barber',
    'shop',
    'studio'
];

// Hàm chuyển đổi tiếng Việt sang không dấu
function removeVietnameseTones($str) {
    $str = preg_replace("/(à|á|ạ|ả|ã|â|ầ|ấ|ậ|ẩ|ẫ|ă|ằ|ắ|ặ|ẳ|ẵ)/", "a", $str);
    $str = preg_replace("/(è|é|ẹ|ẻ|ẽ|ê|ề|ế|ệ|ể|ễ)/", "e", $str);
    $str = preg_replace("/(ì|í|ị|ỉ|ĩ)/", "i", $str);
    $str = preg_replace("/(ò|ó|ọ|ỏ|õ|ô|ồ|ố|ộ|ổ|ỗ|ơ|ờ|ớ|ợ|ở|ỡ)/", "o", $str);
    $str = preg_replace("/(ù|ú|ụ|ủ|ũ|ư|ừ|ứ|ự|ử|ữ)/", "u", $str);
    $str = preg_replace("/(ỳ|ý|ỵ|ỷ|ỹ)/", "y", $str);
    $str = preg_replace("/(đ)/", "d", $str);
    $str = preg_replace("/(À|Á|Ạ|Ả|Ã|Â|Ầ|Ấ|Ậ|Ẩ|Ẫ|Ă|Ằ|Ắ|Ặ|Ẳ|Ẵ)/", "A", $str);
    $str = preg_replace("/(È|É|Ẹ|Ẻ|Ẽ|Ê|Ề|Ế|Ệ|Ể|Ễ)/", "E", $str);
    $str = preg_replace("/(Ì|Í|Ị|Ỉ|Ĩ)/", "I", $str);
    $str = preg_replace("/(Ò|Ó|Ọ|Ỏ|Õ|Ô|Ồ|Ố|Ộ|Ổ|Ỗ|Ơ|Ờ|Ớ|Ợ|Ở|Ỡ)/", "O", $str);
    $str = preg_replace("/(Ù|Ú|Ụ|Ủ|Ũ|Ư|Ừ|Ứ|Ự|Ử|Ữ)/", "U", $str);
    $str = preg_replace("/(Ỳ|Ý|Ỵ|Ỷ|Ỹ)/", "Y", $str);
    $str = preg_replace("/(Đ)/", "D", $str);
    return $str;
}

// Hàm chuẩn hóa chuỗi để so sánh
function normalizeString($str) {
    // Chuyển về không dấu
    $str = removeVietnameseTones($str);
    
    // Chuyển về chữ thường
    $str = mb_strtolower($str);
    
    // Chỉ giữ lại chữ cái, số và khoảng trắng
    $str = preg_replace('/[^a-z0-9\s]/', '', $str);
    
    // Loại bỏ khoảng trắng thừa
    $str = trim(preg_replace('/\s+/', ' ', $str));
    
    return $str;
}

// Hàm lọc bỏ các từ đặc thù
function removeCommonWords($str) {
    global $COMMON_WORDS;
    $words = explode(' ', $str);
    $filteredWords = array_filter($words, function($word) use ($COMMON_WORDS) {
        return !in_array($word, $COMMON_WORDS);
    });
    return implode(' ', $filteredWords);
}

// Hàm tách từ và chuẩn hóa mỗi từ
function normalizeWords($str) {
    // Chuẩn hóa chuỗi
    $normalizedStr = normalizeString($str);
    // Loại bỏ các từ đặc thù
    $filteredStr = removeCommonWords($normalizedStr);
    // Tách thành mảng và loại bỏ các từ rỗng
    $words = explode(' ', $filteredStr);
    return array_filter($words, function($word) {
        return !empty($word);
    });
}

// Hàm tính độ tương đồng
function calculateSimilarity($search, $target) {
    // Tách và chuẩn hóa từng từ
    $searchWords = normalizeWords($search);
    $targetWords = normalizeWords($target);
    
    if (empty($searchWords) || empty($targetWords)) {
        return 0;
    }
    
    // Đếm số từ khớp
    $matchedWords = 0;
    $partialMatches = 0;
    
    foreach ($searchWords as $searchWord) {
        $bestMatchScore = 0;
        
        foreach ($targetWords as $targetWord) {
            // Kiểm tra khớp hoàn toàn
            if ($searchWord === $targetWord) {
                $matchedWords++;
                $bestMatchScore = 1;
                break;
            }
            
            // Kiểm tra một từ có là một phần của từ kia không
            if (strlen($searchWord) >= 2 && (
                strpos($targetWord, $searchWord) !== false || 
                strpos($searchWord, $targetWord) !== false
            )) {
                $matchLength = strlen($searchWord) >= strlen($targetWord) ? 
                    strlen($targetWord) / strlen($searchWord) :
                    strlen($searchWord) / strlen($targetWord);
                $bestMatchScore = max($bestMatchScore, $matchLength);
            }
        }
        
        $partialMatches += $bestMatchScore;
    }
    
    // Nếu không có từ nào để so sánh sau khi lọc, trả về 0
    if (count($searchWords) === 0) {
        return 0;
    }
    
    // Tính điểm dựa trên số từ khớp và khớp một phần
    $score = ($partialMatches / count($searchWords)) * 100;
    
    // Điểm thưởng cho các trường hợp đặc biệt
    $normalizedSearch = implode(' ', $searchWords);
    $normalizedTarget = implode(' ', $targetWords);
    
    // Thưởng điểm nếu các từ xuất hiện đúng thứ tự
    if (strpos($normalizedTarget, $normalizedSearch) !== false) {
        $score += 15;
    }
    
    // Thưởng điểm nếu độ dài từ tìm kiếm gần với từ trong target
    $lengthDiffPenalty = abs(strlen($normalizedSearch) - strlen($normalizedTarget)) / 
                         (strlen($normalizedTarget) ?: 1); // Tránh chia cho 0
    $score -= $lengthDiffPenalty * 10;
    
    return min(100, max(0, $score));
}

// Xử lý tìm kiếm
if (isset($_GET['salon_name'])) {
    $searchTerm = trim($_GET['salon_name']);
    $searchTerm = $conn->real_escape_string($searchTerm);
    
    // Truy vấn cơ sở dữ liệu
    $sql = "SELECT * FROM salons";
    $result = $conn->query($sql);
    
    $salons = [];
    $rankedResults = [];
    
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $similarity = calculateSimilarity($searchTerm, $row['name']);
            
            // Giảm ngưỡng xuống 40% để có kết quả linh hoạt hơn
            if ($similarity >= 40) {
                // Xử lý dữ liệu salon
                $row['service_intro'] = array_map('trim', explode('|', $row['service_intro']));
                $row['notable_features'] = array_map('trim', explode('|', $row['notable_features']));
                 // Thêm xử lý trường discount
        if (!empty($row['discount'])) {
            $row['discount'] = array_map('trim', explode('|', $row['discount']));
        } else {
            $row['discount'] = [];
        }
                
                if (!empty($row['image_url'])) {
                    $row['image_url'] = json_decode($row['image_url'], true);
                } else {
                    $row['image_url'] = [];
                }
                
                $row['similarity_score'] = $similarity;
                $rankedResults[] = $row;
            }
        }
        
        // Sắp xếp kết quả theo độ tương đồng
        usort($rankedResults, function($a, $b) {
            return $b['similarity_score'] <=> $a['similarity_score'];
        });
        
        // Lấy top 5 kết quả
        $salons = array_slice($rankedResults, 0, 5);
    }
    
    // Trả về kết quả
    header('Content-Type: application/json; charset=utf-8');
    Database::sendJSON($salons, JSON_UNESCAPED_UNICODE);
} else {
    Database::sendJSON([]);
}

$conn->close();
?>