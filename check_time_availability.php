<?php
require_once 'config.php';

try {
    $pdo = Database::getPDO();

    // Get POST data
    $data = json_decode(file_get_contents('php://input'), true);
    $salon_id = $data['salon_id'] ?? '';
    $date = $data['date'] ?? '';
    $time = $data['time'] ?? '';
    $duration = $data['duration'] ?? 0;

    if (empty($salon_id) || empty($date) || empty($time)) {
        Database::sendJSON(['error' => 'Missing required parameters']);
        exit;
    }

    // Check if the selected date is fully unavailable
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) 
         FROM unava_fulldates 
         WHERE unava_salonid_1 = :salon_id 
         AND unava_fulldate = :date"
    );
    $stmt->execute([
        'salon_id' => $salon_id,
        'date' => $date,
    ]);

    if ($stmt->fetchColumn() > 0) {
        Database::sendJSON([ 
            'unavailable_full_date' => true,
            'is_unavailable' => false,
            'message' => 'Ngày bạn chọn đã hết chỗ, bạn vui lòng chọn ngày khác nhé',
        ]);
        exit;
    }

    // Convert selected time to minutes
    $selected_time_parts = explode(':', $time);
    $selected_start_minutes = intval($selected_time_parts[0]) * 60 + intval($selected_time_parts[1]);
    $selected_end_minutes = $selected_start_minutes + $duration * 60 + 20; // Add 20 minutes buffer

    // Get unavailable times for the selected date and salon
    $stmt = $pdo->prepare(
        "SELECT ut.unava_time 
         FROM unava_times ut
         JOIN unava_dates ud ON ut.unava_date_id = ud.id
         WHERE ud.unava_salonid_2 = :salon_id
         AND ud.unava_date = :date"
    );
    $stmt->execute([
        'salon_id' => $salon_id,
        'date' => $date,
    ]);
    $unavailable_times = $stmt->fetchAll();

    // Check if any unavailable time falls within the selected range
    $is_unavailable = false;
    foreach ($unavailable_times as $unava_time) {
        // Convert unavailable time to minutes
        $unava_time_parts = explode(':', $unava_time['unava_time']);
        $unava_minutes = intval($unava_time_parts[0]) * 60 + intval($unava_time_parts[1]);

        // Check if the unavailable time is between the selected start and end time
        if (($unava_minutes >= $selected_start_minutes && $unava_minutes < $selected_end_minutes)) {
            $is_unavailable = true;
            break;
        }

        // Check if the unavailable time is overlapping with your time range
        if (($unava_minutes < $selected_end_minutes && $unava_minutes >= $selected_start_minutes)) {
            $is_unavailable = true;
            break;
        }
    }

    // Respond with result
    Database::sendJSON([
        'is_unavailable' => $is_unavailable,
        'unavailable_full_date' => false,
        'message' => $is_unavailable
            ? 'Thời gian bạn chọn và thời lượng dự kiến của dịch vụ có thể bị trùng với lịch đã đặt trước đó, bạn vui lòng điều chỉnh lại nhé'
            : '',
    ]);

} catch (PDOException $e) {
    Database::sendJSON(['error' => 'Database error: ' . $e->getMessage()]);
}
?>