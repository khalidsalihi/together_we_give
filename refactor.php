<?php
// refactor.php
chdir('c:/xampp/htdocs/together_we_give');

@mkdir('assets');
@rename('css', 'assets/css');
@rename('images', 'assets/images');
@rename('js', 'assets/js');

@mkdir('config');
@mkdir('includes');
@mkdir('auth');
@mkdir('dashboard');

// Paths to move relative to pages/
$moves = [
    'pages/index.php' => 'index.php',
    'pages/diagnostic.php' => 'diagnostic.php',
    'pages/Config.php' => 'config/Config.php',
    'pages/header.html' => 'includes/header.html',
    'pages/footer.php' => 'includes/footer.php',
    'pages/Slaider_text.php' => 'includes/Slaider_text.php',
    'pages/get_slider_item.php' => 'includes/get_slider_item.php',
    'pages/login.html' => 'auth/login.html',
    'pages/login_dashbord.php' => 'auth/login_dashbord.php',
    'pages/SignUp.html' => 'auth/SignUp.html',
    'pages/Sign_up_dashbord.php' => 'auth/Sign_up_dashbord.php',
    'pages/dashboard_president.php' => 'dashboard/dashboard_president.php',
    'pages/programs.php' => 'dashboard/programs.php',
    'pages/add_program.php' => 'dashboard/add_program.php',
    'pages/process_slider.php' => 'dashboard/process_slider.php',
    'pages/raports.html' => 'dashboard/raports.html',
    'pages/logs' => 'auth/logs'
];

foreach ($moves as $src => $dest) {
    if (file_exists($src)) {
        rename($src, $dest);
    }
}

// Ensure pages/ still exists for the rest
@mkdir('pages');

// Files to parse:
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator('.'));
foreach ($iterator as $file) {
    if ($file->isFile() && in_array(strtolower($file->getExtension()), ['php', 'html', 'js', 'css'])) {
        $path = $file->getPathname();
        
        // Skip refactor.php
        if (basename($path) == 'refactor.php') continue;
        
        $content = file_get_contents($path);
        $original = $content;
        
        $relPath = str_replace('\\', '/', substr($path, strlen('c:/xampp/htdocs/together_we_give/')));
        $depth = substr_count($relPath, '/');
        
        // Fix asset paths
        if ($depth == 0) {
            $content = str_replace(['../css/', '../js/', '../images/'], ['assets/css/', 'assets/js/', 'assets/images/'], $content);
        } else {
            $content = str_replace(['../css/', '../js/', '../images/'], ['../assets/css/', '../assets/js/', '../assets/images/'], $content);
        }
        
        // Config.php inclusions
        if ($depth == 0) {
            $content = preg_replace("/(include|require|include_once|require_once)\s*[\(]?\s*['\"]Config\.php['\"]/", "$1 'config/Config.php'", $content);
            $content = str_replace("__DIR__ . '/Config.php'", "__DIR__ . '/config/Config.php'", $content);
        } else {
            // inside a directory (auth/, dashboard/, pages/)
            $content = preg_replace("/(include|require|include_once|require_once)\s*[\(]?\s*['\"]Config\.php['\"]/", "$1 '../config/Config.php'", $content);
            $content = str_replace("__DIR__ . '/Config.php'", "__DIR__ . '/../config/Config.php'", $content);
        }
        
        // login.html, SignUp.html replacements
        if ($depth == 0) {
            $content = str_replace('../pages/login.html', 'auth/login.html', $content);
            $content = str_replace('../pages/SignUp.html', 'auth/SignUp.html', $content);
            $content = str_replace('../pages/dashboard_president.php', 'dashboard/dashboard_president.php', $content);
            $content = str_replace('../pages/login_dashbord.php', 'auth/login_dashbord.php', $content);
            $content = str_replace('../pages/add_program.php', 'dashboard/add_program.php', $content);
            $content = str_replace('../pages/process_slider.php', 'dashboard/process_slider.php', $content);
        } else {
            $content = str_replace('../pages/login.html', '../auth/login.html', $content);
            $content = str_replace('../pages/SignUp.html', '../auth/SignUp.html', $content);
            $content = str_replace('../pages/dashboard_president.php', '../dashboard/dashboard_president.php', $content);
            $content = str_replace('../pages/login_dashbord.php', '../auth/login_dashbord.php', $content);
            $content = str_replace('../pages/add_program.php', '../dashboard/add_program.php', $content);
            $content = str_replace('../pages/process_slider.php', '../dashboard/process_slider.php', $content);
        }
        
        // Adjust relative dashboard view links
        if (strpos($relPath, 'auth/') === 0) {
            $content = preg_replace("/['\"]dashboard_(\w+)\.php['\"]/", "'../dashboard/dashboard_$1.php'", $content);
        }
        
        // Adjust include paths for 'includes/' inside Dashboard and Auth
        if (strpos($relPath, 'auth/') === 0 || strpos($relPath, 'dashboard/') === 0 || strpos($relPath, 'pages/') === 0) {
            $content = str_replace("include('header.html')", "include('../includes/header.html')", $content);
            $content = str_replace("include('footer.php')", "include('../includes/footer.php')", $content);
            $content = str_replace("include 'header.html'", "include '../includes/header.html'", $content);
            $content = str_replace("include 'footer.php'", "include '../includes/footer.php'", $content);
        } elseif ($depth == 0) {
            $content = str_replace("include('header.html')", "include('includes/header.html')", $content);
            $content = str_replace("include('footer.php')", "include('includes/footer.php')", $content);
        }

        if ($content !== $original) {
            file_put_contents($path, $content);
        }
    }
}

echo "Refactoring complete!";
?>
