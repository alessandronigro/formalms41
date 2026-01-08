<?php
$file = '/var/www/formalms41/synccdn/templates/master.html';
$content = file_get_contents($file);

$search = "if(Varazionevisibile.equals('1') && !(getstatus('a001_ud_1_argomento_1_section_1_<<number>>.html')=='completed')){";
$replace = "var cmiStatus = CMI_Completion_Status.getValue(); if(Varazionevisibile.equals('1') && !(getstatus('a001_ud_1_argomento_1_section_1_<<number>>.html')=='completed') && cmiStatus != 'completed' && cmiStatus != 'passed'){";

if (strpos($content, $search) !== false) {
    $newContent = str_replace($search, $replace, $content);
    file_put_contents($file, $newContent);
    echo "Sostituzione effettuata con successo!\n";
} else {
    echo "Stringa non trovata!\n";
    // Debug: stampa la parte del file intorno alla riga attesa
    // ...
}
