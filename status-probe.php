<?php
// Admin-only diagnostic: report deployed file state + friendship data.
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
echo 'opcache: ' . (function_exists('opcache_get_status') ? 'present' : 'none') . "\n\n";

$uid = user_id();
echo "viewer: $uid\n";
$st = db()->prepare('SELECT id, requester_id, addressee_id, status FROM friendships WHERE requester_id=:u OR addressee_id=:u ORDER BY id');
$st->execute([':u' => $uid]);
foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r)
    echo "friendship {$r['id']}: {$r['requester_id']} -> {$r['addressee_id']} = {$r['status']}\n";

echo "\npeople() results (is_friend should exclude):\n";
$rows = people(['my_interests' => [], 'q' => '', 'county' => '', 'area' => '', 'interest' => ''], $uid);
foreach ($rows as $r)
    echo "  {$r['id']} {$r['name']} | is_friend={$r['is_friend']} rel={$r['rel_status']}\n";

// ?find=name — look up users by name fragment
if (!empty($_GET['find'])) {
    echo "\nuser lookup '" . $_GET['find'] . "':\n";
    $st = db()->prepare('SELECT id, name, email FROM users WHERE name LIKE :n ORDER BY id LIMIT 10');
    $st->execute([':n' => '%' . $_GET['find'] . '%']);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r)
        echo "  {$r['id']} | {$r['name']} | {$r['email']}\n";
}
