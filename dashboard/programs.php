<?php
// بدء الجلسة أولاً
session_start();

// التحقق من الجلسة
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login_dashbord.php');
    exit();
}

// التحقق من الدور
$user_role = $_SESSION['user_role'] ?? '';
$allowed_roles = ['president', 'admin'];

if (!in_array($user_role, $allowed_roles)) {
    switch($user_role) {
        case 'vice_president':
            header('Location: dashboard_vice_president.php');
            break;
        case 'secretaire':
            header('Location: dashboard_secretaire.php');
            break;
        case 'tresorier':
            header('Location: dashboard_tresorier.php');
            break;
        default:
            header('Location: user_dashboard.php');
    }
    exit();
}

// تضمين ملف الإعدادات
include '../config/Config.php';

// معالجة تسجيل الخروج
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: ../auth/login_dashbord.php');
    exit();
}

// جلب بيانات المستخدم من قاعدة البيانات
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT user_id, nome, prenome, email, role, image_data, created_at, last_login FROM user WHERE user_id = ? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    session_destroy();
    header('Location: ../auth/login_dashbord.php?error=invalid_session');
    exit();
}

$president_data = $result->fetch_assoc();
$stmt->close();

// تحديث معلومات الجلسة
$_SESSION['user_info'] = $president_data;

// استخراج البيانات
$president_name = trim(
    ($president_data['nome'] ?? '') . ' ' . 
    ($president_data['prenome'] ?? '')
);
if (empty($president_name)) {
    $president_name = 'Président';
}

$president_role = $president_data['role'] ?? 'president';
$president_email = $president_data['email'] ?? 'president@example.com';
$president_image_data = $president_data['image_data'] ?? null;
$president_created = $president_data['created_at'] ?? date('Y-m-d');
$president_last_login = $president_data['last_login'] ?? 'Première connexion';

// تنسيق التاريخ
$president_created_formatted = date('d/m/Y', strtotime($president_created));
$president_last_login_formatted = $president_last_login !== 'Première connexion' 
    ? date('d/m/Y H:i', strtotime($president_last_login)) 
    : 'Première connexion';

// دالة للحصول على الأحرف الأولى
function getInitials($name) {
    $words = explode(' ', $name);
    $initials = '';
    foreach ($words as $word) {
        if (!empty($word)) {
            $initials .= strtoupper(mb_substr($word, 0, 1));
        }
    }
    return substr($initials, 0, 2);
}

// دالة لتنسيق الدور
function formatRole($role) {
    $roles = [
        'president' => 'Président de l\'association',
        'vice_president' => 'Vice-président',
        'secretaire' => 'Secrétaire général',
        'secretaire_adjoint' => 'Secrétaire adjoint',
        'tresorier' => 'Trésorier',
        'tresorier_adjoint' => 'Trésorier adjoint',
        'membre_bureau' => 'Membre du bureau',
        'coordinateur' => 'Coordinateur des projets',
        'responsable_com' => 'Responsable communication',
        'charge_mission' => 'Chargé de mission',
        'admin' => 'Administrateur'
    ];
    
    return $roles[$role] ?? ucfirst($role);
}

// تحضير مصدر الصورة من BLOB
$profile_image_src = null;
if (!empty($president_image_data)) {
    // تحديد نوع الصورة
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_buffer($finfo, $president_image_data);
    finfo_close($finfo);
    
    // إذا لم يتم التعرف على النوع، استخدم jpeg
    if (!$mime_type || $mime_type === 'application/octet-stream') {
        $mime_type = 'image/jpeg';
    }
    
    $profile_image_src = 'data:' . $mime_type . ';base64,' . base64_encode($president_image_data);
}

$president_initials = getInitials($president_name);
$president_role_formatted = formatRole($president_role);
// =================================
// جلب جميع البرامج من قاعدة البيانات
$sql = "SELECT 
            programs_id,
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
            DATE_FORMAT(created_at, '%d/%m/%Y') as created_at_formatted,
            DATE_FORMAT(update_at, '%d/%m/%Y %H:%i') as update_at_formatted
        FROM programs 
        ORDER BY programs_id DESC";

$result = $conn->query($sql);
$programs = [];

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $programs[] = $row;
    }
}

// إغلاق الاتصال
$conn->close();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>معان نعطي · Tableau de bord humanitaire</title>
    <!-- Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300..700&family=Cairo:wght@400..700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/dashbord_president.css">
</head>
<style>
    /* ===== STYLES POUR LA GESTION DES PROGRAMMES ===== */

    /* En-tête de page */
    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
        flex-wrap: wrap;
        gap: 1.5rem;
    }

    .header-content {
        flex: 1;
    }

    .page-title {
        font-size: 2rem;
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: 0.5rem;
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .page-title i {
        font-size: 2.2rem;
        background: linear-gradient(135deg, var(--charity-teal), var(--charity-blue));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    .page-subtitle {
        color: var(--text-tertiary);
        font-size: 1.1rem;
        margin-left: 2.8rem;
    }

    /* Bouton d'ajout */
    .btn-add {
        background: linear-gradient(135deg, var(--charity-teal), var(--charity-blue));
        color: white;
        border: none;
        border-radius: 16px;
        padding: 1rem 2rem;
        font-size: 1.1rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
        display: flex;
        align-items: center;
        gap: 0.75rem;
        box-shadow: 0 8px 20px rgba(42, 157, 143, 0.3);
        border: 1px solid rgba(255, 255, 255, 0.2);
    }

    .btn-add:hover {
        transform: translateY(-4px);
        box-shadow: 0 15px 30px rgba(42, 157, 143, 0.4);
    }

    .btn-add i {
        font-size: 1.3rem;
    }

    /* Barre d'outils du tableau */
    .table-toolbar {
        background: var(--bg-surface);
        border-radius: 20px 20px 0 0;
        padding: 1.2rem 1.5rem;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        border: 1px solid var(--border-light);
        border-bottom: none;
        box-shadow: var(--shadow-sm);
    }

    .search-box {
        display: flex;
        align-items: center;
        background: var(--bg-input);
        border: 1px solid var(--border-light);
        border-radius: 50px;
        padding: 0.5rem 1.2rem;
        width: 300px;
        transition: all 0.2s ease;
    }

    .search-box:focus-within {
        border-color: var(--charity-teal);
        box-shadow: 0 0 0 4px rgba(42, 157, 143, 0.1);
    }

    .search-box i {
        color: var(--text-tertiary);
        font-size: 1rem;
        margin-right: 0.8rem;
    }

    .search-box input {
        background: transparent;
        border: none;
        outline: none;
        color: var(--text-primary);
        font-size: 0.95rem;
        width: 100%;
    }

    .search-box input::placeholder {
        color: var(--text-tertiary);
        opacity: 0.7;
    }

    .filter-options {
        display: flex;
        align-items: center;
        gap: 0.8rem;
    }

    .entries-select {
        background: var(--bg-input);
        border: 1px solid var(--border-light);
        border-radius: 30px;
        padding: 0.6rem 2.5rem 0.6rem 1.2rem;
        font-size: 0.95rem;
        color: var(--text-primary);
        cursor: pointer;
        appearance: none;
        -webkit-appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%232a9d8f' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 1rem center;
        background-size: 14px;
    }

    .entries-select:focus {
        outline: none;
        border-color: var(--charity-teal);
    }

    .refresh-btn {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        border: 1px solid var(--border-light);
        background: var(--bg-surface);
        color: var(--text-secondary);
        cursor: pointer;
        transition: all 0.2s ease;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .refresh-btn:hover {
        background: var(--charity-teal);
        color: white;
        transform: rotate(180deg);
        border-color: var(--charity-teal);
    }

    /* Conteneur responsive */
    .table-responsive {
        overflow-x: auto;
        border-radius: 0 0 20px 20px;
        box-shadow: var(--shadow-md);
        border: 1px solid var(--border-light);
        border-top: none;
    }

    /* Tableau moderne */
    .modern-table {
        width: 100%;
        border-collapse: collapse;
        background: var(--bg-surface);
        min-width: 1200px;
    }

    .modern-table thead {
        background: linear-gradient(135deg, var(--charity-teal), var(--charity-blue));
        position: sticky;
        top: 0;
        z-index: 10;
    }

    .modern-table th {
        padding: 1.2rem 1rem;
        text-align: left;
        font-weight: 600;
        color: white;
        font-size: 0.95rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        white-space: nowrap;
    }

    .modern-table th:first-child {
        border-radius: 0 0 0 0;
    }

    .modern-table th:last-child {
        border-radius: 0 0 0 0;
    }

    .modern-table td {
        padding: 1.2rem 1rem;
        border-bottom: 1px solid var(--border-light);
        color: var(--text-secondary);
        font-size: 0.95rem;
        vertical-align: middle;
    }

    .modern-table tbody tr {
        transition: all 0.2s ease;
    }

    .modern-table tbody tr:hover {
        background: linear-gradient(135deg, rgba(42, 157, 143, 0.05), rgba(26, 95, 122, 0.02));
        transform: scale(1.01);
        box-shadow: var(--shadow-md);
        position: relative;
        z-index: 5;
    }

    /* Badge ID */
    .id-badge {
        background: linear-gradient(135deg, var(--charity-teal), var(--charity-blue));
        color: white;
        padding: 0.4rem 0.8rem;
        border-radius: 30px;
        font-size: 0.85rem;
        font-weight: 600;
        display: inline-block;
        box-shadow: 0 4px 10px rgba(42, 157, 143, 0.2);
    }

    /* Images empilées */
    .image-stack {
        display: flex;
        align-items: center;
    }

    .mini-image {
        width: 35px;
        height: 35px;
        border-radius: 10px;
        background-size: cover;
        background-position: center;
        border: 2px solid var(--bg-surface);
        margin-right: -10px;
        box-shadow: var(--shadow-sm);
        transition: all 0.2s ease;
    }

    .mini-image:hover {
        transform: translateY(-3px) scale(1.1);
        z-index: 2;
        box-shadow: var(--shadow-lg);
    }

    .image-count {
        background: var(--charity-teal);
        color: white;
        width: 30px;
        height: 30px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.75rem;
        font-weight: 600;
        border: 2px solid var(--bg-surface);
        margin-left: 5px;
    }

    /* Cellule de titre */
    .title-cell strong {
        color: var(--text-primary);
        font-size: 1rem;
        display: block;
        margin-bottom: 0.3rem;
    }

    /* Description courte */
    .short-desc {
        color: var(--text-tertiary);
        font-size: 0.9rem;
        line-height: 1.5;
        max-height: 3rem;
        overflow: hidden;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
    }

    /* Badge statistique */
    .stat-badge {
        background: linear-gradient(135deg, rgba(42, 157, 143, 0.1), rgba(26, 95, 122, 0.05));
        padding: 0.5rem 0.8rem;
        border-radius: 12px;
        display: inline-flex;
        flex-direction: column;
        align-items: center;
        border: 1px solid rgba(42, 157, 143, 0.2);
    }

    .stat-number {
        font-size: 1.2rem;
        font-weight: 700;
        color: var(--charity-teal);
    }

    .stat-label {
        font-size: 0.7rem;
        color: var(--text-tertiary);
    }

    /* Badge date */
    .date-badge {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        color: var(--text-secondary);
        font-size: 0.9rem;
    }

    .date-badge i {
        color: var(--charity-teal);
    }

    /* Boutons d'action */
    .action-buttons {
        display: flex;
        gap: 0.5rem;
        flex-wrap: wrap;
    }

    .action-btn {
        width: 38px;
        height: 38px;
        border-radius: 12px;
        border: none;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.2s ease;
        color: white;
        font-size: 1rem;
        box-shadow: var(--shadow-sm);
        position: relative;
    }

    .action-btn::before {
        content: attr(title);
        position: absolute;
        top: -30px;
        left: 50%;
        transform: translateX(-50%);
        background: var(--gray-800);
        color: white;
        font-size: 0.7rem;
        padding: 0.3rem 0.6rem;
        border-radius: 6px;
        white-space: nowrap;
        opacity: 0;
        visibility: hidden;
        transition: all 0.2s ease;
        pointer-events: none;
    }

    .action-btn:hover::before {
        opacity: 1;
        visibility: visible;
        top: -35px;
    }

    .action-btn:hover {
        transform: translateY(-3px);
    }

    .view-btn {
        background: linear-gradient(135deg, #3b82f6, #2563eb);
    }

    .edit-btn {
        background: linear-gradient(135deg, #f59e0b, #d97706);
    }

    .delete-btn {
        background: linear-gradient(135deg, #ef4444, #dc2626);
    }

    /* Pied du tableau */
    .table-footer {
        background: var(--bg-surface);
        border-radius: 0 0 20px 20px;
        padding: 1.2rem 1.5rem;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        border: 1px solid var(--border-light);
        border-top: none;
        box-shadow: var(--shadow-sm);
    }

    .table-info {
        color: var(--text-tertiary);
        font-size: 0.95rem;
    }

    .entries-info {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .entries-info i {
        color: var(--charity-teal);
    }

    /* Pagination */
    .pagination {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .page-btn {
        width: 38px;
        height: 38px;
        border-radius: 12px;
        border: 1px solid var(--border-light);
        background: var(--bg-surface);
        color: var(--text-secondary);
        cursor: pointer;
        transition: all 0.2s ease;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .page-btn:hover:not(:disabled) {
        background: var(--charity-teal);
        color: white;
        border-color: var(--charity-teal);
        transform: translateY(-2px);
    }

    .page-btn:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    .page-numbers {
        display: flex;
        align-items: center;
        gap: 0.3rem;
    }

    .page-num {
        min-width: 38px;
        height: 38px;
        border-radius: 12px;
        border: 1px solid var(--border-light);
        background: var(--bg-surface);
        color: var(--text-secondary);
        cursor: pointer;
        transition: all 0.2s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.95rem;
        font-weight: 500;
    }

    .page-num:hover {
        border-color: var(--charity-teal);
        color: var(--charity-teal);
    }

    .page-num.active {
        background: linear-gradient(135deg, var(--charity-teal), var(--charity-blue));
        color: white;
        border-color: transparent;
        box-shadow: 0 4px 10px rgba(42, 157, 143, 0.3);
    }

    /* Actions du tableau */
    .table-actions {
        display: flex;
        gap: 0.5rem;
    }

    .export-btn, .print-btn {
        width: 38px;
        height: 38px;
        border-radius: 12px;
        border: 1px solid var(--border-light);
        background: var(--bg-surface);
        color: var(--text-secondary);
        cursor: pointer;
        transition: all 0.2s ease;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .export-btn:hover {
        background: #10b981;
        color: white;
        border-color: #10b981;
    }

    .print-btn:hover {
        background: #6b7280;
        color: white;
        border-color: #6b7280;
    }

    /* Stats Cards */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 1.5rem;
        margin: 2rem 0;
    }

    .stat-card {
        background: var(--bg-surface);
        border: 1px solid var(--border-light);
        border-radius: 20px;
        padding: 1.5rem;
        display: flex;
        align-items: center;
        gap: 1rem;
        transition: all 0.3s ease;
        box-shadow: var(--shadow-sm);
    }

    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: var(--shadow-lg);
    }

    .stat-icon {
        width: 60px;
        height: 60px;
        border-radius: 18px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.8rem;
    }

    .gradient-success {
        background: linear-gradient(135deg, #2a9d8f, #1a5f7a);
    }

    .gradient-purple {
        background: linear-gradient(135deg, #8b5cf6, #6d28d9);
    }

    .gradient-warning {
        background: linear-gradient(135deg, #f59e0b, #d97706);
    }

    .gradient-info {
        background: linear-gradient(135deg, #3b82f6, #1d4ed8);
    }

    .stat-details {
        flex: 1;
    }

    .stat-value {
        font-size: 1.8rem;
        font-weight: 700;
        color: var(--text-primary);
        display: block;
        line-height: 1.2;
    }

    .stat-label {
        font-size: 0.9rem;
        color: var(--text-tertiary);
    }

    /* ===== MODALS ===== */
    .modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.6);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        z-index: 10000;
        align-items: center;
        justify-content: center;
        padding: 1rem;
        opacity: 0;
        transition: opacity 0.3s ease;
    }

    .modal.active {
        display: flex;
        opacity: 1;
    }

    .modal-content {
        background: var(--bg-surface);
        border-radius: 28px;
        width: 100%;
        max-width: 600px;
        max-height: 90vh;
        overflow-y: auto;
        box-shadow: 0 30px 70px rgba(0, 0, 0, 0.3);
        animation: modalSlideIn 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
        border: 1px solid var(--border-light);
    }

    .modal-delete {
        max-width: 450px;
    }

    @keyframes modalSlideIn {
        from {
            opacity: 0;
            transform: translateY(50px) scale(0.9);
        }
        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }

    .modal-header {
        padding: 1.5rem 2rem;
        border-bottom: 1px solid var(--border-light);
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: linear-gradient(135deg, rgba(42, 157, 143, 0.05), rgba(26, 95, 122, 0.02));
        border-radius: 28px 28px 0 0;
    }

    .modal-header h3 {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--text-primary);
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .modal-header h3 i {
        font-size: 1.6rem;
    }

    .modal-close-btn {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        border: none;
        background: var(--bg-surface);
        color: var(--text-tertiary);
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
        box-shadow: var(--shadow-sm);
    }

    .modal-close-btn:hover {
        background: #fee2e2;
        color: #ef4444;
        transform: rotate(90deg) scale(1.1);
    }

    .modal-body {
        padding: 2rem;
    }

    .modal-footer {
        padding: 1.5rem 2rem;
        border-top: 1px solid var(--border-light);
        display: flex;
        justify-content: flex-end;
        gap: 1rem;
        background: var(--bg-surface-hover);
        border-radius: 0 0 28px 28px;
    }

    /* Formulaire dans les modals */
    .form-group {
        margin-bottom: 1.5rem;
    }

    .form-group label {
        display: block;
        margin-bottom: 0.5rem;
        font-weight: 600;
        color: var(--text-secondary);
        font-size: 0.95rem;
    }

    .form-group label i {
        color: var(--charity-teal);
        margin-right: 0.5rem;
        width: 20px;
    }

    .form-control {
        width: 100%;
        padding: 0.9rem 1.2rem;
        border: 2px solid var(--border-light);
        border-radius: 16px;
        font-size: 1rem;
        color: var(--text-primary);
        background: var(--bg-surface);
        transition: all 0.2s ease;
        font-family: inherit;
    }

    .form-control:focus {
        outline: none;
        border-color: var(--charity-teal);
        box-shadow: 0 0 0 4px rgba(42, 157, 143, 0.1);
    }

    textarea.form-control {
        resize: vertical;
        min-height: 80px;
    }

    .form-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
    }

    .form-group.half {
        margin-bottom: 1.5rem;
    }

    /* Upload d'images */
    .image-upload-container {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 1rem;
        margin-top: 0.5rem;
    }

    .image-upload-box {
        position: relative;
        background: var(--bg-surface-hover);
        border: 2px dashed var(--border-light);
        border-radius: 16px;
        padding: 1rem;
        text-align: center;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .image-upload-box:hover {
        border-color: var(--charity-teal);
        background: linear-gradient(135deg, rgba(42, 157, 143, 0.05), rgba(26, 95, 122, 0.02));
    }

    .image-upload-box input {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        opacity: 0;
        cursor: pointer;
    }

    .image-upload-box i {
        font-size: 2rem;
        color: var(--charity-teal);
        margin-bottom: 0.5rem;
    }

    .image-upload-box span {
        display: block;
        font-size: 0.9rem;
        color: var(--text-tertiary);
    }

    /* Boutons du modal */
    .modal-btn {
        padding: 0.9rem 2rem;
        border-radius: 50px;
        font-size: 1rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s ease;
        border: none;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }

    .modal-btn.cancel {
        background: transparent;
        color: var(--text-secondary);
        border: 1px solid var(--border-light);
    }

    .modal-btn.cancel:hover {
        background: var(--bg-surface-hover);
        transform: translateY(-2px);
    }

    .modal-btn.save {
        background: linear-gradient(135deg, var(--charity-teal), var(--charity-blue));
        color: white;
        box-shadow: 0 4px 15px rgba(42, 157, 143, 0.3);
    }

    .modal-btn.save:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(42, 157, 143, 0.4);
    }

    .modal-btn.delete {
        background: linear-gradient(135deg, #ef4444, #dc2626);
        color: white;
    }

    .modal-btn.delete:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(239, 68, 68, 0.4);
    }

    /* Modal de suppression */
    .delete-icon {
        text-align: center;
        font-size: 4rem;
        color: #ef4444;
        margin-bottom: 1rem;
        animation: shake 0.5s ease;
    }

    @keyframes shake {
        0%, 100% { transform: translateX(0); }
        25% { transform: translateX(-10px); }
        75% { transform: translateX(10px); }
    }

    .delete-message {
        font-size: 1.2rem;
        font-weight: 600;
        color: var(--text-primary);
        text-align: center;
        margin-bottom: 0.5rem;
    }

    .delete-warning {
        color: var(--text-tertiary);
        text-align: center;
        font-size: 0.9rem;
    }

    /* Modal de visualisation */
    .view-details {
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
    }

    .view-section {
        background: var(--bg-surface-hover);
        border-radius: 16px;
        padding: 1.2rem;
        border: 1px solid var(--border-light);
    }

    .view-section h4 {
        font-size: 1rem;
        font-weight: 600;
        color: var(--charity-teal);
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .view-images {
        display: flex;
        gap: 1rem;
        flex-wrap: wrap;
    }

    .view-image {
        width: 80px;
        height: 80px;
        border-radius: 12px;
        background-size: cover;
        background-position: center;
        border: 2px solid var(--border-light);
    }

    .view-stats {
        display: flex;
        gap: 2rem;
        flex-wrap: wrap;
    }

    .view-stat-item {
        text-align: center;
        background: var(--bg-surface);
        padding: 1rem;
        border-radius: 12px;
        flex: 1;
        min-width: 100px;
    }

    .view-stat-value {
        font-size: 1.8rem;
        font-weight: 700;
        color: var(--charity-teal);
        display: block;
    }

    .view-stat-label {
        font-size: 0.85rem;
        color: var(--text-tertiary);
    }

    .view-description {
        color: var(--text-secondary);
        line-height: 1.6;
    }

    /* ===== RESPONSIVE DESIGN ===== */
    @media (max-width: 1200px) {
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 992px) {
        .page-title {
            font-size: 1.8rem;
        }
        
        .table-toolbar {
            flex-direction: column;
            align-items: stretch;
        }
        
        .search-box {
            width: 100%;
        }
        
        .filter-options {
            justify-content: space-between;
        }
    }

    @media (max-width: 768px) {
        .page-header {
            flex-direction: column;
            align-items: stretch;
            gap: 1rem;
        }
        
        .page-subtitle {
            margin-left: 0;
        }
        
        .btn-add {
            width: 100%;
            justify-content: center;
        }
        
        .table-footer {
            flex-direction: column;
            align-items: stretch;
        }
        
        .pagination {
            justify-content: center;
        }
        
        .table-actions {
            justify-content: center;
        }
        
        .stats-grid {
            grid-template-columns: 1fr;
            gap: 1rem;
        }
        
        .form-row {
            grid-template-columns: 1fr;
        }
        
        .image-upload-container {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 480px) {
        .modal-content {
            margin: 0;
            max-height: 95vh;
        }
        
        .modal-header {
            padding: 1.2rem;
        }
        
        .modal-body {
            padding: 1.2rem;
        }
        
        .modal-footer {
            padding: 1.2rem;
            flex-direction: column;
        }
        
        .modal-btn {
            width: 100%;
            justify-content: center;
        }
        
        .action-buttons {
            flex-direction: column;
        }
        
        .action-btn {
            width: 100%;
        }
        
        .action-btn::before {
            display: none;
        }
    }

    /* Animation pour les lignes du tableau */
    @keyframes fadeInRow {
        from {
            opacity: 0;
            transform: translateY(10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .program-row {
        animation: fadeInRow 0.3s ease forwards;
    }

    .program-row:nth-child(1) { animation-delay: 0.05s; }
    .program-row:nth-child(2) { animation-delay: 0.1s; }
    .program-row:nth-child(3) { animation-delay: 0.15s; }
    .program-row:nth-child(4) { animation-delay: 0.2s; }
    .program-row:nth-child(5) { animation-delay: 0.25s; }
    /* ===================================== */
    /* ===== تنسيق حالة Status ===== */
    .status-cell {
        text-align: left;
    }

    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.5rem 1rem;
        border-radius: 30px;
        font-size: 0.9rem;
        font-weight: 500;
        white-space: nowrap;
        transition: all 0.2s ease;
    }

    .status-badge.active {
        background: linear-gradient(135deg, rgba(42, 157, 143, 0.1), rgba(26, 95, 122, 0.05));
        border: 1px solid rgba(42, 157, 143, 0.2);
    }

    .status-badge.inactive {
        background: linear-gradient(135deg, rgba(239, 68, 68, 0.1), rgba(220, 38, 38, 0.05));
        border: 1px solid rgba(239, 68, 68, 0.2);
    }

    .status-badge i {
        font-size: 1rem;
    }

    .status-badge span {
        color: var(--text-primary);
    }

    /* تحسينات للشاشات الصغيرة */
    @media (max-width: 768px) {
        .status-badge {
            padding: 0.4rem 0.8rem;
            font-size: 0.8rem;
        }
        
        .status-badge i {
            font-size: 0.9rem;
        }
    }

    /* تأثير hover */
    .status-badge:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-sm);
    }

    .status-badge.active:hover {
        background: linear-gradient(135deg, rgba(42, 157, 143, 0.15), rgba(26, 95, 122, 0.1));
    }

    .status-badge.inactive:hover {
        background: linear-gradient(135deg, rgba(239, 68, 68, 0.15), rgba(220, 38, 38, 0.1));
    }
</style>
<body>
    <div class="app-wrapper">
        <!-- SIDEBAR -->
        <aside id="sidebar" class="sidebar">
            <!-- Logo Section -->
            <div class="p-4 flex items-center justify-between border-b">
                <div class="flex items-center gap-3">
                    <div class="logo-box"><img src="/together_we_give/images/logo.ico" style="width: 50px;" alt=""></div>
                    <div class="logo-text">
                        <h2 class="text-base font-bold" style="color: var(--text-primary);">معان نعطي</h2>
                        <p class="text-xs" style="color: var(--text-tertiary);">Association Humanitaire</p>
                    </div>
                </div>
                <button id="toggleSidebarBtn" class="hidden lg:block" style="color: var(--text-tertiary);">
                    <i class="fas fa-chevron-left"></i>
                </button>
            </div>

            <!-- Navigation Menu -->
            <div class="flex-1 overflow-y-auto py-3">
                <div class="mb-4">
                    <p class="menu-title">TABLEAU DE BORD</p>
                    <a href="dashboard_president.php" class="sidebar-item ">
                        <i class="fas fa-chart-pie mr-3"></i>
                        <span class="sidebar-text">Tableau de bord</span>
                    </a>
                    <a href="../includes/Slaider_text.php" class="sidebar-item">
                        <i class="fas fa-sliders-h mr-3"></i>
                        <span class="sidebar-text">Slaider Text</span>
                    </a>
                    <a href="#" class="sidebar-item">
                        <i class="fas fa-chart-line mr-3"></i>
                        <span class="sidebar-text">Statistiques</span>
                    </a>
                    <a href="#" class="sidebar-item">
                        <i class="fas fa-users mr-3"></i>
                        <span class="sidebar-text">Bénéficiaires</span>
                    </a>
                    <a href="#" class="sidebar-item">
                        <i class="fas fa-hand-holding-heart mr-3"></i>
                        <span class="sidebar-text">Donateurs</span>
                    </a>
                </div>

                <div class="mb-4">
                    <p class="menu-title">GESTION</p>
                    <a href="programs.php" class="sidebar-item active">
                        <i class="fas fa-list mr-3"></i>
                        <span class="sidebar-text">Programs</span>
                    </a>
                    <a href="#" class="sidebar-item">
                        <i class="fas fa-donate mr-3"></i>
                        <span class="sidebar-text">Dons</span>
                    </a>
                    <a href="#" class="sidebar-item">
                        <i class="fas fa-file-invoice-dollar mr-3"></i>
                        <span class="sidebar-text">Finances</span>
                    </a>
                    <a href="#" class="sidebar-item">
                        <i class="fas fa-boxes mr-3"></i>
                        <span class="sidebar-text">Inventaire</span>
                    </a>
                </div>

                <div class="mb-4">
                    <p class="menu-title">COMMUNICATION</p>
                    <a href="#" class="sidebar-item">
                        <i class="fas fa-bullhorn mr-3"></i>
                        <span class="sidebar-text">Campagnes</span>
                        <span class="ml-2 w-2 h-2 rounded-full" style="background-color: var(--charity-sienna);"></span>
                    </a>
                    <a href="#" class="sidebar-item">
                        <i class="fas fa-envelope mr-3"></i>
                        <span class="sidebar-text">Messages</span>
                        <span class="ml-2 text-xs px-2 py-0.5 rounded-full" style="background-color: var(--charity-sienna); color: white;">3</span>
                    </a>
                    <a href="#" class="sidebar-item">
                        <i class="fas fa-calendar-check mr-3"></i>
                        <span class="sidebar-text">Événements</span>
                    </a>
                </div>

                <div>
                    <p class="menu-title">ADMINISTRATION</p>
                    <a href="#" class="sidebar-item">
                        <i class="fas fa-user-shield mr-3"></i>
                        <span class="sidebar-text">Administrateurs</span>
                    </a>
                    <a href="#" class="sidebar-item">
                        <i class="fas fa-cog mr-3"></i>
                        <span class="sidebar-text">Paramètres</span>
                    </a>
                    <a href="#" class="sidebar-item">
                        <i class="fas fa-question-circle mr-3"></i>
                        <span class="sidebar-text">Aide</span>
                    </a>
                </div>
            </div>

            <!-- User Profile -->
            <div class="p-4 border-t">
                <div class="flex items-center gap-3">
                    <?php if ($profile_image_src): ?>
                        <img src="<?php echo $profile_image_src; ?>" 
                            class="w-10 h-10 rounded-full object-cover"
                            style="border: 2px solid var(--charity-teal);"
                            alt="Photo de <?php echo htmlspecialchars($president_name); ?>"
                            loading="lazy"
                            onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($president_name); ?>&background=2a9d8f&color=fff&size=40';">
                    <?php else: ?>
                        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($president_name); ?>&background=2a9d8f&color=fff&size=40&length=2" 
                            class="w-10 h-10 rounded-full object-cover"
                            style="border: 2px solid var(--charity-teal);"
                            alt="Photo de <?php echo htmlspecialchars($president_name); ?>">
                    <?php endif; ?>
                    
                    <div class="logo-text">
                        <p class="font-medium" style="color: var(--text-primary);">
                            <?php echo htmlspecialchars($president_name); ?>
                        </p>
                        <p class="text-xs" style="color: var(--text-tertiary);">
                            <?php echo htmlspecialchars($president_role_formatted); ?>
                        </p>
                    </div>
            </div>
        </aside>

        <!-- Mobile Overlay -->
        <div id="sidebarOverlay" class="sidebar-overlay"></div>

        <!-- MAIN CONTENT -->
        <main id="mainContent" class="main-content expanded">
            <!-- HEADER -->
            <header class="header">
                <div class="flex items-center gap-3">
                    <button id="mobileMenuBtn" class="lg:hidden text-xl" style="color: var(--text-secondary);">
                        <i class="fas fa-bars"></i>
                    </button>
                    <div class="header-title">
                        <h1 class="page-title"> <i class="fas fa-list mr-2 text-xl text-charity-teal" style="font-size: 1.5rem;"></i> Programs</h1>
                        <p id="currentDate" class="header-date"></p>
                    </div>
                </div>

                <div class="flex items-center gap-2 sm:gap-3">
                    <!-- Theme Toggle -->
                    <button id="themeToggle" class="w-9 h-9 rounded-full flex items-center justify-center hover-bg header-btn" style="background-color: var(--gray-100); color: var(--text-secondary);">
                        <i id="themeIcon" class="fas fa-sun"></i>
                    </button>

                    <!-- Search Box -->
                    <!-- <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" placeholder="Rechercher...">
                    </div> -->
                    
                    <button class="md:hidden" style="color: var(--text-secondary);">
                        <i class="fas fa-search"></i>
                    </button>

                    <!-- Desktop Sidebar Toggle -->
                    <button id="toggleDesktopBtn" class="hidden lg:block header-btn" style="color: var(--text-tertiary);">
                        <i class="fas fa-outdent text-lg"></i>
                    </button>

                    <!-- Notifications -->
                    <div class="relative">
                        <button id="notifBtn" class="relative w-9 h-9 rounded-full flex items-center justify-center hover-bg header-btn" style="color: var(--text-secondary);">
                            <i class="fa-regular fa-bell text-lg "></i>
                            <span class="notification-dot"></span>
                        </button>
                        
                        <div id="notifPanel" class="dropdown-menu">
                            <div class="p-4 border-b">
                                <span class="font-semibold" style="color: var(--text-primary);">Notifications</span>
                                <span class="ml-2 text-xs px-2 py-1 rounded-full" style="background-color: var(--charity-teal); color: white;">5</span>
                            </div>
                            <div class="max-h-96 overflow-y-auto">
                                <div class="p-3 border-b hover-bg">
                                    <div class="flex gap-3">
                                        <div class="w-8 h-8 rounded-full bg-charity-teal-20 flex items-center justify-center" style="color: var(--charity-teal);">
                                            <i class="fas fa-donate"></i>
                                        </div>
                                        <div>
                                            <p class="text-sm font-medium" style="color: var(--text-primary);">Nouveau don · 5.000 DH</p>
                                            <span class="text-xs" style="color: var(--text-tertiary);">Il y a 2 heures</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="p-3 border-b hover-bg">
                                    <div class="flex gap-3">
                                        <div class="w-8 h-8 rounded-full bg-charity-gold-20 flex items-center justify-center" style="color: var(--charity-gold);">
                                            <i class="fas fa-user-plus"></i>
                                        </div>
                                        <div>
                                            <p class="text-sm font-medium" style="color: var(--text-primary);">Fatima a rejoint l'équipe</p>
                                            <span class="text-xs" style="color: var(--text-tertiary);">Il y a 5 heures</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="p-3 hover-bg">
                                    <div class="flex gap-3">
                                        <div class="w-8 h-8 rounded-full bg-charity-coral-20 flex items-center justify-center" style="color: var(--charity-coral);">
                                            <i class="fas fa-calendar-check"></i>
                                        </div>
                                        <div>
                                            <p class="text-sm font-medium" style="color: var(--text-primary);">Collecte de fonds le 25 déc.</p>
                                            <span class="text-xs" style="color: var(--text-tertiary);">Dans 3 jours</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="p-3 text-center border-t">
                                <a href="#" style="color: var(--charity-teal);" class="text-sm font-medium">Voir toutes les notifications</a>
                            </div>
                        </div>
                    </div>

                    <!-- Profile Menu -->
                    <div class="relative">
                        <!-- زر الملف الشخصي -->
                        <button id="profileBtn" class="profile-btn">
                            
                            <?php if ($profile_image_src): ?>
                                <!-- صورة من قاعدة البيانات (BLOB) -->
                                <img src="<?php echo $profile_image_src; ?>" 
                                    class="w-8 h-8 rounded-full object-cover"
                                    style="border: 2px solid var(--charity-teal);"
                                    alt="Photo de <?php echo htmlspecialchars($president_name); ?>"
                                    loading="lazy"
                                    onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($president_name); ?>&background=2a9d8f&color=fff&size=32';">
                            <?php else: ?>
                                <!-- صورة افتراضية -->
                                <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($president_name); ?>&background=2a9d8f&color=fff&size=32&length=2&font-size=0.33" 
                                    class="w-8 h-8 rounded-full object-cover"
                                    style="border: 2px solid var(--charity-teal);"
                                    alt="Photo de <?php echo htmlspecialchars($president_name); ?>">
                            <?php endif; ?>
                            
                            <div class="hidden md:block text-left">
                                <p class="text-sm font-medium" style="color: var(--text-primary);">
                                    <?php echo htmlspecialchars($president_name); ?>
                                </p>
                                <p class="text-xs" style="color: var(--text-tertiary);">
                                    <?php echo htmlspecialchars($president_role_formatted); ?>
                                </p>
                            </div>
                            <i class="fas fa-chevron-down text-xs" style="color: var(--text-tertiary); transition: transform 0.2s ease;"></i>
                        </button>
                        
                        <!-- القائمة المنسدلة -->
                        <div id="profileMenu" class="dropdown-menu">
                            <div class="p-4 border-b flex items-center gap-3">
                                <?php if ($profile_image_src): ?>
                                    <img src="<?php echo $profile_image_src; ?>" 
                                        class="w-10 h-10 rounded-full object-cover"
                                        style="border: 2px solid var(--charity-teal);"
                                        alt="Photo de profil">
                                <?php else: ?>
                                    <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($president_name); ?>&background=2a9d8f&color=fff&size=40&length=2" 
                                        class="w-10 h-10 rounded-full object-cover"
                                        style="border: 2px solid var(--charity-teal);"
                                        alt="Photo de profil">
                                <?php endif; ?>
                                <div>
                                    <p class="font-medium" style="color: var(--text-primary);">
                                        <?php echo htmlspecialchars($president_name); ?>
                                    </p>
                                    <p class="text-xs" style="color: var(--text-tertiary);">
                                        <?php echo htmlspecialchars($president_email); ?>
                                    </p>
                                </div>
                            </div>
                            
                            <div class="py-2">
                                <a href="profile.php" class="dropdown-item">
                                    <i class="fas fa-user mr-2" style="width: 1.25rem;"></i>
                                    Mon Profil
                                </a>
                                <a href="settings.php" class="dropdown-item">
                                    <i class="fas fa-cog mr-2" style="width: 1.25rem;"></i>
                                    Paramètres
                                </a>
                                <a href="security.php" class="dropdown-item">
                                    <i class="fas fa-shield-alt mr-2" style="width: 1.25rem;"></i>
                                    Sécurité
                                </a>
                                <div class="border-t my-2"></div>
                                <a href="?logout=true" class="dropdown-item">
                                    <i class="fas fa-sign-out-alt mr-2" style="width: 1.25rem;"></i>
                                    Déconnexion
                                </a>
                            </div>
                        </div>
                    </div>
            </header>

            <!-- PAGE CONTENT -->
            <div class="container py-4 md:py-6">
            <!-- En-tête de la page -->
            <div class="page-header">
                <div class="header-content">
                    <h2 class="page-title">
                        <i class="fas fa-hand-holding-heart" style="color: var(--charity-teal);"></i>
                        Gestion des Programmes
                    </h2>
                    <p class="page-subtitle">Gérez les programmes humanitaires de votre association</p>
                </div>
                <button class="btn-add" onclick="openAddModal()">
                    <i class="fas fa-plus-circle"></i>
                    Ajouter un programme
                </button>
            </div>
            
    <!-- Barre de recherche et filtres -->
    <div class="table-toolbar">
        <div class="search-box">
            <i class="fas fa-search"></i>
            <input type="text" id="searchInput" placeholder="Rechercher un programme..." onkeyup="filterTable()">
        </div>
        <div class="filter-options">
            <select id="entriesSelect" class="entries-select" onchange="changeEntries(this.value)">
                <option value="5">5 lignes</option>
                <option value="10" selected>10 lignes</option>
                <option value="25">25 lignes</option>
                <option value="50">50 lignes</option>
                <option value="all">Tous</option>
            </select>
            <button class="refresh-btn" onclick="refreshTable()">
                <i class="fas fa-sync-alt"></i>
            </button>
        </div>
    </div>

    <!-- Conteneur du tableau -->
    <div class="table-responsive">
        <table class="modern-table" id="programsTable">
            <thead>
                <tr>
                    <th width="50">ID</th>
                    <th width="80">Images</th>
                    <th width="200">Titre</th>
                    <th width="250">Description courte</th>
                    <th width="100">Total P.</th>
                    <th width="100">Total C.</th>
                    <th width="100">Statut</th>
                    <th width="120">Date création</th>
                    <th width="150">Actions</th>
                </tr>
            </thead>
            <tbody id="tableBody">
                <?php if (empty($programs)): ?>
                    <!-- رسالة عند عدم وجود بيانات -->
                    <tr>
                        <td colspan="9" class="empty-state">
                            <div class="empty-state-content">
                                <i class="fas fa-database"></i>
                                <p>Aucun programme trouvé</p>
                                <span>Cliquez sur "Ajouter un programme" pour commencer</span>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($programs as $program): ?>
                        <tr class="program-row">
                            <td class="id-cell"><span class="id-badge">#<?php echo $program['programs_id']; ?></span></td>
                            <td class="images-cell">
                                <div class="image-stack">
                                    <?php 
                                    $has_images = false;
                                    for ($i = 1; $i <= 3; $i++):
                                        $image_field = 'image_data' . $i;
                                        if (!empty($program[$image_field])):
                                            $has_images = true;
                                            $image_src = 'data:image/jpeg;base64,' . base64_encode($program[$image_field]);
                                    ?>
                                        <div class="mini-image" style="background-image: url('<?php echo $image_src; ?>')" 
                                             title="Image <?php echo $i; ?>"></div>
                                    <?php 
                                        endif;
                                    endfor;
                                    
                                    if (!$has_images):
                                    ?>
                                        <div class="mini-image no-image">
                                            <i class="fas fa-image"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="title-cell">
                                <strong><?php echo htmlspecialchars($program['title']); ?></strong>
                            </td>
                            <td class="desc-cell">
                                <div class="short-desc">
                                    <?php echo htmlspecialchars($program['chourt_discription']); ?>
                                </div>
                            </td>
                            <td class="stats-cell">
                                <div class="stat-badge">
                                    <span class="stat-number"><?php echo number_format($program['totale_p']); ?></span>
                                    <span class="stat-label"><?php echo htmlspecialchars($program['text_totale_p']); ?></span>
                                </div>
                            </td>
                            <td class="stats-cell">
                                <div class="stat-badge">
                                    <span class="stat-number"><?php echo number_format($program['totale_c']); ?></span>
                                    <span class="stat-label"><?php echo htmlspecialchars($program['text_totale_c']); ?></span>
                                </div>
                            </td>
                            <td class="status-cell">
                                <?php 
                                $is_active = $program['is_active'] == 1;
                                $status_class = $is_active ? 'active' : 'inactive';
                                $status_text = $is_active ? 'Actif' : 'Inactif';
                                $status_icon = $is_active ? 'fa-check-circle' : 'fa-times-circle';
                                ?>
                                <div class="status-badge <?php echo $status_class; ?>">
                                    <i class="fas <?php echo $status_icon; ?>"></i>
                                    <span><?php echo $status_text; ?></span>
                                </div>
                            </td>
                            <td class="date-cell">
                                <div class="date-badge">
                                    <i class="far fa-calendar-alt"></i>
                                    <?php echo $program['created_at_formatted']; ?>
                                </div>
                            </td>
                            <td class="actions-cell">
                                <div class="action-buttons">
                                    <button class="action-btn view-btn" onclick="viewProgram(<?php echo $program['programs_id']; ?>)" title="Voir détails">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="action-btn edit-btn" onclick="editProgram(<?php echo $program['programs_id']; ?>)" title="Modifier">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="action-btn delete-btn" onclick="deleteProgram(<?php echo $program['programs_id']; ?>)" title="Supprimer">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pied du tableau avec pagination -->
    <div class="table-footer">
        <div class="table-info">
            <div class="entries-info">
                <i class="fas fa-database"></i>
                <span id="tableInfo">
                    <?php 
                    $total = count($programs);
                    $active_count = 0;
                    foreach ($programs as $p) {
                        if ($p['is_active'] == 1) $active_count++;
                    }
                    echo "Affichage de 1 à " . min(10, $total) . " sur $total programmes ($active_count actifs)";
                    ?>
                </span>
            </div>
        </div>
        
        <div class="pagination">
            <button class="page-btn" id="prevPage" onclick="changePage('prev')" disabled>
                <i class="fas fa-chevron-left"></i>
            </button>
            
            <div class="page-numbers" id="pageNumbers">
                <!-- سيتم إضافته بواسطة JavaScript -->
            </div>
            
            <button class="page-btn" id="nextPage" onclick="changePage('next')">
                <i class="fas fa-chevron-right"></i>
            </button>
        </div>
        
        <div class="table-actions">
            <button class="export-btn" onclick="exportTable()" title="Exporter en Excel">
                <i class="fas fa-file-excel"></i>
            </button>
            <button class="print-btn" onclick="printTable()" title="Imprimer">
                <i class="fas fa-print"></i>
            </button>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="stats-grid mt-5">
        <div class="stat-card">
            <div class="stat-icon gradient-success">
                <i class="fas fa-project-diagram"></i>
            </div>
            <div class="stat-details">
                <span class="stat-value"><?php echo $active_count; ?></span>
                <span class="stat-label">Programmes actifs</span>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon gradient-purple">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-details">
                <span class="stat-value">8,540</span>
                <span class="stat-label">Bénéficiaires</span>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon gradient-warning">
                <i class="fas fa-hand-holding-heart"></i>
            </div>
            <div class="stat-details">
                <span class="stat-value">245,000 DH</span>
                <span class="stat-label">Fonds collectés</span>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon gradient-info">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-details">
                <span class="stat-value">85%</span>
                <span class="stat-label">Taux de réussite</span>
            </div>
        </div>
    </div>

            <!-- MODALS (Fenêtres popup) -->
            
            <!-- Modal de visualisation -->
            <div id="viewModal" class="modal">
                <div class="modal-content modal-view">
                    <div class="modal-header">
                        <h3><i class="fas fa-eye" style="color: var(--charity-teal);"></i> Détails du programme</h3>
                        <button class="modal-close-btn" onclick="closeViewModal()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div class="modal-body" id="viewModalBody">
                        <!-- Le contenu sera injecté par JavaScript -->
                    </div>
                    <div class="modal-footer">
                        <button class="modal-btn cancel" onclick="closeViewModal()">Fermer</button>
                    </div>
                </div>
            </div>

            <!-- Modal d'édition -->
            <div id="editModal" class="modal">
                <div class="modal-content modal-edit">
                    <div class="modal-header">
                        <h3><i class="fas fa-edit" style="color: var(--charity-teal);"></i> Modifier le programme</h3>
                        <button class="modal-close-btn" onclick="closeEditModal()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div class="modal-body">
                        <form id="editForm" onsubmit="saveEdit(event)">
                            <input type="hidden" id="editId">
                            
                            <div class="form-group">
                                <label><i class="fas fa-heading"></i> Titre</label>
                                <input type="text" id="editTitle" class="form-control" required>
                            </div>
                            
                            <div class="form-group">
                                <label><i class="fas fa-align-left"></i> Description courte</label>
                                <textarea id="editShortDesc" class="form-control" rows="2" required></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label><i class="fas fa-align-justify"></i> Description longue</label>
                                <textarea id="editLongDesc" class="form-control" rows="3" required></textarea>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group half">
                                    <label><i class="fas fa-chart-line"></i> Total P.</label>
                                    <input type="number" id="editTotalP" class="form-control" required>
                                </div>
                                <div class="form-group half">
                                    <label><i class="fas fa-chart-bar"></i> Total C.</label>
                                    <input type="number" id="editTotalC" class="form-control" required>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group half">
                                    <label><i class="fas fa-tag"></i> Texte Total P.</label>
                                    <input type="text" id="editTextP" class="form-control" required>
                                </div>
                                <div class="form-group half">
                                    <label><i class="fas fa-tag"></i> Texte Total C.</label>
                                    <input type="text" id="editTextC" class="form-control" required>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label><i class="fas fa-toggle-on"></i> Statut</label>
                                <select id="editStatus" class="form-control" required>
                                    <option value="1">Actif</option>
                                    <option value="0">Inactif</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label><i class="fas fa-images"></i> Nouvelles Images <small class="text-muted">(Laissez vide pour conserver)</small></label>
                                <div class="image-upload-container">
                                    <div class="image-upload-box">
                                        <input type="file" id="editImage1" accept="image/*" onchange="previewImage(this, 'previewE1')">
                                        <div id="previewE1" class="image-preview" style="position:absolute; width:100%; height:100%; top:0; left:0; background-size:cover; background-position:center; z-index:1; border-radius:12px; pointer-events:none;"></div>
                                        <i class="fas fa-cloud-upload-alt" style="position:relative; z-index:2;"></i>
                                        <span style="position:relative; z-index:2;">Image 1</span>
                                    </div>
                                    <div class="image-upload-box">
                                        <input type="file" id="editImage2" accept="image/*" onchange="previewImage(this, 'previewE2')">
                                        <div id="previewE2" class="image-preview" style="position:absolute; width:100%; height:100%; top:0; left:0; background-size:cover; background-position:center; z-index:1; border-radius:12px; pointer-events:none;"></div>
                                        <i class="fas fa-cloud-upload-alt" style="position:relative; z-index:2;"></i>
                                        <span style="position:relative; z-index:2;">Image 2</span>
                                    </div>
                                    <div class="image-upload-box">
                                        <input type="file" id="editImage3" accept="image/*" onchange="previewImage(this, 'previewE3')">
                                        <div id="previewE3" class="image-preview" style="position:absolute; width:100%; height:100%; top:0; left:0; background-size:cover; background-position:center; z-index:1; border-radius:12px; pointer-events:none;"></div>
                                        <i class="fas fa-cloud-upload-alt" style="position:relative; z-index:2;"></i>
                                        <span style="position:relative; z-index:2;">Image 3</span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="modal-footer">
                                <button type="button" class="modal-btn cancel" onclick="closeEditModal()">Annuler</button>
                                <button type="submit" class="modal-btn save">Enregistrer</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Modal de suppression -->
            <div id="deleteModal" class="modal">
                <div class="modal-content modal-delete">
                    <div class="modal-header">
                        <h3><i class="fas fa-trash-alt" style="color: #ef4444;"></i> Confirmer la suppression</h3>
                        <button class="modal-close-btn" onclick="closeDeleteModal()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="delete-icon">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <p class="delete-message">Êtes-vous sûr de vouloir supprimer ce programme ?</p>
                        <p class="delete-warning">Cette action est irréversible.</p>
                        <input type="hidden" id="deleteId">
                    </div>
                    <div class="modal-footer">
                        <button class="modal-btn cancel" onclick="closeDeleteModal()">Annuler</button>
                        <button class="modal-btn delete" onclick="confirmDelete()">Supprimer</button>
                    </div>
                </div>
            </div>

            <!-- Modal d'ajout -->
            <div id="addModal" class="modal">
                <div class="modal-content modal-add">
                    <div class="modal-header">
                        <h3><i class="fas fa-plus-circle" style="color: var(--charity-teal);"></i> Ajouter un programme</h3>
                        <button class="modal-close-btn" onclick="closeAddModal()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div id="addFormError" class="alert alert-error" style="display: none; margin-bottom: 1rem;">
                            <i class="fas fa-exclamation-circle"></i>
                            <div id="errorMessages"></div>
                        </div>
                        
                        <form id="addForm" onsubmit="return saveAddProgram(event)">
                            <div class="form-group">
                                <label><i class="fas fa-heading"></i> Titre</label>
                                <input type="text" id="addTitle" class="form-control" required maxlength="50">
                            </div>
                            
                            <div class="form-group">
                                <label><i class="fas fa-align-left"></i> Description courte</label>
                                <textarea id="addShortDesc" class="form-control" rows="2" required></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label><i class="fas fa-align-justify"></i> Description longue</label>
                                <textarea id="addLongDesc" class="form-control" rows="3" required></textarea>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group half">
                                    <label><i class="fas fa-chart-line"></i> Total P.</label>
                                    <input type="number" id="addTotalP" class="form-control" min="1" required>
                                </div>
                                <div class="form-group half">
                                    <label><i class="fas fa-chart-bar"></i> Total C.</label>
                                    <input type="number" id="addTotalC" class="form-control" min="1" required>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group half">
                                    <label><i class="fas fa-tag"></i> Texte Total P.</label>
                                    <input type="text" id="addTextP" class="form-control" required maxlength="50">
                                </div>
                                <div class="form-group half">
                                    <label><i class="fas fa-tag"></i> Texte Total C.</label>
                                    <input type="text" id="addTextC" class="form-control" required maxlength="50">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label><i class="fas fa-toggle-on"></i> Statut</label>
                                <select id="addStatus" class="form-control" required>
                                    <option value="1" selected>Actif</option>
                                    <option value="0">Inactif</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label><i class="fas fa-images"></i> Images (3) <small class="text-muted">(Optionnel)</small></label>
                                <div class="image-upload-container">
                                    <div class="image-upload-box">
                                        <input type="file" id="image1" accept="image/*" onchange="previewImage(this, 'previewA1')">
                                        <div id="previewA1" class="image-preview" style="position:absolute; width:100%; height:100%; top:0; left:0; background-size:cover; background-position:center; z-index:1; border-radius:12px; pointer-events:none;"></div>
                                        <i class="fas fa-cloud-upload-alt" style="position:relative; z-index:2;"></i>
                                        <span style="position:relative; z-index:2;">Image 1</span>
                                    </div>
                                    <div class="image-upload-box">
                                        <input type="file" id="image2" accept="image/*" onchange="previewImage(this, 'previewA2')">
                                        <div id="previewA2" class="image-preview" style="position:absolute; width:100%; height:100%; top:0; left:0; background-size:cover; background-position:center; z-index:1; border-radius:12px; pointer-events:none;"></div>
                                        <i class="fas fa-cloud-upload-alt" style="position:relative; z-index:2;"></i>
                                        <span style="position:relative; z-index:2;">Image 2</span>
                                    </div>
                                    <div class="image-upload-box">
                                        <input type="file" id="image3" accept="image/*" onchange="previewImage(this, 'previewA3')">
                                        <div id="previewA3" class="image-preview" style="position:absolute; width:100%; height:100%; top:0; left:0; background-size:cover; background-position:center; z-index:1; border-radius:12px; pointer-events:none;"></div>
                                        <i class="fas fa-cloud-upload-alt" style="position:relative; z-index:2;"></i>
                                        <span style="position:relative; z-index:2;">Image 3</span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="modal-footer">
                                <button type="button" class="modal-btn cancel" onclick="closeAddModal()">Annuler</button>
                                <button type="submit" class="modal-btn save" id="submitBtn">Ajouter</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <footer class="footer">
                <p class="arabic text-xl mb-2">معان نعطي</p>
                <p class="mb-1">Association Humanitaire</p>
                <p>© 2025 Tous droits réservés. Ensemble, faisons la différence.</p>
            </footer>
        </div>
        </main>
    </div>
    <!-- javaScript -->
     <script src="../assets/js/programmes.js"></script>
    <script>
        (function() {
            // === DOM Elements ===
            const body = document.body;
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            const mobileMenuBtn = document.getElementById('mobileMenuBtn');
            const toggleSidebarBtn = document.getElementById('toggleSidebarBtn');
            const toggleDesktopBtn = document.getElementById('toggleDesktopBtn');
            const mainContent = document.getElementById('mainContent');
            const themeToggle = document.getElementById('themeToggle');
            const themeIcon = document.getElementById('themeIcon');
            const notifBtn = document.getElementById('notifBtn');
            const notifPanel = document.getElementById('notifPanel');
            const profileBtn = document.getElementById('profileBtn');
            const profileMenu = document.getElementById('profileMenu');

            // === Current Date ===
            const dateEl = document.getElementById('currentDate');
            if (dateEl) {
                const now = new Date();
                const options = { 
                    weekday: 'long', 
                    day: 'numeric', 
                    month: 'long', 
                    year: 'numeric' 
                };
                dateEl.textContent = now.toLocaleDateString('fr-FR', options);
            }

            // === Mobile Sidebar Functions ===
            function openMobileSidebar() {
                if (sidebar) {
                    sidebar.classList.add('mobile-open');
                    if (overlay) overlay.classList.add('active');
                    document.body.style.overflow = 'hidden';
                }
            }

            function closeMobileSidebar() {
                if (sidebar) {
                    sidebar.classList.remove('mobile-open');
                    if (overlay) overlay.classList.remove('active');
                    document.body.style.overflow = '';
                }
            }

            // Mobile menu button
            if (mobileMenuBtn) {
                mobileMenuBtn.addEventListener('click', openMobileSidebar);
            }

            // Overlay click
            if (overlay) {
                overlay.addEventListener('click', closeMobileSidebar);
            }

            // Close mobile sidebar on window resize
            window.addEventListener('resize', function() {
                if (window.innerWidth >= 1024) {
                    closeMobileSidebar();
                }
            });

            // === Desktop Sidebar Collapse ===
            function toggleSidebarCollapse() {
                if (!sidebar) return;
                
                sidebar.classList.toggle('collapsed');
                
                // Update main content class
                if (mainContent) {
                    if (sidebar.classList.contains('collapsed')) {
                        mainContent.classList.remove('expanded');
                        mainContent.classList.add('collapsed');
                    } else {
                        mainContent.classList.remove('collapsed');
                        mainContent.classList.add('expanded');
                    }
                }

                // Update icons
                const updateIcon = (btn, collapsedIcon, expandedIcon) => {
                    if (!btn) return;
                    const icon = btn.querySelector('i');
                    if (icon) {
                        if (sidebar.classList.contains('collapsed')) {
                            icon.classList.remove(expandedIcon);
                            icon.classList.add(collapsedIcon);
                        } else {
                            icon.classList.remove(collapsedIcon);
                            icon.classList.add(expandedIcon);
                        }
                    }
                };

                // Update both toggle buttons
                updateIcon(toggleSidebarBtn, 'fa-chevron-right', 'fa-chevron-left');
                updateIcon(toggleDesktopBtn, 'fa-indent', 'fa-outdent');
            }

            if (toggleSidebarBtn) {
                toggleSidebarBtn.addEventListener('click', toggleSidebarCollapse);
            }

            if (toggleDesktopBtn) {
                toggleDesktopBtn.addEventListener('click', toggleSidebarCollapse);
            }

            // === Theme Toggle ===
            let isDarkTheme = true; // Started with dark theme

            function toggleTheme() {
                body.classList.toggle('dark-theme');
                isDarkTheme = !isDarkTheme;
                
                if (themeIcon) {
                    if (isDarkTheme) {
                        themeIcon.classList.remove('fa-moon');
                        themeIcon.classList.add('fa-sun');
                    } else {
                        themeIcon.classList.remove('fa-sun');
                        themeIcon.classList.add('fa-moon');
                    }
                }
            }

            if (themeToggle) {
                themeToggle.addEventListener('click', toggleTheme);
            }

            // === Dropdown Menus ===
            // Close all dropdowns
            function closeAllDropdowns() {
                if (notifPanel) notifPanel.classList.remove('active');
                if (profileMenu) profileMenu.classList.remove('active');
            }

            // Notifications dropdown
            if (notifBtn && notifPanel) {
                notifBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    const isActive = notifPanel.classList.contains('active');
                    closeAllDropdowns();
                    if (!isActive) {
                        notifPanel.classList.add('active');
                    }
                });
            }

            // Profile dropdown
            if (profileBtn && profileMenu) {
                profileBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    const isActive = profileMenu.classList.contains('active');
                    closeAllDropdowns();
                    if (!isActive) {
                        profileMenu.classList.add('active');
                    }
                });
            }

            // Close dropdowns on click outside
            document.addEventListener('click', function(e) {
                if (notifPanel && !notifPanel.contains(e.target) && !notifBtn?.contains(e.target)) {
                    notifPanel.classList.remove('active');
                }
                if (profileMenu && !profileMenu.contains(e.target) && !profileBtn?.contains(e.target)) {
                    profileMenu.classList.remove('active');
                }
            });

            // Prevent clicks inside dropdowns from closing
            if (notifPanel) {
                notifPanel.addEventListener('click', function(e) {
                    e.stopPropagation();
                });
            }

            if (profileMenu) {
                profileMenu.addEventListener('click', function(e) {
                    e.stopPropagation();
                });
            }

            // === Initialize Sidebar State ===
            function initializeSidebar() {
                if (!sidebar || !mainContent) return;

                // Check if we're on desktop
                if (window.innerWidth >= 1024) {
                    // Check if sidebar is collapsed by default
                    if (sidebar.classList.contains('collapsed')) {
                        mainContent.classList.add('collapsed');
                    } else {
                        mainContent.classList.add('expanded');
                    }
                } else {
                    // On mobile, ensure sidebar is not collapsed
                    sidebar.classList.remove('collapsed');
                    mainContent.classList.add('expanded');
                }
            }

            // Run initialization
            initializeSidebar();

            // Re-initialize on resize
            window.addEventListener('resize', initializeSidebar);

            // === Animation for progress bars ===
            document.querySelectorAll('.progress-fill').forEach(function(bar) {
                const width = bar.style.width;
                bar.style.width = '0';
                setTimeout(function() {
                    bar.style.width = width;
                }, 300);
            });

            // === Smooth scroll for anchor links ===
            document.querySelectorAll('a[href^="#"]').forEach(function(anchor) {
                anchor.addEventListener('click', function(e) {
                    const href = this.getAttribute('href');
                    if (href === '#') return;
                    
                    const target = document.querySelector(href);
                    if (target) {
                        e.preventDefault();
                        target.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }
                });
            });
        })();
        // =============================
        // Fonction pour ajouter une nouvelle ligne au tableau
function addNewRowToTable(data) {
    const tbody = document.getElementById('tableBody');
    if (!tbody) return;
    
    // Supprimer le message "Aucun programme" s'il existe
    const emptyRow = tbody.querySelector('.empty-state');
    if (emptyRow) {
        emptyRow.closest('tr').remove();
    }
    
    const newRow = document.createElement('tr');
    newRow.className = 'program-row';
    
    // Status actif par défaut
    const isActive = 1;
    const statusClass = isActive ? 'active' : 'inactive';
    const statusText = isActive ? 'Actif' : 'Inactif';
    const statusIcon = isActive ? 'fa-check-circle' : 'fa-times-circle';
    const statusColor = isActive ? 'var(--charity-teal)' : '#ef4444';
    
    // Images par défaut
    const images = `
        <div class="image-stack">
            <div class="mini-image" style="background-image: url('https://via.placeholder.com/30/2a9d8f/ffffff?text=N')"></div>
            <div class="mini-image" style="background-image: url('https://via.placeholder.com/30/1a5f7a/ffffff?text=E')"></div>
            <div class="mini-image" style="background-image: url('https://via.placeholder.com/30/e9c46a/ffffff?text=W')"></div>
        </div>
    `;
    
    const today = new Date();
    const dateStr = today.toLocaleDateString('fr-FR');
    
    newRow.innerHTML = `
        <td class="id-cell"><span class="id-badge">${data.id}</span></td>
        <td class="images-cell">${images}</td>
        <td class="title-cell"><strong>${data.title}</strong></td>
        <td class="desc-cell"><div class="short-desc">${data.short_desc}</div></td>
        <td class="stats-cell"><div class="stat-badge"><span class="stat-number">${data.total_p}</span><span class="stat-label">${data.text_p}</span></div></td>
        <td class="stats-cell"><div class="stat-badge"><span class="stat-number">${data.total_c}</span><span class="stat-label">${data.text_c}</span></div></td>
        <td class="status-cell">
            <div class="status-badge ${statusClass}">
                <i class="fas ${statusIcon}" style="color: ${statusColor};"></i>
                <span>${statusText}</span>
            </div>
        </td>
        <td class="date-cell">
            <div class="date-badge">
                <i class="far fa-calendar-alt"></i>
                ${dateStr}
            </div>
        </td>
        <td class="actions-cell">
            <div class="action-buttons">
                <button class="action-btn view-btn" onclick="viewProgram('${data.id}')" title="Voir">
                    <i class="fas fa-eye"></i>
                </button>
                <button class="action-btn edit-btn" onclick="editProgram('${data.id}')" title="Modifier">
                    <i class="fas fa-edit"></i>
                </button>
                <button class="action-btn delete-btn" onclick="deleteProgram('${data.id}')" title="Supprimer">
                    <i class="fas fa-trash-alt"></i>
                </button>
            </div>
        </td>
    `;
    
    tbody.insertBefore(newRow, tbody.firstChild);
    collectTableData();
    updatePagination();
    displayCurrentPage();
    updateTableInfo();
}
    </script>
</body>
</html>