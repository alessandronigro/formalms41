<?php
/**
 * Monitor CDN Sync Status
 * Mostra lo stato della sincronizzazione SCORM -> Bunny CDN
 */

$syncLogFile = __DIR__ . '/cdn_sync_status.json';

echo "=== CDN SYNC STATUS MONITOR ===\n\n";

if (!file_exists($syncLogFile)) {
    echo "⚠ No sync status file found\n";
    echo "Run auto_sync_cdn.php first\n";
    exit(1);
}

$syncStatus = json_decode(file_get_contents($syncLogFile), true);

if (empty($syncStatus)) {
    echo "⚠ No folders synced yet\n";
    exit(0);
}

// Statistiche globali
$totalFolders = count($syncStatus);
$totalVideos = 0;
$totalErrors = 0;
$recentSyncs = [];

foreach ($syncStatus as $folder => $data) {
    $totalVideos += $data['video_count'] ?? 0;
    $totalErrors += $data['errors'] ?? 0;
    $recentSyncs[] = [
        'folder' => $folder,
        'time' => $data['synced_at'] ?? 'unknown',
        'videos' => $data['video_count'] ?? 0
    ];
}

// Ordina per data più recente
usort($recentSyncs, function($a, $b) {
    return strcmp($b['time'], $a['time']);
});

echo "📊 GLOBAL STATISTICS\n";
echo "-------------------\n";
echo "Total folders synced: $totalFolders\n";
echo "Total videos: $totalVideos\n";
echo "Total errors: $totalErrors\n";
echo "\n";

echo "📅 RECENT SYNCS (Last 10)\n";
echo "-------------------------\n";
foreach (array_slice($recentSyncs, 0, 10) as $sync) {
    echo "{$sync['time']} - {$sync['folder']} ({$sync['videos']} videos)\n";
}
echo "\n";

// Cartelle con errori
$foldersWithErrors = array_filter($syncStatus, function($data) {
    return ($data['errors'] ?? 0) > 0;
});

if (!empty($foldersWithErrors)) {
    echo "⚠ FOLDERS WITH ERRORS\n";
    echo "---------------------\n";
    foreach ($foldersWithErrors as $folder => $data) {
        echo "$folder: {$data['errors']} errors\n";
    }
    echo "\n";
}

// Dettagli ultima sincronizzazione
if (!empty($recentSyncs)) {
    $latest = $recentSyncs[0];
    $latestData = $syncStatus[$latest['folder']];
    
    echo "🔍 LAST SYNC DETAILS\n";
    echo "--------------------\n";
    echo "Folder: {$latest['folder']}\n";
    echo "Time: {$latest['time']}\n";
    echo "Videos: {$latestData['video_count']}\n";
    echo "Uploaded: {$latestData['videos_uploaded']}\n";
    echo "HTML generated: {$latestData['html_generated']}\n";
    echo "Errors: {$latestData['errors']}\n";
}

echo "\n";
echo "💡 COMMANDS\n";
echo "-----------\n";
echo "Manual sync:     php auto_sync_cdn.php\n";
echo "View log:        tail -f /var/log/scorm_cdn/sync.log\n";
echo "View cron:       sudo crontab -u www-data -l\n";
echo "Reset status:    rm cdn_sync_status.json\n";

echo "\n=== END ===\n";
