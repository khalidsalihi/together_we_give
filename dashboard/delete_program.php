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

$id = isset($_POST['id']) ? (int)str_replace('#', '', $_POST['id']) : 0;

if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID invalide']);
    exit();
}

$sql = "DELETE FROM programs WHERE programs_id = ?";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Erreur de base de données']);
    exit();
}

$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Programme supprimé avec succès.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Erreur de suppression']);
}

$stmt->close();
$conn->close();
?>
