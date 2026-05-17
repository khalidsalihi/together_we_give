<?php
session_start();

require_once __DIR__ . '/../config/Config.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit();
}

function cleanInput($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

function processImage($file_input) {
    if (isset($_FILES[$file_input]) && $_FILES[$file_input]['error'] === UPLOAD_ERR_OK) {
        if ($_FILES[$file_input]['size'] > 5 * 1024 * 1024) {
            return ['error' => "L'image $file_input est trop volumineuse (max 5MB)"];
        }
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $_FILES[$file_input]['tmp_name']);
        finfo_close($finfo);
        
        if (!in_array($mime_type, $allowed_types)) {
            return ['error' => "Le type de fichier pour $file_input n'est pas autorisé"];
        }
        $file_tmp = $_FILES[$file_input]['tmp_name'];
        $file_content = file_get_contents($file_tmp);
        return ['success' => $file_content];
    }
    return ['success' => null];
}

$id = isset($_POST['id']) ? (int)str_replace('#', '', $_POST['id']) : 0;
$title = cleanInput($_POST['title'] ?? '');
$short_desc = cleanInput($_POST['shortDesc'] ?? '');
$long_desc = cleanInput($_POST['longDesc'] ?? '');
$total_p = isset($_POST['totalP']) ? (int)$_POST['totalP'] : 0;
$total_c = isset($_POST['totalC']) ? (int)$_POST['totalC'] : 0;
$text_total_p = cleanInput($_POST['textP'] ?? '');
$text_total_c = cleanInput($_POST['textC'] ?? '');
$is_active = isset($_POST['status']) ? (int)$_POST['status'] : 1;

if ($id <= 0 || empty($title) || empty($short_desc)) {
    echo json_encode(['success' => false, 'message' => 'Données invalides.']);
    exit();
}

$image1_result = processImage('image1');
$image2_result = processImage('image2');
$image3_result = processImage('image3');

$updates = [
    "title = ?",
    "chourt_discription = ?",
    "long_discription = ?",
    "totale_p = ?",
    "text_totale_p = ?",
    "totale_c = ?",
    "text_totale_c = ?",
    "is_active = ?",
    "update_at = NOW()"
];

$types = "sssisssii";
$params = [
    $title, $short_desc, $long_desc, 
    $total_p, $text_total_p, 
    $total_c, $text_total_c, 
    $is_active, $id
];

if (isset($image1_result['success']) && $image1_result['success'] !== null) {
    $updates[] = "image_data1 = ?";
    $types = substr_replace($types, 's', -1, 0);
    array_splice($params, -1, 0, [$image1_result['success']]);
}
if (isset($image2_result['success']) && $image2_result['success'] !== null) {
    $updates[] = "image_data2 = ?";
    $types = substr_replace($types, 's', -1, 0);
    array_splice($params, -1, 0, [$image2_result['success']]);
}
if (isset($image3_result['success']) && $image3_result['success'] !== null) {
    $updates[] = "image_data3 = ?";
    $types = substr_replace($types, 's', -1, 0);
    array_splice($params, -1, 0, [$image3_result['success']]);
}

$sql = "UPDATE programs SET " . implode(", ", $updates) . " WHERE programs_id = ?";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Erreur de préparation: ' . $conn->error]);
    exit();
}

$stmt->bind_param($types, ...$params);

if ($stmt->execute()) {
    echo json_encode([
        'success' => true,
        'message' => 'Programme mis à jour avec succès.',
        'data' => [
            'id' => '#' . str_pad($id, 3, '0', STR_PAD_LEFT),
            'title' => $title,
            'short_desc' => $short_desc,
            'total_p' => $total_p,
            'total_c' => $total_c,
            'text_p' => $text_total_p,
            'text_c' => $text_total_c,
            'is_active' => $is_active
        ]
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Erreur SQL: ' . $stmt->error]);
}

$stmt->close();
$conn->close();
?>
