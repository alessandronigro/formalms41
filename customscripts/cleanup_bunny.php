<?php
// Configuration
$storageZone = 'rbbackup';
$accessKey = '818f1f99-3a62-432a-9f6d6fe73d94-4300-451c'; // API Key provided
$storageEndpoint = 'https://storage.bunnycdn.com';
$retentionDays = 7;

// Calculate cutoff date
$cutoffDate = new DateTime("-$retentionDays days");
echo "Cleaning up backups older than: " . $cutoffDate->format('Y-m-d') . "\n";

// Function to make API requests
function bunnyRequest($method, $path) {
    global $storageEndpoint, $accessKey;
    $url = "$storageEndpoint$path";
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "AccessKey: $accessKey",
        "Accept: application/json"
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return ['code' => $httpCode, 'body' => $response];
}

// List content of the root directory
echo "Listing directories in storage zone...\n";
$response = bunnyRequest('GET', "/$storageZone/");

if ($response['code'] !== 200) {
    die("Error listing files: HTTP {$response['code']}\n");
}

$items = json_decode($response['body'], true);

if (!is_array($items)) {
    die("Invalid response format.\n");
}

foreach ($items as $item) {
    // We expect directories named YYYY-MM-DD
    if ($item['IsDirectory']) {
        $dirName = $item['ObjectName'];
        
        // Validate date format YYYY-MM-DD
        $dt = DateTime::createFromFormat('Y-m-d', $dirName);
        if ($dt && $dt->format('Y-m-d') === $dirName) {
            
            if ($dt < $cutoffDate) {
                echo "Found old backup folder: $dirName. Deleting...\n";
                
                // Delete the directory
                // Note: BunnyCDN requires the path to end with / for directory deletion
                $delResponse = bunnyRequest('DELETE', "/$storageZone/$dirName/");
                
                if ($delResponse['code'] == 200 || $delResponse['code'] == 201) {
                    echo "Successfully deleted $dirName\n";
                } else {
                    echo "Failed to delete $dirName. HTTP {$delResponse['code']}\n";
                }
            } else {
                echo "Skipping $dirName (Active)\n";
            }
        }
    }
}

echo "Cleanup completed.\n";
