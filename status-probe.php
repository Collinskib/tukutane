<?php
// Admin-only diagnostic: report deployed file state.
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
require_admin();
header('Content-Type: text/plain');
$files = ['includes/db.php', 'includes/helpers.php', 'people.php', 'api/app.php'];
foreach ($files as $f) {
    $p = __DIR__ . '/' . $f;
    echo "$f | mtime=" . date('Y-m-d H:i', filemtime($p)) . ' | ' . substr(md5_file($p), 0, 10) . "\n";
}
echo 'people() has fx exclusion: ' . (strpos(file_get_contents(__DIR__ . '/includes/db.php'), 'friendships fx') !== false ? 'YES' : 'NO') . "\n";
echo 'opcache: ' . (function_exists('opcache_get_status') ? 'present' : 'none') . "\n";
