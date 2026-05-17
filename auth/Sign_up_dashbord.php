<?php
// بدء تشغيل الجلسة بشكل آمن
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0);
ini_set('session.cookie_samesite', 'Strict');
session_start();

include '../config/Config.php';

// متغيرات لعرض الرسائل
$success_message = '';
$error_message = '';

if(isset($_POST['register'])) {
    
    // تنظيف المدخلات
    $nome = trim($_POST['nome']);
    $prenome = trim($_POST['prenome']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = $_POST['role'];
    
    // التحقق من صحة المدخلات
    $errors = [];
    
    if(empty($nome)) {
        $errors[] = "Le prénom est requis";
    }
    
    if(empty($prenome)) {
        $errors[] = "Le nom est requis";
    }
    
    if(empty($email)) {
        $errors[] = "L'email est requis";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Format d'email invalide";
    } elseif (strlen($email) > 255) {
        $errors[] = "L'email est trop long";
    }
    
    if(empty($password)) {
        $errors[] = "Le mot de passe est requis";
    } elseif (strlen($password) < 8) {
        $errors[] = "Le mot de passe doit contenir au moins 8 caractères";
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $errors[] = "Le mot de passe doit contenir au moins une lettre majuscule";
    } elseif (!preg_match('/[a-z]/', $password)) {
        $errors[] = "Le mot de passe doit contenir au moins une lettre minuscule";
    } elseif (!preg_match('/[0-9]/', $password)) {
        $errors[] = "Le mot de passe doit contenir au moins un chiffre";
    }
    
    if($password !== $confirm_password) {
        $errors[] = "Les mots de passe ne correspondent pas";
    }
    
    if(empty($role)) {
        $errors[] = "Le rôle est requis";
    } elseif (strlen($role) > 50) {
        $errors[] = "Le rôle est trop long";
    }
    
    // التحقق من عدم وجود البريد الإلكتروني مسبقاً
    if(empty($errors)) {
        $check_stmt = $conn->prepare("SELECT user_id FROM user WHERE email = ?");
        $check_stmt->bind_param("s", $email);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if($check_result->num_rows > 0) {
            $errors[] = "Cet email est déjà utilisé";
        }
        $check_stmt->close();
    }
    
    // إذا لم يكن هناك أخطاء، إدراج المستخدم الجديد
    if(empty($errors)) {
        
        // تشفير كلمة المرور
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // ===== معالجة رفع الصورة بالطريقة الجديدة =====
        $image_data = null;
        
        // التحقق من وجود الصورة وعدم وجود أخطاء في الرفع
        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['profile_image'];
            
            // التحقق من نوع الملف (باستخدام MIME type)
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            
            if (!in_array($file['type'], $allowed_types)) {
                $errors[] = "Format d'image non supporté. Seuls JPG, PNG, GIF, WebP sont autorisés!";
            }
            // التحقق من حجم الملف (max 5MB)
            elseif ($file['size'] > 5 * 1024 * 1024) {
                $errors[] = "L'image est trop volumineuse. Taille maximum: 5MB!";
            }
            else {
                // قراءة محتوى الصورة
                $image_data = file_get_contents($file['tmp_name']);
                
                if ($image_data === false) {
                    $errors[] = "Erreur lors de la lecture de l'image";
                }
            }
        } elseif (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            // إذا كان هناك خطأ في رفع الملف (باستثناء عدم وجود ملف)
            $upload_errors = [
                UPLOAD_ERR_INI_SIZE => "Le fichier dépasse la taille maximale autorisée par le serveur.",
                UPLOAD_ERR_FORM_SIZE => "Le fichier dépasse la taille maximale autorisée par le formulaire.",
                UPLOAD_ERR_PARTIAL => "Le fichier n'a été que partiellement téléchargé.",
                UPLOAD_ERR_NO_FILE => "", // Ignoré car nous traitons ce cas séparément
                UPLOAD_ERR_NO_TMP_DIR => "Dossier temporaire manquant.",
                UPLOAD_ERR_CANT_WRITE => "Échec de l'écriture du fichier sur le disque.",
                UPLOAD_ERR_EXTENSION => "Une extension PHP a arrêté le téléchargement du fichier."
            ];
            
            $error_code = $_FILES['profile_image']['error'];
            if (isset($upload_errors[$error_code]) && !empty($upload_errors[$error_code])) {
                $errors[] = "Erreur de téléchargement: " . $upload_errors[$error_code];
            }
        }
        
        // إذا لم يكن هناك أخطاء، إدراج المستخدم الجديد
        if(empty($errors)) {
            
            if ($image_data) {
                // مع الصورة - نستخدم image_data فقط (بدون image_name)
                $stmt = $conn->prepare("INSERT INTO user (nome, prenome, email, passwords, role, image_data, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
                $stmt->bind_param("ssssss", $nome, $prenome, $email, $hashed_password, $role, $image_data);
            } else {
                // بدون صورة
                $stmt = $conn->prepare("INSERT INTO user (nome, prenome, email, passwords, role, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
                $stmt->bind_param("sssss", $nome, $prenome, $email, $hashed_password, $role);
            }
            
            if($stmt->execute()) {
                $success_message = "Compte créé avec succès ! Vous pouvez maintenant vous connecter.";
                
                // تسجيل العملية
                error_log("Nouvel utilisateur créé: " . $email . " avec rôle: " . $role);
                
            } else {
                $errors[] = "Erreur lors de la création du compte : " . $conn->error;
            }
            $stmt->close();
        }
    }
    
    // Afficher les erreurs
    if(!empty($errors)) {
        $error_message = implode("<br>", $errors);
    }
}

// Fonction pour obtenir le libellé du rôle
function getRoleLabel($role) {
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
        'charge_mission' => 'Chargé de mission'
    ];
    
    return $roles[$role] ?? $role;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Création de compte | معان نعطي</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ===== STYLES PAGE DE CRÉATION DE COMPTE ===== */
        :root {
            /* Couleurs du thème clair (par défaut) */
            --charity-blue: #1a5f7a;
            --charity-teal: #2a9d8f;
            --charity-gold: #e9c46a;
            --charity-coral: #f4a261;
            --charity-sienna: #e76f51;
            
            --neutral-900: #1a1a1a;
            --neutral-800: #2d2d2d;
            --neutral-700: #404040;
            --neutral-600: #5a5a5a;
            --neutral-500: #757575;
            --neutral-400: #a0a0a0;
            --neutral-300: #c7c7c7;
            --neutral-200: #e0e0e0;
            --neutral-100: #f5f5f5;
            --neutral-50: #fafafa;
            
            --bg-primary: #ffffff;
            --bg-secondary: #f8fafc;
            --bg-surface: #ffffff;
            
            --text-primary: #1a1a1a;
            --text-secondary: #404040;
            --text-tertiary: #5a5a5a;
            
            --gradient-primary: linear-gradient(135deg, var(--charity-blue) 0%, var(--charity-teal) 100%);
            --gradient-accent: linear-gradient(135deg, var(--charity-coral) 0%, var(--charity-sienna) 100%);
            --gradient-gold: linear-gradient(135deg, var(--charity-gold) 0%, #f4d35e 100%);
            
            --shadow-sm: 0 2px 4px rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
            --shadow-2xl: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            
            --border-radius-sm: 6px;
            --border-radius-md: 10px;
            --border-radius-lg: 14px;
            --border-radius-xl: 18px;
            --border-radius-full: 9999px;
            
            --transition-fast: 200ms cubic-bezier(0.4, 0, 0.2, 1);
            --transition-base: 300ms cubic-bezier(0.4, 0, 0.2, 1);
            --transition-slow: 400ms cubic-bezier(0.4, 0, 0.2, 1);
        }

        body.dark-theme {
            --charity-blue: #3ba0b5;
            --charity-teal: #4fb3a6;
            --charity-gold: #eed484;
            --charity-coral: #f7b48a;
            --charity-sienna: #ea9a82;
            
            --neutral-900: #f5f5f5;
            --neutral-800: #e0e0e0;
            --neutral-700: #c7c7c7;
            --neutral-600: #a0a0a0;
            --neutral-500: #757575;
            --neutral-400: #5a5a5a;
            --neutral-300: #404040;
            --neutral-200: #2d2d2d;
            --neutral-100: #1a1a1a;
            --neutral-50: #0a0a0a;
            
            --bg-primary: #0a0a0a;
            --bg-secondary: #1a1a1a;
            --bg-surface: #2d2d2d;
            
            --text-primary: #ffffff;
            --text-secondary: #e0e0e0;
            --text-tertiary: #c7c7c7;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }

        @import url('https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap');
        
        .arabic-text {
            font-family: 'Cairo', sans-serif;
        }

        body {
            background: #ffffff;
            color: var(--text-primary);
            line-height: 1.6;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
            background-image: 
                radial-gradient(circle at 10% 20%, rgba(26, 95, 122, 0.03) 0%, transparent 20%),
                radial-gradient(circle at 90% 80%, rgba(42, 157, 143, 0.03) 0%, transparent 20%);
            transition: background-color var(--transition-base);
        }

        body.dark-theme {
            background: #1a1a1a;
            background-image: 
                radial-gradient(circle at 10% 20%, rgba(59, 160, 181, 0.1) 0%, transparent 20%),
                radial-gradient(circle at 90% 80%, rgba(79, 179, 166, 0.1) 0%, transparent 20%);
        }

        .theme-toggle {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
            background: white;
            border: 2px solid var(--charity-teal);
            border-radius: var(--border-radius-full);
            width: 48px;
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: var(--shadow-lg);
            transition: all var(--transition-fast);
            color: var(--charity-teal);
        }

        .theme-toggle:hover {
            transform: scale(1.1);
            box-shadow: var(--shadow-xl);
        }

        body.dark-theme .theme-toggle {
            background: #2d2d2d;
            color: var(--charity-gold);
            border-color: var(--charity-gold);
        }

        .register-container {
            display: flex;
            max-width: 1200px;
            width: 100%;
            background: var(--bg-primary);
            border-radius: var(--border-radius-xl);
            overflow: hidden;
            box-shadow: var(--shadow-2xl);
            animation: fadeIn 0.8s ease-out;
            transition: background-color var(--transition-base);
        }

        .register-left {
            flex: 1;
            background: var(--gradient-primary);
            color: white;
            padding: 3rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
        }

        .register-left::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" width="100" height="100" opacity="0.1"><path d="M20,50 Q50,20 80,50 Q50,80 20,50" fill="white"/></svg>') repeat,
                url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" width="100" height="100" opacity="0.05"><circle cx="50" cy="50" r="40" fill="white"/></svg>') repeat;
            background-size: 150px;
            animation: floatBackground 60s linear infinite;
        }

        body.dark-theme .register-left {
            background: linear-gradient(135deg, #1a1a1a 0%, #2d2d2d 100%);
        }

        .brand-section {
            position: relative;
            z-index: 1;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .logo-icon {
            width: 80px;
            height: 80px;
            background: rgba(255, 255, 255, 0.15);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: var(--shadow-lg);
            padding: 0.5rem;
            backdrop-filter: blur(5px);
        }

        .logo-icon img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            filter: brightness(0) invert(1);
        }

        .logo-text {
            font-size: 2rem;
            font-weight: 800;
            line-height: 1.2;
            font-family: 'Cairo', sans-serif;
        }

        .welcome-text h2 {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }

        .welcome-text p {
            font-size: 1rem;
            opacity: 0.9;
            margin-bottom: 2rem;
        }

        .benefits-list {
            list-style: none;
            margin-top: 2rem;
        }

        .benefits-list li {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
            font-size: 0.95rem;
            background: rgba(255, 255, 255, 0.1);
            padding: 0.8rem 1rem;
            border-radius: var(--border-radius-md);
            backdrop-filter: blur(10px);
        }

        .benefits-list i {
            color: var(--charity-gold);
        }

        .quote-section {
            position: relative;
            z-index: 1;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid rgba(255, 255, 255, 0.2);
        }

        .quote {
            font-style: italic;
            font-size: 1.1rem;
            margin-bottom: 0.5rem;
        }

        .register-right {
            flex: 1.2;
            padding: 3rem;
            background: var(--bg-primary);
            overflow-y: auto;
            max-height: 90vh;
        }

        .register-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .register-header h1 {
            font-size: 2rem;
            font-weight: 700;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
            font-family: 'Cairo', sans-serif;
        }

        .register-header p {
            color: var(--text-secondary);
        }

        .register-form {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .form-group.full-width {
            grid-column: span 2;
        }

        .form-label {
            font-weight: 600;
            font-size: 0.9rem;
            color: var(--text-secondary);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-label i {
            color: var(--charity-teal);
            width: 20px;
        }

        .input-group {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon {
            position: absolute;
            left: 1rem;
            color: var(--charity-teal);
            z-index: 1;
        }

        .form-input,
        .form-select {
            width: 100%;
            padding: 0.9rem 1rem 0.9rem 2.8rem;
            border: 2px solid var(--neutral-200);
            border-radius: var(--border-radius-lg);
            font-size: 0.95rem;
            color: var(--text-primary);
            background: var(--bg-surface);
            transition: all var(--transition-fast);
        }

        .form-input:focus,
        .form-select:focus {
            outline: none;
            border-color: var(--charity-teal);
            box-shadow: 0 0 0 3px rgba(42, 157, 143, 0.1);
        }

        .form-input::placeholder {
            color: var(--neutral-400);
        }

        .form-select {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%23666' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 1rem center;
            background-size: 16px;
            padding-right: 2.5rem;
        }

        .password-strength {
            margin-top: 0.5rem;
        }

        .strength-bar {
            height: 4px;
            background: var(--neutral-200);
            border-radius: 2px;
            overflow: hidden;
            margin-bottom: 0.5rem;
        }

        .strength-fill {
            height: 100%;
            width: 0;
            transition: width var(--transition-fast);
        }

        .strength-text {
            font-size: 0.8rem;
            color: var(--text-tertiary);
        }

        .strength-weak .strength-fill { background: #dc2626; width: 25%; }
        .strength-medium .strength-fill { background: #f59e0b; width: 50%; }
        .strength-strong .strength-fill { background: #10b981; width: 75%; }
        .strength-very-strong .strength-fill { background: #059669; width: 100%; }

        .password-requirements {
            list-style: none;
            font-size: 0.8rem;
            color: var(--text-tertiary);
            margin-top: 0.5rem;
        }

        .password-requirements li {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 0.25rem;
        }

        .password-requirements i {
            width: 16px;
            font-size: 0.8rem;
        }

        .requirement-met {
            color: #10b981;
        }

        .requirement-met i {
            color: #10b981;
        }

        .file-input-group {
            position: relative;
        }

        .file-input {
            width: 100%;
            padding: 0.9rem 1rem;
            border: 2px dashed var(--neutral-300);
            border-radius: var(--border-radius-lg);
            background: var(--bg-surface);
            cursor: pointer;
        }

        .file-input:hover {
            border-color: var(--charity-teal);
        }

        .file-preview {
            margin-top: 1rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            background: var(--neutral-100);
            border-radius: var(--border-radius-md);
        }

        .file-preview img {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .checkbox-input {
            width: 18px;
            height: 18px;
            accent-color: var(--charity-teal);
        }

        .checkbox-label {
            font-size: 0.9rem;
            color: var(--text-secondary);
        }

        .checkbox-label a {
            color: var(--charity-teal);
            text-decoration: none;
        }

        .checkbox-label a:hover {
            text-decoration: underline;
        }

        .register-button {
            background: var(--gradient-primary);
            color: white;
            border: none;
            border-radius: var(--border-radius-lg);
            padding: 1.2rem;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all var(--transition-base);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.8rem;
            margin-top: 1rem;
        }

        .register-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(26, 95, 122, 0.25);
        }

        .register-button i {
            transition: transform var(--transition-fast);
        }

        .register-button:hover i {
            transform: translateX(3px);
        }

        .login-link {
            text-align: center;
            margin-top: 2rem;
            color: var(--text-tertiary);
        }

        .login-link a {
            color: var(--charity-teal);
            text-decoration: none;
            font-weight: 600;
        }

        .login-link a:hover {
            text-decoration: underline;
        }

        .message-container {
            margin-bottom: 1.5rem;
        }

        .success-message {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
            border-radius: var(--border-radius-md);
            padding: 1rem;
            text-align: center;
            margin-bottom: 1rem;
        }

        .error-message {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
            border-radius: var(--border-radius-md);
            padding: 1rem;
            text-align: center;
            margin-bottom: 1rem;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes floatBackground {
            from {
                background-position: 0 0, 100px 100px;
            }
            to {
                background-position: 1000px 1000px, 1100px 1100px;
            }
        }

        @media (max-width: 968px) {
            .register-container {
                flex-direction: column;
            }
            
            .register-left {
                padding: 2rem;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .form-group.full-width {
                grid-column: span 1;
            }
        }

        @media (max-width: 480px) {
            .register-right {
                padding: 1.5rem;
            }
            
            .logo {
                flex-direction: column;
                text-align: center;
            }
            
            .logo-text {
                font-size: 1.5rem;
            }
        }

        .role-info {
            font-size: 0.8rem;
            color: var(--text-tertiary);
            margin-top: 0.25rem;
        }
        /* ============== */
        /* نفس الـ CSS السابق مع إضافة: */
        .file-info {
            font-size: 0.8rem;
            color: var(--text-tertiary);
            margin-top: 0.25rem;
        }
        .file-info i {
            color: var(--charity-teal);
        }
    </style>
</head>
<body>
    <button class="theme-toggle" id="themeToggle" aria-label="Changer le thème">
        <i class="fas fa-moon"></i>
    </button>

    <div class="register-container">
        <!-- Partie gauche -->
        <div class="register-left">
            <div class="brand-section">
                <div class="logo">
                    <div class="logo-icon">
                        <img src="/together_we_give/images/image.png" alt="Logo معان نعطي">
                    </div>
                    <div class="logo-text arabic-text">معان نعطي</div>
                </div>
                
                <div class="welcome-text">
                    <h2>Rejoignez notre équipe</h2>
                    <p>Créez votre compte pour accéder à l'espace membre et participer activement à nos actions humanitaires.</p>
                </div>
                
                <ul class="benefits-list">
                    <li>
                        <i class="fas fa-check-circle"></i>
                        <span>Accès aux rapports et statistiques</span>
                    </li>
                    <li>
                        <i class="fas fa-check-circle"></i>
                        <span>Gestion des projets humanitaires</span>
                    </li>
                    <li>
                        <i class="fas fa-check-circle"></i>
                        <span>Communication avec l'équipe</span>
                    </li>
                    <li>
                        <i class="fas fa-check-circle"></i>
                        <span>Suivi des dons et contributions</span>
                    </li>
                </ul>
            </div>
            
            <div class="quote-section">
                <p class="quote">"L'union fait la force. Ensemble, nous pouvons changer des vies."</p>
            </div>
        </div>
        
        <!-- Partie droite - Formulaire d'inscription -->
        <div class="register-right">
            <div class="register-header">
                <h1 class="arabic-text">Créer un compte</h1>
                <p>Devenez membre actif de notre association</p>
            </div>
            
            <?php if($success_message): ?>
                <div class="success-message">
                    <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
                </div>
            <?php endif; ?>
            
            <?php if($error_message): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
                </div>
            <?php endif; ?>
            
            <form class="register-form" method="post" enctype="multipart/form-data">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-user"></i>
                            Prénom
                        </label>
                        <div class="input-group">
                            <i class="fas fa-user input-icon"></i>
                            <input type="text" name="nome" class="form-input" placeholder="Votre prénom" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-user"></i>
                            Nom
                        </label>
                        <div class="input-group">
                            <i class="fas fa-user input-icon"></i>
                            <input type="text" name="prenome" class="form-input" placeholder="Votre nom" required>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-envelope"></i>
                        Email professionnel
                    </label>
                    <div class="input-group">
                        <i class="fas fa-envelope input-icon"></i>
                        <input type="email" name="email" class="form-input" placeholder="exemple@maan-nati.org" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-lock"></i>
                            Mot de passe
                        </label>
                        <div class="input-group">
                            <i class="fas fa-lock input-icon"></i>
                            <input type="password" name="password" id="password" class="form-input" placeholder="••••••••" required>
                            <button type="button" class="password-toggle" style="position: absolute; right: 1rem; background: none; border: none; color: var(--neutral-500); cursor: pointer;">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="password-strength" id="passwordStrength">
                            <div class="strength-bar">
                                <div class="strength-fill"></div>
                            </div>
                            <span class="strength-text">Entrez un mot de passe</span>
                        </div>
                        <ul class="password-requirements">
                            <li id="req-length"><i class="fas fa-circle"></i> 8 caractères minimum</li>
                            <li id="req-uppercase"><i class="fas fa-circle"></i> Une lettre majuscule</li>
                            <li id="req-lowercase"><i class="fas fa-circle"></i> Une lettre minuscule</li>
                            <li id="req-number"><i class="fas fa-circle"></i> Un chiffre</li>
                        </ul>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-lock"></i>
                            Confirmer le mot de passe
                        </label>
                        <div class="input-group">
                            <i class="fas fa-lock input-icon"></i>
                            <input type="password" name="confirm_password" id="confirm_password" class="form-input" placeholder="••••••••" required>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-briefcase"></i>
                        Rôle dans l'association
                    </label>
                    <div class="input-group">
                        <i class="fas fa-user-tag input-icon"></i>
                        <select name="role" class="form-select" required>
                            <option value="" disabled selected>Choisissez votre rôle</option>
                            <option value="president">Président de l'association</option>
                            <option value="vice_president">Vice-président</option>
                            <option value="secretaire">Secrétaire général</option>
                            <option value="secretaire_adjoint">Secrétaire adjoint</option>
                            <option value="tresorier">Trésorier</option>
                            <option value="tresorier_adjoint">Trésorier adjoint</option>
                            <option value="membre_bureau">Membre du bureau</option>
                            <option value="coordinateur">Coordinateur des projets</option>
                            <option value="responsable_com">Responsable communication</option>
                            <option value="charge_mission">Chargé de mission</option>
                            <option value="volontaire">Volontaire</option>
                            <option value="autre">Autre</option>
                        </select>
                    </div>
                    <div class="role-info">
                        <i class="fas fa-info-circle"></i> Ce rôle déterminera vos accès dans le tableau de bord
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-image"></i>
                        Photo de profil (optionnel)
                    </label>
                    <div class="file-input-group">
                        <input type="file" name="profile_image" id="profile_image" class="file-input" accept="image/*">
                    </div>
                    <div id="imagePreview" class="file-preview" style="display: none;">
                        <img src="" alt="Aperçu">
                        <span></span>
                    </div>
                </div>
                
                <div class="form-group">
                    <div class="checkbox-group">
                        <input type="checkbox" id="terms" class="checkbox-input" required>
                        <label for="terms" class="checkbox-label">
                            J'accepte les <a href="#">conditions d'utilisation</a> et la <a href="#">charte de l'association</a>
                        </label>
                    </div>
                </div>
                
                <button type="submit" name="register" class="register-button">
                    <i class="fas fa-user-plus"></i>
                    Créer mon compte
                </button>
                
                <div class="login-link">
                    Déjà membre ? <a href="login_dashbord.php">Connectez-vous</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function() {
            // Theme toggle
            const themeToggle = document.getElementById('themeToggle');
            const body = document.body;
            const themeIcon = themeToggle.querySelector('i');

            const savedTheme = localStorage.getItem('theme');
            if (savedTheme === 'dark') {
                body.classList.add('dark-theme');
                themeIcon.classList.remove('fa-moon');
                themeIcon.classList.add('fa-sun');
            }

            themeToggle.addEventListener('click', () => {
                body.classList.toggle('dark-theme');
                
                if (body.classList.contains('dark-theme')) {
                    themeIcon.classList.remove('fa-moon');
                    themeIcon.classList.add('fa-sun');
                    localStorage.setItem('theme', 'dark');
                } else {
                    themeIcon.classList.remove('fa-sun');
                    themeIcon.classList.add('fa-moon');
                    localStorage.setItem('theme', 'light');
                }
            });

            // Password visibility toggle
            document.querySelectorAll('.password-toggle').forEach(button => {
                button.addEventListener('click', function() {
                    const input = this.previousElementSibling;
                    const icon = this.querySelector('i');
                    
                    if (input.type === 'password') {
                        input.type = 'text';
                        icon.classList.remove('fa-eye');
                        icon.classList.add('fa-eye-slash');
                    } else {
                        input.type = 'password';
                        icon.classList.remove('fa-eye-slash');
                        icon.classList.add('fa-eye');
                    }
                });
            });

            // Password strength checker
            const passwordInput = document.getElementById('password');
            const strengthBar = document.querySelector('.strength-fill');
            const strengthText = document.querySelector('.strength-text');
            
            const reqLength = document.getElementById('req-length');
            const reqUppercase = document.getElementById('req-uppercase');
            const reqLowercase = document.getElementById('req-lowercase');
            const reqNumber = document.getElementById('req-number');

            function checkPasswordStrength(password) {
                const hasLength = password.length >= 8;
                const hasUppercase = /[A-Z]/.test(password);
                const hasLowercase = /[a-z]/.test(password);
                const hasNumber = /[0-9]/.test(password);
                
                // Update requirements
                updateRequirement(reqLength, hasLength);
                updateRequirement(reqUppercase, hasUppercase);
                updateRequirement(reqLowercase, hasLowercase);
                updateRequirement(reqNumber, hasNumber);
                
                // Calculate strength
                const strength = [hasLength, hasUppercase, hasLowercase, hasNumber].filter(Boolean).length;
                
                // Update strength bar
                const strengthClasses = ['strength-weak', 'strength-medium', 'strength-strong', 'strength-very-strong'];
                strengthBar.parentElement.parentElement.classList.remove(...strengthClasses);
                
                if(password.length === 0) {
                    strengthBar.style.width = '0';
                    strengthText.textContent = 'Entrez un mot de passe';
                } else if(strength === 1) {
                    strengthBar.parentElement.parentElement.classList.add('strength-weak');
                    strengthText.textContent = 'Faible';
                } else if(strength === 2) {
                    strengthBar.parentElement.parentElement.classList.add('strength-medium');
                    strengthText.textContent = 'Moyen';
                } else if(strength === 3) {
                    strengthBar.parentElement.parentElement.classList.add('strength-strong');
                    strengthText.textContent = 'Fort';
                } else if(strength === 4) {
                    strengthBar.parentElement.parentElement.classList.add('strength-very-strong');
                    strengthText.textContent = 'Très fort';
                }
            }

            function updateRequirement(element, met) {
                const icon = element.querySelector('i');
                if(met) {
                    element.classList.add('requirement-met');
                    icon.classList.remove('fa-circle');
                    icon.classList.add('fa-check-circle');
                } else {
                    element.classList.remove('requirement-met');
                    icon.classList.remove('fa-check-circle');
                    icon.classList.add('fa-circle');
                }
            }

            if(passwordInput) {
                passwordInput.addEventListener('input', function() {
                    checkPasswordStrength(this.value);
                });
            }

            // Confirm password match
            const confirmInput = document.getElementById('confirm_password');
            if(confirmInput && passwordInput) {
                confirmInput.addEventListener('input', function() {
                    if(this.value !== passwordInput.value) {
                        this.style.borderColor = '#dc2626';
                    } else {
                        this.style.borderColor = '#10b981';
                    }
                });
            }

            // Image preview
            const imageInput = document.getElementById('profile_image');
            const imagePreview = document.getElementById('imagePreview');
            
            if(imageInput) {
                imageInput.addEventListener('change', function() {
                    if(this.files && this.files[0]) {
                        const reader = new FileReader();
                        
                        reader.onload = function(e) {
                            imagePreview.style.display = 'flex';
                            imagePreview.querySelector('img').src = e.target.result;
                            imagePreview.querySelector('span').textContent = imageInput.files[0].name;
                        }
                        
                        reader.readAsDataURL(this.files[0]);
                    }
                });
            }
        })();
    </script>
</body>
</html>