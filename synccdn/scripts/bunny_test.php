<?php
/**
 * STEP 1 - Test connessione Bunny.net
 * Esegui questo script per verificare che le credenziali siano corrette
 */

require_once __DIR__ . '/lib/BunnyStorage.php';

echo "=== BUNNY.NET CONNECTION TEST ===\n\n";

echo "Configuration:\n";
echo "- Storage Zone: " . BUNNY_STORAGE_ZONE . "\n";
echo "- Region: " . BUNNY_REGION . "\n";
echo "- Pull Zone URL: " . BUNNY_PULL_ZONE_URL . "\n";
echo "- API Key: " . substr(BUNNY_STORAGE_API_KEY, 0, 20) . "...\n\n";

$bunny = new BunnyStorage();

echo "Testing connection...\n\n";
$result = $bunny->testConnection();

if ($result['success']) {
    echo "✓ CONNECTION SUCCESSFUL!\n\n";
    echo "Storage Zone is accessible.\n";
    
    // Lista file root
    echo "\nListing root directory:\n";
    $files = $bunny->listFiles('');
    if ($files) {
        echo "Found " . count($files) . " items:\n";
        foreach (array_slice($files, 0, 10) as $file) {
            $type = $file['IsDirectory'] ? 'DIR ' : 'FILE';
            $size = $file['IsDirectory'] ? '' : ' (' . number_format($file['Length'] / 1024 / 1024, 2) . ' MB)';
            echo "  [$type] {$file['ObjectName']}{$size}\n";
        }
        if (count($files) > 10) {
            echo "  ... and " . (count($files) - 10) . " more items\n";
        }
    }
    
} else {
    echo "✗ CONNECTION FAILED!\n\n";
    echo "HTTP Code: {$result['http_code']}\n";
    if ($result['error']) {
        echo "Error: {$result['error']}\n";
    }
    echo "\nPossible issues:\n";
    echo "1. Check API Key in bunny_config.php\n";
    echo "2. Check Storage Zone name\n";
    echo "3. Verify region setting\n";
    echo "4. Check firewall/network connectivity\n";
}

echo "\n=== END TEST ===\n";
