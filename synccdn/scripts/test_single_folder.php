<?php
/**
 * Test generazione HTML SCORM con CDN su singola cartella
 * Usa questo script per testare prima di processare tutte le cartelle
 */

require_once __DIR__ . '/../lib/BunnyStorage.php';
require_once __DIR__ . '/../bunny_config.php';

// CONFIGURAZIONE TEST
$testFolder = '11842_81_1732189567_Applicazioni.zip_content'; // Folder specifico
$uploadToCDN = true; // true = carica video su CDN
$generateHTML = true; // true = genera file HTML

echo "=== SINGLE FOLDER TEST ===\n\n";
echo "Test folder: $testFolder\n";
echo "Upload to CDN: " . ($uploadToCDN ? 'YES' : 'NO') . "\n";
echo "Generate HTML: " . ($generateHTML ? 'YES' : 'NO') . "\n\n";

$scormBasePath = defined('SCORM_BASE_PATH') ? SCORM_BASE_PATH : '/var/www/formalms41/files/appLms/scorm';
$folderPath = $scormBasePath . '/' . $testFolder;

// Verifica cartella
if (!is_dir($folderPath)) {
    echo "✗ Folder not found: $folderPath\n";
    exit(1);
}

// Verifica cartella media
$mediaPath = $folderPath . '/media';
if (!is_dir($mediaPath)) {
    echo "✗ Media folder not found: $mediaPath\n";
    // Se non c'è cartella media, potremmo dover comunque generare il fine modulo se è stand-alone?
    // Generalmente SCORM ha media. Se non ha media, forse non ha video.
    // Ma controlliamo se ci sono file HTML da generare.
}

// Conta video
$videos = glob($mediaPath . '/*.mp4');
$videoCount = count($videos);
sort($videos);

echo "✓ Found $videoCount videos\n\n";

// Inizializza Bunny se necessario
if ($uploadToCDN && $videoCount > 0) {
    echo "Initializing Bunny CDN...\n";
    $bunny = new BunnyStorage();
    
    // Crea cartella corso
    echo "Creating course folder on CDN...\n";
    $folderResult = $bunny->createFolder($testFolder);
    if ($folderResult['success']) {
        echo "✓ Folder created/verified\n\n";
    } else {
        echo "Warning: Could not create folder (might exist): " . $folderResult['http_code'] . "\n";
    }
}

// Processa video
$stats = [
    'html_generated' => 0,
    'videos_uploaded' => 0,
    'errors' => 0
];

foreach ($videos as $index => $videoPath) {
    if (!$uploadToCDN && !$generateHTML) break;

    $videoNum = $index + 1;
    $videoName = basename($videoPath);
    $videoSize = filesize($videoPath);
    
    echo "[$videoNum/$videoCount] $videoName (" . number_format($videoSize / 1024 / 1024, 2) . " MB)\n";
    
    // URL
    $cdnUrl = BUNNY_PULL_ZONE_URL . '/' . $testFolder . '/' . $videoName;
    $localUrl = 'media/' . $videoName;
    
    // Upload su CDN
    if ($uploadToCDN) {
        $remotePath = $testFolder . '/' . $videoName;
        // Check if exists logic could be added here, but Bunny handles overwrite or we can skip strictly if needed.
        // For test, let's try upload.
        
        $uploadResult = $bunny->uploadFile($videoPath, $remotePath);
        
        if ($uploadResult['success']) {
            echo "  ✓ Uploaded to CDN\n";
            $stats['videos_uploaded']++;
        } else {
            echo "  ✗ Upload failed (HTTP {$uploadResult['http_code']})\n";
            $stats['errors']++;
        }
    }
    
    // Genera HTML
    if ($generateHTML) {
        $htmlFilename = "a001_ud_1_argomento_1_section_1_{$videoNum}.html";
        $htmlPath = $folderPath . '/' . $htmlFilename;
        
        // Backup originale se esiste
        if (file_exists($htmlPath) && !file_exists($htmlPath . '.backup_original')) {
            copy($htmlPath, $htmlPath . '.backup_original');
            echo "  📋 Backup created\n";
        }
        
        // Genera nuovo HTML
        $generated = generateScormHTML($htmlPath, $videoNum, $videoCount, $cdnUrl, $localUrl, $testFolder);
        
        if ($generated) {
            echo "  ✓ HTML generated: $htmlFilename\n";
            $stats['html_generated']++;
        } else {
            echo "  ✗ HTML generation failed\n";
            $stats['errors']++;
        }
    }
    
    echo "\n";
}

// Genera HTML finale
if ($generateHTML) {
    $finalHtmlPath = $folderPath . '/a001_ud_1_argomento_1_section_1_fine_modulo.html';
    
    if (file_exists($finalHtmlPath) && !file_exists($finalHtmlPath . '.backup_original')) {
        copy($finalHtmlPath, $finalHtmlPath . '.backup_original');
        echo "📋 Backup created for Fine Modulo\n";
    }
    
    if (generateFinalHTML($finalHtmlPath, $videoCount + 1, $videoCount)) {
        echo "✓ Final HTML generated: a001_ud_1_argomento_1_section_1_fine_modulo.html\n\n";
    } else {
        echo "✗ Final HTML generation failed\n\n";
    }
}

// Riepilogo
echo "=== SUMMARY ===\n";
echo "Videos processed: $videoCount\n";
echo "HTML files generated: {$stats['html_generated']}\n";
echo "Videos uploaded: {$stats['videos_uploaded']}\n";
echo "Errors: {$stats['errors']}\n";
echo "\n=== END ===\n";


/**
 * Genera HTML SCORM con CDN e fallback
 */
function generateScormHTML($htmlPath, $slideNum, $totalSlides, $cdnUrl, $localUrl, $courseName) {
    $templatePath = __DIR__ . '/../templates/master.html';
    
    if (!file_exists($templatePath)) {
        echo "  ✗ Template not found: $templatePath\n";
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
    
    // Sostituisci tag video con versione CDN + fallback
    $newVideoTag = generateVideoTagWithCDN($cdnUrl, $localUrl, $slideNum);
    
    // Pattern per trovare il tag video esistente
    $pattern = "/<video[^>]*src='media\/slide\d+\.mp4'[^>]*>.*?<\/video>/s";
    
    $template = preg_replace($pattern, $newVideoTag, $template);
    
    // Salva file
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
        echo "  ✗ Template not found: $templatePath\n";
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
