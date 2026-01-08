<?php
$file = '/var/www/formalms41/synccdn/templates/masterfinemodulo.html';

if (!file_exists($file)) die("File not found");

$content = file_get_contents($file);

// Lista di stringhe da commentare o rimuovere
$toRemove = [
    'button8066.init()',
    'button8066.activate()',
    'button8066 = new ObjButton',
    'button8066.setImages',
    'button8066.onUp = button8066onUp',
    'button8066.hasOnUp = true',
    'button8066.capture=4',
    'button8066.build()',
    'button8066.css+'
];

foreach ($toRemove as $search) {
    if (strpos($content, $search) !== false) {
        // Commentiamo invece di rimuovere per sicurezza (// all'inizio riga)
        // Ma attenzione: button8066.css+ è dentro una chiamata function call.
        
        if ($search == 'button8066.css+') {
            $content = str_replace($search, '', $content); // Rimuovi questo pezzo dalla concatenazione
        } elseif (strpos($search, 'new ObjButton') !== false) {
             // Blocco di definizione
             $content = preg_replace('/button8066 = new ObjButton.*;/', '// $0', $content);
        } else {
             // Sostituisci "xy" con "// xy"
             $content = str_replace($search, '// ' . $search, $content);
        }
    }
}

// Pulizia extra regex per blocco intero
$content = preg_replace('/(button8066\.[a-zA-Z0-9_]+\s*=\s*[^;]+;)/', '// $1', $content);

file_put_contents($file, $content);
echo "Button 8066 cleaned from masterfinemodulo.html\n";
