<?php
require_once __DIR__ . '/config.php';

$backups = [];
if (is_dir(BACKUP_DIR)) {
    $files = scandir(BACKUP_DIR);
    foreach ($files as $f) {
        if ($f !== '.' && $f !== '..') {
            $backups[] = [
                'file' => $f,
                'size' => filesize(BACKUP_DIR . '/' . $f),
                'date' => date('c', filemtime(BACKUP_DIR . '/' . $f))
            ];
        }
    }
}

echo json_encode([
    'status' => 'healthy',
    'service' => 'B. Nikhilesh Reddy Portfolio Management API',
    'version' => '1.0.0',
    'php_version' => PHP_VERSION,
    'server_time' => date('c'),
    'content_last_updated' => file_exists(DATA_FILE) ? date('c', filemtime(DATA_FILE)) : null,
    'index_last_updated' => file_exists(INDEX_FILE) ? date('c', filemtime(INDEX_FILE)) : null,
    'backups_count' => count($backups),
    'recent_backups' => array_slice(array_reverse($backups), 0, 5)
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
