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
                    <a href="dashboard_president.php" class="sidebar-item active">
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
                    <a href="programs.php" class="sidebar-item">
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
                        <h1>Tableau de Bord</h1>
                        <p id="currentDate" class="header-date"></p>
                    </div>
                </div>

                <div class="flex items-center gap-2 sm:gap-3">
                    <!-- Theme Toggle -->
                    <button id="themeToggle" class="w-9 h-9 rounded-full flex items-center justify-center hover-bg header-btn" style="background-color: var(--gray-100); color: var(--text-secondary);">
                        <i id="themeIcon" class="fas fa-sun"></i>
                    </button>

                    <!-- Search Box -->
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" placeholder="Rechercher...">
                    </div>
                    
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
                <!-- Welcome Section -->
                <div class="mb-6">
                    <h2 class="greeting text-2xl md:text-3xl font-bold" style="color: var(--text-primary);">
                        Bonjour, <span style="color: var(--charity-teal);">Président Ahmed</span>
                    </h2>
                    <p style="color: var(--text-secondary);" class="text-sm md:text-base mt-1">
                        Voici un aperçu des activités de votre association humanitaire.
                    </p>
                </div>

                <!-- Stats Cards -->
                <div class="stats-grid">
                    <!-- Card 1 -->
                    <div class="stat-card fade-in" style="animation-delay: 0s;">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-xs md:text-sm" style="color: var(--text-tertiary);">Total des dons</p>
                                <p class="text-xl md:text-2xl font-bold" style="color: var(--text-primary);">
                                    612.917 <span class="text-sm font-normal" style="color: var(--text-tertiary);">DH</span>
                                </p>
                            </div>
                            <div class="stat-icon gradient-success">
                                <i class="fas fa-hand-holding-heart"></i>
                            </div>
                        </div>
                        <div class="mt-3 flex items-center text-green-600 text-xs md:text-sm">
                            <i class="fas fa-arrow-up mr-1"></i>
                            <span class="font-medium">+20.8%</span>
                            <span class="ml-2" style="color: var(--text-tertiary);">vs mois dernier</span>
                        </div>
                    </div>

                    <!-- Card 2 -->
                    <div class="stat-card fade-in" style="animation-delay: 0.1s;">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-xs md:text-sm" style="color: var(--text-tertiary);">Bénéficiaires aidés</p>
                                <p class="text-xl md:text-2xl font-bold" style="color: var(--text-primary);">34.760</p>
                            </div>
                            <div class="stat-icon gradient-purple">
                                <i class="fas fa-users"></i>
                            </div>
                        </div>
                        <div class="mt-3 flex items-center text-green-600 text-xs md:text-sm">
                            <i class="fas fa-arrow-up mr-1"></i>
                            <span class="font-medium">+12.4%</span>
                            <span class="ml-2" style="color: var(--text-tertiary);">vs mois dernier</span>
                        </div>
                    </div>

                    <!-- Card 3 -->
                    <div class="stat-card fade-in" style="animation-delay: 0.2s;">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-xs md:text-sm" style="color: var(--text-tertiary);">Projets actifs</p>
                                <p class="text-xl md:text-2xl font-bold" style="color: var(--text-primary);">12</p>
                            </div>
                            <div class="stat-icon gradient-warning">
                                <i class="fas fa-project-diagram"></i>
                            </div>
                        </div>
                        <div class="mt-3 flex items-center text-green-600 text-xs md:text-sm">
                            <i class="fas fa-arrow-up mr-1"></i>
                            <span class="font-medium">+8.5%</span>
                            <span class="ml-2" style="color: var(--text-tertiary);">vs mois dernier</span>
                        </div>
                    </div>

                    <!-- Card 4 -->
                    <div class="stat-card fade-in" style="animation-delay: 0.3s;">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-xs md:text-sm" style="color: var(--text-tertiary);">Donateurs actifs</p>
                                <p class="text-xl md:text-2xl font-bold" style="color: var(--text-primary);">2.487</p>
                            </div>
                            <div class="stat-icon gradient-info">
                                <i class="fas fa-heart"></i>
                            </div>
                        </div>
                        <div class="mt-3 flex items-center text-green-600 text-xs md:text-sm">
                            <i class="fas fa-arrow-up mr-1"></i>
                            <span class="font-medium">+15.3%</span>
                            <span class="ml-2" style="color: var(--text-tertiary);">vs mois dernier</span>
                        </div>
                    </div>
                </div>

                <!-- Charts Section -->
                <div class="charts-grid">
                    <!-- Évolution des dons -->
                    <div class="content-card">
                        <div class="flex flex-wrap justify-between items-center gap-3 mb-4">
                            <h3 class="font-bold" style="color: var(--text-primary);">Évolution des dons</h3>
                            <div class="flex gap-2">
                                <button class="text-xs px-3 py-1.5 rounded-full font-medium" style="background-color: var(--charity-teal); color: white;">Mensuel</button>
                                <button class="text-xs px-3 py-1.5 rounded-full font-medium" style="background-color: var(--gray-200); color: var(--text-secondary);">Annuel</button>
                            </div>
                        </div>
                        
                        <!-- Chart bars -->
                        <div class="h-48 flex items-end gap-1 md:gap-2 mt-6">
                            <div class="flex-1 flex flex-col items-center">
                                <span class="text-xs mb-1" style="color: var(--text-tertiary);">Jan</span>
                                <div class="w-full rounded-t-lg transition-all duration-300 hover:opacity-80" style="background-color: var(--charity-blue); height: 40%;"></div>
                                <span class="text-xs mt-1 font-medium" style="color: var(--text-secondary);">40k</span>
                            </div>
                            <div class="flex-1 flex flex-col items-center">
                                <span class="text-xs mb-1" style="color: var(--text-tertiary);">Fév</span>
                                <div class="w-full rounded-t-lg" style="background-color: var(--charity-teal); height: 60%;"></div>
                                <span class="text-xs mt-1 font-medium" style="color: var(--text-secondary);">60k</span>
                            </div>
                            <div class="flex-1 flex flex-col items-center">
                                <span class="text-xs mb-1" style="color: var(--text-tertiary);">Mar</span>
                                <div class="w-full rounded-t-lg" style="background-color: var(--charity-gold); height: 50%;"></div>
                                <span class="text-xs mt-1 font-medium" style="color: var(--text-secondary);">50k</span>
                            </div>
                            <div class="flex-1 flex flex-col items-center">
                                <span class="text-xs mb-1" style="color: var(--text-tertiary);">Avr</span>
                                <div class="w-full rounded-t-lg" style="background-color: var(--charity-coral); height: 75%;"></div>
                                <span class="text-xs mt-1 font-medium" style="color: var(--text-secondary);">75k</span>
                            </div>
                            <div class="flex-1 flex flex-col items-center">
                                <span class="text-xs mb-1" style="color: var(--text-tertiary);">Mai</span>
                                <div class="w-full rounded-t-lg" style="background-color: var(--charity-sienna); height: 70%;"></div>
                                <span class="text-xs mt-1 font-medium" style="color: var(--text-secondary);">70k</span>
                            </div>
                            <div class="flex-1 flex flex-col items-center">
                                <span class="text-xs mb-1" style="color: var(--text-tertiary);">Juin</span>
                                <div class="w-full rounded-t-lg" style="background-color: var(--charity-teal); height: 85%;"></div>
                                <span class="text-xs mt-1 font-medium" style="color: var(--text-secondary);">85k</span>
                            </div>
                            <div class="flex-1 flex flex-col items-center">
                                <span class="text-xs mb-1" style="color: var(--text-tertiary);">Juil</span>
                                <div class="w-full rounded-t-lg" style="background-color: var(--charity-blue); height: 100%;"></div>
                                <span class="text-xs mt-1 font-medium" style="color: var(--text-secondary);">120k</span>
                            </div>
                        </div>
                    </div>

                    <!-- Projets en cours -->
                    <div class="content-card">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="font-bold" style="color: var(--text-primary);">Projets en cours</h3>
                            <a href="#" style="color: var(--charity-teal);" class="text-sm font-medium hover:underline">Voir tout</a>
                        </div>
                        
                        <div class="space-y-4">
                            <!-- Projet 1 -->
                            <div>
                                <div class="flex justify-between items-center mb-1">
                                    <span class="text-sm font-medium" style="color: var(--text-primary);">Aide alimentaire Ramadan</span>
                                    <span class="badge badge-primary">75%</span>
                                </div>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="background-color: var(--charity-teal); width: 75%;"></div>
                                </div>
                                <div class="flex justify-between mt-1">
                                    <span class="text-xs" style="color: var(--text-tertiary);">45.000 DH / 60.000 DH</span>
                                    <span class="text-xs font-medium" style="color: var(--charity-teal);">En cours</span>
                                </div>
                            </div>
                            
                            <!-- Projet 2 -->
                            <div>
                                <div class="flex justify-between items-center mb-1">
                                    <span class="text-sm font-medium" style="color: var(--text-primary);">Scolarisation enfants</span>
                                    <span class="badge badge-primary">60%</span>
                                </div>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="background-color: var(--charity-blue); width: 60%;"></div>
                                </div>
                                <div class="flex justify-between mt-1">
                                    <span class="text-xs" style="color: var(--text-tertiary);">18.000 DH / 30.000 DH</span>
                                    <span class="text-xs font-medium" style="color: var(--charity-teal);">En cours</span>
                                </div>
                            </div>
                            
                            <!-- Projet 3 -->
                            <div>
                                <div class="flex justify-between items-center mb-1">
                                    <span class="text-sm font-medium" style="color: var(--text-primary);">Soins médicaux</span>
                                    <span class="badge badge-primary">30%</span>
                                </div>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="background-color: var(--charity-coral); width: 30%;"></div>
                                </div>
                                <div class="flex justify-between mt-1">
                                    <span class="text-xs" style="color: var(--text-tertiary);">15.000 DH / 50.000 DH</span>
                                    <span class="text-xs font-medium" style="color: var(--charity-teal);">Nouveau</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Activities & Distribution -->
                <div class="activity-grid">
                    <!-- Activités récentes -->
                    <div class="content-card">
                        <h3 class="font-bold mb-4" style="color: var(--text-primary);">Activités récentes</h3>
                        
                        <div class="space-y-4">
                            <!-- Activité 1 -->
                            <div class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-full bg-charity-teal-20 flex items-center justify-center flex-shrink-0" style="color: var(--charity-teal);">
                                    <i class="fas fa-donate"></i>
                                </div>
                                <div>
                                    <p class="text-sm font-medium" style="color: var(--text-primary);">Nouveau don reçu</p>
                                    <p class="text-xs" style="color: var(--text-secondary);">Karim Alami a fait un don de 5.000 DH</p>
                                    <span class="text-xs" style="color: var(--text-tertiary);">Il y a 2 heures</span>
                                </div>
                            </div>
                            
                            <!-- Activité 2 -->
                            <div class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-full bg-charity-gold-20 flex items-center justify-center flex-shrink-0" style="color: var(--charity-gold);">
                                    <i class="fas fa-user-plus"></i>
                                </div>
                                <div>
                                    <p class="text-sm font-medium" style="color: var(--text-primary);">Nouveau bénévole</p>
                                    <p class="text-xs" style="color: var(--text-secondary);">Fatima Zahra a rejoint l'équipe</p>
                                    <span class="text-xs" style="color: var(--text-tertiary);">Il y a 5 heures</span>
                                </div>
                            </div>
                            
                            <!-- Activité 3 -->
                            <div class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-full bg-charity-coral-20 flex items-center justify-center flex-shrink-0" style="color: var(--charity-coral);">
                                    <i class="fas fa-project-diagram"></i>
                                </div>
                                <div>
                                    <p class="text-sm font-medium" style="color: var(--text-primary);">Projet terminé</p>
                                    <p class="text-xs" style="color: var(--text-secondary);">Le projet "Eau potable" est achevé</p>
                                    <span class="text-xs" style="color: var(--text-tertiary);">Il y a 1 jour</span>
                                </div>
                            </div>
                            
                            <!-- Activité 4 -->
                            <div class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0" style="background-color: rgba(59, 130, 246, 0.2); color: #3b82f6;">
                                    <i class="fas fa-calendar-check"></i>
                                </div>
                                <div>
                                    <p class="text-sm font-medium" style="color: var(--text-primary);">Événement à venir</p>
                                    <p class="text-xs" style="color: var(--text-secondary);">Collecte de fonds le 25 décembre</p>
                                    <span class="text-xs" style="color: var(--text-tertiary);">Dans 3 jours</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Répartition géographique -->
                    <div class="content-card">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="font-bold" style="color: var(--text-primary);">Répartition géographique</h3>
                            <span class="text-xs" style="color: var(--text-tertiary);">Bénéficiaires par région</span>
                        </div>
                        
                        <div class="space-y-4">
                            <!-- Casablanca -->
                            <div>
                                <div class="flex justify-between items-center mb-1">
                                    <span class="text-sm font-medium" style="color: var(--text-primary);">Casablanca</span>
                                    <span class="text-sm font-medium" style="color: var(--text-secondary);">12.450</span>
                                </div>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="background-color: var(--charity-teal); width: 85%;"></div>
                                </div>
                            </div>
                            
                            <!-- Rabat -->
                            <div>
                                <div class="flex justify-between items-center mb-1">
                                    <span class="text-sm font-medium" style="color: var(--text-primary);">Rabat</span>
                                    <span class="text-sm font-medium" style="color: var(--text-secondary);">8.921</span>
                                </div>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="background-color: var(--charity-blue); width: 65%;"></div>
                                </div>
                            </div>
                            
                            <!-- Marrakech -->
                            <div>
                                <div class="flex justify-between items-center mb-1">
                                    <span class="text-sm font-medium" style="color: var(--text-primary);">Marrakech</span>
                                    <span class="text-sm font-medium" style="color: var(--text-secondary);">5.673</span>
                                </div>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="background-color: var(--charity-gold); width: 45%;"></div>
                                </div>
                            </div>
                            
                            <!-- Fès -->
                            <div>
                                <div class="flex justify-between items-center mb-1">
                                    <span class="text-sm font-medium" style="color: var(--text-primary);">Fès</span>
                                    <span class="text-sm font-medium" style="color: var(--text-secondary);">4.892</span>
                                </div>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="background-color: var(--charity-coral); width: 40%;"></div>
                                </div>
                            </div>
                            
                            <!-- Tanger -->
                            <div>
                                <div class="flex justify-between items-center mb-1">
                                    <span class="text-sm font-medium" style="color: var(--text-primary);">Tanger</span>
                                    <span class="text-sm font-medium" style="color: var(--text-secondary);">3.745</span>
                                </div>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="background-color: var(--charity-sienna); width: 30%;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- CTA Banner -->
                <div class="cta-banner">
                    <h3 class="text-lg md:text-xl font-bold">Lancez votre campagne de collecte</h3>
                    <p class="text-sm opacity-90 md:hidden">Créez une nouvelle campagne pour soutenir vos projets</p>
                    <button class="cta-button">
                        <i class="fas fa-plus mr-2"></i>
                        Créer une campagne
                    </button>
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
    <!-- ==================== -->
       <!-- نافذة الترحيب المنبثقة -->
    <div id="welcomeModal" class="welcome-modal">
        <div class="modal-content">
            <button class="modal-close" onclick="closeWelcomeModal()">
                <i class="fas fa-times"></i>
            </button>
            
            <div class="modal-body">
                <!-- الجانب الأيسر -->
                <div class="welcome-left">
                    <div class="president-greeting">
                        <?php if ($profile_image_src): ?>
                            <img src="<?php echo $profile_image_src; ?>" 
                                 alt="Photo du président" class="president-photo">
                        <?php else: ?>
                            <div class="president-initials">
                                <img src="<?php echo $profile_image_src; ?>" class="president-photo" alt="Photo du président">
                            </div>
                        <?php endif; ?>
                        
                        <div class="greeting-text">
                            <h2><?php echo htmlspecialchars($president_name); ?></h2>
                            <p class="president-title"><?php echo formatRole($president_role); ?></p>
                            <p class="greeting-date">
                                <i class="fas fa-calendar-alt"></i>
                                <?php echo $president_created_formatted; ?>
                            </p>
                        </div>
                    </div>
                    
                    <div class="welcome-message">
                        <p>👋 Bienvenue dans votre espace personnel. Voici un aperçu de l'activité récente de l'association.</p>
                    </div>
                    
                    <div class="quick-stats">
                        <div class="stat-card">
                            <i class="fas fa-users"></i>
                            <span class="stat-value">156</span>
                            <span class="stat-label">Membres</span>
                        </div>
                        <div class="stat-card">
                            <i class="fas fa-project-diagram"></i>
                            <span class="stat-value">12</span>
                            <span class="stat-label">Projets</span>
                        </div>
                        <div class="stat-card">
                            <i class="fas fa-hand-holding-heart"></i>
                            <span class="stat-value">1.2M DH</span>
                            <span class="stat-label">Dons</span>
                        </div>
                        <div class="stat-card">
                            <i class="fas fa-calendar-check"></i>
                            <span class="stat-value">8</span>
                            <span class="stat-label">Événements</span>
                        </div>
                    </div>
                </div>
                
                <!-- الجانب الأيمن -->
                <div class="welcome-right">
                    <h3>Actions rapides</h3>
                    <p class="welcome-subtitle">Que souhaitez-vous faire aujourd'hui ?</p>
                    
                    <div class="actions-grid">
                        <a href="projects.php" class="action-item">
                            <div class="action-icon">
                                <i class="fas fa-plus-circle"></i>
                            </div>
                            <div class="action-info">
                                <h4>Nouveau projet</h4>
                                <p>Créer un projet humanitaire</p>
                            </div>
                            <i class="fas fa-arrow-right action-arrow"></i>
                        </a>
                        
                        <a href="reports.php" class="action-item">
                            <div class="action-icon">
                                <i class="fas fa-file-alt"></i>
                            </div>
                            <div class="action-info">
                                <h4>Rapports financiers</h4>
                                <p>Consulter les rapports</p>
                            </div>
                            <i class="fas fa-arrow-right action-arrow"></i>
                        </a>
                        
                        <a href="members.php" class="action-item">
                            <div class="action-icon">
                                <i class="fas fa-user-plus"></i>
                            </div>
                            <div class="action-info">
                                <h4>Nouveau membre</h4>
                                <p>Ajouter un membre</p>
                            </div>
                            <i class="fas fa-arrow-right action-arrow"></i>
                        </a>
                        
                        <a href="events.php" class="action-item">
                            <div class="action-icon">
                                <i class="fas fa-calendar-plus"></i>
                            </div>
                            <div class="action-info">
                                <h4>Planifier</h4>
                                <p>Créer un événement</p>
                            </div>
                            <i class="fas fa-arrow-right action-arrow"></i>
                        </a>
                    </div>
                    
                    <div class="last-login">
                        <i class="fas fa-clock"></i>
                        <span>Dernière connexion: <?php echo $president_last_login_formatted; ?></span>
                    </div>
                    
                    <div class="modal-actions">
                        <button class="btn-primary" onclick="closeWelcomeModal()">
                            Accéder au tableau de bord
                            <i class="fas fa-arrow-right"></i>
                        </button>
                        <button class="btn-secondary" onclick="dontShowAgain()">
                            Ne plus afficher
                        </button>
                    </div>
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
        // =============================
         // التحقق مما إذا كان يجب إظهار النافذة
        document.addEventListener('DOMContentLoaded', function() {
            const hideModal = localStorage.getItem('hideWelcomeModal');
            
            if (hideModal !== 'true') {
                // تأخير بسيط للإظهار
                setTimeout(() => {
                    document.getElementById('welcomeModal').style.display = 'flex';
                }, 500);
            }
        });

        // إغلاق النافذة
        function closeWelcomeModal() {
            const modal = document.getElementById('welcomeModal');
            modal.style.opacity = '0';
            
            setTimeout(() => {
                modal.style.display = 'none';
                modal.style.opacity = '1';
            }, 300);
        }

        // عدم الإظهار مرة أخرى
        function dontShowAgain() {
            localStorage.setItem('hideWelcomeModal', 'true');
            closeWelcomeModal();
        }

        // إغلاق بالنقر خارج النافذة
        document.getElementById('welcomeModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeWelcomeModal();
            }
        });

        // إغلاق بضغط ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                const modal = document.getElementById('welcomeModal');
                if (modal.style.display === 'flex') {
                    closeWelcomeModal();
                }
            }
        });
    </script>
</body>
</html>