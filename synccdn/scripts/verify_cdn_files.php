<?php
/**
 * Verify CDN Files for a SCORM Course
 * Verifica che tutti i file siano accessibili su CDN
 */

require_once __DIR__ . '/../bunny_config.php';

$courseName = isset($argv[1]) ? $argv[1] : '11842_15_1732114742_Ass_contro_danni_1.zip_content';
$scormBasePath = defined('SCORM_BASE_PATH') ? SCORM_BASE_PATH : '/var/www/formalms41/files/appLms/scorm';
$cdnBaseUrl = defined('BUNNY_PULL_ZONE_URL') ? BUNNY_PULL_ZONE_URL : '';

echo "=== VERIFY CDN FILES ===\n";
echo "Course: $courseName\n";
echo "CDN Base: $cdnBaseUrl\n\n";

$coursePath = $scormBasePath . '/' . $courseName;

if (!is_dir($coursePath)) {
    echo "✗ Error: Course folder not found: $coursePath\n";
    exit(1);
}

// Trova tutti i file
$filesToCheck = [];

// HTML files
$htmlFiles = glob($coursePath . '/*.html');
foreach ($htmlFiles as $file) {
    $filesToCheck[] = basename($file);
}

// JS files
$jsFiles = glob($coursePath . '/*.js');
foreach ($jsFiles as $file) {
    $filesToCheck[] = basename($file);
}

// CSS files
$cssFiles = glob($coursePath . '/*.css');
foreach ($cssFiles as $file) {
    $filesToCheck[] = basename($file);
}

// Video files
$mediaPath = $coursePath . '/media';
if (is_dir($mediaPath)) {
    $videoFiles = glob($mediaPath . '/*.{mp4,MP4,webm,avi,mov,mkv}', GLOB_BRACE);
    foreach ($videoFiles as $file) {
        $filesToCheck[] = 'media/' . basename($file);
    }
}

echo "Files to verify: " . count($filesToCheck) . "\n\n";

$stats = [
    'ok' => 0,
    'missing' => 0,
    'error' => 0
];

$missingFiles = [];

foreach ($filesToCheck as $index => $file) {
    $num = $index + 1;
    $total = count($filesToCheck);
    
    $cdnUrl = $cdnBaseUrl . '/' . $courseName . '/' . $file;
    
    echo "[$num/$total] $file ... ";
    
    $ch = curl_init($cdnUrl);
    curl_setopt($ch, CURLOPT_NOBODY, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    
    curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode == 200) {
        echo "✓\n";
        $stats['ok']++;
    } else if ($httpCode == 404) {
        echo "✗ MISSING (404)\n";
        $stats['missing']++;
        $missingFiles[] = $file;
    } else {
        echo "⚠ ERROR (HTTP $httpCode)\n";
        $stats['error']++;
    }
    
    usleep(50000); // 50ms pause
}

echo "\n=== VERIFICATION COMPLETED ===\n";
echo "OK: {$stats['ok']}\n";
echo "Missing: {$stats['missing']}\n";
echo "Errors: {$stats['error']}\n";

if (!empty($missingFiles)) {
    echo "\n=== MISSING FILES ===\n";
    foreach ($missingFiles as $file) {
        echo "- $file\n";
    }
}

echo "\n=== TEST URLS ===\n";
echo "CDN URL: $cdnBaseUrl/$courseName/a001index.html\n";
echo "Local URL: https://ifad.formazioneintermediari.com/files/appLms/scorm/$courseName/a001index.html\n";

echo "\n=== END ===\n";
