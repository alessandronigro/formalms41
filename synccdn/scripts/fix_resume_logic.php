<?php
/**
 * Fix Resume Logic in Fine Modulo Pages
 * Changes the "Cancel" (No) behavior in the Resume confirmation dialog
 * from "Close Window" (which causes white screen if blocked) to "Restart Course" (slide 1).
 */

$scormBasePath = '/var/www/formalms41/files/appLms/scorm';
echo "=== FIX RESUME LOGIC ===\n";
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
        
        // Search for the problematic 'else' block
        // It typically looks like:
        // } else {
        //      action8066(); 
        //      setTimeout(function(){ try { if(top.window) top.window.location.reload(); } catch(e) { window.close(); } }, 500);
        // }
        
        // We want to replace the content inside the else block to:
        // ObjLayerActionGoTo( 'a001_ud_1_argomento_1_section_1_1.html' );
        
        $regex = '/\} else \{\s*action8066\(\);\s*setTimeout\(function\(\)\{\s*try \{ if\(top\.window\) top\.window\.location\.reload\(\); \} catch\(e\) \{ window\.close\(\); \}\s*\}, 500\);\s*\}/s';
        
        // Check if already fixed
        if (strpos($content, "ObjLayerActionGoTo( 'a001_ud_1_argomento_1_section_1_1.html' )") !== false) {
             $alreadyOk++;
             continue;
        }
        
        // Match and Replace
        $newContent = preg_replace(
            $regex, 
            "} else {\n             ObjLayerActionGoTo( 'a001_ud_1_argomento_1_section_1_1.html' );\n        }", 
            $content, 
            -1, 
            $count
        );
        
        if ($count > 0) {
            file_put_contents($fineModuloPath, $newContent);
            $fixedCount++;
            // echo "Fixed: $folder\n";
        } else {
            // Try matching the older/original version just in case (without the reload fix)
            // Original: action8066(); // Chiudi SCORM
            // But we likely applied the reload fix to all of them in previous steps.
            
            // Debug failure only if "confirm" is present but regex didn't match
            if (strpos($content, "confirm(") !== false) {
                // echo "Warning: Could not match logic in $folder\n";
                // Let's try a looser regex matching the structure around action8066 inside init
                
                $looseRegex = '/if\s*\(confirm\([^\)]+\)\)\s*\{[^}]+\}\s*else\s*\{[^}]*action8066\(\);[^}]*\}/s';
                $replacement = "if (confirm('Il corso è stato visualizzato di recente. Riprendere dalla visualizzazione precedente?')) {\n             saveVariable( 'TrivantisEPS', 'T'); \n             ObjLayerActionGoTo( oldLoc );\n        } else {\n             ObjLayerActionGoTo( 'a001_ud_1_argomento_1_section_1_1.html' );\n        }";
                
                $newContentLoose = preg_replace($looseRegex, $replacement, $content, -1, $countLoose);
                
                if ($countLoose > 0) {
                     file_put_contents($fineModuloPath, $newContentLoose);
                     $fixedCount++;
                     echo "Fixed (loose): $folder\n";
                } else {
                     echo "Error: Pattern mismatch in $folder\n";
                     $errors++;
                }
            } else {
                // Does not have confirm logic? Maybe valid for some cases.
                $alreadyOk++; 
            }
        }
    }
}

echo "\n=== SUMMARY ===\n";
echo "Fixed: $fixedCount\n";
echo "Already OK/Skipped: $alreadyOk\n";
echo "Errors: $errors\n";
