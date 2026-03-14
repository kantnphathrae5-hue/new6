<?php
// ไฟล์: routes/event_detail.php

// เรียกใช้ Model ที่เกี่ยวข้อง
require_once DATABASES_DIR . '/Events.php';

global $conn; // ใช้ connection จากไฟล์ database.php ที่ถูก include มาจาก index.php

// 1. รับค่า Input
$event_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$user_id = $_SESSION['user_id'] ?? null; 

// 2. ดึงข้อมูลพื้นฐานของกิจกรรม
$event = getEventById($event_id);
$images = getAllEventImages($event_id);

// ตรวจสอบว่ามีกิจกรรมนี้หรือไม่
if (!$event) {
    echo "<script>alert('ไม่พบข้อมูลกิจกรรมนี้'); window.location.href='/entrypj/home';</script>";
    exit();
}

// 3. เช็คสถานะการลงทะเบียนของผู้ใช้งานคนนี้
$registration_status = null;
if ($user_id) {
    $stmt = $conn->prepare("SELECT status FROM registrations WHERE user_id = ? AND event_id = ?");
    $stmt->bind_param("ii", $user_id, $event_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $registration_status = strtolower($row['status']); 
    }
    $stmt->close();
}

// 4. นับจำนวนคนเข้าร่วมที่ได้รับการอนุมัติแล้ว
$current_joined = 0;
$stmt_count = $conn->prepare("SELECT COUNT(*) AS total_joined FROM registrations WHERE event_id = ? AND (status = 'approved' OR status = 'Approved')");
$stmt_count->bind_param("i", $event_id);
$stmt_count->execute();
$res_count = $stmt_count->get_result();
if ($row_count = $res_count->fetch_assoc()) {
    $current_joined = $row_count['total_joined'];
}
$stmt_count->close();

// 5. กำหนดเงื่อนไขคนเต็มและเวลาจบกิจกรรม
$is_full = ($event['max_participants'] > 0 && $current_joined >= $event['max_participants']);
$is_ended = (time() > strtotime($event['end_date'])); 

// 6. ส่งข้อมูลทั้งหมดที่ประมวลผลเสร็จแล้วไปให้ Template (View) ทำการแสดงผล
renderView('event_detail', [
    'event_id' => $event_id,
    'user_id' => $user_id,
    'event' => $event,
    'images' => $images,
    'registration_status' => $registration_status,
    'current_joined' => $current_joined,
    'is_full' => $is_full,
    'is_ended' => $is_ended
]);
?>