<?php
/**
 * SCRIPT DI MIGRAZIONE ANNUALE CORSI (Edizione 2027)
 * 
 * Utilizzo:
 * php migrazione_corsi_annuale.php
 * 
 * Cosa fa:
 * 1. Cerca nella tabella `learning_course` i corsi con codice che termina per '37' (es. codOAM1537).
 * 2. Esegue AUTOMATICAMENTE l'aggiornamento su due database:
 *    - wpacquisti.tblprezzi (Locale): Aggiorna i vecchi '36' in '37'.
 *    - newformazione.wp_postmeta (Remoto): Aggiorna gli SKU '36' in '37'.
 * 3. Esegue la "Rotazione OAM" per i codici speciali (codOAM15 e codOAM30):
 *    - Aggiorna i vecchi '35' in '36' (es. codOAM1535 -> codOAM1536).
 */

// --- CONFIGURAZIONE ---
$OLD_YEAR_SUFFIX = '36';
$NEW_YEAR_SUFFIX = '37';
$ANCIENT_YEAR_SUFFIX = '35';

$db_local  = ['host' => 'localhost', 'user' => 'rbuser', 'pass' => 'bargab', 'name' => 'forma4'];
$db_wp_local = ['host' => 'localhost', 'user' => 'rbuser', 'pass' => 'bargab', 'name' => 'wpacquisti'];
$db_remote = ['host' => 'www.formazioneintermediari.com', 'user' => 'rbuser', 'pass' => 'bargab', 'name' => 'newformazione'];

$connSrc = new mysqli($db_local['host'], $db_local['user'], $db_local['pass'], $db_local['name']);
$connLoc = new mysqli($db_wp_local['host'], $db_wp_local['user'], $db_wp_local['pass'], $db_wp_local['name']);
$connRem = new mysqli($db_remote['host'], $db_remote['user'], $db_remote['pass'], $db_remote['name']);

if ($connSrc->connect_error || $connLoc->connect_error || $connRem->connect_error) {
    die("Errore connessione DB.");
}

echo "--- INIZIO MIGRAZIONE ANNUALE ($OLD_YEAR_SUFFIX -> $NEW_YEAR_SUFFIX) ---\n\n";

// 1. TROVA I NUOVI CORSI
$sql = "SELECT code FROM learning_course WHERE idCourse > 66 AND code LIKE '%$NEW_YEAR_SUFFIX'";
$result = $connSrc->query($sql);

$courses = [];
if ($result) {
    while($row = $result->fetch_assoc()) {
        $courses[] = $row['code'];
    }
}

echo "Trovati " . count($courses) . " nuovi corsi con suffisso $NEW_YEAR_SUFFIX.\n";

if (count($courses) > 0) {
    echo "\n--- FASE 1: Aggiornamento $OLD_YEAR_SUFFIX -> $NEW_YEAR_SUFFIX ---\n";
    foreach ($courses as $newCode) {
        $oldCode = str_replace($NEW_YEAR_SUFFIX, $OLD_YEAR_SUFFIX, $newCode);
        if ($newCode === $oldCode) continue;

        echo "Migrazione: $oldCode -> $newCode\n";
        $connLoc->query("UPDATE tblprezzi SET corso = '$newCode' WHERE corso = '$oldCode'");
        $connRem->query("UPDATE wp_postmeta SET meta_value = '$newCode' WHERE meta_key = '_sku' AND meta_value LIKE '%$oldCode%'");
    }
}

// 2. ROTAZIONE OAM (Backfill)
echo "\n--- FASE 2: Rotazione OAM ($ANCIENT_YEAR_SUFFIX -> $OLD_YEAR_SUFFIX) ---\n";
$oamSpecials = ['codOAM15', 'codOAM30'];

foreach ($oamSpecials as $prefix) {
    $targetOld = $prefix . $OLD_YEAR_SUFFIX;
    $sourceAncient = $prefix . $ANCIENT_YEAR_SUFFIX;
    
    echo "Rotazione: $sourceAncient -> $targetOld\n";
    $connLoc->query("UPDATE tblprezzi SET corso = '$targetOld' WHERE corso = '$sourceAncient'");
    $connRem->query("UPDATE wp_postmeta SET meta_value = '$targetOld' WHERE meta_key = '_sku' AND meta_value LIKE '%$sourceAncient%'");
}

echo "\n--- FINE MIGRAZIONE ---\n";
$connSrc->close(); $connLoc->close(); $connRem->close();
?>
