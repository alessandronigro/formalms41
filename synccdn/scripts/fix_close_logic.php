<?php
$file = '/var/www/formalms41/synccdn/templates/masterfinemodulo.html';

if (!file_exists($file)) die("File not found");

$content = file_get_contents($file);

// Logica attuale
// } else {
//      action8066(); // Chiudi SCORM
// }

$search = "action8066(); // Chiudi SCORM";
$replace = "action8066(); \n             setTimeout(function(){ try { if(top.window) top.window.location.reload(); } catch(e) { window.close(); } }, 500);";

if (strpos($content, $search) !== false) {
    if (strpos($content, "top.window.location.reload()") === false) {
         $content = str_replace($search, $replace, $content);
         file_put_contents($file, $content);
         echo "Logic updated: Added reload fallback to Close button (No).\n";
    } else {
         echo "Logic already present.\n";
    }
} else {
    echo "Could not find insertion point 'action8066(); // Chiudi SCORM'\n";
}
