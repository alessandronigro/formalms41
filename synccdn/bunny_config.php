<?php
/**
 * Bunny.net CDN Configuration for FormaLMS 4.1
 * Solo per nuovi corsi SCORM su FormaLMS 4.1
 */

// Credenziali Bunny.net Storage API
define('BUNNY_STORAGE_API_KEY', 'e8692c61-562c-4393-a793926ba743-d340-4bcc');
define('BUNNY_STORAGE_ZONE', 'rbintermediari');
define('BUNNY_REGION', 'de'); // de, ny, la, sg, syd, uk

// Pull Zone (URL pubblico CDN)
define('BUNNY_PULL_ZONE_URL', 'https://rbintermediari.b-cdn.net');

// Endpoint API Storage
define('BUNNY_STORAGE_ENDPOINT', 'https://storage.bunnycdn.com');

// Path locale SCORM per FormaLMS 4.1
define('SCORM_BASE_PATH', '/var/www/formalms41/files/appLms/scorm');

// Estensioni video supportate
define('VIDEO_EXTENSIONS', ['mp4', 'webm', 'avi', 'mov', 'mkv', 'flv', 'wmv', 'ogv']);

// Timeout per upload (secondi)
define('UPLOAD_TIMEOUT', 300);

// Debug mode
define('BUNNY_DEBUG', true);
