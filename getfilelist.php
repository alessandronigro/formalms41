<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');



$idorg = isset($_GET['idorg']) ? intval($_GET['idorg']) : 0;
if ($idorg <= 0) {
    echo json_encode(['success' => false, 'error' => 'Parametro idorg mancante']);
    exit;
}

try {
	
	$cfg = [
  'db_type' => 'mysqli',
  'db_host' => 'localhost',
  'db_user' => 'rbuser',
  'db_pass' => 'bargab',
  'db_name' => 'forma4',
  'db_charset' => 'utf8'
];
    // 🔹 Connessione usando i parametri dal file di config
    $conn = new mysqli($cfg['db_host'], $cfg['db_user'], $cfg['db_pass'], $cfg['db_name']);
    if ($conn->connect_error) {
        throw new Exception('Connessione MySQL fallita: ' . $conn->connect_error);
    }
    $conn->set_charset($cfg['db_charset'] ?? 'utf8');

    // 🔹 Query per ottenere il path del pacchetto SCORM
    $sql = "
        SELECT a.path
        FROM learning_scorm_package a
        JOIN learning_scorm_organizations b ON a.idscorm_package = b.idscorm_package
        JOIN learning_organization c ON c.idresource = b.idscorm_organization
        WHERE c.objecttype = 'scormorg' AND c.idorg = $idorg
        LIMIT 1
    ";

    $res = $conn->query($sql);
    if (!$res || $res->num_rows === 0) {
        throw new Exception('Pacchetto SCORM non trovato per idorg=' . $idorg);
    }

    $row = $res->fetch_assoc();
    $basePath = trim($row['path']);

    // 🔹 Percorso locale dove risiedono i file SCORM
    $scormDir = __DIR__ . "/files/appLms/scorm/" . $basePath;

    if (!is_dir($scormDir)) {
        throw new Exception("Directory non trovata: " . $scormDir);
    }

    // 🔹 Legge tutti i file .html
    $files = glob($scormDir . "/*.html");
    $result = array_map('basename', $files);

    echo json_encode([
        'success' => true,
        'path' => $basePath,
        'count' => count($result),
        'files' => $result
    ], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>