<?php
/**
 * Bunny.net Storage API Client
 * Classe helper per gestire upload, download e gestione file su Bunny CDN
 */

require_once dirname(__DIR__) . '/bunny_config.php';

class BunnyStorage {
    
    private $apiKey;
    private $storageZone;
    private $endpoint;
    private $debug;
    
    public function __construct($apiKey = null, $storageZone = null) {
        $this->apiKey = $apiKey ?: BUNNY_STORAGE_API_KEY;
        $this->storageZone = $storageZone ?: BUNNY_STORAGE_ZONE;
        $this->endpoint = BUNNY_STORAGE_ENDPOINT;
        $this->debug = BUNNY_DEBUG;
    }
    
    /**
     * Test connessione API
     */
    public function testConnection() {
        $url = "{$this->endpoint}/{$this->storageZone}/";
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'GET');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "AccessKey: {$this->apiKey}"
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($this->debug) {
            echo "Test Connection:\n";
            echo "URL: $url\n";
            echo "HTTP Code: $httpCode\n";
            if ($error) echo "Error: $error\n";
        }
        
        return [
            'success' => $httpCode == 200,
            'http_code' => $httpCode,
            'response' => $response,
            'error' => $error
        ];
    }
    
    /**
     * Lista file in una directory
     */
    public function listFiles($path = '') {
        $url = "{$this->endpoint}/{$this->storageZone}/{$path}";
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'GET');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "AccessKey: {$this->apiKey}"
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode == 200) {
            return json_decode($response, true);
        }
        
        return false;
    }
    
    /**
     * Crea una cartella
     */
    public function createFolder($folderPath) {
        // Assicurati che il path termini con /
        if (substr($folderPath, -1) !== '/') {
            $folderPath .= '/';
        }
        
        $url = "{$this->endpoint}/{$this->storageZone}/{$folderPath}";
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "AccessKey: {$this->apiKey}",
            "Content-Length: 0"
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($this->debug) {
            echo "Create Folder:\n";
            echo "URL: $url\n";
            echo "HTTP Code: $httpCode\n";
            if ($error) echo "Error: $error\n";
        }
        
        // 200/201 = success, 409 = already exists (OK)
        return [
            'success' => in_array($httpCode, [200, 201, 409]),
            'http_code' => $httpCode,
            'error' => $error
        ];
    }
    
    /**
     * Upload file
     */
    public function uploadFile($localPath, $remotePath) {
        if (!file_exists($localPath)) {
            return [
                'success' => false,
                'error' => "File locale non trovato: $localPath"
            ];
        }
        
        $url = "{$this->endpoint}/{$this->storageZone}/{$remotePath}";
        $fileData = file_get_contents($localPath);
        $fileSize = filesize($localPath);
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fileData);
        curl_setopt($ch, CURLOPT_TIMEOUT, UPLOAD_TIMEOUT);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "AccessKey: {$this->apiKey}",
            "Content-Type: application/octet-stream",
            "Content-Length: {$fileSize}"
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($this->debug) {
            echo "Upload File:\n";
            echo "Local: $localPath\n";
            echo "Remote: $remotePath\n";
            echo "Size: " . number_format($fileSize / 1024 / 1024, 2) . " MB\n";
            echo "HTTP Code: $httpCode\n";
            if ($error) echo "Error: $error\n";
        }
        
        return [
            'success' => in_array($httpCode, [200, 201]),
            'http_code' => $httpCode,
            'size' => $fileSize,
            'error' => $error
        ];
    }
    
    /**
     * Elimina file
     */
    public function deleteFile($remotePath) {
        $url = "{$this->endpoint}/{$this->storageZone}/{$remotePath}";
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "AccessKey: {$this->apiKey}"
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        return [
            'success' => in_array($httpCode, [200, 204]),
            'http_code' => $httpCode
        ];
    }
    
    /**
     * Ottieni URL pubblico CDN
     */
    public function getPublicUrl($remotePath) {
        return BUNNY_PULL_ZONE_URL . '/' . ltrim($remotePath, '/');
    }
}
