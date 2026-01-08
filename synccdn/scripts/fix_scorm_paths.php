<?php
/**
 * Fix SCORM Paths with Spaces
 * Identifica e corregge i path dei corsi SCORM che hanno spazi nel database
 * ma underscore nella cartella fisica
 */

// Database configuration
$db_host = 'localhost';
$db_name = 'forma4';
$db_user = 'rbuser';
$db_pass = 'bargab';

$scormBasePath = '/var/www/formalms41/files/appLms/scorm';

echo "=== FIX SCORM PATHS WITH SPACES ===\n";
echo "Date: " . date('Y-m-d H:i:s') . "\n\n";

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Trova tutti i path con spazi
    $stmt = $pdo->query("SELECT idscorm_package, path FROM learning_scorm_package WHERE path LIKE '% %' ORDER BY path");
    $paths = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Found " . count($paths) . " SCORM packages with spaces in path\n\n";
    
    if (count($paths) == 0) {
        echo "✓ No paths with spaces found. All good!\n";
        exit(0);
    }
    
    $stats = [
        'checked' => 0,
        'fixed' => 0,
        'skipped' => 0,
        'errors' => 0
    ];
    
    foreach ($paths as $index => $row) {
        $num = $index + 1;
        $total = count($paths);
        $idPackage = $row['idscorm_package'];
        $oldPath = $row['path'];
        $newPath = str_replace(' ', '_', $oldPath);
        
        echo "[$num/$total] Package ID: $idPackage\n";
        echo "  Old path: $oldPath\n";
        echo "  New path: $newPath\n";
        
        $stats['checked']++;
        
        // Verifica se la cartella con underscore esiste
        $newFullPath = $scormBasePath . '/' . $newPath;
        $oldFullPath = $scormBasePath . '/' . $oldPath;
        
        if (is_dir($newFullPath)) {
            echo "  ✓ Directory with underscores exists: $newPath\n";
            
            // Aggiorna il database
            $updateStmt = $pdo->prepare("UPDATE learning_scorm_package SET path = :newPath WHERE idscorm_package = :id");
            $updateStmt->execute([
                ':newPath' => $newPath,
                ':id' => $idPackage
            ]);
            
            echo "  ✓ Database updated\n";
            $stats['fixed']++;
            
        } else if (is_dir($oldFullPath)) {
            echo "  ⚠ Directory with spaces exists: $oldPath\n";
            echo "  → Renaming directory...\n";
            
            if (rename($oldFullPath, $newFullPath)) {
                echo "  ✓ Directory renamed\n";
                
                // Aggiorna il database
                $updateStmt = $pdo->prepare("UPDATE learning_scorm_package SET path = :newPath WHERE idscorm_package = :id");
                $updateStmt->execute([
                    ':newPath' => $newPath,
                    ':id' => $idPackage
                ]);
                
                echo "  ✓ Database updated\n";
                $stats['fixed']++;
            } else {
                echo "  ✗ Failed to rename directory\n";
                $stats['errors']++;
            }
            
        } else {
            echo "  ✗ Neither directory exists!\n";
            $stats['errors']++;
        }
        
        echo "\n";
    }
    
    echo "=== SUMMARY ===\n";
    echo "Checked: {$stats['checked']}\n";
    echo "Fixed: {$stats['fixed']}\n";
    echo "Skipped: {$stats['skipped']}\n";
    echo "Errors: {$stats['errors']}\n";
    
    if ($stats['fixed'] > 0) {
        echo "\n✓ Fixed {$stats['fixed']} SCORM package paths\n";
    }
    
    if ($stats['errors'] > 0) {
        echo "\n⚠ {$stats['errors']} packages had errors and need manual intervention\n";
    }
    
} catch (PDOException $e) {
    echo "✗ Database error: " . $e->getMessage() . "\n";
    exit(1);
}

echo "\n=== END ===\n";
