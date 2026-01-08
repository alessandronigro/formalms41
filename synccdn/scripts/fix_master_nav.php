<?php
$file = '/var/www/formalms41/synccdn/templates/master.html';

if (!file_exists($file)) {
    die("File not found");
}

$content = file_get_contents($file);

// 1. RIMUOVO LA X (Se presente come document.write nel blocco JS - nel tuo codice non c'era, ma controllo per sicurezza)
// Nel tuo codice hai solo il pulsante HTML commentato, che va bene.

// 2. SBLOCCO NAVIGAZIONE (Modifico action8084)
// Cerco la vecchia funzione
$oldLogic = "if(Varazionevisibile.equals('1') && !(getstatus('a001_ud_1_argomento_1_section_1_<<number>>.html')=='completed')){";

// Nuova logica: Se visible=1 E slide non completata E corso non completato E corso non passato -> Allora nascondi.
// Altrimenti (se corso completato), mostra sempre.
$newLogic = "var cmiStatus = CMI_Completion_Status.getValue();\n  if(Varazionevisibile.equals('1') && !(getstatus('a001_ud_1_argomento_1_section_1_<<number>>.html')=='completed') && cmiStatus != 'completed' && cmiStatus != 'passed'){";

if (strpos($content, $oldLogic) !== false) {
    $content = str_replace($oldLogic, $newLogic, $content);
    echo "Logica navigazione aggiornata!\n";
} else {
    echo "Logica navigazione GIA' aggiornata o stringa non trovata.\n";
    // Check se è già aggiornata
    if (strpos($content, "cmiStatus != 'completed'") !== false) {
        echo "(Confermo: era già aggiornata)\n";
    }
}

file_put_contents($file, $content);
echo "File salvato.";
