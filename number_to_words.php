<?php
require_once 'config.php';
function readThreeDigits($number, $hasLeadingZero = false) {
    $digits = array(
        "không", "một", "hai", "ba", "bốn", 
        "năm", "sáu", "bảy", "tám", "chín"
    );
    
    $hundred = floor($number / 100);
    $remainder = $number % 100;
    $ten = floor($remainder / 10);
    $unit = $remainder % 10;
    
    $result = array();
    
    // Hàng trăm
    if ($hundred > 0 || $hasLeadingZero) {
        if ($hundred > 0) {
            $result[] = $digits[$hundred] . " trăm";
        } else if ($hasLeadingZero) {
            $result[] = "không trăm";
        }
    }
    
    // Hàng chục
    if ($ten > 1) {
        $result[] = $digits[$ten] . " mươi";
    } elseif ($ten == 1) {
        $result[] = "mười";
    } elseif ($ten == 0 && $unit > 0 && ($hundred > 0 || $hasLeadingZero)) {
        $result[] = "linh";
    }
    
    // Hàng đơn vị
    if ($unit > 0) {
        if ($ten == 1 || $ten == 0) {
            $result[] = $digits[$unit];
        } elseif ($unit == 5) {
            $result[] = "lăm";
        } else {
            $result[] = $digits[$unit];
        }
    }
    
    return implode(" ", $result);
}

function splitIntoGroups($number) {
    $groups = array();
    $numberStr = strval($number);
    $len = strlen($numberStr);
    
    // Tạo mảng để lưu trữ thông tin về số 0 đứng đầu của mỗi nhóm
    $hasLeadingZeros = array();
    
    // Chia thành các nhóm 3 chữ số từ phải sang trái
    for ($i = $len - 1; $i >= 0; $i -= 3) {
        $start = max(0, $i - 2);
        $length = min(3, $i - $start + 1);
        $group = substr($numberStr, $start, $length);
        
        // Kiểm tra xem nhóm có đủ 3 chữ số và có số 0 ở đầu không
        $hasLeadingZero = (strlen($group) == 3 && $group[0] == '0');
        
        $groups[] = intval($group);
        $hasLeadingZeros[] = $hasLeadingZero;
    }
    
    return array(array_reverse($groups), array_reverse($hasLeadingZeros));
}

function convertNumberToWords($number) {
    if ($number == 0) {
        return "không đồng";
    }
    
    if ($number < 0) {
        return "âm " . convertNumberToWords(abs($number));
    }
    
    $units = array("", "nghìn", "triệu", "tỷ");
    list($groups, $hasLeadingZeros) = splitIntoGroups($number);
    $groupCount = count($groups);
    $result = array();
    
    for ($i = 0; $i < $groupCount; $i++) {
        $group = $groups[$i];
        if ($group == 0) {
            continue;
        }
        
        $groupText = readThreeDigits($group, $hasLeadingZeros[$i]);
        $unitText = $units[$groupCount - $i - 1];
        $result[] = trim($groupText . " " . $unitText);
    }
    
    return trim(implode(" ", $result)) . " đồng";
}

// API endpoint handling
header('Content-Type: application/json');

if (isset($_GET['number'])) {
    $number = filter_var($_GET['number'], FILTER_VALIDATE_INT);
    if ($number === false) {
        http_response_code(400);
        Database::sendJSON([
            'success' => false,
            'error' => 'Invalid number format'
        ]);
    } else {
        Database::sendJSON([
            'success' => true,
            'words' => convertNumberToWords($number)
        ]);
    }
} else {
    http_response_code(400);
    Database::sendJSON([
        'success' => false,
        'error' => 'Missing number parameter'
    ]);
}
?>