<?php
/**
 * Full Sync SCORM to Bunny CDN
 * Sincronizza TUTTE le cartelle SCORM, non solo le nuove
 */

require_once __DIR__ . '/../lib/BunnyStorage.php';
// Include la configurazione corretta dal path di destinazione
if (file_exists(__DIR__ . '/../bunny_config.php')) {
    require_once __DIR__ . '/../bunny_config.php';
} elseif (file_exists('/var/www/formalms41/bunny_config.php')) {
    require_once '/var/www/formalms41/bunny_config.php';
}

// Include duration calculator
require_once __DIR__ . '/duration.php';

// Configurazione
$scormBasePath = defined('SCORM_BASE_PATH') ? SCORM_BASE_PATH : '/var/www/formalms41/files/appLms/scorm';
$templateBasePath = __DIR__ . '/../templates'; // Percorso dei template nella nuova struttura synccdn
$syncLogFile = __DIR__ . '/../cdn_sync_status.json';
$uploadToCDN = true;
$generateHTML = true;
$cdnBaseUrl = defined('BUNNY_PULL_ZONE_URL') ? BUNNY_PULL_ZONE_URL : '';

// Funzione per verificare se file esiste su CDN tramite URL
function checkFileExistsOnCDN($url) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_NOBODY, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    
    curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return $httpCode == 200;
}

echo "=== FULL SYNC SCORM TO CDN ===\n";
echo "Time: " . date('Y-m-d H:i:s') . "\n";
echo "Path: $scormBasePath\n\n";

// Carica stato sincronizzazione
$syncStatus = [];
if (file_exists($syncLogFile)) {
    $syncStatus = json_decode(file_get_contents($syncLogFile), true) ?: [];
}

// Inizializza Bunny
$bunny = new BunnyStorage();

// Scansiona TUTTE le cartelle SCORM
$scormFolders = scandir($scormBasePath);
$totalFolders = 0;
$processedFolders = 0;
$skippedFolders = 0;
$errorFolders = 0;
$renamedFolders = 0;

foreach ($scormFolders as $folder) {
    if ($folder == '.' || $folder == '..') continue;
    
    // Gestione spazi nei nomi delle cartelle
    $originalFolder = $folder;
    $folderPath = $scormBasePath . '/' . $folder;

    if (strpos($folder, ' ') !== false) {
        $newFolder = str_replace(' ', '_', $folder);
        $newFolderPath = $scormBasePath . '/' . $newFolder;
        
        echo "Renaming '$folder' to '$newFolder'...\n";
        if (rename($folderPath, $newFolderPath)) {
            $folder = $newFolder;
            $folderPath = $newFolderPath;
            $renamedFolders++;
        } else {
            echo "✗ Failed to rename folder. Skipping.\n";
            $errorFolders++;
            continue;
        }
    }
    
    if (!is_dir($folderPath)) continue;
    
    // Verifica se ha cartella media con video
    $mediaPath = $folderPath . '/media';
    if (!is_dir($mediaPath)) {
        continue;
    }
    
    $videos = glob($mediaPath . '/*.{mp4,MP4,webm,avi,mov,mkv}', GLOB_BRACE);
    $videoCount = count($videos);
    
    if ($videoCount == 0) {
        continue;
    }
    
    $totalFolders++; // È una cartella valida con video
    
    // Controlla se già sincronizzata e completa
    if (isset($syncStatus[$folder]) && 
        isset($syncStatus[$folder]['video_count']) && 
        $syncStatus[$folder]['video_count'] == $videoCount &&
        isset($syncStatus[$folder]['videos_uploaded']) &&
        $syncStatus[$folder]['videos_uploaded'] == $videoCount &&
        (empty($syncStatus[$folder]['errors']) || $syncStatus[$folder]['errors'] == 0)
       ) {
        // Già sincronizzata OK
        $skippedFolders++;
        continue; // Passa alla prossima silenziosamente
    }
    
    echo "\n--- Processing: $folder ---\n";
    echo "Videos found: $videoCount\n";
    
    // Copy template files (matching VB.NET CopyAll functionality)
    $templateFileCopyPath = $templateBasePath . '/filecopy';
    if (is_dir($templateFileCopyPath)) {
        echo "Copying template files...";
        $copyResult = copyTemplateFiles($templateFileCopyPath, $folderPath);
        if ($copyResult) {
            echo " ✓\n";
        } else {
            echo " (skipped or partial)\n";
        }
    }
    
    $stats = [
        'videos_uploaded' => 0,
        'html_generated' => 0,
        'errors' => 0
    ];
    
    // Crea cartella su CDN
    if ($uploadToCDN) {
        $folderResult = $bunny->createFolder($folder);
        // 409 = già esistente, 400 = può indicare cartella già esistente su Bunny
        if (!$folderResult['success'] && $folderResult['http_code'] != 409 && $folderResult['http_code'] != 400) {
            echo "✗ Failed to create CDN folder (HTTP {$folderResult['http_code']})\n";
            $stats['errors']++;
            $errorFolders++;
            continue;
        }
        if ($folderResult['http_code'] == 400 || $folderResult['http_code'] == 409) {
            echo "  CDN folder already exists ✓\n";
        }
    }
    
    sort($videos);

    foreach ($videos as $index => $videoPath) {
        $videoNum = $index + 1;
        $videoName = basename($videoPath);
        
        echo "  [$videoNum/$videoCount] $videoName";
        
        // Upload su CDN
        if ($uploadToCDN) {
            $remotePath = $folder . '/' . $videoName;
            $cdnUrl = $cdnBaseUrl . '/' . $remotePath;
            
            // Verifica esistenza tramite URL diretto (più affidabile di listFiles)
            if (checkFileExistsOnCDN($cdnUrl)) {
                 echo " (skip: already on CDN)\n";
                 $stats['videos_uploaded']++;
            } else {
                 $uploadResult = $bunny->uploadFile($videoPath, $remotePath);
                 if ($uploadResult['success']) {
                    echo " ✓\n";
                    $stats['videos_uploaded']++;
                 } else {
                    echo " ✗ Error uploading\n";
                    $stats['errors']++;
                 }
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
            
            $generated = generateScormHTML($htmlPath, $videoNum, $videoCount, $cdnUrl, $localUrl, $folder, $templateBasePath);
            
            if ($generated) {
                // echo "    HTML ✓\n";
                $stats['html_generated']++;
            } else {
                echo "    HTML ✗\n";
                $stats['errors']++;
            }
        }
    }
    
    // Genera HTML finale
    if ($generateHTML) {
        // CORREZIONE: Il nome file DEVE essere fine_modulo per funzionare con la navigazione Trivantis
        $finalHtmlPath = $folderPath . '/a001_ud_1_argomento_1_section_1_fine_modulo.html';
        
        // Backup se esiste
        if (file_exists($finalHtmlPath) && !file_exists($finalHtmlPath . '.backup_original')) {
            copy($finalHtmlPath, $finalHtmlPath . '.backup_original');
        }
        
        // Rimuovi eventuale vecchio file con nome errato se esiste
        $oldWrongFile = $folderPath . '/a001_ud_1_argomento_1_section_1_fine_modulo.html';
        if (file_exists($oldWrongFile)) { @unlink($oldWrongFile); }

        generateFinalHTML($finalHtmlPath, $videoCount + 1, $videoCount, $templateBasePath);
    }
    
    // Calcola e aggiorna durata corso
    echo "  Calculating course duration...";
    $durationResult = calculateCourseDuration($folder, true);
    if ($durationResult['success']) {
        echo " ✓ (" . round($durationResult['duration']) . "s)\n";
    } else {
        echo " ⚠ (skipped)\n";
    }

    // Salva stato sincronizzazione
    $syncStatus[$folder] = [
        'synced_at' => date('Y-m-d H:i:s'),
        'video_count' => $videoCount,
        'videos_uploaded' => $stats['videos_uploaded'],
        'html_generated' => $stats['html_generated'],
        'errors' => $stats['errors'],
        'duration' => $durationResult['success'] ? $durationResult['duration'] : 0
    ];
    
    // Aggiorna file di log ogni cartella per sicurezza
    file_put_contents($syncLogFile, json_encode($syncStatus, JSON_PRETTY_PRINT));
    
    $processedFolders++;
    
    // Pausa breve
    usleep(50000); // 50ms
}

echo "\n=== FULL SYNC COMPLETED ===\n";
echo "Total Valid Folders: $totalFolders\n";
echo "Processed: $processedFolders\n";
echo "Skipped (Already Synced): $skippedFolders\n";
echo "Renamed: $renamedFolders\n";
echo "Errors: $errorFolders\n";
echo "Status saved to: $syncLogFile\n";
echo "=== END ===\n";


/**
 * Genera HTML SCORM con CDN e fallback
 * Refactored from VB.NET ParserScorm routine
 */
function generateScormHTML($htmlPath, $slideNum, $totalSlides, $cdnUrl, $localUrl, $courseName, $templateBasePath) {
    $templatePath = $templateBasePath . '/master.html';
    
    if (!file_exists($templatePath)) {
        return false;
    }
    
    $template = file_get_contents($templatePath);
    
    // Sostituzioni placeholder
    $template = str_replace('<<number>>', $slideNum, $template);
    
    // Fix: if slideNum == 1, numberprev should be 1 (not 0) - matching VB.NET logic: If (i = True)
    if ($slideNum == 1) {
        $template = str_replace('<<numberprev>>', 1, $template);
    } else {
        $template = str_replace('<<numberprev>>', $slideNum - 1, $template);
    }
    
    if ($slideNum == $totalSlides) {
        $template = str_replace('<<numbernext>>', 'a001_ud_1_argomento_1_section_1_fine_modulo', $template);
    } else {
        $template = str_replace('<<numbernext>>', 'a001_ud_1_argomento_1_section_1_' . ($slideNum + 1), $template);
    }
    
    $template = str_replace('<<totalpage>>', $totalSlides + 1, $template);
    $template = str_replace(',1,78,0,0,0,', ',1,' . ($totalSlides + 3) . ',0,0,0,', $template);
    $template = str_replace('actionSetPos(78)', 'actionSetPos(' . ($slideNum + 2) . ')', $template);
    
    $newVideoTag = generateVideoTagWithCDN($cdnUrl, $localUrl, $slideNum);
    
    // Cerca tag video generico da sostituire
    $pattern = "/<video[^>]*src='media\/slide\d+\.mp4'[^>]*>.*?<\/video>/s";
    if (preg_match($pattern, $template)) {
        $template = preg_replace($pattern, $newVideoTag, $template);
    } else {
         $patternGeneric = "/<video[^>]*>.*?<\/video>/s";
         if (preg_match($patternGeneric, $template)) {
             $template = preg_replace($patternGeneric, $newVideoTag, $template);
         } else {
             // Fallback: cerca marker di posizione o append al body
             // Assumiamo che ci sia un div contenitore o il body
             $template = str_replace('</body>', $newVideoTag . '</body>', $template);
         }
    }
    
    // Generate menu (currently set to empty string as in VB.NET original code)
    // The VB.NET code generated menu links but then set menu = "" before writing
    $menu = generateSlideMenu($slideNum, $totalSlides);
    
    // Append menu before closing body tag
    $template = str_replace('</body>', $menu . '</body>', $template);
    
    return file_put_contents($htmlPath, $template) !== false;
}

/**
 * Genera tag video con CDN e fallback
 */
function generateVideoTagWithCDN($cdnUrl, $localUrl, $slideNum) {
    // Generate simple video tag with fallback sources using HTML5 standard behavior
    $html = "<video id='html5video4865' name='html5video4865' width='672px' height='352px' autoplay='true' onended='trivNextPage()' preload='auto' controls controlsList='nodownload noplaybackrate'>";
    $html .= "<source src='{$cdnUrl}' type='video/mp4'>";
    $html .= "<source src='{$localUrl}' type='video/mp4'>";
    $html .= "Il tuo browser non supporta il tag video.";
    $html .= "</video>";
    
    return $html;
}

/**
 * Genera menu navigazione slide
 * Refactored from VB.NET ParserScorm routine
 */
function generateSlideMenu($currentSlide, $totalSlides) {
    // VB.NET code generated menu but then set it to empty string before writing
    // Keeping the logic here for future use if needed
    // For now, return empty string as in original VB.NET code: menu = ""
    
    /*
    $menu = "";
    for ($ind = 1; $ind <= $totalSlides; $ind++) {
        if ($ind <= $currentSlide) {
            $menu .= "<a onclick=\"trivExitPage('a001_ud_1_argomento_1_section_1_{$ind}.html?p=' + document.title + '',false);\" href=\"#\">Slide {$ind}</a>|";
        } else {
            $menu .= "<a href=\"#\">Slide {$ind}</a>|";
        }
    }
    */
    
    return ""; // As per VB.NET original: menu = ""
}

/**
 * Genera HTML finale modulo
 */
function generateFinalHTML($htmlPath, $pageNum, $totalSlides, $templateBasePath) {
    $templatePath = $templateBasePath . '/masterfinemodulo.html';
    
    if (!file_exists($templatePath)) {
        return false;
    }
    
    $template = file_get_contents($templatePath);
    
    $template = str_replace('<<number>>', $pageNum, $template);
    $template = str_replace('<<totalpage>>', $totalSlides + 1, $template);
    $template = str_replace('<<numberprev>>', $totalSlides, $template);
    $template = str_replace('<< totalpage >>', $totalSlides + 1, $template);
    $template = str_replace(',1,78,0,0,0,', ',1,' . ($totalSlides + 3) . ',0,0,0,', $template);
    $template = str_replace('actionSetPos(78)', 'actionSetPos(' . ($totalSlides + 2) . ')', $template);
    
    return file_put_contents($htmlPath, $template) !== false;
}

/**
 * Copy template files from source to destination
 * Refactored from VB.NET CopyAll method
 */
function copyTemplateFiles($source, $destination) {
    if (!is_dir($source)) {
        return false;
    }
    
    if (!is_dir($destination)) {
        mkdir($destination, 0755, true);
    }
    
    $success = true;
    
    try {
        $dir = new DirectoryIterator($source);
        
        foreach ($dir as $fileinfo) {
            if ($fileinfo->isDot()) continue;
            
            $sourcePath = $fileinfo->getPathname();
            $destPath = $destination . '/' . $fileinfo->getFilename();
            
            if ($fileinfo->isDir()) {
                // Recursively copy subdirectories
                if (!copyTemplateFiles($sourcePath, $destPath)) {
                    $success = false;
                }
            } else {
                // Copy file only if it doesn't exist in destination
                if (!file_exists($destPath)) {
                    if (!copy($sourcePath, $destPath)) {
                        $success = false;
                    }
                }
            }
        }
    } catch (Exception $e) {
        return false;
    }
    
    return $success;
}
