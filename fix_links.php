<?php
// fix_links.php
chdir('c:/xampp/htdocs/together_we_give');

$known_files = [
    'index.php' => 'index.php',
    'index.html' => 'index.php',
    'who_we_are.html' => 'pages/who_we_are.html',
    'our_mission.html' => 'pages/our_mission.html',
    'in_the_news.html' => 'pages/in_the_news.html',
    'office_members.html' => 'pages/office_members.html',
    'login.html' => 'auth/login.html',
    'login_dashbord.php' => 'auth/login_dashbord.php',
    'SignUp.html' => 'auth/SignUp.html',
    'Sign_up_dashbord.php' => 'auth/Sign_up_dashbord.php',
    'add_program.php' => 'dashboard/add_program.php',
    'dashboard_president.php' => 'dashboard/dashboard_president.php',
    'programs.php' => 'dashboard/programs.php',
    'raports.html' => 'dashboard/raports.html',
    'Slaider_text.php' => 'includes/Slaider_text.php',
    'diagnostic.php' => 'diagnostic.php'
];

function getRelativePath($fromDir, $toPath) {
    if ($fromDir === '' || $fromDir === '.') return $toPath;
    
    $fromParts = explode('/', $fromDir);
    $toParts = explode('/', $toPath);
    
    // Find common root
    $i = 0;
    while(isset($fromParts[$i]) && isset($toParts[$i]) && $fromParts[$i] === $toParts[$i]) {
        $i++;
    }
    
    $ups = count($fromParts) - $i;
    if ($ups > 0) {
        $prefix = str_repeat('../', $ups);
    } else {
        $prefix = './';
    }
    
    $suffix = implode('/', array_slice($toParts, $i));
    $rel = $prefix . $suffix;
    
    // Clean up if it starts with ./ but doesn't need to
    if (strpos($rel, './') === 0 && strlen($rel) > 2) {
        $rel = substr($rel, 2);
    }
    
    return $rel;
}

$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator('.'));
foreach ($iterator as $file) {
    if ($file->isFile() && in_array(strtolower($file->getExtension()), ['php', 'html'])) {
        $path = str_replace('\\', '/', $file->getPathname());
        
        if (basename($path) == 'refactor.php' || basename($path) == 'fix_paths.php' || basename($path) == 'fix_links.php') continue;
        
        // Relative directory of current file from root (e.g. 'auth', 'pages', '')
        if (substr($path, 0, 2) === './') {
            $relFilePath = substr($path, 2);
        } else {
            $relFilePath = substr($path, strpos($path, 'together_we_give/') + strlen('together_we_give/'));
        }
        
        $currentDir = dirname($relFilePath);
        if ($currentDir == '.') $currentDir = '';
        
        $content = file_get_contents($path);
        
        // Match href="..." and action="..." and Location: ...
        $pattern = "/(href|action)\s*=\s*(['\"])(.*?)\\2/i";
        
        $newContent = preg_replace_callback($pattern, function($matches) use ($known_files, $currentDir) {
            $attr = $matches[1];
            $quote = $matches[2];
            $url = $matches[3];
            
            // Skip absolutes, empty, anchors, or scripts
            if (empty($url) || $url[0] === '#' || strpos($url, 'http') === 0 || strpos($url, 'javascript:') === 0 || strpos($url, 'mailto:') === 0) {
                return $matches[0];
            }
            
            $parsed = parse_url($url);
            if (!isset($parsed['path'])) return $matches[0];
            
            $base = basename($parsed['path']);
            
            if (isset($known_files[$base])) {
                $targetRootPath = $known_files[$base];
                $relative = getRelativePath($currentDir, $targetRootPath);
                
                // Reconstruct URL
                $newUrl = $relative;
                if (isset($parsed['query'])) $newUrl .= '?' . $parsed['query'];
                if (isset($parsed['fragment'])) $newUrl .= '#' . $parsed['fragment'];
                
                return "$attr=$quote$newUrl$quote";
            }
            
            return $matches[0];
        }, $content);
        
        // Also fix Location: header redirects
        $locPattern = "/(header\s*\(\s*['\"]Location:\s*)(.*?)(['\"])/i";
        $newContent = preg_replace_callback($locPattern, function($matches) use ($known_files, $currentDir) {
            $prefix = $matches[1];
            $url = $matches[2];
            $suffix = $matches[3];
            
            $parsed = parse_url($url);
            if (!isset($parsed['path'])) return $matches[0];
            $base = basename($parsed['path']);
            
            if (isset($known_files[$base])) {
                $targetRootPath = $known_files[$base];
                $relative = getRelativePath($currentDir, $targetRootPath);
                
                $newUrl = $relative;
                if (isset($parsed['query'])) $newUrl .= '?' . $parsed['query'];
                if (isset($parsed['fragment'])) $newUrl .= '#' . $parsed['fragment'];
                
                return $prefix . $newUrl . $suffix;
            }
            return $matches[0];
        }, $newContent);

        if ($content !== $newContent) {
            file_put_contents($path, $newContent);
            echo "Fixed links in $relFilePath\n";
        }
    }
}
echo "Link fixing complete!\n";
?>
