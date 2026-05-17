<?php
chdir('c:/xampp/htdocs/together_we_give');

$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator('.'));
foreach ($iterator as $file) {
    if ($file->isFile() && in_array(strtolower($file->getExtension()), ['php', 'html'])) {
        $path = str_replace('\\', '/', $file->getPathname());
        
        if (basename($path) == 'refactor.php' || basename($path) == 'fix_paths.php' || basename($path) == 'fix_links.php' || basename($path) == 'fix_assets.php') continue;
        
        if (substr($path, 0, 2) === './') {
            $relFilePath = substr($path, 2);
        } else {
            $relFilePath = substr($path, strpos($path, 'together_we_give/') + strlen('together_we_give/'));
        }
        
        $depth = substr_count($relFilePath, '/');
        
        $content = file_get_contents($path);
        $original = $content;
        
        // Match all src="..." and href="..."
        // Replace ONLY those that start with assets/ or ../assets/
        $pattern = "/(src|href)\s*=\s*(['\"])((\.\.\/)*assets\/.*?)\\2/i";
        
        $content = preg_replace_callback($pattern, function($matches) use ($depth) {
            $attr = $matches[1];
            $quote = $matches[2];
            $url = $matches[3]; // e.g. "../assets/images/logo.png" or "assets/css/style.css"
            
            // Strip any '../' to get the clean base 'assets/...'
            $cleanUrl = preg_replace('/^(\.\.\/)+/', '', $url);
            
            if ($depth === 0) {
                $newUrl = $cleanUrl; // "assets/..."
            } else {
                $ups = str_repeat('../', $depth);
                $newUrl = $ups . $cleanUrl; // e.g. "../assets/..."
            }
            
            return "$attr=$quote$newUrl$quote";
        }, $content);
        
        // Also fix CSS url(...) like url('../assets/images/...')
        $patternCss = "/url\s*\(\s*(['\"]?)((\.\.\/)*assets\/.*?)\\1\s*\)/i";
        $content = preg_replace_callback($patternCss, function($matches) use ($depth) {
            $quote = $matches[1];
            $url = $matches[2];
            
            $cleanUrl = preg_replace('/^(\.\.\/)+/', '', $url);
            
            if ($depth === 0) {
                $newUrl = $cleanUrl;
            } else {
                $ups = str_repeat('../', $depth);
                $newUrl = $ups . $cleanUrl;
            }
            
            return "url($quote$newUrl$quote)";
        }, $content);

        // Also fix some specific images that might be pointing to /images instead of assets/images
        // if any left behind
        $content = str_replace('href="../images/', 'href="../assets/images/', $content);
        $content = str_replace('src="../images/', 'src="../assets/images/', $content);
        $content = str_replace('href="images/', 'href="assets/images/', $content);
        $content = str_replace('src="images/', 'src="assets/images/', $content);

        if ($content !== $original) {
            file_put_contents($path, $content);
            echo "Fixed assets in $relFilePath\n";
        }
    }
}
echo "Asset fixing complete!\n";
?>
