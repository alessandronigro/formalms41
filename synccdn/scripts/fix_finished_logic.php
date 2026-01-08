<?php
/**
 * Fix Finished Logic in Fine Modulo Pages
 * Updates the confirm dialog text and logic for when a user revisits a finished course.
 */

$scormBasePath = '/var/www/formalms41/files/appLms/scorm';
echo "=== FIX FINISHED COURSE LOGIC ===\n";
echo "Path: $scormBasePath\n\n";

$folders = scandir($scormBasePath);
$fixedCount = 0;
$alreadyOk = 0;
$errors = 0;

foreach ($folders as $folder) {
    if ($folder == '.' || $folder == '..') continue;
    
    $folderPath = $scormBasePath . '/' . $folder;
    if (!is_dir($folderPath)) continue;
    
    $fineModuloPath = $folderPath . '/a001_ud_1_argomento_1_section_1_fine_modulo.html';
    
    if (file_exists($fineModuloPath)) {
        $content = file_get_contents($fineModuloPath);
        
        // Target the existing confirm block (which we might have modified previously or is original)
        // We look for 'if (confirm('
        
        $newText = "Il videocorso è stato terminato, se vuoi ripartire dalla prima slide clicca OK, altrimenti chiudi questa finestra con Annulla.";
        
        // Check if already has the new text
        if (strpos($content, $newText) !== false) {
             $alreadyOk++;
             continue;
        }
        
        // Regex to replace the entire IF block for confirm
        // Matches: if (confirm(...)) { ... } else { ... }
        // Be careful with greedy matching. We assume the block is relatively short.
        
        $pattern = '/if\s*\(confirm\([^\)]+\)\)\s*\{[^\}]+\}\s*else\s*\{[^\}]+\}/s';
        
        $replacement = "if (confirm('" . $newText . "')) {\n             saveVariable( 'TrivantisEPS', 'T'); \n             ObjLayerActionGoTo( 'a001_ud_1_argomento_1_section_1_1.html' );\n        } else {\n             action8066();\n             setTimeout(function(){ try { if(top.window) top.window.location.reload(); } catch(e) { window.close(); } }, 500);\n        }";
        
        $newContent = preg_replace($pattern, $replacement, $content, -1, $count);
        
        if ($count > 0) {
            file_put_contents($fineModuloPath, $newContent);
            $fixedCount++;
        } else {
            // echo "Error: Pattern mismatch in $folder\n";
            $errors++;
            
            // Debug snippet
            // echo substr($content, strpos($content, "if (confirm"), 200) . "\n";
        }
    }
}

echo "\n=== SUMMARY ===\n";
echo "Fixed: $fixedCount\n";
echo "Already OK/Skipped: $alreadyOk\n";
echo "Errors: $errors\n";
