<?php
/**
 * Verifica Dettagliata Video: Locale vs Bunny CDN
 * Confronta ogni singolo video per nome e dimensione
 */

require_once __DIR__ . '/../lib/BunnyStorage.php';
require_once __DIR__ . '/../bunny_config.php';

// Parametri
$folderToCheck = isset($argv[1]) ? $argv[1] : null;
$checkAccessibility = isset($argv[2]) && $argv[2] == '--check-urls';
$checkAll = !$folderToCheck;

echo "=== VERIFICA DETTAGLIATA VIDEO LOCALE vs CDN ===\n";
echo "Time: " . date('Y-m-d H:i:s') . "\n";

if ($checkAll) {
    echo "Modalità: TUTTE LE CARTELLE\n";
} else {
    echo "Modalità: SINGOLA CARTELLA - $folderToCheck\n";
}

if ($checkAccessibility) {
    echo "Test accessibilità URL: ATTIVO\n";
    echo "⚠️  Questo richiederà più tempo...\n";
} else {
    echo "Test accessibilità URL: DISATTIVO (usa --check-urls per abilitare)\n";
}
echo "\n";

// Configurazione
$scormBasePath = defined('SCORM_BASE_PATH') ? SCORM_BASE_PATH : '/var/www/formalms41/files/appLms/scorm';
$bunny = new BunnyStorage();
$cdnBaseUrl = defined('BUNNY_PULL_ZONE_URL') ? BUNNY_PULL_ZONE_URL : '';

// Statistiche globali
$totalFolders = 0;
$totalVideosLocal = 0;
$totalVideosCDN = 0;
$totalMatching = 0;
$totalMissing = 0;
$totalSizeMismatch = 0;
$totalExtra = 0;
$totalAccessible = 0;
$totalNotAccessible = 0;

// Funzione per verificare accessibilità URL
function checkUrlAccessibility($url) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_NOBODY, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    
    curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $contentLength = curl_getinfo($ch, CURLINFO_CONTENT_LENGTH_DOWNLOAD);
    curl_close($ch);
    
    return [
        'accessible' => ($httpCode == 200),
        'http_code' => $httpCode,
        'size' => $contentLength
    ];
}

// Funzione per verificare una singola cartella
function verifyFolder($folderName, $scormBasePath, $bunny) {
    $result = [
        'folder' => $folderName,
        'local_videos' => [],
        'cdn_videos' => [],
        'matching' => 0,
        'missing_on_cdn' => [],
        'size_mismatch' => [],
        'extra_on_cdn' => [],
        'total_size_local' => 0,
        'total_size_cdn' => 0
    ];
    
    $folderPath = $scormBasePath . '/' . $folderName;
    $mediaPath = $folderPath . '/media';
    
    // 1. Scansiona video locali
    if (!is_dir($mediaPath)) {
        $result['error'] = "Media directory not found";
        return $result;
    }
    
    $localVideos = glob($mediaPath . '/*.{mp4,MP4,webm,avi,mov,mkv}', GLOB_BRACE);
    foreach ($localVideos as $videoPath) {
        $videoName = basename($videoPath);
        $videoSize = file_exists($videoPath) ? filesize($videoPath) : 0;
        
        $result['local_videos'][$videoName] = [
            'path' => $videoPath,
            'size' => $videoSize
        ];
        $result['total_size_local'] += $videoSize;
    }
    
    // 2. Scansiona video su CDN
    $cdnFiles = $bunny->listFiles($folderName);
    
    if ($cdnFiles && is_array($cdnFiles)) {
        foreach ($cdnFiles as $file) {
            if (!$file['IsDirectory']) {
                $fileName = $file['ObjectName'];
                $fileSize = $file['Length'];
                
                $result['cdn_videos'][$fileName] = [
                    'size' => $fileSize,
                    'last_changed' => $file['LastChanged']
                ];
                $result['total_size_cdn'] += $fileSize;
            }
        }
    }
    
    // 3. Confronta
    foreach ($result['local_videos'] as $videoName => $localInfo) {
        if (isset($result['cdn_videos'][$videoName])) {
            $cdnSize = $result['cdn_videos'][$videoName]['size'];
            $localSize = $localInfo['size'];
            
            // Tolleranza di 1KB per differenze di arrotondamento
            if (abs($cdnSize - $localSize) <= 1024) {
                $result['matching']++;
            } else {
                $result['size_mismatch'][] = [
                    'name' => $videoName,
                    'local_size' => $localSize,
                    'cdn_size' => $cdnSize,
                    'difference' => $cdnSize - $localSize
                ];
            }
        } else {
            $result['missing_on_cdn'][] = $videoName;
        }
    }
    
    // 4. Trova file extra su CDN
    foreach ($result['cdn_videos'] as $cdnFile => $cdnInfo) {
        if (!isset($result['local_videos'][$cdnFile])) {
            $result['extra_on_cdn'][] = $cdnFile;
        }
    }
    
    return $result;
}

// Funzione per formattare dimensione
function formatSize($bytes) {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    } else {
        return $bytes . ' B';
    }
}

// Determina cartelle da verificare
$foldersToCheck = [];

if ($checkAll) {
    $scormFolders = scandir($scormBasePath);
    foreach ($scormFolders as $folder) {
        if ($folder == '.' || $folder == '..') continue;
        
        $folderPath = $scormBasePath . '/' . $folder;
        if (!is_dir($folderPath)) continue;
        
        $mediaPath = $folderPath . '/media';
        if (is_dir($mediaPath)) {
            $videos = glob($mediaPath . '/*.{mp4,MP4,webm,avi,mov,mkv}', GLOB_BRACE);
            if (count($videos) > 0) {
                $foldersToCheck[] = $folder;
            }
        }
    }
} else {
    $foldersToCheck[] = $folderToCheck;
}

echo "Cartelle da verificare: " . count($foldersToCheck) . "\n\n";

// Verifica ogni cartella
$issues = [];

foreach ($foldersToCheck as $index => $folder) {
    $num = $index + 1;
    $total = count($foldersToCheck);
    
    if ($checkAll && $num % 10 == 0) {
        echo "Progresso: $num/$total cartelle verificate...\n";
    }
    
    $result = verifyFolder($folder, $scormBasePath, $bunny);
    
    if (isset($result['error'])) {
        continue;
    }
    
    $totalFolders++;
    $totalVideosLocal += count($result['local_videos']);
    $totalVideosCDN += count($result['cdn_videos']);
    $totalMatching += $result['matching'];
    $totalMissing += count($result['missing_on_cdn']);
    $totalSizeMismatch += count($result['size_mismatch']);
    $totalExtra += count($result['extra_on_cdn']);
    
    // Mostra dettagli se ci sono problemi o se è singola cartella
    $hasIssues = count($result['missing_on_cdn']) > 0 || 
                 count($result['size_mismatch']) > 0 || 
                 count($result['extra_on_cdn']) > 0;
    
    if (!$checkAll || $hasIssues) {
        echo "\n" . str_repeat("=", 80) . "\n";
        echo "📁 CARTELLA: $folder\n";
        echo str_repeat("=", 80) . "\n";
        
        echo "Video locali: " . count($result['local_videos']) . "\n";
        echo "Video su CDN: " . count($result['cdn_videos']) . "\n";
        echo "Corrispondenti: " . $result['matching'] . " ✓\n";
        
        echo "\nDimensioni:\n";
        echo "  Locale: " . formatSize($result['total_size_local']) . "\n";
        echo "  CDN:    " . formatSize($result['total_size_cdn']) . "\n";
        
        $sizeDiff = $result['total_size_cdn'] - $result['total_size_local'];
        if (abs($sizeDiff) > 1024) {
            echo "  Diff:   " . formatSize(abs($sizeDiff)) . ($sizeDiff > 0 ? " (CDN più grande)" : " (locale più grande)") . "\n";
        } else {
            echo "  Diff:   Identiche ✓\n";
        }
        
        // Test accessibilità URL se richiesto
        if ($checkAccessibility && $cdnBaseUrl && count($result['cdn_videos']) > 0) {
            echo "\n🌐 TEST ACCESSIBILITÀ URL:\n";
            $accessible = 0;
            $notAccessible = [];
            $sampleSize = min(3, count($result['cdn_videos'])); // Testa max 3 video per cartella
            $tested = 0;
            
            foreach ($result['cdn_videos'] as $videoName => $videoInfo) {
                if ($tested >= $sampleSize) break;
                
                $url = $cdnBaseUrl . '/' . $folder . '/' . $videoName;
                $urlCheck = checkUrlAccessibility($url);
                
                if ($urlCheck['accessible']) {
                    $accessible++;
                    echo "  ✓ $videoName (HTTP {$urlCheck['http_code']})\n";
                } else {
                    $notAccessible[] = ['name' => $videoName, 'code' => $urlCheck['http_code']];
                    echo "  ✗ $videoName (HTTP {$urlCheck['http_code']})\n";
                }
                $tested++;
            }
            
            global $totalAccessible, $totalNotAccessible;
            $totalAccessible += $accessible;
            $totalNotAccessible += count($notAccessible);
            
            if (count($notAccessible) == 0) {
                echo "  → Tutti i video testati sono accessibili! ✓\n";
            }
        }
        
        if (count($result['missing_on_cdn']) > 0) {
            echo "\n⚠️  VIDEO MANCANTI SU CDN (" . count($result['missing_on_cdn']) . "):\n";
            foreach ($result['missing_on_cdn'] as $video) {
                $size = formatSize($result['local_videos'][$video]['size']);
                echo "  - $video ($size)\n";
            }
            $issues[] = ['folder' => $folder, 'type' => 'missing', 'count' => count($result['missing_on_cdn'])];
        }
        
        if (count($result['size_mismatch']) > 0) {
            echo "\n⚠️  VIDEO CON DIMENSIONE DIVERSA (" . count($result['size_mismatch']) . "):\n";
            foreach ($result['size_mismatch'] as $mismatch) {
                echo "  - {$mismatch['name']}\n";
                echo "    Locale: " . formatSize($mismatch['local_size']) . "\n";
                echo "    CDN:    " . formatSize($mismatch['cdn_size']) . "\n";
                echo "    Diff:   " . formatSize(abs($mismatch['difference'])) . "\n";
            }
            $issues[] = ['folder' => $folder, 'type' => 'size_mismatch', 'count' => count($result['size_mismatch'])];
        }
        
        if (count($result['extra_on_cdn']) > 0) {
            echo "\n📋 VIDEO EXTRA SU CDN (non presenti localmente) (" . count($result['extra_on_cdn']) . "):\n";
            foreach ($result['extra_on_cdn'] as $video) {
                $size = formatSize($result['cdn_videos'][$video]['size']);
                echo "  - $video ($size)\n";
            }
            $issues[] = ['folder' => $folder, 'type' => 'extra', 'count' => count($result['extra_on_cdn'])];
        }
        
        if (!$hasIssues) {
            echo "\n✅ PERFETTO! Tutti i video corrispondono!\n";
        }
    }
}

// Riepilogo finale
echo "\n" . str_repeat("=", 80) . "\n";
echo "=== RIEPILOGO FINALE ===\n";
echo str_repeat("=", 80) . "\n";

echo "\nCartelle verificate: $totalFolders\n";
echo "Video totali locali: $totalVideosLocal\n";
echo "Video totali su CDN: $totalVideosCDN\n";
echo "\n";
echo "✅ Video corrispondenti: $totalMatching\n";
echo "⚠️  Video mancanti su CDN: $totalMissing\n";
echo "⚠️  Video con dimensione diversa: $totalSizeMismatch\n";
echo "📋 Video extra su CDN: $totalExtra\n";

if ($checkAccessibility) {
    echo "\n🌐 ACCESSIBILITÀ URL:\n";
    echo "✅ Video accessibili: $totalAccessible\n";
    echo "❌ Video non accessibili: $totalNotAccessible\n";
}

$totalIssues = $totalMissing + $totalSizeMismatch;
$percentage = $totalVideosLocal > 0 ? round(($totalMatching / $totalVideosLocal) * 100, 2) : 0;

echo "\nPercentuale corrispondenza: $percentage%\n";

if ($totalIssues == 0 && $totalExtra == 0) {
    echo "\n🎉 ECCELLENTE! Tutti i video sono perfettamente sincronizzati!\n";
} elseif ($totalIssues == 0) {
    echo "\n✅ OTTIMO! Tutti i video locali sono su CDN (ci sono $totalExtra file extra su CDN)\n";
} else {
    echo "\n⚠️  ATTENZIONE: Ci sono $totalIssues problemi da risolvere\n";
    
    if (count($issues) > 0 && count($issues) <= 20) {
        echo "\nCartelle con problemi:\n";
        foreach ($issues as $issue) {
            $icon = $issue['type'] == 'missing' ? '⚠️' : ($issue['type'] == 'size_mismatch' ? '📏' : '📋');
            echo "  $icon {$issue['folder']} ({$issue['count']} {$issue['type']})\n";
        }
    }
}

echo "\n=== FINE VERIFICA ===\n";
