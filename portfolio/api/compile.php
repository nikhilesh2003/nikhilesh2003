<?php
require_once __DIR__ . '/config.php';

function compile_website() {
    if (!file_exists(DATA_FILE)) {
        return ['success' => false, 'error' => 'content.json not found'];
    }

    $raw = file_get_contents(DATA_FILE);
    $data = json_decode($raw, true);
    if (!$data) {
        return ['success' => false, 'error' => 'Invalid JSON in content.json'];
    }

    if (!file_exists(INDEX_FILE)) {
        return ['success' => false, 'error' => 'index.html template not found'];
    }

    $html = file_get_contents(INDEX_FILE);

    // Create backup before compiling
    if (!is_dir(BACKUP_DIR)) {
        @mkdir(BACKUP_DIR, 0755, true);
    }
    @file_put_contents(BACKUP_DIR . '/index_' . date('Ymd_His') . '.html', $html);

    // 1. Update Profile & Meta
    $p = $data['profile'];
    $html = preg_replace('/<title>.*?<\/title>/s', '<title>' . htmlspecialchars($p['name']) . ' · ' . htmlspecialchars($p['title']) . '</title>', $html);
    $html = preg_replace('/<meta name="description"[^>]*>/s', '<meta name="description" content="' . htmlspecialchars($p['bio']) . '">', $html);

    // Status pills (clean text replacement by ID)
    $status_html = $p['status'] ?? 'Open to opportunities';
    if (strpos($html, 'id="hero-status-text"') !== false) {
        $html = preg_replace('/<span id="hero-status-text">.*?<\/span>/s', 
            '<span id="hero-status-text">' . htmlspecialchars($status_html) . '</span>', 
            $html);
    }
    if (strpos($html, 'id="contact-status-text"') !== false) {
        $html = preg_replace('/<span id="contact-status-text">.*?<\/span>/s', 
            '<span id="contact-status-text">' . htmlspecialchars($status_html) . '</span>', 
            $html);
    }

    // Subhead & Bio
    $subhead_html = htmlspecialchars($p['title']);
    if (strpos($html, 'id="hero-subhead"') !== false) {
        $html = preg_replace('/<p id="hero-subhead"[^>]*>.*?<\/p>/s',
            '<p id="hero-subhead" class="text-xl font-semibold leading-snug tracking-[-0.01em] md:text-2xl">' . $subhead_html . '</p>',
            $html);
    } else {
        $html = preg_replace('/<p class="text-xl font-semibold leading-snug tracking-\[-0\.01em\] md:text-2xl">.*?<\/p>/s',
            '<p id="hero-subhead" class="text-xl font-semibold leading-snug tracking-[-0.01em] md:text-2xl">' . $subhead_html . '</p>',
            $html);
    }

    $bio_html = htmlspecialchars($p['bio']);
    if (strpos($html, 'id="hero-bio"') !== false) {
        $html = preg_replace('/<p id="hero-bio"[^>]*>.*?<\/p>/s',
            '<p id="hero-bio" class="mt-3 text-lg leading-relaxed text-ink-3">' . $bio_html . '</p>',
            $html);
    } else {
        $html = preg_replace('/<p class="mt-3 text-lg leading-relaxed text-ink-3">.*?<\/p>/s',
            '<p id="hero-bio" class="mt-3 text-lg leading-relaxed text-ink-3">' . $bio_html . '</p>',
            $html);
    }

    // Bento stats & right now
    if (isset($data['bento']['stats'])) {
        $st = $data['bento']['stats'];
        $html = preg_replace('/<span>10\+<\/span>/', '<span>' . htmlspecialchars($st['stat1_value']) . '</span>', $html);
        $html = preg_replace('/EWM storage &amp; process strategies mastered/', htmlspecialchars($st['stat1_label']), $html);
        $html = preg_replace('/<span>100%<\/span>/', '<span>' . htmlspecialchars($st['stat2_value']) . '</span>', $html);
        $html = preg_replace('/production uptime on Hostinger VPS/', htmlspecialchars($st['stat2_label']), $html);
    }
    if (isset($data['bento']['right_now'])) {
        $rn = $data['bento']['right_now'];
        $html = preg_replace('/<p class="mt-3 font-serif text-xl font-bold leading-tight tracking-\[-0\.02em\]">.*?<\/p>/s',
            '<p class="mt-3 font-serif text-xl font-bold leading-tight tracking-[-0.02em]">' . htmlspecialchars($rn['role']) . '</p>',
            $html);
        $html = preg_replace('/since \d{4}/', 'since ' . htmlspecialchars($rn['since']), $html);
    }

    // Write back to index.html
    $res = file_put_contents(INDEX_FILE, $html);
    if ($res === false) {
        return ['success' => false, 'error' => 'Failed to write index.html. Check write permissions.'];
    }

    return [
        'success' => true,
        'message' => 'Website compiled and published live successfully!',
        'bytes' => $res,
        'timestamp' => date('c')
    ];
}

// If called directly via HTTP POST
if (basename($_SERVER['SCRIPT_FILENAME']) === 'compile.php') {
    check_auth();
    $result = compile_website();
    echo json_encode($result, JSON_PRETTY_PRINT);
}
