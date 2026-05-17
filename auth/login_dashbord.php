<?php
// Configuration sécurisée de la session
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Mettre à 1 si HTTPS
ini_set('session.cookie_samesite', 'Strict');
session_start();

include '../config/Config.php';

// تعريف مصفوفة الرسائل
$message = [];

// Fonction pour journaliser les tentatives de connexion
function logLoginAttempt($email, $status, $message = '') {
    $logFile = __DIR__ . '/logs/login_attempts.log';
    $timestamp = date('Y-m-d H:i:s');
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    
    $logMessage = sprintf(
        "[%s] IP: %s | Email: %s | Status: %s | Message: %s | UA: %s\n",
        $timestamp,
        $ip,
        $email,
        $status,
        $message,
        $userAgent
    );
    
    // Créer le dossier logs s'il n'existe pas
    if (!is_dir(__DIR__ . '/logs')) {
        mkdir(__DIR__ . '/logs', 0755, true);
    }
    
    file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
}

// Fonction anti-brute force
function checkBruteForce($email) {
    $logFile = __DIR__ . '/logs/login_attempts.log';
    if (!file_exists($logFile)) return true;
    
    $lines = file($logFile);
    $attempts = 0;
    $timeWindow = time() - (15 * 60); // 15 minutes
    
    foreach (array_reverse($lines) as $line) {
        if (strpos($line, $email) !== false) {
            preg_match('/\[(.*?)\]/', $line, $matches);
            if (isset($matches[1])) {
                $logTime = strtotime($matches[1]);
                if ($logTime > $timeWindow) {
                    $attempts++;
                }
            }
        }
    }
    
    return $attempts < 5; // Maximum 5 tentatives
}

if(isset($_POST['submit'])){
    
    // Nettoyage des entrées
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    // Validation de l'email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message[] = '<p style="color:red; text-align:center;">Email invalide</p>';
        logLoginAttempt($email, 'ÉCHEC', 'Format email invalide');
    }
    // Vérification anti-brute force
    elseif (!checkBruteForce($email)) {
        $message[] = '<p style="color:red; text-align:center;">Trop de tentatives. Veuillez réessayer dans 15 minutes</p>';
        logLoginAttempt($email, 'BLOQUÉ', 'Protection brute force');
    }
    else {
        
        // Requête préparée pour éviter les injections SQL
        $stmt = $conn->prepare("SELECT user_id, nome, prenome, email, passwords, role, created_at FROM user WHERE email = ? LIMIT 1");
        
        if ($stmt === false) {
            die('Erreur de préparation de la requête: ' . $conn->error);
        }
        
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if($result->num_rows > 0){
            $row = $result->fetch_assoc();
            
            // Vérification du mot de passe avec password_verify()
            if (password_verify($password, $row['passwords'])) {
                
                // Régénération de l'ID de session
                session_regenerate_id(true);
                
                // Stockage sécurisé des informations
                $_SESSION['user_id'] = $row['user_id'];
                $_SESSION['user_name'] = $row['nome'] . ' ' . $row['prenome'];
                $_SESSION['user_email'] = $row['email'];
                $_SESSION['user_role'] = $row['role'];
                $_SESSION['login_time'] = time();
                $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'];
                $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'];
                
                // Journalisation de la connexion réussie
                logLoginAttempt($email, 'SUCCÈS', 'Rôle: ' . $row['role']);
                
                // Mise à jour de la dernière connexion
                $updateStmt = $conn->prepare("UPDATE user SET last_login = NOW() WHERE user_id = ?");
                if ($updateStmt) {
                    $updateStmt->bind_param("i", $row['user_id']);
                    $updateStmt->execute();
                    $updateStmt->close();
                }
                
                // Redirection basée sur le rôle
                switch(strtolower($row['role'])) {
                    case 'president':
                        $_SESSION['user_info'] = $row;
                        header('Location: ../dashboard/dashboard_president.php');
                        exit();
                        
                    case 'vice_president':
                        header('Location: dashboard_vice_president.php');
                        exit();
                        
                    case 'secretaire':
                        header('Location: dashboard_secretaire.php');
                        exit();
                        
                    case 'secretaire_adjoint':
                        header('Location: dashboard_secretaire_adjoint.php');
                        exit();
                        
                    case 'tresorier':
                        header('Location: dashboard_tresorier.php');
                        exit();
                        
                    case 'tresorier_adjoint':
                        header('Location: dashboard_tresorier_adjoint.php');
                        exit();
                        
                    case 'membre_bureau':
                        header('Location: dashboard_membre.php');
                        exit();
                        
                    case 'coordinateur':
                        header('Location: dashboard_coordinateur.php');
                        exit();
                        
                    case 'responsable_com':
                        header('Location: dashboard_communication.php');
                        exit();
                        
                    case 'charge_mission':
                        header('Location: dashboard_charge_mission.php');
                        exit();
                        
                    case 'admin':
                        header('Location: admin_dashboard.php');
                        exit();
                        
                    default:
                        header('Location: user_dashboard.php');
                        exit();
                }
                
            } else {
                $message[] = '<p style="color:red; text-align:center;">Email ou mot de passe incorrect!</p>';
                logLoginAttempt($email, 'ÉCHEC', 'Mot de passe incorrect');
            }
        } else {
            $message[] = '<p style="color:red; text-align:center;">Email ou mot de passe incorrect!</p>';
            logLoginAttempt($email, 'ÉCHEC', 'Email non trouvé');
        }
        
        $stmt->close();
    }
}

// Fonction de vérification de session
function checkSession() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login_dashbord.php');
        exit();
    }
    
    // Vérification de l'expiration de session (8 heures)
    if (time() - $_SESSION['login_time'] > 28800) {
        session_destroy();
        header('Location: login_dashbord.php?timeout=1');
        exit();
    }
    
    // Vérification optionnelle de l'IP
    if (isset($_SESSION['ip_address']) && $_SESSION['ip_address'] !== $_SERVER['REMOTE_ADDR']) {
        session_destroy();
        header('Location: login_dashbord.php?security=1');
        exit();
    }
}

// Fonction de déconnexion sécurisée
function logout() {
    session_start();
    
    // Journalisation de la déconnexion
    if (isset($_SESSION['user_email'])) {
        logLoginAttempt($_SESSION['user_email'], 'DÉCONNEXION', 'Utilisateur déconnecté');
    }
    
    // Effacement de toutes les variables de session
    $_SESSION = array();
    
    // Suppression du cookie de session
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Destruction de la session
    session_destroy();
    
    header('Location: login_dashbord.php');
    exit();
}

// Fonction pour obtenir le libellé du rôle en français
function getRoleLabel($role) {
    $roles = [
        'president' => 'Président',
        'vice_president' => 'Vice-président',
        'secretaire' => 'Secrétaire général',
        'secretaire_adjoint' => 'Secrétaire adjoint',
        'tresorier' => 'Trésorier',
        'tresorier_adjoint' => 'Trésorier adjoint',
        'membre_bureau' => 'Membre du bureau',
        'coordinateur' => 'Coordinateur',
        'responsable_com' => 'Responsable communication',
        'charge_mission' => 'Chargé de mission',
        'admin' => 'Administrateur'
    ];
    
    return $roles[$role] ?? $role;
}

// Affichage des messages (à mettre dans votre HTML)
if (!empty($message)) {
    foreach($message as $msg) {
        echo $msg;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion Président | معان نعطي</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ===== STYLES PAGE DE CONNEXION ===== */
        :root {
            /* Couleurs du thème clair (par défaut) */
            --charity-blue: #1a5f7a;
            --charity-teal: #2a9d8f;
            --charity-gold: #e9c46a;
            --charity-coral: #f4a261;
            --charity-sienna: #e76f51;
            
            /* Couleurs neutres - Thème clair */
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
            
            /* Arrière-plans - Thème clair */
            --bg-primary: #ffffff;
            --bg-secondary: #f8fafc;
            --bg-surface: #ffffff;
            
            /* Couleurs de texte - Thème clair */
            --text-primary: #1a1a1a;
            --text-secondary: #404040;
            --text-tertiary: #5a5a5a;
            
            /* Dégradés */
            --gradient-primary: linear-gradient(135deg, var(--charity-blue) 0%, var(--charity-teal) 100%);
            --gradient-accent: linear-gradient(135deg, var(--charity-coral) 0%, var(--charity-sienna) 100%);
            --gradient-gold: linear-gradient(135deg, var(--charity-gold) 0%, #f4d35e 100%);
            
            /* Ombres */
            --shadow-sm: 0 2px 4px rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
            --shadow-2xl: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            
            /* Bordures */
            --border-radius-sm: 6px;
            --border-radius-md: 10px;
            --border-radius-lg: 14px;
            --border-radius-xl: 18px;
            --border-radius-full: 9999px;
            
            /* Transitions */
            --transition-fast: 200ms cubic-bezier(0.4, 0, 0.2, 1);
            --transition-base: 300ms cubic-bezier(0.4, 0, 0.2, 1);
            --transition-slow: 400ms cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* Variables du thème sombre */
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

        /* Police pour l'arabe */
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
            padding: 1rem;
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

        /* Bouton de basculement du thème */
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

        .login-container {
            display: flex;
            max-width: 1200px;
            width: 100%;
            min-height: 700px;
            background: var(--bg-primary);
            border-radius: var(--border-radius-xl);
            overflow: hidden;
            box-shadow: var(--shadow-2xl);
            animation: fadeIn 0.8s ease-out;
            transition: background-color var(--transition-base);
        }

        /* Partie gauche - Marque */
        .login-left {
            flex: 1;
            background: var(--gradient-primary);
            color: white;
            padding: 4rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
        }

        .login-left::before {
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

        body.dark-theme .login-left {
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
            margin-bottom: 3rem;
        }

        .logo-icon {
            width: 100px;
            height: 100px;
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
            font-size: 2.5rem;
            font-weight: 800;
            line-height: 1.2;
            font-family: 'Cairo', sans-serif;
        }

        .welcome-text {
            margin-bottom: 3rem;
        }

        .welcome-text h2 {
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 1rem;
            line-height: 1.2;
        }

        .welcome-text p {
            font-size: 1.1rem;
            opacity: 0.9;
            max-width: 400px;
        }

        .member-benefits {
            list-style: none;
            margin-top: 3rem;
        }

        .member-benefits li {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.2rem;
            font-size: 1rem;
            background: rgba(255, 255, 255, 0.1);
            padding: 1rem;
            border-radius: var(--border-radius-md);
            backdrop-filter: blur(10px);
            transition: transform var(--transition-fast);
        }

        .member-benefits li:hover {
            transform: translateX(5px);
            background: rgba(255, 255, 255, 0.15);
        }

        .member-benefits i {
            color: var(--charity-gold);
            font-size: 1.2rem;
            width: 24px;
            flex-shrink: 0;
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
            opacity: 0.9;
            font-size: 1.2rem;
            margin-bottom: 0.5rem;
        }

        .quote-author {
            font-weight: 600;
            font-size: 1rem;
            opacity: 0.8;
            text-align: right;
        }

        /* Partie droite - Formulaire */
        .login-right {
            flex: 1;
            padding: 4rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
            background: var(--bg-primary);
            transition: background-color var(--transition-base);
        }

        .login-header {
            text-align: center;
            margin-bottom: 3rem;
        }

        .login-header h1 {
            font-size: 2.5rem;
            font-weight: 800;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
            font-family: 'Cairo', sans-serif;
        }

        .login-header p {
            color: var(--text-secondary);
            font-size: 1rem;
        }

        .login-form {
            width: 100%;
        }

        .form-group {
            margin-bottom: 1.8rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--text-secondary);
            font-weight: 600;
            font-size: 0.95rem;
        }

        .input-group {
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--charity-teal);
            z-index: 1;
        }

        .form-input {
            width: 100%;
            padding: 1rem 1rem 1rem 3rem;
            border: 2px solid var(--neutral-200);
            border-radius: var(--border-radius-lg);
            font-size: 1rem;
            color: var(--text-primary);
            background: var(--bg-surface);
            transition: all var(--transition-fast);
        }

        .form-input:focus {
            outline: none;
            border-color: var(--charity-teal);
            box-shadow: 0 0 0 3px rgba(42, 157, 143, 0.1);
        }

        .form-input::placeholder {
            color: var(--neutral-400);
        }

        .password-toggle {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--neutral-500);
            cursor: pointer;
            transition: color var(--transition-fast);
            z-index: 1;
        }

        .password-toggle:hover {
            color: var(--charity-teal);
        }

        .remember-forgot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .checkbox-input {
            width: 18px;
            height: 18px;
            accent-color: var(--charity-teal);
        }

        .checkbox-label {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }

        .forgot-link {
            color: var(--charity-teal);
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 600;
            transition: color var(--transition-fast);
        }

        .forgot-link:hover {
            color: var(--charity-blue);
            text-decoration: underline;
        }

        .login-button {
            width: 100%;
            padding: 1.2rem;
            background: var(--gradient-primary);
            color: white;
            border: none;
            border-radius: var(--border-radius-lg);
            font-size: 1.1rem;
            font-weight: 700;
            cursor: pointer;
            transition: all var(--transition-base);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.8rem;
            margin-bottom: 2rem;
        }

        .login-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(26, 95, 122, 0.25);
        }

        .login-button:active {
            transform: translateY(0);
        }

        .login-button i {
            transition: transform var(--transition-fast);
        }

        .login-button:hover i {
            transform: translateX(3px);
        }

        .visitor-options {
            text-align: center;
            margin-top: 3rem;
            padding-top: 2rem;
            border-top: 1px solid var(--neutral-200);
        }

        .visitor-options h3 {
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: var(--text-primary);
        }

        .visitor-options p {
            color: var(--text-secondary);
            font-size: 0.95rem;
            margin-bottom: 1.5rem;
        }

        .visitor-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }

        .visitor-btn {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border-radius: var(--border-radius-md);
            font-weight: 600;
            text-decoration: none;
            transition: all var(--transition-base);
            font-size: 0.95rem;
        }

        .visitor-btn.explore {
            background: var(--gradient-gold);
            color: var(--text-primary);
        }

        .visitor-btn.donate {
            background: var(--gradient-accent);
            color: white;
        }

        .visitor-btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .visitor-btn i {
            transition: transform var(--transition-fast);
        }

        .visitor-btn:hover i {
            transform: scale(1.1);
        }

        .register-link {
            text-align: center;
            margin-top: 2rem;
            color: var(--text-secondary);
            font-size: 0.95rem;
        }

        .register-link a {
            color: var(--charity-teal);
            text-decoration: none;
            font-weight: 700;
            transition: color var(--transition-fast);
        }

        .register-link a:hover {
            color: var(--charity-blue);
            text-decoration: underline;
        }

        /* Animations */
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

        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        /* État de chargement */
        .fa-spinner {
            animation: spin 1s linear infinite;
        }

        /* Design responsive */
        @media (max-width: 1024px) {
            .login-container {
                max-width: 900px;
                min-height: 600px;
            }
            
            .login-left,
            .login-right {
                padding: 3rem;
            }
            
            .logo-text {
                font-size: 2rem;
            }
            
            .welcome-text h2 {
                font-size: 2rem;
            }
            
            .login-header h1 {
                font-size: 2rem;
            }
        }

        @media (max-width: 768px) {
            .login-container {
                flex-direction: column;
                max-width: 500px;
                min-height: auto;
            }
            
            .login-left {
                padding: 2.5rem;
            }
            
            .login-right {
                padding: 2.5rem;
            }
            
            .welcome-text h2 {
                font-size: 1.8rem;
            }
            
            .login-header h1 {
                font-size: 1.8rem;
            }
            
            .logo {
                gap: 1rem;
            }
            
            .logo-icon {
                width: 80px;
                height: 80px;
            }
            
            .logo-text {
                font-size: 1.8rem;
            }
            
            .visitor-buttons {
                flex-direction: column;
            }
            
            .visitor-btn {
                width: 100%;
                justify-content: center;
            }
            
            .theme-toggle {
                top: 10px;
                right: 10px;
                width: 40px;
                height: 40px;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 0.5rem;
            }
            
            .login-left,
            .login-right {
                padding: 1.5rem;
            }
            
            .logo {
                flex-direction: column;
                text-align: center;
            }
            
            .logo-icon {
                width: 100px;
                height: 100px;
            }
            
            .logo-text {
                font-size: 1.5rem;
            }
            
            .welcome-text h2 {
                font-size: 1.5rem;
            }
            
            .login-header h1 {
                font-size: 1.5rem;
            }
            
            .remember-forgot {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .member-benefits li {
                font-size: 0.9rem;
                padding: 0.75rem;
            }
            
            .visitor-btn {
                padding: 0.6rem 1.2rem;
                font-size: 0.9rem;
            }
        }

        /* Accessibilité */
        @media (prefers-reduced-motion: reduce) {
            * {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }

        :focus-visible {
            outline: 3px solid var(--charity-teal);
            outline-offset: 2px;
        }

        /* Barre de défilement */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        ::-webkit-scrollbar-track {
            background: var(--neutral-100);
        }

        ::-webkit-scrollbar-thumb {
            background: var(--charity-teal);
            border-radius: var(--border-radius-full);
        }

        ::-webkit-scrollbar-thumb:hover {
            background: var(--charity-blue);
        }
        /* ============================ */
         /* إضافة CSS للرسائل */
        .message-container {
            margin-bottom: 20px;
        }
        
        .success-message {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
            border-radius: 5px;
            padding: 10px;
            text-align: center;
        }
        
        .error-message {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
            border-radius: 5px;
            padding: 10px;
            text-align: center;
        }
        /* ========================== */
        /* ===== NOTIFICATION STYLES ===== */

        /* Container principal */
        .notification-container {
            position: fixed;
            top: 20px;
            right: 20px;
            left: auto;
            z-index: 9999;
            display: flex;
            flex-direction: column;
            gap: 10px;
            max-width: 400px;
            width: calc(100% - 40px);
            pointer-events: none;
        }

        /* Toast notification */
        .notification-toast {
            position: relative;
            background: white;
            border-radius: 12px;
            padding: 16px 20px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.02);
            display: flex;
            align-items: center;
            gap: 15px;
            animation: slideIn 0.3s ease;
            pointer-events: auto;
            border-left: 4px solid transparent;
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            transition: all 0.3s ease;
        }

        .notification-toast:hover {
            transform: translateX(-5px);
            box-shadow: 0 20px 30px -10px rgba(0, 0, 0, 0.15);
        }

        /* Types de notifications */
        .notification-error {
            background: linear-gradient(135deg, #fff5f5 0%, #ffffff 100%);
            border-left-color: #ef4444;
        }

        .notification-success {
            background: linear-gradient(135deg, #f0fdf4 0%, #ffffff 100%);
            border-left-color: #10b981;
        }

        .notification-info {
            background: linear-gradient(135deg, #eff6ff 0%, #ffffff 100%);
            border-left-color: #3b82f6;
        }

        .notification-warning {
            background: linear-gradient(135deg, #fffbeb 0%, #ffffff 100%);
            border-left-color: #f59e0b;
        }

        /* Icône de notification */
        .notification-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .notification-error .notification-icon {
            background-color: #fee2e2;
            color: #ef4444;
        }

        .notification-success .notification-icon {
            background-color: #d1fae5;
            color: #10b981;
        }

        .notification-info .notification-icon {
            background-color: #dbeafe;
            color: #3b82f6;
        }

        .notification-warning .notification-icon {
            background-color: #fef3c7;
            color: #f59e0b;
        }

        .notification-icon i {
            font-size: 1.2rem;
        }

        /* Contenu */
        .notification-content {
            flex: 1;
            font-size: 0.95rem;
            font-weight: 500;
            color: #1e293b;
            line-height: 1.5;
        }

        /* Bouton de fermeture */
        .notification-close {
            background: none;
            border: none;
            color: #94a3b8;
            cursor: pointer;
            padding: 5px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: all 0.2s ease;
            flex-shrink: 0;
        }

        .notification-close:hover {
            background-color: rgba(0, 0, 0, 0.05);
            color: #475569;
            transform: scale(1.1);
        }

        /* Barre de progression */
        .notification-progress {
            position: absolute;
            bottom: 0;
            left: 0;
            height: 3px;
            background: linear-gradient(90deg, rgba(255,255,255,0.5), rgba(255,255,255,0.8));
            width: 100%;
            border-radius: 0 0 12px 12px;
            animation: progress 5s linear forwards;
        }

        .notification-error .notification-progress {
            background: linear-gradient(90deg, #ef4444, #f87171);
        }

        .notification-success .notification-progress {
            background: linear-gradient(90deg, #10b981, #34d399);
        }

        .notification-info .notification-progress {
            background: linear-gradient(90deg, #3b82f6, #60a5fa);
        }

        .notification-warning .notification-progress {
            background: linear-gradient(90deg, #f59e0b, #fbbf24);
        }

        /* Animations */
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(100%);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes slideOut {
            from {
                opacity: 1;
                transform: translateX(0);
            }
            to {
                opacity: 0;
                transform: translateX(100%);
            }
        }

        @keyframes progress {
            from {
                width: 100%;
            }
            to {
                width: 0%;
            }
        }

        /* Responsive pour mobile */
        @media (max-width: 768px) {
            .notification-container {
                top: 10px;
                right: 10px;
                left: 10px;
                width: calc(100% - 20px);
                max-width: none;
            }
            
            .notification-toast {
                padding: 14px 16px;
            }
            
            .notification-icon {
                width: 36px;
                height: 36px;
            }
            
            .notification-icon i {
                font-size: 1rem;
            }
            
            .notification-content {
                font-size: 0.9rem;
            }
        }

        /* Version avec thème sombre */
        @media (prefers-color-scheme: dark) {
            .notification-toast {
                background: #1e293b;
                box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.3);
            }
            
            .notification-error {
                background: linear-gradient(135deg, #2d1a1a 0%, #1e293b 100%);
            }
            
            .notification-success {
                background: linear-gradient(135deg, #1a2d2a 0%, #1e293b 100%);
            }
            
            .notification-info {
                background: linear-gradient(135deg, #1a1f2d 0%, #1e293b 100%);
            }
            
            .notification-warning {
                background: linear-gradient(135deg, #2d261a 0%, #1e293b 100%);
            }
            
            .notification-content {
                color: #e2e8f0;
            }
            
            .notification-close {
                color: #64748b;
            }
            
            .notification-close:hover {
                background-color: rgba(255, 255, 255, 0.1);
                color: #cbd5e1;
            }
        }

        /* Animation d'entrée pour plusieurs notifications */
        .notification-toast:nth-child(1) { animation-delay: 0s; }
        .notification-toast:nth-child(2) { animation-delay: 0.1s; }
        .notification-toast:nth-child(3) { animation-delay: 0.2s; }
        .notification-toast:nth-child(4) { animation-delay: 0.3s; }
        .notification-toast:nth-child(5) { animation-delay: 0.4s; }
    </style>
</head>
<body>
    <!-- إضافة عرض الرسائل -->
    <?php if(isset($message) && !empty($message)): ?>
        <div class="notification-container">
            <?php foreach($message as $msg): ?>
                <div class="notification-toast <?php echo strpos($msg, 'red') !== false ? 'notification-error' : (strpos($msg, 'green') !== false ? 'notification-success' : 'notification-info'); ?>">
                    <div class="notification-icon">
                        <?php if(strpos($msg, 'red') !== false): ?>
                            <i class="fas fa-exclamation-circle"></i>
                        <?php elseif(strpos($msg, 'green') !== false): ?>
                            <i class="fas fa-check-circle"></i>
                        <?php else: ?>
                            <i class="fas fa-info-circle"></i>
                        <?php endif; ?>
                    </div>
                    <div class="notification-content">
                        <?php 
                        // نزع علامات الـ p وإبقاء النص فقط
                        $clean_msg = strip_tags($msg);
                        echo htmlspecialchars($clean_msg);
                        ?>
                    </div>
                    <button class="notification-close" onclick="this.parentElement.remove()">
                        <i class="fas fa-times"></i>
                    </button>
                    <div class="notification-progress"></div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <!-- Bouton de basculement du thème -->
    <button class="theme-toggle" id="themeToggle" aria-label="Changer le thème">
        <i class="fas fa-moon"></i>
    </button>

    <div class="login-container">
        <!-- Partie gauche - Marque de l'association -->
        <div class="login-left">
            <div class="brand-section">
                <div class="logo">
                    <div class="logo-icon">
                        <img src="/together_we_give/images/image.png" alt="Logo معان نعطي">
                    </div>
                    <div class="logo-text arabic-text">معان نعطي</div>
                </div>
                
                <div class="welcome-text">
                    <h2 class="arabic-text">Espace Président</h2>
                    <p>Accédez à votre tableau de bord pour gérer les activités de l'association et suivre l'impact de nos actions humanitaires.</p>
                </div>
                
                <ul class="member-benefits">
                    <li>
                        <i class="fas fa-chart-pie"></i>
                        <span>Consultation des rapports financiers détaillés</span>
                    </li>
                    <li>
                        <i class="fas fa-file-invoice-dollar"></i>
                        <span>Suivi des dons et contributions</span>
                    </li>
                    <li>
                        <i class="fas fa-project-diagram"></i>
                        <span>Gestion des projets humanitaires</span>
                    </li>
                    <li>
                        <i class="fas fa-calendar-check"></i>
                        <span>Planification des événements et réunions</span>
                    </li>
                    <li>
                        <i class="fas fa-users"></i>
                        <span>Gestion des membres et bénévoles</span>
                    </li>
                </ul>
            </div>
            
            <div class="quote-section">
                <p class="quote">"Seuls nous pouvons faire si peu ; ensemble nous pouvons faire tant de choses."</p>
                <p class="quote-author">— Helen Keller</p>
            </div>
        </div>
        
        <!-- Partie droite - Formulaire de connexion -->
        <div class="login-right">
            <div class="login-header">
                <h1 class="arabic-text">Connexion Président</h1>
                <p>Connectez-vous à votre espace personnel</p>
            </div>
            
            <form class="login-form" id="loginForm" method="post">
                <div class="form-group">
                    <label class="form-label" for="email">Adresse email</label>
                    <div class="input-group">
                        <i class="fas fa-envelope input-icon"></i>
                        <input type="email" id="email" name="email" class="form-input" placeholder="Votre email professionnel" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="password">Mot de passe</label>
                    <div class="input-group">
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" name="password" id="password" class="form-input" placeholder="Votre mot de passe" required>
                        <button type="button" class="password-toggle" id="togglePassword">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                
                <div class="remember-forgot">
                    <div class="checkbox-group">
                        <input type="checkbox" id="remember" class="checkbox-input">
                        <label for="remember" class="checkbox-label">Se souvenir de moi</label>
                    </div>
                    <a href="#" class="forgot-link" id="forgotPassword">Mot de passe oublié ?</a>
                </div>
                
                <button type="submit" name="submit" class="login-button" id="submitBtn">
                    <i class="fas fa-sign-in-alt"></i>
                    Accéder au tableau de bord
                </button>
            </form>
            
            <div class="visitor-options">
                <h3>Vous n'êtes pas le président ?</h3>
                <p>Découvrez notre site public ou contribuez à notre cause en tant que visiteur.</p>
                <div class="visitor-buttons">
                    <a href="../index.php" class="visitor-btn explore" id="exploreBtn">
                        <i class="fas fa-compass"></i>
                        Visiter le site
                    </a>
                    <a href="../donation.html" class="visitor-btn donate" id="donateBtn">
                        <i class="fas fa-heart"></i>
                        Faire un don
                    </a>
                </div>
            </div>
            
            <div class="register-link">
                Vous souhaitez devenir membre ? <a href="Sign_up_dashbord.php" id="membershipLink">Découvrir l'adhésion</a>
            </div>
        </div>
    </div>

    <script>
        (function() {
            // Fonctionnalité de basculement du thème
            const themeToggle = document.getElementById('themeToggle');
            const body = document.body;
            const themeIcon = themeToggle.querySelector('i');

            // Vérifier la préférence de thème sauvegardée
            const savedTheme = localStorage.getItem('theme');
            if (savedTheme === 'dark') {
                body.classList.add('dark-theme');
                themeIcon.classList.remove('fa-moon');
                themeIcon.classList.add('fa-sun');
            }

            // Basculer le thème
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

            // Afficher/masquer le mot de passe
            const togglePassword = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('password');

            if (togglePassword && passwordInput) {
                togglePassword.addEventListener('click', function() {
                    const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                    passwordInput.setAttribute('type', type);
                    
                    const icon = this.querySelector('i');
                    icon.classList.toggle('fa-eye');
                    icon.classList.toggle('fa-eye-slash');
                });
            }

            // // Soumission du formulaire
            // const loginForm = document.getElementById('loginForm');
            // const submitBtn = document.getElementById('submitBtn');

            // if (loginForm && submitBtn) {
            //     loginForm.addEventListener('submit', function(e) {
            //         e.preventDefault();
                    
            //         const email = document.getElementById('email').value.trim();
            //         const password = document.getElementById('password').value.trim();
            //         const remember = document.getElementById('remember').checked;
                    
            //         // Validation de base
            //         if (!email || !password) {
            //             showNotification('Veuillez remplir tous les champs obligatoires.', 'error');
            //             return;
            //         }
                    
            //         if (!isValidEmail(email)) {
            //             showNotification('Veuillez saisir une adresse email valide.', 'error');
            //             return;
            //         }
                    
            //         // État de chargement
            //         const originalText = submitBtn.innerHTML;
            //         submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Connexion en cours...';
            //         submitBtn.disabled = true;
                    
            //         // Simulation d'appel API
            //         setTimeout(() => {
            //             console.log('Tentative de connexion:', { email, password: '***', remember });
                        
            //             // Simulation de connexion réussie
            //             showNotification('Connexion réussie ! Redirection vers le tableau de bord...', 'success');
                        
            //             // Réinitialiser le bouton
            //             submitBtn.innerHTML = originalText;
            //             submitBtn.disabled = false;
                        
            //             // Dans une vraie application, rediriger après connexion réussie
            //             // window.location.href = 'dashboard.html';
            //         }, 1500);
            //     });
            // }

            // Gestionnaire de mot de passe oublié
            const forgotLink = document.getElementById('forgotPassword');
            if (forgotLink) {
                forgotLink.addEventListener('click', function(e) {
                    e.preventDefault();
                    const email = prompt('Veuillez saisir votre adresse email pour réinitialiser votre mot de passe :');
                    
                    if (email) {
                        if (isValidEmail(email)) {
                            showNotification(`Un lien de réinitialisation a été envoyé à ${email}.`, 'success');
                        } else {
                            showNotification('Veuillez saisir une adresse email valide.', 'error');
                        }
                    }
                });
            }

            // Fonction de validation d'email
            function isValidEmail(email) {
                const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                return re.test(email);
            }

            // Système de notification
            function showNotification(message, type) {
                alert(message);
                console.log(`[${type.toUpperCase()}] ${message}`);
            }

            // Raccourci clavier (Ctrl+Shift+L) pour basculer le thème
            document.addEventListener('keydown', function(e) {
                if (e.ctrlKey && e.shiftKey && e.key === 'L') {
                    e.preventDefault();
                    themeToggle.click();
                }
            });
        })();
        // ================================
            // Auto-dismiss notifications after 5 seconds
            setTimeout(function() {
                document.querySelectorAll('.notification-toast').forEach(function(notification) {
                    notification.style.animation = 'slideOut 0.3s ease forwards';
                    setTimeout(function() {
                        if(notification.parentNode) {
                            notification.remove();
                        }
                    }, 300);
                });
            }, 5000);
    </script>
</body>
</html>