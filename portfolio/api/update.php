<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/compile.php';

// Only allow POST/PATCH
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SERVER['REQUEST_METHOD'] !== 'PATCH') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed. Use POST or PATCH.']);
    exit;
}

check_auth();

$input = file_get_contents('php://input');
$payload = json_decode($input, true);

if (!$payload) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid JSON payload.']);
    exit;
}

if (!file_exists(DATA_FILE)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'content.json not found']);
    exit;
}

$raw = file_get_contents(DATA_FILE);
$data = json_decode($raw, true);

// Helper function to set nested key using dot notation (e.g. "profile.title")
function set_nested_value(&$arr, $path, $value) {
    $keys = explode('.', $path);
    $current = &$arr;
    foreach ($keys as $k) {
        if (!isset($current[$k]) || !is_array($current[$k])) {
            $current[$k] = [];
        }
        $current = &$current[$k];
    }
    $current = $value;
}

$modified = false;

// 1. Single dot-notation field update: { "field": "profile.title", "value": "..." }
if (isset($payload['field']) && isset($payload['value'])) {
    set_nested_value($data, $payload['field'], $payload['value']);
    $modified = true;
}

// 2. Section replacement: { "section": "experience", "value": [...] }
if (isset($payload['section']) && isset($payload['value'])) {
    $section = $payload['section'];
    $data[$section] = $payload['value'];
    $modified = true;
}

// 3. Batch modifications: { "updates": [ { "field": "...", "value": "..." }, ... ] }
if (isset($payload['updates']) && is_array($payload['updates'])) {
    foreach ($payload['updates'] as $up) {
        if (isset($up['field']) && isset($up['value'])) {
            set_nested_value($data, $up['field'], $up['value']);
            $modified = true;
        }
    }
}

if (!$modified) {
    http_response_code(400);
    echo json_encode([
        'success' => false, 
        'error' => 'No recognized fields to update. Provide "field" & "value", "section" & "value", or "updates" array.'
    ]);
    exit;
}

// Backup current file
if (!is_dir(BACKUP_DIR)) {
    @mkdir(BACKUP_DIR, 0755, true);
}
@copy(DATA_FILE, BACKUP_DIR . '/content_' . date('Ymd_His') . '.json');

// Save updated content.json
$json_str = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
file_put_contents(DATA_FILE, $json_str);

// Recompile live HTML
$compilation = compile_website();

echo json_encode([
    'success' => true,
    'message' => 'Modification applied and live website updated!',
    'compilation' => $compilation,
    'timestamp' => date('c')
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
