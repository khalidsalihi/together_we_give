<?php
chdir('c:/xampp/htdocs/together_we_give');

$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator('.'));
foreach ($iterator as $file) {
    if ($file->isFile() && in_array(strtolower($file->getExtension()), ['php', 'html', 'js', 'css'])) {
        $path = $file->getPathname();
        $path = str_replace('\\', '/', $path);
        
        // Exclude root and special files
        if (basename($path) == 'refactor.php' || basename($path) == 'fix_paths.php') continue;
        
        // Clean path to be relative to together_we_give/
        if (substr($path, 0, 2) === './') {
            $relPath = substr($path, 2);
        } else {
            // Absolute path
            $pos = strpos($path, 'c:/xampp/htdocs/together_we_give/');
            if ($pos !== false) {
                $relPath = substr($path, $pos + strlen('c:/xampp/htdocs/together_we_give/'));
            } else {
                continue;
            }
        }
        
        $depth = substr_count($relPath, '/');
        
        $content = file_get_contents($path);
        $original = $content;
        
        if ($depth > 0) { // e.g. auth/login_dashbord.php
            
            // Assets
            $content = str_replace(['="assets/css', "='assets/css"], ['="../assets/css', "='../assets/css"], $content);
            $content = str_replace(['="assets/js', "='assets/js"], ['="../assets/js', "='../assets/js"], $content);
            $content = str_replace(['="assets/images', "='assets/images", 'url("assets/', "url('assets/", 'url(assets/'], 
                                   ['="../assets/images', "='../assets/images", 'url("../assets/', "url('../assets/", 'url(../assets/'], $content);
            
            // Config inclusions
            $content = str_replace("include 'config/Config.php');", "include '../config/Config.php';", $content);
            $content = str_replace("include 'config/Config.php'", "include '../config/Config.php'", $content);
            $content = str_replace("__DIR__ . '/config/Config.php'", "__DIR__ . '/../config/Config.php'", $content);
            $content = preg_replace("/(require|require_once)\s*[\(]?\s*['\"]config\/Config\.php['\"][\)]?;?/", "$1 '../config/Config.php';", $content);
            
            // Link replacements
            $content = str_replace('href="auth/', 'href="../auth/', $content);
            $content = str_replace('href="dashboard/', 'href="../dashboard/', $content);
            $content = str_replace('href="pages/', 'href="../pages/', $content);
            
            $content = str_replace("action='auth/", "action='../auth/", $content);
            $content = str_replace('action="auth/', 'action="../auth/', $content);
            $content = str_replace("action='dashboard/", "action='../dashboard/", $content);
            $content = str_replace('action="dashboard/', 'action="../dashboard/', $content);
            
            $content = str_replace("fetch('dashboard/", "fetch('../dashboard/", $content);
            $content = str_replace("fetch('auth/", "fetch('../auth/", $content);
            
            $content = str_replace('Location: auth/', 'Location: ../auth/', $content);
            $content = str_replace('Location: dashboard/', 'Location: ../dashboard/', $content);
        } else {
            // Depth 0: fix the unmatched bracket in index.php or diagnostic.php if any
             $content = str_replace("include 'config/Config.php');", "include 'config/Config.php';", $content);
        }
        
        // Universal Dashboard fixes since they might have 'Location: dashboard_president.php' but since they're in dashboard/, they don't need 'dashboard/' prepended
        if ($content !== $original) {
            file_put_contents($path, $content);
            echo "Updated $path\n";
        }
    }
}
echo "Fix complete!\n";
?>
