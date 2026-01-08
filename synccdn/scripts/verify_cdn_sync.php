<?php
/**
 * Verifica Sincronizzazione Bunny CDN vs SCORM Locale
 * Confronta il numero di cartelle su Bunny CDN con quelle locali
 */

require_once __DIR__ . '/../lib/BunnyStorage.php';
require_once __DIR__ . '/../bunny_config.php';

echo "=== VERIFICA SINCRONIZZAZIONE BUNNY CDN ===\n";
echo "Time: " . date('Y-m-d H:i:s') . "\n\n";

// Configurazione
$scormBasePath = defined('SCORM_BASE_PATH') ? SCORM_BASE_PATH : '/var/www/formalms41/files/appLms/scorm';

// 1. Conta cartelle SCORM locali con video
echo "📁 Scansione cartelle SCORM locali...\n";
$localFolders = [];
$scormFolders = scandir($scormBasePath);

foreach ($scormFolders as $folder) {
    if ($folder == '.' || $folder == '..') continue;
    
    $folderPath = $scormBasePath . '/' . $folder;
    if (!is_dir($folderPath)) continue;
    
    // Verifica se ha cartella media con video
    $mediaPath = $folderPath . '/media';
    if (!is_dir($mediaPath)) continue;
    
    $videos = glob($mediaPath . '/*.{mp4,MP4,webm,avi,mov,mkv}', GLOB_BRACE);
    if (count($videos) > 0) {
        $localFolders[$folder] = [
            'path' => $folderPath,
            'video_count' => count($videos),
            'total_size' => 0
        ];
        
        // Calcola dimensione totale
        foreach ($videos as $video) {
            if (file_exists($video)) {
                $localFolders[$folder]['total_size'] += filesize($video);
            }
        }
    }
}

echo "✓ Trovate " . count($localFolders) . " cartelle SCORM locali con video\n\n";

// 2. Conta cartelle su Bunny CDN
echo "☁️  Scansione cartelle su Bunny CDN...\n";
$bunny = new BunnyStorage();
$cdnFolders = $bunny->listFiles('/');

$cdnFolderNames = [];
if ($cdnFolders && is_array($cdnFolders)) {
    foreach ($cdnFolders as $item) {
        if ($item['IsDirectory']) {
            $folderName = $item['ObjectName'];
            $cdnFolderNames[] = $folderName;
        }
    }
}

echo "✓ Trovate " . count($cdnFolderNames) . " cartelle su Bunny CDN\n\n";

// 3. Confronto
echo "=== CONFRONTO ===\n";
echo "Cartelle locali SCORM: " . count($localFolders) . "\n";
echo "Cartelle su Bunny CDN: " . count($cdnFolderNames) . "\n";

$difference = count($localFolders) - count($cdnFolderNames);
if ($difference == 0) {
    echo "✅ PERFETTO! Il numero di cartelle corrisponde!\n\n";
} elseif ($difference > 0) {
    echo "⚠️  ATTENZIONE: Ci sono $difference cartelle locali non ancora su CDN\n\n";
} else {
    echo "⚠️  ATTENZIONE: Ci sono " . abs($difference) . " cartelle in più su CDN\n\n";
}

// 4. Trova cartelle mancanti su CDN
$missingOnCDN = [];
foreach ($localFolders as $folderName => $info) {
    if (!in_array($folderName, $cdnFolderNames)) {
        $missingOnCDN[] = $folderName;
    }
}

if (count($missingOnCDN) > 0) {
    echo "📋 CARTELLE MANCANTI SU CDN (" . count($missingOnCDN) . "):\n";
    echo "-------------------------------------------\n";
    foreach ($missingOnCDN as $folder) {
        $videoCount = $localFolders[$folder]['video_count'];
        $size = round($localFolders[$folder]['total_size'] / 1024 / 1024, 2);
        echo "  - $folder ($videoCount video, {$size}MB)\n";
    }
    echo "\n";
}

// 5. Trova cartelle su CDN non presenti localmente
$extraOnCDN = [];
foreach ($cdnFolderNames as $cdnFolder) {
    if (!isset($localFolders[$cdnFolder])) {
        $extraOnCDN[] = $cdnFolder;
    }
}

if (count($extraOnCDN) > 0) {
    echo "📋 CARTELLE EXTRA SU CDN (non presenti localmente) (" . count($extraOnCDN) . "):\n";
    echo "-------------------------------------------\n";
    foreach ($extraOnCDN as $folder) {
        echo "  - $folder\n";
    }
    echo "\n";
}

// 6. Statistiche dettagliate
echo "=== STATISTICHE DETTAGLIATE ===\n";

$totalVideos = 0;
$totalSize = 0;
foreach ($localFolders as $info) {
    $totalVideos += $info['video_count'];
    $totalSize += $info['total_size'];
}

echo "Video totali locali: $totalVideos\n";
echo "Dimensione totale: " . round($totalSize / 1024 / 1024 / 1024, 2) . " GB\n";
echo "Media video per corso: " . round($totalVideos / count($localFolders), 1) . "\n";
echo "Dimensione media per corso: " . round($totalSize / count($localFolders) / 1024 / 1024, 2) . " MB\n";

// 7. Verifica stato sincronizzazione
$syncLogFile = __DIR__ . '/../cdn_sync_status.json';
if (file_exists($syncLogFile)) {
    $syncStatus = json_decode(file_get_contents($syncLogFile), true) ?: [];
    $syncedFolders = count($syncStatus);
    
    echo "\n=== STATO SINCRONIZZAZIONE ===\n";
    echo "Cartelle nel log di sync: $syncedFolders\n";
    
    $fullysynced = 0;
    $partialsynced = 0;
    $errors = 0;
    
    foreach ($syncStatus as $folder => $status) {
        if (isset($status['errors']) && $status['errors'] > 0) {
            $errors++;
        } elseif (isset($status['videos_uploaded']) && isset($localFolders[$folder])) {
            if ($status['videos_uploaded'] == $localFolders[$folder]['video_count']) {
                $fullysynced++;
            } else {
                $partialsynced++;
            }
        }
    }
    
    echo "Completamente sincronizzate: $fullysynced\n";
    echo "Parzialmente sincronizzate: $partialsynced\n";
    echo "Con errori: $errors\n";
}

echo "\n=== FINE VERIFICA ===\n";
