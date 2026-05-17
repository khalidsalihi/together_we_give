<?php
session_start();

// استخدام المسار المطلق
require_once __DIR__ . '/../config/Config.php';

// Vérification de la session
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit();
}

// Vérification de la méthode POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit();
}

// Fonction de nettoyage
function cleanInput($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// Fonction pour traiter les images
function processImage($file_input) {
    if (isset($_FILES[$file_input]) && $_FILES[$file_input]['error'] === UPLOAD_ERR_OK) {
        // Vérifier la taille (max 5MB)
        if ($_FILES[$file_input]['size'] > 5 * 1024 * 1024) {
            return ['error' => "L'image $file_input est trop volumineuse (max 5MB)"];
        }
        
        // Vérifier le type MIME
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

// Récupération des données POST
$title = cleanInput($_POST['title'] ?? '');
$short_desc = cleanInput($_POST['shortDesc'] ?? '');
$long_desc = cleanInput($_POST['longDesc'] ?? '');
$total_p = isset($_POST['totalP']) ? (int)$_POST['totalP'] : 0;
$total_c = isset($_POST['totalC']) ? (int)$_POST['totalC'] : 0;
$text_total_p = cleanInput($_POST['textP'] ?? '');
$text_total_c = cleanInput($_POST['textC'] ?? '');
$is_active = isset($_POST['status']) ? (int)$_POST['status'] : 1;

// Traitement des images
$image1_result = processImage('image1');
$image2_result = processImage('image2');
$image3_result = processImage('image3');

// Collecte des erreurs d'images
$errors = [];

if (isset($image1_result['error'])) $errors[] = $image1_result['error'];
if (isset($image2_result['error'])) $errors[] = $image2_result['error'];
if (isset($image3_result['error'])) $errors[] = $image3_result['error'];

// Validation des champs texte
if (empty($title)) {
    $errors[] = "Le titre est requis";
} elseif (strlen($title) > 50) {
    $errors[] = "Le titre ne doit pas dépasser 50 caractères";
}

if (empty($short_desc)) {
    $errors[] = "La description courte est requise";
}

if (empty($long_desc)) {
    $errors[] = "La description longue est requise";
}

if ($total_p <= 0) {
    $errors[] = "Le total P. doit être supérieur à 0";
}

if ($total_c <= 0) {
    $errors[] = "Le total C. doit être supérieur à 0";
}

if (empty($text_total_p)) {
    $errors[] = "Le texte pour Total P. est requis";
} elseif (strlen($text_total_p) > 50) {
    $errors[] = "Le texte Total P. ne doit pas dépasser 50 caractères";
}

if (empty($text_total_c)) {
    $errors[] = "Le texte pour Total C. est requis";
} elseif (strlen($text_total_c) > 50) {
    $errors[] = "Le texte Total C. ne doit pas dépasser 50 caractères";
}

// S'il y a des erreurs
if (!empty($errors)) {
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit();
}

// Extraction des données d'images
$image1 = $image1_result['success'] ?? null;
$image2 = $image2_result['success'] ?? null;
$image3 = $image3_result['success'] ?? null;

// Insertion dans la base de données
$sql = "INSERT INTO programs (
    title, 
    chourt_discription, 
    long_discription, 
    totale_p, 
    text_totale_p, 
    totale_c, 
    text_totale_c,
    image_data1,
    image_data2,
    image_data3,
    is_active,
    created_at
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Erreur de préparation: ' . $conn->error]);
    exit();
}

// Liaison des paramètres
$stmt->bind_param(
    "sssissssssi",
    $title,
    $short_desc,
    $long_desc,
    $total_p,
    $text_total_p,
    $total_c,
    $text_total_c,
    $image1,
    $image2,
    $image3,
    $is_active
);

if ($stmt->execute()) {
    $program_id = $stmt->insert_id;
    
    // Préparer les données pour la réponse
    $response_data = [
        'id' => '#' . str_pad($program_id, 3, '0', STR_PAD_LEFT),
        'title' => $title,
        'short_desc' => $short_desc,
        'total_p' => $total_p,
        'total_c' => $total_c,
        'text_p' => $text_total_p,
        'text_c' => $text_total_c
    ];
    
    // Ajouter les informations des images si elles existent
    if ($image1) $response_data['has_image1'] = true;
    if ($image2) $response_data['has_image2'] = true;
    if ($image3) $response_data['has_image3'] = true;
    
    echo json_encode([
        'success' => true,
        'message' => 'Programme ajouté avec succès!',
        'id' => $program_id,
        'data' => $response_data
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Erreur SQL: ' . $stmt->error]);
}

$stmt->close();
$conn->close();
?>