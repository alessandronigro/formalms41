<?php
$files = [
    '/var/www/formalms41/synccdn/templates/master.html',
    '/var/www/formalms41/synccdn/templates/masterfinemodulo.html'
];

foreach ($files as $file) {
    echo "Processing $file...\n";
    if (!file_exists($file)) {
        echo "  File not found!\n";
        continue;
    }
    
    $content = file_get_contents($file);
    
    // Cerca la riga document.write(button8066.div) e commentala
    $search = "document.write(button8066.div)";
    $replace = "// document.write(button8066.div)";
    
    if (strpos($content, $search) !== false) {
        $newContent = str_replace($search, $replace, $content);
        file_put_contents($file, $newContent);
        echo "  ✓ Button 8066 (X) rimosso (commentato).\n";
    } elseif (strpos($content, $replace) !== false) {
        echo "  - Button 8066 già rimosso.\n";
    } else {
        echo "  ! Stringa non trovata.\n";
        // Prova regex per gestire spazi
        $newContent = preg_replace('/document\.write\(\s*button8066\.div\s*\)/', '// document.write(button8066.div)', $content, -1, $count);
        if ($count > 0) {
            file_put_contents($file, $newContent);
            echo "  ✓ Button 8066 rimosso con regex.\n";
        } else {
             echo "  ! Impossibile trovare la riga da rimuovere.\n";
        }
    }
}
