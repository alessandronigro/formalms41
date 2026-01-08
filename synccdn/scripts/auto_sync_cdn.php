<?php
/**
 * Auto-sync SCORM to Bunny CDN
 * Questo script monitora nuove cartelle SCORM e sincronizza automaticamente
 * 
 * CRON: Run every 30 minutes - /usr/bin/php /var/www/docebo2/auto_sync_cdn.php
 */

require_once __DIR__ . '/../lib/BunnyStorage.php';
require_once __DIR__ . '/../bunny_config.php';

// Include duration calculator
require_once __DIR__ . '/duration.php';

// Configurazione
$scormBasePath = defined('SCORM_BASE_PATH') ? SCORM_BASE_PATH : '/var/www/formalms41/files/appLms/scorm';
$syncLogFile = __DIR__ . '/../cdn_sync_status.json';
$uploadToCDN = true;
$generateHTML = true;
$maxFoldersPerRun = 5; // Processa max 5 cartelle per esecuzione

echo "=== AUTO SYNC SCORM TO CDN ===\n";
echo "Time: " . date('Y-m-d H:i:s') . "\n\n";

// Carica stato sincronizzazione
$syncStatus = [];
if (file_exists($syncLogFile)) {
    $syncStatus = json_decode(file_get_contents($syncLogFile), true) ?: [];
}

// Inizializza Bunny
$bunny = new BunnyStorage();

// Scansiona cartelle SCORM
$scormFolders = scandir($scormBasePath);
$newFolders = [];
$processedCount = 0;

foreach ($scormFolders as $folder) {
    if ($folder == '.' || $folder == '..') continue;
    
    $folderPath = $scormBasePath . '/' . $folder;
    if (!is_dir($folderPath)) continue;
    
    // Verifica se ha cartella media con video
    $mediaPath = $folderPath . '/media';
    if (!is_dir($mediaPath)) continue;
    
    $videos = glob($mediaPath . '/*.mp4');
    if (count($videos) == 0) continue;
    
    // Controlla se già sincronizzata
    if (isset($syncStatus[$folder])) {
        // Verifica se ci sono nuovi video
        $lastVideoCount = $syncStatus[$folder]['video_count'] ?? 0;
        $currentVideoCount = count($videos);
        
        if ($currentVideoCount == $lastVideoCount) {
            // Già sincronizzata e nessun nuovo video
            continue;
        }
        
        echo "📁 UPDATE: $folder (nuovi video: " . ($currentVideoCount - $lastVideoCount) . ")\n";
    } else {
        echo "📁 NEW: $folder (" . count($videos) . " videos)\n";
    }
    
    $newFolders[] = [
        'name' => $folder,
        'path' => $folderPath,
        'videos' => $videos
    ];
    
    // Limite per esecuzione
    if (count($newFolders) >= $maxFoldersPerRun) {
        echo "\n⚠ Reached limit of $maxFoldersPerRun folders per run\n";
        break;
    }
}

if (count($newFolders) == 0) {
    echo "✓ No new folders to sync\n";
    echo "=== END ===\n";
    exit(0);
}

echo "\nFound " . count($newFolders) . " folders to process\n\n";

// Processa ogni cartella
foreach ($newFolders as $folderData) {
    $folder = $folderData['name'];
    $folderPath = $folderData['path'];
    $videos = $folderData['videos'];
    
    echo "\n--- Processing: $folder ---\n";
    
    $stats = [
        'videos_uploaded' => 0,
        'html_generated' => 0,
        'errors' => 0
    ];
    
    // Crea cartella su CDN
    if ($uploadToCDN) {
        $folderResult = $bunny->createFolder($folder);
        if (!$folderResult['success'] && $folderResult['http_code'] != 409) {
            echo "✗ Failed to create CDN folder\n";
            $stats['errors']++;
            continue;
        }
    }
    
    sort($videos);
    $videoCount = count($videos);
    
    foreach ($videos as $index => $videoPath) {
        $videoNum = $index + 1;
        $videoName = basename($videoPath);
        
        echo "  [$videoNum/$videoCount] $videoName";
        
        // Upload su CDN
        if ($uploadToCDN) {
            $remotePath = $folder . '/' . $videoName;
            
            // Verifica se già esiste
            $existingFiles = $bunny->listFiles($folder);
            $exists = false;
            if ($existingFiles) {
                foreach ($existingFiles as $file) {
                    if ($file['ObjectName'] == $videoName) {
                        $exists = true;
                        break;
                    }
                }
            }
            
            if ($exists) {
                echo " (skip: already on CDN)\n";
                $stats['videos_uploaded']++;
                continue;
            }
            
            $uploadResult = $bunny->uploadFile($videoPath, $remotePath);
            
            if ($uploadResult['success']) {
                echo " ✓\n";
                $stats['videos_uploaded']++;
            } else {
                echo " ✗\n";
                $stats['errors']++;
                continue;
            }
        }
        
        // Genera HTML
        if ($generateHTML) {
            $htmlFilename = "a001_ud_1_argomento_1_section_1_{$videoNum}.html";
            $htmlPath = $folderPath . '/' . $htmlFilename;
            
            // Backup se esiste
            if (file_exists($htmlPath) && !file_exists($htmlPath . '.backup_original')) {
                copy($htmlPath, $htmlPath . '.backup_original');
            }
            
            $cdnUrl = BUNNY_PULL_ZONE_URL . '/' . $folder . '/' . $videoName;
            $localUrl = 'media/' . $videoName;
            
            $generated = generateScormHTML($htmlPath, $videoNum, $videoCount, $cdnUrl, $localUrl, $folder);
            
            if ($generated) {
                $stats['html_generated']++;
            } else {
                $stats['errors']++;
            }
        }
    }
    
    // Genera HTML finale
    if ($generateHTML) {
        $finalHtmlPath = $folderPath . '/a001_ud_1_argomento_1_section_1_' . ($videosCount + 1) . '.html';
        if (file_exists($finalHtmlPath) && !file_exists($finalHtmlPath . '.backup_original')) {
            copy($finalHtmlPath, $finalHtmlPath . '.backup_original');
        }
        generateFinalHTML($finalHtmlPath, $videoCount + 1, $videoCount);
    }
    
    // Calcola e aggiorna durata corso
    $durationResult = calculateCourseDuration($folder, true);
    if ($durationResult['success']) {
        $stats['duration'] = round($durationResult['duration']);
    }
    
    // Salva stato sincronizzazione
    $syncStatus[$folder] = [
        'synced_at' => date('Y-m-d H:i:s'),
        'video_count' => $videoCount,
        'videos_uploaded' => $stats['videos_uploaded'],
        'html_generated' => $stats['html_generated'],
        'errors' => $stats['errors'],
        'duration' => isset($stats['duration']) ? $stats['duration'] : 0
    ];
    
    echo "  Summary: {$stats['videos_uploaded']} uploaded, {$stats['html_generated']} HTML, {$stats['errors']} errors";
    if (isset($stats['duration'])) {
        echo ", {$stats['duration']}s duration";
    }
    echo "\n";
}

// Salva stato
file_put_contents($syncLogFile, json_encode($syncStatus, JSON_PRETTY_PRINT));

echo "\n=== SYNC COMPLETED ===\n";
echo "Folders processed: " . count($newFolders) . "\n";
echo "Status saved to: $syncLogFile\n";
echo "=== END ===\n";

/**
 * Genera HTML SCORM con CDN e fallback
 */
function generateScormHTML($htmlPath, $slideNum, $totalSlides, $cdnUrl, $localUrl, $courseName) {
    $templatePath = __DIR__ . '/../templates/master.html';
    
    if (!file_exists($templatePath)) {
        return false;
    }
    
    $template = file_get_contents($templatePath);
    
    // Sostituzioni placeholder
    $template = str_replace('<<number>>', $slideNum, $template);
    $template = str_replace('<<numberprev>>', max(1, $slideNum - 1), $template);
    
    if ($slideNum == $totalSlides) {
        $template = str_replace('<<numbernext>>', 'a001_ud_1_argomento_1_section_1_fine_modulo', $template);
    } else {
        $template = str_replace('<<numbernext>>', 'a001_ud_1_argomento_1_section_1_' . ($slideNum + 1), $template);
    }
    
    $template = str_replace('<<totalpage>>', $totalSlides + 1, $template);
    $template = str_replace(',1,78,0,0,0,', ',1,' . ($totalSlides + 3) . ',0,0,0,', $template);
    $template = str_replace('actionSetPos(78)', 'actionSetPos(' . ($slideNum + 2) . ')', $template);
    
    // Sostituisci tag video
    $newVideoTag = generateVideoTagWithCDN($cdnUrl, $localUrl, $slideNum);
    $pattern = "/<video[^>]*src='media\/slide\d+\.mp4'[^>]*>.*?<\/video>/s";
    $template = preg_replace($pattern, $newVideoTag, $template);
    
    return file_put_contents($htmlPath, $template) !== false;
}

/**
 * Genera tag video con CDN e fallback
 */
function generateVideoTagWithCDN($cdnUrl, $localUrl, $slideNum) {
    // Generate simple video tag with fallback sources using HTML5 standard behavior
    // Browsers will try the first source (CDN), if it fails, they try the second (Local)
    $html = "<video id='html5video4865' name='html5video4865' width='672px' height='352px' autoplay='true' onended='trivNextPage()' preload='auto' controls controlsList='nodownload noplaybackrate'>";
    $html .= "<source src='{$cdnUrl}' type='video/mp4'>";
    $html .= "<source src='{$localUrl}' type='video/mp4'>";
    $html .= "Il tuo browser non supporta il tag video.";
    $html .= "</video>";
    
    return $html;
}

/**
 * Genera HTML finale modulo
 */
function generateFinalHTML($htmlPath, $pageNum, $totalSlides) {
    $templatePath = __DIR__ . '/../templates/masterfinemodulo.html';
    
    if (!file_exists($templatePath)) {
        return false;
    }
    
    $template = file_get_contents($templatePath);
    
    $template = str_replace('<<number>>', $pageNum, $template);
    $template = str_replace('<<totalpage>>', $totalSlides + 1, $template);
    $template = str_replace('<<numberprev>>', $totalSlides, $template);
    $template = str_replace(',1,78,0,0,0,', ',1,' . ($totalSlides + 3) . ',0,0,0,', $template);
    $template = str_replace('actionSetPos(78)', 'actionSetPos(' . ($totalSlides + 2) . ')', $template);
    
    return file_put_contents($htmlPath, $template) !== false;
}
