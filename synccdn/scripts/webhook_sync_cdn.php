<?php
/**
 * Webhook per sincronizzazione immediata SCORM -> CDN
 * 
 * Usa questo endpoint per triggare sincronizzazione dopo upload FTP
 * 
 * URL: https://tuodominio.it/webhook_sync_cdn.php
 * Method: POST
 * Body: { "folder": "nome_cartella_scorm" }
 * 
 * Oppure GET: ?folder=nome_cartella_scorm
 */

require_once __DIR__ . '/../lib/BunnyStorage.php';
require_once __DIR__ . '/../bunny_config.php';

// Include duration calculator
require_once __DIR__ . '/duration.php';

header('Content-Type: application/json');

// Leggi parametri
$folder = $_POST['folder'] ?? $_GET['folder'] ?? null;

if (!$folder) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => 'Missing folder parameter',
        'usage' => 'POST/GET ?folder=nome_cartella'
    ]);
    exit;
}

// Sanitize folder name
$folder = basename($folder);

$scormBasePath = defined('SCORM_BASE_PATH') ? SCORM_BASE_PATH : '/var/www/formalms41/files/appLms/scorm';
$folderPath = $scormBasePath . '/' . $folder;

// Verifica cartella
if (!is_dir($folderPath)) {
    http_response_code(404);
    echo json_encode([
        'success' => false,
        'error' => 'Folder not found',
        'folder' => $folder
    ]);
    exit;
}

// Verifica media
$mediaPath = $folderPath . '/media';
if (!is_dir($mediaPath)) {
    http_response_code(404);
    echo json_encode([
        'success' => false,
        'error' => 'Media folder not found',
        'folder' => $folder
    ]);
    exit;
}

// Conta video
$videos = glob($mediaPath . '/*.mp4');
$videoCount = count($videos);

if ($videoCount == 0) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => 'No videos found',
        'folder' => $folder
    ]);
    exit;
}

// Log
$logFile = __DIR__ . '/../webhook_sync.log';
$logEntry = date('Y-m-d H:i:s') . " - Webhook triggered for: $folder ($videoCount videos)\n";
file_put_contents($logFile, $logEntry, FILE_APPEND);

// Inizializza Bunny
$bunny = new BunnyStorage();

// Crea cartella su CDN
$folderResult = $bunny->createFolder($folder);

$stats = [
    'videos_uploaded' => 0,
    'html_generated' => 0,
    'errors' => 0,
    'skipped' => 0
];

sort($videos);

// Processa video
foreach ($videos as $index => $videoPath) {
    $videoNum = $index + 1;
    $videoName = basename($videoPath);
    $remotePath = $folder . '/' . $videoName;
    
    // Verifica se esiste già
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
        $stats['skipped']++;
        continue;
    }
    
    // Upload
    $uploadResult = $bunny->uploadFile($videoPath, $remotePath);
    
    if ($uploadResult['success']) {
        $stats['videos_uploaded']++;
    } else {
        $stats['errors']++;
        continue;
    }
    
    // Genera HTML
    $htmlFilename = "a001_ud_1_argomento_1_section_1_{$videoNum}.html";
    $htmlPath = $folderPath . '/' . $htmlFilename;
    
    if (file_exists($htmlPath) && !file_exists($htmlPath . '.backup_webhook')) {
        copy($htmlPath, $htmlPath . '.backup_webhook');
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

// HTML finale
$finalHtmlPath = $folderPath . '/a001_ud_1_argomento_1_section_1_' . ($videoCount + 1) . '.html';
if (file_exists($finalHtmlPath) && !file_exists($finalHtmlPath . '.backup_webhook')) {
    copy($finalHtmlPath, $finalHtmlPath . '.backup_webhook');
}
generateFinalHTML($finalHtmlPath, $videoCount + 1, $videoCount);

// Calcola e aggiorna durata corso
$durationResult = calculateCourseDuration($folder, true);
if ($durationResult['success']) {
    $stats['duration'] = round($durationResult['duration']);
}

// Aggiorna stato sync
$syncLogFile = __DIR__ . '/../cdn_sync_status.json';
$syncStatus = [];
if (file_exists($syncLogFile)) {
    $syncStatus = json_decode(file_get_contents($syncLogFile), true) ?: [];
}

$syncStatus[$folder] = [
    'synced_at' => date('Y-m-d H:i:s'),
    'sync_method' => 'webhook',
    'video_count' => $videoCount,
    'videos_uploaded' => $stats['videos_uploaded'],
    'html_generated' => $stats['html_generated'],
    'errors' => $stats['errors'],
    'skipped' => $stats['skipped'],
    'duration' => isset($stats['duration']) ? $stats['duration'] : 0
];

file_put_contents($syncLogFile, json_encode($syncStatus, JSON_PRETTY_PRINT));

// Response
http_response_code(200);
echo json_encode([
    'success' => true,
    'folder' => $folder,
    'video_count' => $videoCount,
    'stats' => $stats,
    'message' => 'Sync completed successfully'
]);

/**
 * Genera HTML SCORM con CDN e fallback
 */
function generateScormHTML($htmlPath, $slideNum, $totalSlides, $cdnUrl, $localUrl, $courseName) {
    $templatePath = __DIR__ . '/../templates/master.html';
    
    if (!file_exists($templatePath)) {
        return false;
    }
    
    $template = file_get_contents($templatePath);
    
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
    
    $newVideoTag = generateVideoTagWithCDN($cdnUrl, $localUrl, $slideNum);
    $pattern = "/<video[^>]*src='media\/slide\d+\.mp4'[^>]*>.*?<\/video>/s";
    $template = preg_replace($pattern, $newVideoTag, $template);
    
    return file_put_contents($htmlPath, $template) !== false;
}

function generateVideoTagWithCDN($cdnUrl, $localUrl, $slideNum) {
    // Generate simple video tag with fallback sources using HTML5 standard behavior
    $html = "<video id='html5video4865' name='html5video4865' width='672px' height='352px' autoplay='true' onended='trivNextPage()' preload='auto' controls controlsList='nodownload noplaybackrate'>";
    $html .= "<source src='{$cdnUrl}' type='video/mp4'>";
    $html .= "<source src='{$localUrl}' type='video/mp4'>";
    $html .= "Il tuo browser non supporta il tag video.";
    $html .= "</video>";
    
    return $html;
}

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
