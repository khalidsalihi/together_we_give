<?php
session_start();
include '../config/Config.php';

// التحقق من الجلسة
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Non autorisé']);
    exit();
}

// التحقق من وجود ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    http_response_code(400);
    echo json_encode(['error' => 'ID invalide']);
    exit();
}

$slider_id = (int)$_GET['id'];

// جلب البيانات من قاعدة البيانات
$stmt = $conn->prepare("SELECT slaider_id, text, icon, created_at, updated_at FROM slaider WHERE slaider_id = ?");
$stmt->bind_param("i", $slider_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    http_response_code(404);
    echo json_encode(['error' => 'Élément non trouvé']);
    exit();
}

$item = $result->fetch_assoc();
$stmt->close();

// إرجاع البيانات بصيغة JSON
header('Content-Type: application/json');
echo json_encode($item);
exit();
?>