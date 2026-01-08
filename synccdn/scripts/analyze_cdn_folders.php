<?php
require_once __DIR__ . '/../lib/BunnyStorage.php';
require_once __DIR__ . '/../bunny_config.php';

echo "=== ANALISI CARTELLE CDN ===\n\n";

$bunny = new BunnyStorage();
$folders = $bunny->listFiles('/');

$emptyFolders = [];
$foldersWithFiles = 0;
$totalFiles = 0;

if (!$folders) {
    echo "Errore: impossibile ottenere lista cartelle\n";
    exit(1);
}

foreach ($folders as $item) {
    if ($item['IsDirectory']) {
        $folderName = $item['ObjectName'];
        $files = $bunny->listFiles($folderName);
        $fileCount = 0;
        
        if ($files) {
            foreach ($files as $f) {
                if (!$f['IsDirectory']) {
                    $fileCount++;
                }
            }
        }
        
        if ($fileCount == 0) {
            $emptyFolders[] = $folderName;
        } else {
            $foldersWithFiles++;
            $totalFiles += $fileCount;
        }
    }
}

echo "Cartelle totali su CDN: " . count($folders) . "\n";
echo "Cartelle con file: $foldersWithFiles\n";
echo "Cartelle VUOTE: " . count($emptyFolders) . "\n";
echo "File totali visibili su CDN: $totalFiles\n\n";

if (count($emptyFolders) > 0) {
    echo "Cartelle vuote (prime 10):\n";
    foreach (array_slice($emptyFolders, 0, 10) as $folder) {
        echo "  - $folder\n";
    }
    if (count($emptyFolders) > 10) {
        echo "  ... e altre " . (count($emptyFolders) - 10) . " cartelle\n";
    }
}
