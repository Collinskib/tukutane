<?php
// One-off migration: feedback table — local copy of everything the
// feedback form/webhook receives. Admin-gated; safe to re-run.
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
require_admin();

header('Content-Type: text/plain');
echo "migrating feedback...\n";

db()->exec('CREATE TABLE IF NOT EXISTS feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    source VARCHAR(16) NOT NULL DEFAULT "web",
    message TEXT NOT NULL,
    forwarded TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX (user_id),
    INDEX (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
echo "feedback ok\n";

echo "done\n";
