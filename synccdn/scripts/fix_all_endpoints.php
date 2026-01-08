<?php
/**
 * Fix Missing Fine Modulo Pages
 * Rinomina file numerati errati (es. section_1_13.html) in section_1_fine_modulo.html
 * e applica fix reload
 */

$scormBasePath = '/var/www/formalms41/files/appLms/scorm';
echo "=== FIX MISSING FINE MODULO PAGES ===\n";
echo "Path: $scormBasePath\n\n";

$folders = scandir($scormBasePath);
$fixedCount = 0;
$alreadyOk = 0;
$errors = 0;

foreach ($folders as $folder) {
    if ($folder == '.' || $folder == '..') continue;
    
    $folderPath = $scormBasePath . '/' . $folder;
    if (!is_dir($folderPath)) continue;
    
    // Verifica video
    $mediaPath = $folderPath . '/media';
    if (!is_dir($mediaPath)) continue;
    
    $videos = glob($mediaPath . '/*.{mp4,MP4,webm}', GLOB_BRACE);
    $videoCount = count($videos);
    
    if ($videoCount == 0) continue;
    
    $fineModuloPath = $folderPath . '/a001_ud_1_argomento_1_section_1_fine_modulo.html';
    $wrongNumberedPath = $folderPath . '/a001_ud_1_argomento_1_section_1_' . ($videoCount + 1) . '.html';
    
    $fixedThis = false;
    
    // CASO 1: Esiste il file numerato ma non fine_modulo
    if (!file_exists($fineModuloPath) && file_exists($wrongNumberedPath)) {
        echo "[$folder] Fixed: Renaming " . basename($wrongNumberedPath) . " -> fine_modulo.html\n";
        rename($wrongNumberedPath, $fineModuloPath);
        $fixedThis = true;
        $fixedCount++;
    } 
    // CASO 2: Non esiste nessuno dei due (magari non generato?)
    elseif (!file_exists($fineModuloPath)) {
        echo "[$folder] Error: Missing fine_modulo.html AND " . basename($wrongNumberedPath) . "\n";
        $errors++;
    } else {
        $alreadyOk++;
        // Se esiste, controlliamo se ha il fix reload
    }
    
    // APPLICA FIX RELOAD (se file esiste ora)
    if (file_exists($fineModuloPath)) {
        $content = file_get_contents($fineModuloPath);
        $search = "action8066(); // Chiudi SCORM";
        $replace = "action8066(); \n             setTimeout(function(){ try { if(top.window) top.window.location.reload(); } catch(e) { window.close(); } }, 500);";
        
        if (strpos($content, "top.window.location.reload()") === false) {
             if (strpos($content, $search) !== false) {
                 $content = str_replace($search, $replace, $content);
                 file_put_contents($fineModuloPath, $content);
                 if (!$fixedThis) echo "[$folder] Fixed: Applied reload logic\n";
             } else {
                 // Fallback regex se formattazione diversa
                 $content = preg_replace(
                    '/action8066\(\);\s*\/\/ Chiudi SCORM/', 
                    "action8066(); \n             setTimeout(function(){ try { if(top.window) top.window.location.reload(); } catch(e) { window.close(); } }, 500);",
                    $content, -1, $count
                 );
                 if ($count > 0) {
                     file_put_contents($fineModuloPath, $content);
                     if (!$fixedThis) echo "[$folder] Fixed: Applied reload logic (regex)\n";
                 }
             }
        }
    }
}

echo "\n=== SUMMARY ===\n";
echo "Fixed path issues: $fixedCount\n";
echo "Already OK (path): $alreadyOk\n";
echo "Errors (missing both): $errors\n";
