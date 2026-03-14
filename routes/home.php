<?php
// ไฟล์: routes/home.php

// 1. เรียกใช้ Model
require_once DATABASES_DIR . '/Events.php'; // ใช้ค่าคงที่ที่กำหนดไว้ใน index.php ได้เลย
global $conn;

// 2. ตรวจสอบสถานะการล็อกอิน
if (empty($_SESSION['user_id'])) {
    header("Location: /entrypj/sign_in"); // เปลี่ยนให้วิ่งผ่าน Router
    exit();
}

$user_id = $_SESSION['user_id'];

// 3. รับค่าการค้นหา และ ค่าตัวกรอง Tab (ค่าเริ่มต้นคือ available)
$search_name = $_GET['search_name'] ?? '';
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';
$current_filter = $_GET['filter'] ?? 'available'; 

// 4. ดึงกิจกรรมทั้งหมดตามการค้นหา
$all_events = searchEventsForHome($user_id, $search_name, $start_date, $end_date);

// 5. เตรียม Array สำหรับเก็บกิจกรรมที่ถูกคัดกรองแล้ว
$filtered_events = [];

if (!empty($all_events)) {
    foreach ($all_events as $event) {
        $current_event_id = $event['event_id'];
        
        // เช็คสถานะผู้ใช้งาน
        $registration_status = null;
        $stmt = $conn->prepare("SELECT status FROM registrations WHERE user_id = ? AND event_id = ?");
        $stmt->bind_param("ii", $user_id, $current_event_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $registration_status = strtolower($row['status']);
        }
        $stmt->close();

        // นับจำนวนคนที่เข้าร่วม (เฉพาะ Approved)
        $current_joined = 0;
        $stmt_count = $conn->prepare("SELECT COUNT(*) AS total_joined FROM registrations WHERE event_id = ? AND (status = 'approved' OR status = 'Approved')");
        $stmt_count->bind_param("i", $current_event_id);
        $stmt_count->execute();
        $res_count = $stmt_count->get_result();
        if ($row_count = $res_count->fetch_assoc()) {
            $current_joined = $row_count['total_joined'];
        }
        $stmt_count->close();

        // เช็คเงื่อนไขคนเต็ม และ เวลาจบกิจกรรม
        $is_full = ($event['max_participants'] > 0 && $current_joined >= $event['max_participants']);
        $is_ended = (time() > strtotime($event['end_date']));

        // --- ระบบจัดหมวดหมู่ (หัวใจสำคัญของการแบ่งหน้า) ---
        $event_category = 'available'; // ค่าเริ่มต้นคือ เข้าร่วมได้

        if ($registration_status == 'approved' || $registration_status == 'pending') {
            $event_category = 'joined';
        } elseif ($registration_status == 'rejected' || $is_ended || $is_full) {
            $event_category = 'unavailable';
        }

        // คัดเฉพาะกิจกรรมที่ตรงกับ Tab ที่กำลังกดดูอยู่เท่านั้น ไปแสดงผล
        if ($current_filter == $event_category) {
            $event['registration_status'] = $registration_status;
            $event['current_joined'] = $current_joined;
            $event['is_full'] = $is_full;
            $event['is_ended'] = $is_ended;
            $event['cover_image'] = getEventCoverImage($current_event_id); 
            
            $filtered_events[] = $event;
        }
    }
}

// 6. ส่งข้อมูลที่ผ่านการประมวลผลแล้วไปแสดงผลที่ View
renderView('home', [
    'search_name' => $search_name,
    'start_date' => $start_date,
    'end_date' => $end_date,
    'current_filter' => $current_filter,
    'filtered_events' => $filtered_events
]);
?>