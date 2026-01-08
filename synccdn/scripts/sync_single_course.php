<?php
/**
 * Sync Single SCORM Course to Bunny CDN
 * Sincronizza un singolo corso SCORM specificato, inclusi TUTTI i file HTML
 */

require_once __DIR__ . '/../lib/BunnyStorage.php';
require_once __DIR__ . '/../bunny_config.php';

// Configurazione
$courseName = isset($argv[1]) ? $argv[1] : '11842_15_1732114742_Ass_contro_danni_1.zip_content';
$scormBasePath = defined('SCORM_BASE_PATH') ? SCORM_BASE_PATH : '/var/www/formalms41/files/appLms/scorm';
$cdnBaseUrl = defined('BUNNY_PULL_ZONE_URL') ? BUNNY_PULL_ZONE_URL : '';

echo "=== SYNC SINGLE COURSE TO CDN ===\n";
echo "Course: $courseName\n";
echo "Time: " . date('Y-m-d H:i:s') . "\n\n";

$coursePath = $scormBasePath . '/' . $courseName;

if (!is_dir($coursePath)) {
    echo "✗ Error: Course folder not found: $coursePath\n";
    exit(1);
}

// Inizializza Bunny
$bunny = new BunnyStorage();

// Crea cartella su CDN
echo "Creating CDN folder...";
$folderResult = $bunny->createFolder($courseName);
if ($folderResult['success'] || $folderResult['http_code'] == 409 || $folderResult['http_code'] == 400) {
    echo " ✓\n";
} else {
    echo " ✗ Failed (HTTP {$folderResult['http_code']})\n";
    exit(1);
}

// Trova tutti i file da sincronizzare
$filesToSync = [];

// 1. File HTML principali
$htmlFiles = glob($coursePath . '/*.html');
foreach ($htmlFiles as $htmlFile) {
    $filesToSync[] = [
        'local' => $htmlFile,
        'remote' => $courseName . '/' . basename($htmlFile),
        'type' => 'html'
    ];
}

// 2. File JavaScript
$jsFiles = glob($coursePath . '/*.js');
foreach ($jsFiles as $jsFile) {
    $filesToSync[] = [
        'local' => $jsFile,
        'remote' => $courseName . '/' . basename($jsFile),
        'type' => 'js'
    ];
}

// 3. File CSS
$cssFiles = glob($coursePath . '/*.css');
foreach ($cssFiles as $cssFile) {
    $filesToSync[] = [
        'local' => $cssFile,
        'remote' => $courseName . '/' . basename($cssFile),
        'type' => 'css'
    ];
}

// 4. Video nella cartella media
$mediaPath = $coursePath . '/media';
if (is_dir($mediaPath)) {
    $videoFiles = glob($mediaPath . '/*.{mp4,MP4,webm,avi,mov,mkv}', GLOB_BRACE);
    foreach ($videoFiles as $videoFile) {
        $filesToSync[] = [
            'local' => $videoFile,
            'remote' => $courseName . '/media/' . basename($videoFile),
            'type' => 'video'
        ];
    }
}

// 5. Immagini
$imageExtensions = ['jpg', 'jpeg', 'png', 'gif', 'svg', 'webp', 'JPG', 'JPEG', 'PNG', 'GIF', 'SVG', 'WEBP'];
foreach ($imageExtensions as $ext) {
    $imageFiles = glob($coursePath . '/*.' . $ext);
    foreach ($imageFiles as $imageFile) {
        $filesToSync[] = [
            'local' => $imageFile,
            'remote' => $courseName . '/' . basename($imageFile),
            'type' => 'image'
        ];
    }
}

// 6. Altri file necessari (XML, etc.)
$otherFiles = glob($coursePath . '/*.{xml,XML,json,JSON}', GLOB_BRACE);
foreach ($otherFiles as $otherFile) {
    $filesToSync[] = [
        'local' => $otherFile,
        'remote' => $courseName . '/' . basename($otherFile),
        'type' => 'other'
    ];
}

echo "\nFiles to sync: " . count($filesToSync) . "\n\n";

$stats = [
    'uploaded' => 0,
    'skipped' => 0,
    'errors' => 0
];

foreach ($filesToSync as $index => $file) {
    $num = $index + 1;
    $total = count($filesToSync);
    $fileName = basename($file['local']);
    
    echo "[$num/$total] {$file['type']}: $fileName";
    
    // Verifica se esiste già su CDN
    $cdnUrl = $cdnBaseUrl . '/' . $file['remote'];
    if (checkFileExistsOnCDN($cdnUrl)) {
        echo " (already exists) ✓\n";
        $stats['skipped']++;
        continue;
    }
    
    // Upload
    $uploadResult = $bunny->uploadFile($file['local'], $file['remote']);
    if ($uploadResult['success']) {
        echo " ✓\n";
        $stats['uploaded']++;
    } else {
        echo " ✗ Error\n";
        $stats['errors']++;
    }
    
    // Pausa breve per non sovraccaricare
    usleep(50000); // 50ms
}

echo "\n=== SYNC COMPLETED ===\n";
echo "Uploaded: {$stats['uploaded']}\n";
echo "Skipped: {$stats['skipped']}\n";
echo "Errors: {$stats['errors']}\n";
// Include duration calculator
require_once __DIR__ . '/duration.php';

echo "=== END ===\n";

// Calcola e aggiorna durata corso
echo "\n=== DURATION CALCULATION ===\n";
if (file_exists(__DIR__ . '/duration.php')) {
    $durationResult = calculateCourseDuration($courseName, true);
    if ($durationResult['success']) {
        echo "Duration calculated: {$durationResult['duration']} seconds\n";
        echo "Database updated: " . ($durationResult['db_updated'] ? 'Yes' : 'No') . "\n";
    } else {
        echo "Error calculating duration: {$durationResult['error']}\n";
    }
} else {
    echo "Warning: duration.php not found\n";
}

/**
 * Verifica se file esiste su CDN tramite URL
 */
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
