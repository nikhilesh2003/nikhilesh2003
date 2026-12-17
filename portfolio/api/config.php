<?php
// API Configuration & Security
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-KEY');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Secret API Key - change this to your desired secret token
define('API_SECRET_KEY', getenv('PORTFOLIO_API_SECRET_KEY') ?: 'CHANGE_ME');

// File paths
define('DATA_FILE', dirname(__DIR__) . '/data/content.json');
define('INDEX_FILE', dirname(__DIR__) . '/index.html');
define('BACKUP_DIR', dirname(__DIR__) . '/data/backups');

function check_auth() {
    $provided_key = null;
    
    // 1. Check X-API-KEY header
    if (isset($_SERVER['HTTP_X_API_KEY'])) {
        $provided_key = $_SERVER['HTTP_X_API_KEY'];
    }
    
    // 2. Check Authorization: Bearer <key>
    if (!$provided_key && isset($_SERVER['HTTP_AUTHORIZATION'])) {
        if (preg_match('/Bearer\s+(\S+)/', $_SERVER['HTTP_AUTHORIZATION'], $matches)) {
            $provided_key = $matches[1];
        }
    }
    
    // 3. Check query param ?key=<key> (convenient for testing)
    if (!$provided_key && isset($_GET['key'])) {
        $provided_key = $_GET['key'];
    }

    if (!$provided_key || $provided_key !== API_SECRET_KEY) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'error' => 'Unauthorized. Provide a valid Bearer token or X-API-KEY header.'
        ], JSON_PRETTY_PRINT);
        exit;
    }
}
