<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/compile.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // Return current portfolio content
    if (!file_exists(DATA_FILE)) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'content.json not found']);
        exit;
    }

    $raw = file_get_contents(DATA_FILE);
    $data = json_decode($raw, true);
    
    echo json_encode([
        'success' => true,
        'data' => $data,
        'last_modified' => date('c', filemtime(DATA_FILE))
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

if ($method === 'POST' || $method === 'PUT') {
    // Authenticate
    check_auth();

    $input = file_get_contents('php://input');
    $payload = json_decode($input, true);

    if (!$payload) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid JSON body']);
        exit;
    }

    // If payload is wrapped in { data: {...} }, unwrap
    if (isset($payload['data']) && is_array($payload['data'])) {
        $content_to_save = $payload['data'];
    } else {
        $content_to_save = $payload;
    }

    // Save backup of current content.json
    if (!is_dir(BACKUP_DIR)) {
        @mkdir(BACKUP_DIR, 0755, true);
    }
    if (file_exists(DATA_FILE)) {
        @copy(DATA_FILE, BACKUP_DIR . '/content_' . date('Ymd_His') . '.json');
    }

    // Write updated content.json
    $json_str = json_encode($content_to_save, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $saved = file_put_contents(DATA_FILE, $json_str);

    if ($saved === false) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Failed to save content.json']);
        exit;
    }

    // Automatically recompile index.html
    $compilation = compile_website();

    echo json_encode([
        'success' => true,
        'message' => 'Portfolio data updated and live site recompiled successfully!',
        'bytes_saved' => $saved,
        'compilation' => $compilation,
        'timestamp' => date('c')
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'error' => 'Method not allowed. Use GET or POST.']);
