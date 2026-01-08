<?php
/**
 * SCORM Duration Calculator
 * Calcola la durata totale dei video in un corso SCORM e aggiorna il database
 * 
 * Può essere usato in due modi:
 * 1. Standalone: php duration.php [folder_name]
 * 2. Come funzione: require_once 'duration.php'; calculateCourseDuration($folderName);
 */

// Non caricare config.php perché blocca l'esecuzione CLI con "Direct access is forbidden"
// Le costanti DB vengono definite con valori di default se non presenti

// Carica getID3 library
$getid3Path = __DIR__ . '/../lib/getid3/getid3/getid3.php';
if (!file_exists($getid3Path)) {
    // Prova path alternativo se quello relativo fallisce
    $getid3Path = '/var/www/formalms41/synccdn/lib/getid3/getid3/getid3.php';
}

if (file_exists($getid3Path)) {
    require_once $getid3Path;
} else {
    error_log("getID3 library not found at: $getid3Path");
}

/**
 * Calcola la durata di un singolo file video
 */
function getVideoDuration($filename) {
    if (!class_exists('getID3')) {
        return 0;
    }
    
    try {
        $getID3 = new getID3();
        $file = $getID3->analyze($filename);
        return isset($file['playtime_seconds']) ? $file['playtime_seconds'] : 0;
    } catch (Exception $e) {
        error_log("Error analyzing file $filename: " . $e->getMessage());
        return 0;
    }
}

/**
 * Calcola la durata totale di tutti i video in una directory
 */
function getDirectoryDuration($path) {
    if (!is_dir($path)) {
        return 0;
    }
    
    try {
        $rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path));
        $totalSeconds = 0;
        
        foreach ($rii as $file) {
            if (!$file->isDir()) {
                $ext = strtolower(pathinfo($file->getPathname(), PATHINFO_EXTENSION));
                // Solo file video
                if (in_array($ext, ['mp4', 'webm', 'avi', 'mov', 'mkv'])) {
                    $totalSeconds += getVideoDuration($file->getPathname());
                }
            }
        }
        
        return $totalSeconds;
    } catch (Exception $e) {
        error_log("Error scanning directory $path: " . $e->getMessage());
        return 0;
    }
}

/**
 * Calcola e aggiorna la durata di un corso SCORM specifico
 * 
 * @param string $folderName Nome della cartella SCORM
 * @param bool $updateDB Se true, aggiorna il database
 * @return array Risultato con durata e status
 */
function calculateCourseDuration($folderName, $updateDB = true) {
    $scormBasePath = '/var/www/formalms41/files/appLms/scorm';
    $folderPath = $scormBasePath . '/' . $folderName;
    $mediaPath = $folderPath . '/media';
    
    $result = [
        'success' => false,
        'folder' => $folderName,
        'duration' => 0,
        'db_updated' => false,
        'error' => null
    ];
    
    // Verifica che la cartella media esista
    if (!is_dir($mediaPath)) {
        $result['error'] = "Media directory not found: $mediaPath";
        return $result;
    }
    
    // Calcola durata
    $duration = getDirectoryDuration($mediaPath);
    $result['duration'] = $duration;
    $result['success'] = true;
    
    // Aggiorna database se richiesto
    if ($updateDB && $duration > 0) {
        $dbResult = updateDurationInDatabase($folderName, $duration);
        $result['db_updated'] = $dbResult['success'];
        if (!$dbResult['success']) {
            $result['error'] = $dbResult['error'];
        }
    }
    
    return $result;
}

/**
 * Aggiorna la durata nel database
 */
function updateDurationInDatabase($folderName, $duration) {
    $result = ['success' => false, 'error' => null];
    
    // Configurazione database
    $dbConfig = [
        'host' => defined('DB_HOST') ? DB_HOST : 'localhost',
        'user' => defined('DB_USER') ? DB_USER : 'rbuser',
        'pass' => defined('DB_PASS') ? DB_PASS : 'bargab',
        'name' => defined('DB_NAME') ? DB_NAME : 'forma4'
    ];
    
    try {
        $dbhandle = mysqli_connect(
            $dbConfig['host'],
            $dbConfig['user'],
            $dbConfig['pass'],
            $dbConfig['name']
        );
        
        if (!$dbhandle) {
            $result['error'] = "Database connection failed: " . mysqli_connect_error();
            return $result;
        }
        
        // Trova il pacchetto SCORM dal path
        $folderNameEscaped = mysqli_real_escape_string($dbhandle, $folderName);
        
        $query = "SELECT c.idscorm_package 
                  FROM learning_scorm_package c 
                  WHERE c.path LIKE '%$folderNameEscaped%' 
                  LIMIT 1";
        
        $queryResult = mysqli_query($dbhandle, $query);
        
        if ($queryResult && mysqli_num_rows($queryResult) > 0) {
            $row = mysqli_fetch_assoc($queryResult);
            $idPackage = $row['idscorm_package'];
            
            // Aggiorna durata
            $updateQuery = "UPDATE learning_scorm_package 
                           SET duration = $duration 
                           WHERE idscorm_package = $idPackage";
            
            if (mysqli_query($dbhandle, $updateQuery)) {
                $result['success'] = true;
            } else {
                $result['error'] = "Update failed: " . mysqli_error($dbhandle);
            }
        } else {
            $result['error'] = "SCORM package not found in database for folder: $folderName";
        }
        
        mysqli_close($dbhandle);
        
    } catch (Exception $e) {
        $result['error'] = "Database error: " . $e->getMessage();
    }
    
    return $result;
}

/**
 * Aggiorna tutte le durate mancanti nel database
 */
function updateAllMissingDurations() {
    $dbConfig = [
        'host' => defined('DB_HOST') ? DB_HOST : 'localhost',
        'user' => defined('DB_USER') ? DB_USER : 'rbuser',
        'pass' => defined('DB_PASS') ? DB_PASS : 'bargab',
        'name' => defined('DB_NAME') ? DB_NAME : 'forma4'
    ];
    
    $dbhandle = mysqli_connect(
        $dbConfig['host'],
        $dbConfig['user'],
        $dbConfig['pass'],
        $dbConfig['name']
    );
    
    if (!$dbhandle) {
        echo "Database connection failed: " . mysqli_connect_error() . "\n";
        return;
    }
    
    $query = "SELECT c.path, c.idscorm_package, duration 
              FROM (learning_organization a 
              LEFT JOIN learning_scorm_organizations b ON a.idResource = b.idscorm_organization) 
              JOIN learning_scorm_package c ON b.idscorm_package = c.idscorm_package 
              WHERE duration = 0 OR duration IS NULL 
              ORDER BY idscorm_package DESC";
    
    $result = mysqli_query($dbhandle, $query);
    $processed = 0;
    $errors = 0;
    
    while ($row = mysqli_fetch_assoc($result)) {
        try {
            $pathd = "/var/www/formalms41/files/appLms/scorm/" . 
                     str_replace('?', 'à', utf8_decode($row['path'])) . "/media";
            
            echo $row['idscorm_package'] . ' : ' . $pathd . " - ";
            
            if (is_dir($pathd)) {
                $totalTime = getDirectoryDuration($pathd);
                echo $totalTime . " seconds\n";
                
                $sqlstring = "UPDATE learning_scorm_package 
                             SET duration = '$totalTime' 
                             WHERE idscorm_package = " . $row['idscorm_package'];
                
                mysqli_query($dbhandle, $sqlstring);
                $processed++;
            } else {
                echo "Directory not found\n";
                $errors++;
            }
            
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage() . "\n";
            $errors++;
        }
    }
    
    mysqli_close($dbhandle);
    
    echo "\n=== DURATION UPDATE COMPLETED ===\n";
    echo "Processed: $processed\n";
    echo "Errors: $errors\n";
}

// Esecuzione standalone
if (php_sapi_name() === 'cli' && basename(__FILE__) === basename($_SERVER['PHP_SELF'])) {
    if (isset($argv[1])) {
        // Calcola durata per una cartella specifica
        $folderName = $argv[1];
        echo "Calculating duration for: $folderName\n";
        
        $result = calculateCourseDuration($folderName, true);
        
        if ($result['success']) {
            echo "Duration: " . $result['duration'] . " seconds\n";
            echo "DB Updated: " . ($result['db_updated'] ? 'Yes' : 'No') . "\n";
        } else {
            echo "Error: " . $result['error'] . "\n";
        }
    } else {
        // Aggiorna tutte le durate mancanti
        echo "=== UPDATING ALL MISSING DURATIONS ===\n\n";
        updateAllMissingDurations();
    }
}
