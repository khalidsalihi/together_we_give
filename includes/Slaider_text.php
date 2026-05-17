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
// ========================
// جلب بيانات slider من قاعدة البيانات
$slider_query = "SELECT * FROM slaider ORDER BY slaider_id DESC";
$slider_result = $conn->query($slider_query);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>معان نعطي · Slaider_text</title>
    <!-- Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300..700&family=Cairo:wght@400..700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/dashbord_president.css">
    <style>
        /* ===== STYLES DE LA PAGE ===== */

        /* En-tête de la page */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .header-content {
            flex: 1;
        }

        .page-title {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .page-subtitle {
            color: var(--text-tertiary);
            font-size: 1rem;
        }

        /* Bouton d'ajout */
        .btn-add {
            background: linear-gradient(135deg, var(--charity-teal), var(--charity-blue));
            color: white;
            border: none;
            border-radius: 12px;
            padding: 0.75rem 1.5rem;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            box-shadow: 0 4px 6px rgba(42, 157, 143, 0.25);
        }

        .btn-add:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 15px rgba(42, 157, 143, 0.3);
        }

        .btn-add i {
            font-size: 1.2rem;
        }

        /* Conteneur du tableau */
        .table-container {
            background: var(--bg-surface);
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--border-light);
            overflow: hidden;
            margin-bottom: 2rem;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        /* Tableau */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 800px;
        }

        .data-table thead {
            background: linear-gradient(135deg, rgba(42, 157, 143, 0.05), rgba(26, 95, 122, 0.05));
            border-bottom: 2px solid var(--charity-teal);
        }

        .data-table th {
            padding: 1.2rem 1rem;
            text-align: left;
            font-weight: 600;
            color: var(--text-primary);
            font-size: 0.95rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .data-table td {
            padding: 1rem;
            border-bottom: 1px solid var(--border-light);
            color: var(--text-secondary);
            font-size: 0.95rem;
        }

        .data-table tbody tr {
            transition: background-color 0.2s ease;
        }

        .data-table tbody tr:hover {
            background-color: rgba(42, 157, 143, 0.03);
        }

        /* Cellules spécifiques */
        .id-cell {
            font-weight: 600;
            color: var(--charity-teal);
            font-family: monospace;
        }

        .icon-cell {
            width: 80px;
            text-align: center;
        }

        .icon-wrapper {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, rgba(42, 157, 143, 0.1), rgba(26, 95, 122, 0.1));
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto;
            color: var(--charity-teal);
            font-size: 1.3rem;
            transition: all 0.2s ease;
        }

        .icon-wrapper:hover {
            transform: scale(1.1);
            background: linear-gradient(135deg, rgba(42, 157, 143, 0.2), rgba(26, 95, 122, 0.2));
        }

        .text-cell {
            max-width: 300px;
        }

        .text-content {
            max-height: 80px;
            overflow-y: auto;
            padding-right: 0.5rem;
            line-height: 1.5;
        }

        .text-content::-webkit-scrollbar {
            width: 4px;
        }

        .text-content::-webkit-scrollbar-track {
            background: var(--neutral-100);
            border-radius: 10px;
        }

        .text-content::-webkit-scrollbar-thumb {
            background: var(--charity-teal);
            border-radius: 10px;
        }

        /* Boutons d'action */
        .actions-cell {
            width: 150px;
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
            justify-content: center;
        }

        .action-btn {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s ease;
            color: white;
            font-size: 1rem;
        }

        .action-btn.view {
            background: linear-gradient(135deg, #3b82f6, #2563eb);
        }

        .action-btn.edit {
            background: linear-gradient(135deg, #f59e0b, #d97706);
        }

        .action-btn.delete {
            background: linear-gradient(135deg, #ef4444, #dc2626);
        }

        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 10px rgba(0, 0, 0, 0.2);
        }

        .action-btn:active {
            transform: translateY(0);
        }

        /* État vide */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem !important;
        }

        .empty-state-content {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 1rem;
            color: var(--text-tertiary);
        }

        .empty-state-content i {
            font-size: 4rem;
            color: var(--charity-teal);
            opacity: 0.5;
        }

        .empty-state-content p {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--text-secondary);
        }

        .empty-state-content span {
            font-size: 0.9rem;
            opacity: 0.8;
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(5px);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: var(--bg-surface);
            border-radius: 24px;
            width: 90%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
            animation: modalSlideIn 0.3s ease;
        }

        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .modal-header {
            padding: 1.5rem;
            border-bottom: 1px solid var(--border-light);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h3 {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--text-primary);
        }

        .modal-close {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            border: none;
            background: var(--neutral-100);
            color: var(--text-tertiary);
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-close:hover {
            background: #fee2e2;
            color: #ef4444;
            transform: rotate(90deg);
        }

        /* Formulaire dans le modal */
        #sliderForm {
            padding: 1.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--text-secondary);
            font-size: 0.95rem;
        }

        .form-label i {
            color: var(--charity-teal);
            margin-right: 0.5rem;
        }

        .form-input {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 2px solid var(--border-light);
            border-radius: 12px;
            font-size: 0.95rem;
            color: var(--text-primary);
            background: var(--bg-surface);
            transition: all 0.2s ease;
            font-family: inherit;
        }

        .form-input:focus {
            outline: none;
            border-color: var(--charity-teal);
            box-shadow: 0 0 0 3px rgba(42, 157, 143, 0.1);
        }

        textarea.form-input {
            resize: vertical;
            min-height: 100px;
        }

        /* Prévisualisation d'icône */
        .icon-preview-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .icon-preview {
            position: absolute;
            right: 1rem;
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: rgba(42, 157, 143, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--charity-teal);
            font-size: 1.2rem;
            pointer-events: none;
        }

        /* Suggestions d'icônes */
        .icon-suggestions {
            display: flex;
            gap: 0.5rem;
            margin-top: 0.5rem;
            flex-wrap: wrap;
        }

        .icon-suggestion {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: var(--neutral-100);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--charity-teal);
            cursor: pointer;
            transition: all 0.2s ease;
            font-size: 1.1rem;
        }

        .icon-suggestion:hover {
            background: var(--charity-teal);
            color: white;
            transform: scale(1.05);
        }

        /* Actions du modal */
        .modal-actions {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }

        .btn-cancel,
        .btn-save {
            flex: 1;
            padding: 0.75rem 1rem;
            border-radius: 12px;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .btn-cancel {
            background: var(--neutral-100);
            color: var(--text-secondary);
        }

        .btn-cancel:hover {
            background: var(--neutral-200);
        }

        .btn-save {
            background: linear-gradient(135deg, var(--charity-teal), var(--charity-blue));
            color: white;
        }

        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(42, 157, 143, 0.3);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .page-header {
                flex-direction: column;
                align-items: stretch;
            }
            
            .btn-add {
                width: 100%;
                justify-content: center;
            }
            
            .modal-content {
                width: 95%;
                margin: 1rem;
            }
        }

        @media (max-width: 480px) {
            .page-title {
                font-size: 1.4rem;
            }
            
            .action-buttons {
                flex-direction: column;
                align-items: center;
            }
            
            .action-btn {
                width: 100%;
            }
            
            .icon-suggestions {
                justify-content: center;
            }
        }
        /* ========================================= */
        /* ===== MODAL DE MODIFICATION AMÉLIORÉ ===== */
        .modern-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            z-index: 9999;
            align-items: center;
            justify-content: center;
            padding: 1rem;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .modern-modal.active {
            display: flex;
            opacity: 1;
        }

        .modern-modal-content {
            background: var(--bg-surface);
            border-radius: 28px;
            width: 100%;
            max-width: 550px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 25px 60px -15px rgba(0, 0, 0, 0.3);
            animation: modernModalSlide 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
            border: 1px solid var(--border-light);
        }

        @keyframes modernModalSlide {
            from {
                opacity: 0;
                transform: translateY(30px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .modern-modal-header {
            padding: 1.5rem 2rem;
            border-bottom: 1px solid var(--border-light);
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: linear-gradient(135deg, rgba(42, 157, 143, 0.03), rgba(26, 95, 122, 0.03));
            border-radius: 28px 28px 0 0;
        }

        .modern-modal-header h3 {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .modern-modal-header h3 i {
            color: var(--charity-teal);
            font-size: 1.6rem;
        }

        .modern-modal-close {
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

        .modern-modal-close:hover {
            background: #fee2e2;
            color: #ef4444;
            transform: rotate(90deg) scale(1.1);
        }

        .modern-modal-body {
            padding: 2rem;
        }

        /* بطاقة البيانات */
        .edit-card {
            background: var(--bg-surface);
            border-radius: 20px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            border: 1px solid var(--border-light);
            box-shadow: var(--shadow-sm);
        }

        .edit-card-title {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px dashed var(--border-light);
        }

        .edit-card-title i {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--charity-teal), var(--charity-blue));
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
        }

        .edit-card-title h4 {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--text-primary);
        }

        .edit-card-title span {
            font-size: 0.85rem;
            color: var(--text-tertiary);
            margin-left: auto;
            background: var(--bg-surface-hover);
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
        }

        .info-row {
            display: flex;
            margin-bottom: 1.2rem;
            align-items: flex-start;
            gap: 1rem;
        }

        .info-label {
            width: 100px;
            flex-shrink: 0;
            font-size: 0.9rem;
            color: var(--text-tertiary);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .info-label i {
            width: 24px;
            color: var(--charity-teal);
        }

        .info-value {
            flex: 1;
            font-size: 0.95rem;
            color: var(--text-primary);
            word-break: break-word;
        }

        .icon-display {
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            background: linear-gradient(135deg, rgba(42, 157, 143, 0.1), rgba(26, 95, 122, 0.1));
            padding: 0.5rem 1rem;
            border-radius: 30px;
        }

        .icon-display i {
            font-size: 1.2rem;
            color: var(--charity-teal);
        }

        .icon-display span {
            font-family: monospace;
            font-size: 0.9rem;
            color: var(--text-secondary);
        }

        /* حقل الإدخال المحسن */
        .form-group-modern {
            margin-bottom: 1.8rem;
        }

        .form-label-modern {
            display: block;
            margin-bottom: 0.6rem;
            font-weight: 600;
            color: var(--text-secondary);
            font-size: 0.95rem;
        }

        .form-label-modern i {
            color: var(--charity-teal);
            margin-right: 0.5rem;
            width: 20px;
        }

        .form-input-modern {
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

        .form-input-modern:focus {
            outline: none;
            border-color: var(--charity-teal);
            box-shadow: 0 0 0 4px rgba(42, 157, 143, 0.15);
        }

        textarea.form-input-modern {
            min-height: 120px;
            resize: vertical;
        }

        /* معاينة الأيقونة */
        .icon-preview-modern {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-top: 0.8rem;
            padding: 1rem;
            background: var(--bg-surface-hover);
            border-radius: 16px;
            border: 1px dashed var(--border-light);
        }

        .preview-box {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--charity-teal), var(--charity-blue));
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.8rem;
            box-shadow: 0 8px 15px rgba(42, 157, 143, 0.2);
        }

        .preview-text {
            flex: 1;
        }

        .preview-text .small {
            font-size: 0.8rem;
            color: var(--text-tertiary);
            display: block;
            margin-bottom: 0.2rem;
        }

        .preview-text .icon-class {
            font-family: monospace;
            font-size: 0.9rem;
            color: var(--text-primary);
            background: var(--bg-surface);
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            display: inline-block;
        }

        /* اقتراحات الأيقونات */
        .icon-suggestions-modern {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
            flex-wrap: wrap;
        }

        .icon-suggestion-modern {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: var(--bg-surface-hover);
            border: 1px solid var(--border-light);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--charity-teal);
            cursor: pointer;
            transition: all 0.2s ease;
            font-size: 1.2rem;
        }

        .icon-suggestion-modern:hover {
            background: linear-gradient(135deg, var(--charity-teal), var(--charity-blue));
            color: white;
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 8px 15px rgba(42, 157, 143, 0.3);
            border-color: transparent;
        }

        /* أزرار الإجراءات */
        .modern-modal-actions {
            display: flex;
            gap: 1rem;
            margin-top: 2.5rem;
        }

        .btn-modern-cancel,
        .btn-modern-save {
            flex: 1;
            padding: 1rem 1.5rem;
            border-radius: 16px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
        }

        .btn-modern-cancel {
            background: var(--bg-surface-hover);
            color: var(--text-secondary);
            border: 1px solid var(--border-light);
        }

        .btn-modern-cancel:hover {
            background: #fee2e2;
            color: #ef4444;
            border-color: #fecaca;
            transform: translateY(-2px);
        }

        .btn-modern-save {
            background: linear-gradient(135deg, var(--charity-teal), var(--charity-blue));
            color: white;
            box-shadow: 0 8px 20px rgba(42, 157, 143, 0.3);
        }

        .btn-modern-save:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 25px rgba(42, 157, 143, 0.4);
        }

        .btn-modern-save:active {
            transform: translateY(-1px);
        }

        /* مؤشر التحميل */
        .loading-spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 0.8s linear infinite;
            margin-right: 0.5rem;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* رسائل الخطأ */
        .error-message {
            background: #fee2e2;
            color: #b91c1c;
            padding: 0.8rem 1rem;
            border-radius: 12px;
            font-size: 0.9rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            border: 1px solid #fecaca;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .modern-modal-content {
                max-width: 95%;
                margin: 0.5rem;
            }
            
            .modern-modal-header {
                padding: 1.2rem 1.5rem;
            }
            
            .modern-modal-header h3 {
                font-size: 1.3rem;
            }
            
            .modern-modal-body {
                padding: 1.5rem;
            }
            
            .info-row {
                flex-direction: column;
                gap: 0.3rem;
            }
            
            .info-label {
                width: auto;
            }
            
            .icon-suggestions-modern {
                justify-content: center;
            }
            
            .modern-modal-actions {
                flex-direction: column;
            }
        }

        @media (max-width: 480px) {
            .modern-modal-header {
                padding: 1rem;
            }
            
            .modern-modal-body {
                padding: 1rem;
            }
            
            .edit-card {
                padding: 1rem;
            }
            
            .icon-preview-modern {
                flex-direction: column;
                text-align: center;
            }
            
            .preview-box {
                margin: 0 auto;
            }
            
            .btn-modern-cancel,
            .btn-modern-save {
                padding: 0.8rem 1rem;
            }
        }

        /* وضع مظلم للـ Modal */
        .dark-theme .modern-modal-content {
            border-color: var(--border-light);
        }

        .dark-theme .modern-modal-header {
            background: linear-gradient(135deg, rgba(42, 157, 143, 0.1), rgba(26, 95, 122, 0.1));
        }

        .dark-theme .edit-card {
            background: var(--bg-surface-hover);
            border-color: var(--border-light);
        }

        .dark-theme .icon-suggestion-modern {
            background: var(--bg-surface);
        }

        .dark-theme .icon-suggestion-modern:hover {
            background: linear-gradient(135deg, var(--charity-teal), var(--charity-blue));
        }

        .dark-theme .btn-modern-cancel {
            background: var(--bg-surface);
            border-color: var(--border-light);
        }
        /* ========================================= */
        /* ===== TABLE CONTROLS ===== */
        .table-footer {
            background: var(--bg-surface);
            border-top: 2px solid var(--border-light);
            padding: 1rem 1.5rem;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }

        .table-info {
            display: flex;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .show-entries {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            background: var(--bg-surface-hover);
            padding: 0.4rem 1rem;
            border-radius: 40px;
            border: 1px solid var(--border-light);
        }

        .show-entries label {
            font-size: 0.9rem;
            color: var(--text-secondary);
            white-space: nowrap;
        }

        .show-entries select {
            background: var(--bg-surface);
            border: 1px solid var(--border-light);
            border-radius: 30px;
            padding: 0.4rem 2rem 0.4rem 1rem;
            font-size: 0.9rem;
            color: var(--text-primary);
            cursor: pointer;
            appearance: none;
            -webkit-appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%232a9d8f' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 0.7rem center;
            background-size: 16px;
        }

        .show-entries select:focus {
            outline: none;
            border-color: var(--charity-teal);
            box-shadow: 0 0 0 3px rgba(42, 157, 143, 0.1);
        }

        .records-count {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
            color: var(--text-tertiary);
            background: var(--bg-surface-hover);
            padding: 0.4rem 1rem;
            border-radius: 40px;
            border: 1px solid var(--border-light);
        }

        .records-count i {
            color: var(--charity-teal);
            font-size: 1rem;
        }

        .records-count .total {
            font-weight: 700;
            color: var(--charity-teal);
            font-size: 1.1rem;
            margin: 0 0.2rem;
        }

        /* Pagination */
        .pagination {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .pagination-btn {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            border: 1px solid var(--border-light);
            background: var(--bg-surface);
            color: var(--text-secondary);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s ease;
            font-size: 1rem;
        }

        .pagination-btn:hover:not(:disabled) {
            background: var(--charity-teal);
            color: white;
            border-color: var(--charity-teal);
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(42, 157, 143, 0.3);
        }

        .pagination-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            background: var(--bg-surface-hover);
        }

        .pagination-numbers {
            display: flex;
            align-items: center;
            gap: 0.3rem;
            flex-wrap: wrap;
        }

        .page-number {
            min-width: 40px;
            height: 40px;
            border-radius: 12px;
            border: 1px solid var(--border-light);
            background: var(--bg-surface);
            color: var(--text-secondary);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s ease;
            font-size: 0.95rem;
            font-weight: 500;
            padding: 0 0.5rem;
        }

        .page-number:hover {
            background: var(--bg-surface-hover);
            border-color: var(--charity-teal);
            color: var(--charity-teal);
        }

        .page-number.active {
            background: linear-gradient(135deg, var(--charity-teal), var(--charity-blue));
            color: white;
            border-color: transparent;
            box-shadow: 0 4px 10px rgba(42, 157, 143, 0.3);
        }

        .page-dots {
            color: var(--text-tertiary);
            font-weight: 600;
            margin: 0 0.2rem;
        }

        /* Quick actions */
        .quick-actions {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-left: auto;
        }

        .quick-action-btn {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            border: 1px solid var(--border-light);
            background: var(--bg-surface);
            color: var(--text-secondary);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s ease;
            font-size: 1rem;
            position: relative;
        }

        .quick-action-btn:hover {
            background: var(--charity-teal);
            color: white;
            border-color: var(--charity-teal);
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(42, 157, 143, 0.3);
        }

        .quick-action-btn .tooltip {
            position: absolute;
            top: -35px;
            left: 50%;
            transform: translateX(-50%);
            background: var(--gray-800);
            color: white;
            font-size: 0.75rem;
            padding: 0.3rem 0.6rem;
            border-radius: 6px;
            white-space: nowrap;
            opacity: 0;
            visibility: hidden;
            transition: all 0.2s ease;
            pointer-events: none;
        }

        .quick-action-btn:hover .tooltip {
            opacity: 1;
            visibility: visible;
            top: -40px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .table-footer {
                flex-direction: column;
                align-items: stretch;
                padding: 1rem;
            }
            
            .table-info {
                justify-content: center;
            }
            
            .pagination {
                justify-content: center;
            }
            
            .quick-actions {
                margin-left: 0;
                justify-content: center;
            }
        }

        @media (max-width: 480px) {
            .table-info {
                flex-direction: column;
                align-items: stretch;
            }
            
            .show-entries {
                width: 100%;
                justify-content: space-between;
            }
            
            .show-entries select {
                flex: 1;
            }
            
            .records-count {
                width: 100%;
                justify-content: center;
            }
            
            .pagination-numbers {
                order: -1;
                width: 100%;
                justify-content: center;
                margin-bottom: 0.5rem;
            }
            
            .page-number {
                min-width: 35px;
                height: 35px;
                font-size: 0.85rem;
            }
            
            .pagination-btn {
                width: 35px;
                height: 35px;
            }
        }

        /* Animation */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .table-footer {
            animation: fadeInUp 0.5s ease;
        }
    </style>
    
</head>
<body >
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
                    <a href="../dashboard/dashboard_president.php" class="sidebar-item">
                        <i class="fas fa-chart-pie mr-3"></i>
                        <span class="sidebar-text">Tableau de bord</span>
                    </a>
                    <a href="Slaider_text.php" class="sidebar-item active">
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
                    <a href="../dashboard/programs.php" class="sidebar-item">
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
                        <h1 class="page-title"> <i class="fas fa-sliders-h mr-2 text-xl text-charity-teal"></i> Slaider Text</h1>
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
                
                <!-- رأس الصفحة مع زر الإضافة -->
                <div class="page-header">
                    <div class="header-content">
                        <h2 class="page-title">
                            <i class="fas fa-sliders-h" style="color: var(--charity-teal);"></i>
                            Gestion du Slider
                        </h2>
                        <p class="page-subtitle">Gérez les textes et icônes de votre slider</p>
                    </div>
                    <button class="btn-add" onclick="openAddModal()">
                        <i class="fas fa-plus-circle"></i>
                        Ajouter un élément
                    </button>
                </div>

                <!-- جدول عرض البيانات -->
                <div class="table-container">
                    <div class="table-wrapper">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Icône</th>
                                    <th>Texte</th>
                                    <th>Create at</th>
                                    <th>Updated at</th>
                                    <th class="text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($slider_result && $slider_result->num_rows > 0): ?>
                                    <?php while($row = $slider_result->fetch_assoc()): ?>
                                    <tr>
                                        <td class="id-cell">#<?php echo $row['slaider_id']; ?></td>
                                        <td class="icon-cell">
                                            <div class="icon-wrapper">
                                                <i class="<?php echo htmlspecialchars($row['icon']); ?>"></i>
                                            </div>
                                        </td>
                                        <td class="text-cell">
                                            <div class="text-content">
                                                <?php echo htmlspecialchars($row['text']); ?>
                                            </div>
                                        </td>
                                        <td class="text-cell">
                                            <div class="text-content">
                                                <?php echo htmlspecialchars($row['created_at']); ?>
                                            </div>
                                        </td>
                                        <td class="text-cell">
                                            <div class="text-content">
                                                <?php echo htmlspecialchars($row['updated_at']); ?>
                                            </div>
                                        </td>
                                        <td class="actions-cell">
                                            <div class="action-buttons">
                                                <button class="action-btn view" onclick='viewItem(
                                                    <?php echo $row["slaider_id"]; ?>, 
                                                    "<?php echo htmlspecialchars(addslashes($row["text"])); ?>", 
                                                    "<?php echo htmlspecialchars($row["icon"]); ?>"
                                                )'>
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button class="action-btn edit" onclick="editItem(<?php echo $row['slaider_id']; ?>)">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="action-btn delete" onclick="deleteItem(<?php echo $row['slaider_id']; ?>)">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="empty-state">
                                            <div class="empty-state-content">
                                                <i class="fas fa-sliders-h"></i>
                                                <p>Aucun élément trouvé</p>
                                                <span>Cliquez sur "Ajouter un élément" pour commencer</span>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="6" style="padding: 0; border: none;">
                                        <div class="table-footer">
                                            <div class="table-info">
                                                <!-- عدد العناصر المعروضة -->
                                                <div class="show-entries">
                                                    <label>
                                                        <i class="fas fa-list"></i>
                                                        Afficher
                                                    </label>
                                                    <select id="entriesSelect" onchange="changeEntries(this.value)">
                                                        <option value="5">5</option>
                                                        <option value="10" selected>10</option>
                                                        <option value="25">25</option>
                                                        <option value="50">50</option>
                                                        <option value="100">100</option>
                                                        <option value="all">Tous</option>
                                                    </select>
                                                </div>
                                                
                                                <!-- عدد السجلات -->
                                                <div class="records-count">
                                                    <i class="fas fa-database"></i>
                                                    <span>
                                                        <span class="total" id="totalRecords"><?php echo $slider_result->num_rows; ?></span>
                                                        enregistrement(s)
                                                    </span>
                                                </div>
                                            </div>
                                            
                                            <!-- Pagination -->
                                            <div class="pagination">
                                                <button class="pagination-btn" id="prevPage" onclick="changePage('prev')" disabled>
                                                    <i class="fas fa-chevron-left"></i>
                                                </button>
                                                
                                                <div class="pagination-numbers" id="paginationNumbers">
                                                    <!-- سيتم إضافة أرقام الصفحات هنا بواسطة JavaScript -->
                                                </div>
                                                
                                                <button class="pagination-btn" id="nextPage" onclick="changePage('next')">
                                                    <i class="fas fa-chevron-right"></i>
                                                </button>
                                            </div>
                                            
                                            <!-- Actions rapides -->
                                            <div class="quick-actions">
                                                <button class="quick-action-btn" onclick="refreshTable()" title="Rafraîchir">
                                                    <i class="fas fa-sync-alt"></i>
                                                    <span class="tooltip">Rafraîchir</span>
                                                </button>
                                                <button class="quick-action-btn" onclick="exportToExcel()" title="Exporter Excel">
                                                    <i class="fas fa-file-excel"></i>
                                                    <span class="tooltip">Exporter Excel</span>
                                                </button>
                                                <button class="quick-action-btn" onclick="printTable()" title="Imprimer">
                                                    <i class="fas fa-print"></i>
                                                    <span class="tooltip">Imprimer</span>
                                                </button>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <!-- Footer -->
                <footer class="footer">
                    <p class="arabic text-xl mb-2">معان نعطي</p>
                    <p class="mb-1">Association Humanitaire</p>
                    <p>© 2025 Tous droits réservés. Ensemble, faisons la différence.</p>
                </footer>
            </div>

            <!-- Modal d'ajout/modification -->
            <div id="sliderModal" class="modal">
                <div class="modal-content">
                    <div class="modal-header">
                        <h3 id="modalTitle">Ajouter un élément</h3>
                        <button class="modal-close" onclick="closeModal()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <form id="sliderForm" method="POST" action="process_slider.php">
                        <input type="hidden" name="action" id="formAction" value="add">
                        <input type="hidden" name="slider_id" id="sliderId" value="">
                        
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-font"></i>
                                Texte
                            </label>
                            <textarea 
                                name="text" 
                                id="sliderText" 
                                class="form-input" 
                                rows="3" 
                                placeholder="Entrez le texte du slider..."
                                required
                            ></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-icons"></i>
                                Icône (classe Font Awesome)
                            </label>
                            <div class="icon-preview-wrapper">
                                <input 
                                    type="text" 
                                    name="icon" 
                                    id="sliderIcon" 
                                    class="form-input" 
                                    placeholder="ex: fas fa-heart"
                                    required
                                >
                                <div class="icon-preview" id="iconPreview">
                                    <i class="fas fa-eye"></i>
                                </div>
                            </div>
                            <div class="icon-suggestions">
                                <span class="icon-suggestion" onclick="setIcon('fas fa-heart')">
                                    <i class="fas fa-heart"></i>
                                </span>
                                <span class="icon-suggestion" onclick="setIcon('fas fa-star')">
                                    <i class="fas fa-star"></i>
                                </span>
                                <span class="icon-suggestion" onclick="setIcon('fas fa-hand-holding-heart')">
                                    <i class="fas fa-hand-holding-heart"></i>
                                </span>
                                <span class="icon-suggestion" onclick="setIcon('fas fa-users')">
                                    <i class="fas fa-users"></i>
                                </span>
                                <span class="icon-suggestion" onclick="setIcon('fas fa-donate')">
                                    <i class="fas fa-donate"></i>
                                </span>
                            </div>
                        </div>
                        
                        <div class="modal-actions">
                            <button type="button" class="btn-cancel" onclick="closeModal()">
                                Annuler
                            </button>
                            <button type="submit" class="btn-save">
                                <i class="fas fa-save"></i>
                                Enregistrer
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
    <!-- ============================== -->
    <!-- Modal d'affichage des détails -->
    <div id="viewModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>
                    <i class="fas fa-eye" style="color: var(--charity-teal); margin-right: 0.5rem;"></i>
                    Détails de l'élément
                </h3>
                <button class="modal-close" onclick="closeViewModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div class="modal-body" style="padding: 1.5rem;">
                
                <!-- ID de l'élément -->
                <div class="detail-card" style="background: linear-gradient(135deg, rgba(42, 157, 143, 0.05), rgba(26, 95, 122, 0.05)); border-radius: 16px; padding: 1.5rem; margin-bottom: 1.5rem; text-align: center;">
                    <div style="font-size: 0.9rem; color: var(--text-tertiary); margin-bottom: 0.5rem;">
                        <i class="fas fa-hashtag"></i> ID de l'élément
                    </div>
                    <div style="font-size: 2.5rem; font-weight: 700; color: var(--charity-teal);" id="view_id">#123</div>
                </div>
                
                <!-- Icône -->
                <div class="detail-card" style="background: var(--bg-surface); border: 1px solid var(--border-light); border-radius: 16px; padding: 1.5rem; margin-bottom: 1.5rem;">
                    <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1rem;">
                        <div style="width: 50px; height: 50px; background: linear-gradient(135deg, rgba(42, 157, 143, 0.1), rgba(26, 95, 122, 0.1)); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: var(--charity-teal); font-size: 1.5rem;">
                            <i class="fas fa-icons"></i>
                        </div>
                        <div>
                            <div style="font-size: 0.85rem; color: var(--text-tertiary); margin-bottom: 0.25rem;">Icône</div>
                            <div style="font-size: 1.1rem; font-weight: 500; color: var(--text-primary);" id="view_icon_class">fas fa-heart</div>
                        </div>
                    </div>
                    
                    <div style="display: flex; justify-content: center; padding: 2rem; background: var(--neutral-100); border-radius: 12px; margin-top: 0.5rem;">
                        <div style="width: 80px; height: 80px; background: linear-gradient(135deg, var(--charity-teal), var(--charity-blue)); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-size: 2.5rem; box-shadow: 0 10px 20px rgba(42, 157, 143, 0.3);">
                            <i id="view_icon_preview" class="fas fa-heart"></i>
                        </div>
                    </div>
                </div>
                
                <!-- Texte -->
                <div class="detail-card" style="background: var(--bg-surface); border: 1px solid var(--border-light); border-radius: 16px; padding: 1.5rem;">
                    <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1rem;">
                        <div style="width: 50px; height: 50px; background: linear-gradient(135deg, rgba(42, 157, 143, 0.1), rgba(26, 95, 122, 0.1)); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: var(--charity-teal); font-size: 1.5rem;">
                            <i class="fas fa-font"></i>
                        </div>
                        <div>
                            <div style="font-size: 0.85rem; color: var(--text-tertiary); margin-bottom: 0.25rem;">Texte</div>
                            <div style="font-size: 1.1rem; font-weight: 500; color: var(--text-primary);" id="view_text">Contenu du texte</div>
                        </div>
                    </div>
                    
                    <div style="background: var(--neutral-100); border-radius: 12px; padding: 1.5rem; margin-top: 0.5rem;">
                        <p id="view_text_content" style="color: var(--text-secondary); line-height: 1.6; font-size: 1rem; margin: 0;">
                            Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.
                        </p>
                    </div>
                </div>
                
                <!-- Bouton Fermer -->
                <div style="margin-top: 2rem; text-align: center;">
                    <button class="btn-cancel" onclick="closeViewModal()" style="width: auto; padding: 0.75rem 2rem; display: inline-flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-times"></i>
                        Fermer
                    </button>
                </div>
                
            </div>
        </div>
    </div>

    <!-- javaScript -->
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
       // === Modal Functions =================================================
        // فتح modal الإضافة
        function openAddModal() {
            document.getElementById('modalTitle').textContent = 'Ajouter un élément';
            document.getElementById('formAction').value = 'add';
            document.getElementById('sliderId').value = '';
            document.getElementById('sliderText').value = '';
            document.getElementById('sliderIcon').value = '';
            document.getElementById('iconPreview').innerHTML = '<i class="fas fa-eye"></i>';
            document.getElementById('sliderModal').classList.add('active');
        }

        // فتح modal التعديل
        function editItem(id) {
            // Ici vous feriez un appel AJAX pour récupérer les données
            // Pour l'exemple, on simule
            document.getElementById('modalTitle').textContent = 'Modifier l\'élément';
            document.getElementById('formAction').value = 'edit';
            document.getElementById('sliderId').value = id;
            
            // Exemple de remplissage (à adapter avec vos données)
            document.getElementById('sliderText').value = 'Texte existant';
            document.getElementById('sliderIcon').value = 'fas fa-heart';
            updateIconPreview();
            
            document.getElementById('sliderModal').classList.add('active');
        }

        // Afficher un élément
        function viewItem(id) {
            alert('Affichage de l\'élément #' + id);
            // Rediriger vers une page de détail
            // window.location.href = 'view_slider.php?id=' + id;
        }

        // Supprimer un élément
        function deleteItem(id) {
            if (confirm('Êtes-vous sûr de vouloir supprimer cet élément ?')) {
                // Rediriger vers la page de suppression
                window.location.href = 'process_slider.php?action=delete&id=' + id;
            }
        }

        // Fermer le modal
        function closeModal() {
            document.getElementById('sliderModal').classList.remove('active');
        }

        // Définir une icône suggérée
        function setIcon(iconClass) {
            document.getElementById('sliderIcon').value = iconClass;
            updateIconPreview();
        }

        // Mettre à jour la prévisualisation de l'icône
        function updateIconPreview() {
            const iconValue = document.getElementById('sliderIcon').value;
            const preview = document.getElementById('iconPreview');
            preview.innerHTML = '<i class="' + iconValue + '"></i>';
        }

        // Écouter les changements dans le champ icône
        document.getElementById('sliderIcon').addEventListener('input', updateIconPreview);

        // Fermer le modal en cliquant à l'extérieur
        document.getElementById('sliderModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });

        // Fermer avec la touche Echap
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModal();
            }
        });
    // ============================================================
        // فتح modal العرض مع البيانات
        function viewItem(id, text, icon) {
            // تعبئة البيانات في modal
            document.getElementById('view_id').textContent = '#' + id;
            document.getElementById('view_text').textContent = text;
            document.getElementById('view_text_content').textContent = text;
            document.getElementById('view_icon_class').textContent = icon;
            
            // تحديث معاينة الأيقونة
            const previewIcon = document.getElementById('view_icon_preview');
            previewIcon.className = icon; // تعيين الكلاس الجديد للأيقونة
            
            // إظهار modal
            document.getElementById('viewModal').classList.add('active');
        }

        // إغلاق modal العرض
        function closeViewModal() {
            document.getElementById('viewModal').classList.remove('active');
        }

        // إغلاق modal عند النقر خارجها
        document.getElementById('viewModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeViewModal();
            }
        });

        // إغلاق بضغط ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeViewModal();
                closeModal(); // إذا كان لديك modal آخر
            }
        });
        // ============================================================
        // ===== MODAL DE MODIFICATION AMÉLIORÉ =====
        // إنشاء عناصر Modal إذا لم تكن موجودة
        function createEditModal() {
            // التحقق إذا كان Modal موجوداً بالفعل
            if (document.getElementById('editModal')) return;
            
            const modalHTML = `
                <div id="editModal" class="modern-modal">
                    <div class="modern-modal-content">
                        <div class="modern-modal-header">
                            <h3>
                                <i class="fas fa-edit"></i>
                                Modifier l'élément
                            </h3>
                            <button class="modern-modal-close" onclick="closeEditModal()">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        
                        <div class="modern-modal-body">
                            <!-- بطاقة البيانات الحالية -->
                            <div class="edit-card" id="currentDataCard">
                                <div class="edit-card-title">
                                    <i class="fas fa-info-circle"></i>
                                    <h4>Données actuelles</h4>
                                    <span id="itemId">#---</span>
                                </div>
                                
                                <div class="info-row">
                                    <div class="info-label">
                                        <i class="fas fa-font"></i>
                                        Texte:
                                    </div>
                                    <div class="info-value" id="currentText"></div>
                                </div>
                                
                                <div class="info-row">
                                    <div class="info-label">
                                        <i class="fas fa-icons"></i>
                                        Icône:
                                    </div>
                                    <div class="info-value">
                                        <div class="icon-display" id="currentIconDisplay">
                                            <i class="fas fa-heart" id="currentIconPreview"></i>
                                            <span id="currentIconClass"></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- رسالة الخطأ -->
                            <div id="editError" class="error-message" style="display: none;">
                                <i class="fas fa-exclamation-circle"></i>
                                <span></span>
                            </div>
                            
                            <!-- نموذج التعديل -->
                            <form id="editForm" method="POST" action="process_slider.php">
                                <input type="hidden" name="action" value="edit">
                                <input type="hidden" name="slider_id" id="editSliderId" value="">
                                
                                <div class="form-group-modern">
                                    <label class="form-label-modern">
                                        <i class="fas fa-font"></i>
                                        Texte
                                    </label>
                                    <textarea 
                                        name="text" 
                                        id="editText" 
                                        class="form-input-modern" 
                                        rows="4" 
                                        placeholder="Entrez le texte du slider..."
                                        required
                                    ></textarea>
                                </div>
                                
                                <div class="form-group-modern">
                                    <label class="form-label-modern">
                                        <i class="fas fa-icons"></i>
                                        Icône (classe Font Awesome)
                                    </label>
                                    <input 
                                        type="text" 
                                        name="icon" 
                                        id="editIcon" 
                                        class="form-input-modern" 
                                        placeholder="ex: fas fa-heart"
                                        required
                                    >
                                    
                                    <!-- معاينة الأيقونة -->
                                    <div class="icon-preview-modern">
                                        <div class="preview-box" id="liveIconPreview">
                                            <i class="fas fa-heart"></i>
                                        </div>
                                        <div class="preview-text">
                                            <span class="small">Aperçu en direct</span>
                                            <span class="icon-class" id="liveIconClass">fas fa-heart</span>
                                        </div>
                                    </div>
                                    
                                    <!-- اقتراحات الأيقونات -->
                                    <div class="icon-suggestions-modern">
                                        <span class="icon-suggestion-modern" onclick="setEditIcon('fas fa-heart')">
                                            <i class="fas fa-heart"></i>
                                        </span>
                                        <span class="icon-suggestion-modern" onclick="setEditIcon('fas fa-star')">
                                            <i class="fas fa-star"></i>
                                        </span>
                                        <span class="icon-suggestion-modern" onclick="setEditIcon('fas fa-hand-holding-heart')">
                                            <i class="fas fa-hand-holding-heart"></i>
                                        </span>
                                        <span class="icon-suggestion-modern" onclick="setEditIcon('fas fa-users')">
                                            <i class="fas fa-users"></i>
                                        </span>
                                        <span class="icon-suggestion-modern" onclick="setEditIcon('fas fa-donate')">
                                            <i class="fas fa-donate"></i>
                                        </span>
                                        <span class="icon-suggestion-modern" onclick="setEditIcon('fas fa-gift')">
                                            <i class="fas fa-gift"></i>
                                        </span>
                                        <span class="icon-suggestion-modern" onclick="setEditIcon('fas fa-smile')">
                                            <i class="fas fa-smile"></i>
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="modern-modal-actions">
                                    <button type="button" class="btn-modern-cancel" onclick="closeEditModal()">
                                        <i class="fas fa-times"></i>
                                        Annuler
                                    </button>
                                    <button type="submit" class="btn-modern-save" id="saveButton">
                                        <i class="fas fa-save"></i>
                                        Enregistrer
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            `;
            
            document.body.insertAdjacentHTML('beforeend', modalHTML);
        }

        // فتح Modal التعديل
        function editItem(id) {
            // إنشاء Modal إذا لم يكن موجوداً
            createEditModal();
            
            const modal = document.getElementById('editModal');
            const errorDiv = document.getElementById('editError');
            const saveButton = document.getElementById('saveButton');
            
            // إخفاء رسالة الخطأ السابقة
            errorDiv.style.display = 'none';
            
            // عرض مؤشر التحميل على الزر
            const originalText = saveButton.innerHTML;
            saveButton.innerHTML = '<span class="loading-spinner"></span> Chargement...';
            saveButton.disabled = true;
            
            // إظهار Modal مع تعتيم الخلفية
            modal.classList.add('active');
            
            // جلب البيانات عبر AJAX
            fetch(`get_slider_item.php?id=${id}`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Erreur réseau');
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.error) {
                        throw new Error(data.error);
                    }
                    
                    // تعبئة البيانات في النموذج
                    document.getElementById('editSliderId').value = data.slaider_id;
                    document.getElementById('editText').value = data.text;
                    document.getElementById('editIcon').value = data.icon;
                    
                    // تعبئة بطاقة البيانات الحالية
                    document.getElementById('itemId').textContent = '#' + data.slaider_id;
                    document.getElementById('currentText').textContent = data.text;
                    document.getElementById('currentIconClass').textContent = data.icon;
                    
                    // تحديث معاينة الأيقونة الحالية
                    const currentIconPreview = document.getElementById('currentIconPreview');
                    currentIconPreview.className = data.icon;
                    
                    // تحديث المعاينة المباشرة
                    updateLivePreview();
                    
                    // إعادة زر الحفظ إلى حالته الطبيعية
                    saveButton.innerHTML = originalText;
                    saveButton.disabled = false;
                })
                .catch(error => {
                    console.error('Erreur:', error);
                    
                    // عرض رسالة الخطأ
                    errorDiv.querySelector('span').textContent = 'Erreur lors du chargement des données';
                    errorDiv.style.display = 'flex';
                    
                    // إعادة زر الحفظ
                    saveButton.innerHTML = originalText;
                    saveButton.disabled = false;
                });
        }

        // إغلاق Modal التعديل
        function closeEditModal() {
            const modal = document.getElementById('editModal');
            if (modal) {
                modal.classList.remove('active');
            }
        }

        // تحديث المعاينة المباشرة
        function updateLivePreview() {
            const iconInput = document.getElementById('editIcon');
            const livePreview = document.getElementById('liveIconPreview');
            const liveClass = document.getElementById('liveIconClass');
            
            if (iconInput && livePreview && liveClass) {
                const iconClass = iconInput.value.trim() || 'fas fa-heart';
                livePreview.innerHTML = `<i class="${iconClass}"></i>`;
                liveClass.textContent = iconClass;
            }
        }

        // تعيين أيقونة مقترحة
        function setEditIcon(iconClass) {
            const iconInput = document.getElementById('editIcon');
            if (iconInput) {
                iconInput.value = iconClass;
                updateLivePreview();
            }
        }

        // إغلاق Modal عند النقر خارجها
        document.addEventListener('click', function(e) {
            const modal = document.getElementById('editModal');
            if (modal && modal.classList.contains('active')) {
                if (e.target === modal) {
                    closeEditModal();
                }
            }
        });

        // إغلاق بضغط ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeEditModal();
                closeViewModal();
                closeModal(); // للـ modal العادي
            }
        });

        // مراقبة تغييرات حقل الأيقونة
        document.addEventListener('input', function(e) {
            if (e.target && e.target.id === 'editIcon') {
                updateLivePreview();
            }
        });
        // ============================================================
        // ===== TABLE CONTROLS =====
        let currentPage = 1;
        let entriesPerPage = 10;
        let totalPages = 1;
        let allData = [];

        // تجهيز البيانات عند تحميل الصفحة
        document.addEventListener('DOMContentLoaded', function() {
            // جمع البيانات من الجدول
            collectTableData();
            // تحديث واجهة التحكم
            updatePagination();
        });

        // جمع بيانات الجدول
        function collectTableData() {
            const rows = document.querySelectorAll('.data-table tbody tr');
            allData = [];
            
            rows.forEach(row => {
                if (!row.classList.contains('empty-state')) {
                    const id = row.querySelector('.id-cell')?.textContent || '';
                    const icon = row.querySelector('.icon-wrapper i')?.className || '';
                    const text = row.querySelector('.text-cell .text-content')?.textContent || '';
                    const created = row.querySelectorAll('.text-cell')[1]?.textContent || '';
                    const updated = row.querySelectorAll('.text-cell')[2]?.textContent || '';
                    
                    allData.push({ id, icon, text, created, updated, element: row });
                }
            });
            
            totalPages = Math.ceil(allData.length / entriesPerPage);
            document.getElementById('totalRecords').textContent = allData.length;
        }

        // تغيير عدد العناصر المعروضة
        function changeEntries(value) {
            if (value === 'all') {
                entriesPerPage = allData.length;
            } else {
                entriesPerPage = parseInt(value);
            }
            
            currentPage = 1;
            totalPages = Math.ceil(allData.length / entriesPerPage);
            updatePagination();
            displayCurrentPage();
        }

        // تغيير الصفحة
        function changePage(direction) {
            if (direction === 'prev' && currentPage > 1) {
                currentPage--;
            } else if (direction === 'next' && currentPage < totalPages) {
                currentPage++;
            }
            updatePagination();
            displayCurrentPage();
        }

        // الذهاب إلى صفحة محددة
        function goToPage(page) {
            if (page >= 1 && page <= totalPages) {
                currentPage = page;
                updatePagination();
                displayCurrentPage();
            }
        }

        // تحديث أزرار التنقل
        function updatePagination() {
            // تحديث حالة أزرار التنقل
            const prevBtn = document.getElementById('prevPage');
            const nextBtn = document.getElementById('nextPage');
            
            if (prevBtn) {
                prevBtn.disabled = currentPage === 1;
            }
            
            if (nextBtn) {
                nextBtn.disabled = currentPage === totalPages || totalPages === 0;
            }
            
            // إنشاء أرقام الصفحات
            createPageNumbers();
        }

        // إنشاء أرقام الصفحات
        function createPageNumbers() {
            const container = document.getElementById('paginationNumbers');
            if (!container) return;
            
            container.innerHTML = '';
            
            if (totalPages <= 7) {
                // عرض كل الأرقام إذا كان عدد الصفحات قليل
                for (let i = 1; i <= totalPages; i++) {
                    addPageNumber(container, i);
                }
            } else {
                // عرض أرقام مع نقاط للصفحات الكثيرة
                if (currentPage <= 3) {
                    // بداية القائمة
                    for (let i = 1; i <= 4; i++) addPageNumber(container, i);
                    container.innerHTML += '<span class="page-dots">...</span>';
                    addPageNumber(container, totalPages);
                } else if (currentPage >= totalPages - 2) {
                    // نهاية القائمة
                    addPageNumber(container, 1);
                    container.innerHTML += '<span class="page-dots">...</span>';
                    for (let i = totalPages - 3; i <= totalPages; i++) addPageNumber(container, i);
                } else {
                    // وسط القائمة
                    addPageNumber(container, 1);
                    container.innerHTML += '<span class="page-dots">...</span>';
                    for (let i = currentPage - 1; i <= currentPage + 1; i++) addPageNumber(container, i);
                    container.innerHTML += '<span class="page-dots">...</span>';
                    addPageNumber(container, totalPages);
                }
            }
        }

        // إضافة رقم صفحة
        function addPageNumber(container, pageNum) {
            const btn = document.createElement('button');
            btn.className = `page-number ${pageNum === currentPage ? 'active' : ''}`;
            btn.textContent = pageNum;
            btn.onclick = () => goToPage(pageNum);
            container.appendChild(btn);
        }

        // عرض الصفحة الحالية
        function displayCurrentPage() {
            const tbody = document.querySelector('.data-table tbody');
            if (!tbody) return;
            
            // إخفاء كل الصفوف
            allData.forEach(item => {
                if (item.element) {
                    item.element.style.display = 'none';
                }
            });
            
            // عرض صفوف الصفحة الحالية
            const start = (currentPage - 1) * entriesPerPage;
            const end = Math.min(start + entriesPerPage, allData.length);
            
            for (let i = start; i < end; i++) {
                if (allData[i] && allData[i].element) {
                    allData[i].element.style.display = '';
                }
            }
            
            // عرض رسالة إذا كانت الصفحة فارغة
            if (allData.length === 0) {
                showEmptyState();
            }
            
            // تحديث معلومات العرض
            updateDisplayInfo(start, end);
        }

        // تحديث معلومات العرض
        function updateDisplayInfo(start, end) {
            const infoElement = document.querySelector('.records-count span');
            if (infoElement && allData.length > 0) {
                infoElement.innerHTML = `
                    <span class="total">${start + 1}-${end}</span> sur 
                    <span class="total">${allData.length}</span> enregistrement(s)
                `;
            }
        }

        // عرض حالة فارغة
        function showEmptyState() {
            const tbody = document.querySelector('.data-table tbody');
            if (!tbody) return;
            
            const emptyRow = document.createElement('tr');
            emptyRow.innerHTML = `
                <td colspan="6" class="empty-state">
                    <div class="empty-state-content">
                        <i class="fas fa-sliders-h"></i>
                        <p>Aucun élément trouvé</p>
                        <span>Aucune donnée à afficher</span>
                    </div>
                </td>
            `;
            tbody.appendChild(emptyRow);
        }

        // تحديث الجدول (إعادة تحميل الصفحة)
        function refreshTable() {
            // إضافة تأثير تحميل
            const refreshBtn = document.querySelector('.quick-action-btn[onclick="refreshTable()"]');
            const originalHtml = refreshBtn.innerHTML;
            refreshBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            refreshBtn.disabled = true;
            
            // إعادة تحميل الصفحة
            setTimeout(() => {
                window.location.reload();
            }, 500);
        }

        // تصدير إلى Excel
        function exportToExcel() {
            // جمع البيانات
            let csv = "ID,Icone,Texte,Date création,Date modification\n";
            
            allData.forEach(item => {
                const id = item.id.replace('#', '');
                const text = item.text.replace(/,/g, ';'); // استبدال الفواصل لتجنب مشاكل CSV
                csv += `${id},"${item.icon}","${text}","${item.created}","${item.updated}"\n`;
            });
            
            // إنشاء ملف للتحميل
            const blob = new Blob(['\uFEFF' + csv], { type: 'text/csv;charset=utf-8;' }); // \uFEFF لـ UTF-8 مع BOM
            const link = document.createElement('a');
            const url = URL.createObjectURL(blob);
            
            link.href = url;
            link.setAttribute('download', 'slider_data.csv');
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            URL.revokeObjectURL(url);
            
            // رسالة تأكيد
            showNotification('Export réussi!', 'success');
        }

        // طباعة الجدول
        function printTable() {
            const table = document.querySelector('.data-table');
            const title = document.querySelector('.page-title').textContent;
            
            // إنشاء نافذة طباعة
            const printWindow = window.open('', '_blank');
            printWindow.document.write(`
                <html>
                <head>
                    <title>${title} - Impression</title>
                    <style>
                        body { font-family: Arial, sans-serif; padding: 20px; }
                        h1 { color: #2a9d8f; text-align: center; }
                        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
                        th { background: #2a9d8f; color: white; padding: 12px; text-align: left; }
                        td { padding: 10px; border-bottom: 1px solid #ddd; }
                        .icon-wrapper { background: #f0f0f0; display: inline-block; padding: 5px; border-radius: 5px; }
                        .footer { text-align: center; margin-top: 20px; color: #666; }
                    </style>
                </head>
                <body>
                    <h1>${title}</h1>
                    <table>
                        ${table.outerHTML}
                    </table>
                    <div class="footer">Généré le ${new Date().toLocaleDateString('fr-FR')}</div>
                </body>
                </html>
            `);
            
            printWindow.document.close();
            printWindow.focus();
            printWindow.print();
            
            showNotification('Prêt pour impression!', 'info');
        }

        // إظهار إشعار
        function showNotification(message, type = 'success') {
            // إنشاء عنصر الإشعار إذا لم يكن موجوداً
            let notification = document.querySelector('.table-notification');
            if (!notification) {
                notification = document.createElement('div');
                notification.className = 'table-notification';
                notification.style.cssText = `
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    padding: 15px 25px;
                    border-radius: 12px;
                    color: white;
                    font-weight: 500;
                    z-index: 9999;
                    animation: slideIn 0.3s ease;
                    box-shadow: 0 5px 20px rgba(0,0,0,0.2);
                `;
                document.body.appendChild(notification);
            }
            
            // تعيين اللون حسب النوع
            if (type === 'success') {
                notification.style.background = 'linear-gradient(135deg, #2a9d8f, #1a5f7a)';
            } else if (type === 'error') {
                notification.style.background = 'linear-gradient(135deg, #ef4444, #dc2626)';
            } else {
                notification.style.background = 'linear-gradient(135deg, #3b82f6, #2563eb)';
            }
            
            notification.innerHTML = `
                <i class="fas ${type === 'success' ? 'fa-check-circle' : type === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle'}"></i>
                <span style="margin-left: 10px;">${message}</span>
            `;
            
            // إخفاء الإشعار بعد 3 ثواني
            setTimeout(() => {
                notification.style.animation = 'slideOut 0.3s ease';
                setTimeout(() => {
                    if (notification.parentNode) {
                        notification.remove();
                    }
                }, 300);
            }, 3000);
        }

        // إضافة الأنيميشين للإشعارات
        const style = document.createElement('style');
        style.textContent = `
            @keyframes slideIn {
                from {
                    transform: translateX(100%);
                    opacity: 0;
                }
                to {
                    transform: translateX(0);
                    opacity: 1;
                }
            }
            
            @keyframes slideOut {
                from {
                    transform: translateX(0);
                    opacity: 1;
                }
                to {
                    transform: translateX(100%);
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>