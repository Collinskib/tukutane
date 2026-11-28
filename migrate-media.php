<?php
// One-off migration: message media — audio/video kinds fit attachment_kind
// already; adds view-once columns. Admin-gated; safe to re-run.
require_once __DIR__ . '/includes/bootstrap.php';
$deployCli = PHP_SAPI === 'cli' || getenv('NIP_DEPLOY') === '1';
if (!$deployCli) {
    require_login('migrate-media.php');
    if (!is_admin()) exit('admin only');
}

header('Content-Type: text/plain');
echo "migrating media...\n";

function col_exists(string $table, string $col): bool {
    $s = db()->prepare('SHOW COLUMNS FROM ' . $table . ' LIKE :c');
    $s->execute([':c' => $col]);
    return (bool) $s->fetch();
}

if (!col_exists('messages', 'view_once')) {
    db()->exec('ALTER TABLE messages
        ADD COLUMN view_once   TINYINT(1) NOT NULL DEFAULT 0,
        ADD COLUMN consumed_at DATETIME   NULL');
    echo "OK   messages view_once + consumed_at\n";
} else {
    echo "skip messages.view_once already present\n";
}

if (!col_exists('messages', 'delivered_at')) {
    db()->exec('ALTER TABLE messages ADD COLUMN delivered_at DATETIME NULL');
    echo "OK   messages.delivered_at\n";
} else {
    echo "skip messages.delivered_at already present\n";
}

if (!col_exists('messages', 'edited_at')) {
    db()->exec('ALTER TABLE messages
        ADD COLUMN edited_at  DATETIME NULL,
        ADD COLUMN deleted_at DATETIME NULL');
    echo "OK   messages edited_at + deleted_at\n";
} else {
    echo "skip messages.edited_at already present\n";
}

if (!col_exists('messages', 'trim_start')) {
    db()->exec('ALTER TABLE messages
        ADD COLUMN trim_start DECIMAL(8,3) NULL,
        ADD COLUMN trim_end   DECIMAL(8,3) NULL');
    echo "OK   messages trim_start + trim_end\n";
} else {
    echo "skip messages.trim_start already present\n";
}

if (!col_exists('users', 'last_seen_at')) {
    db()->exec('ALTER TABLE users ADD COLUMN last_seen_at DATETIME NULL');
    echo "OK   users.last_seen_at\n";
} else {
    echo "skip users.last_seen_at already present\n";
}

if (!col_exists('messages', 'hidden_for')) {
    db()->exec('ALTER TABLE messages ADD COLUMN hidden_for TEXT NULL');
    echo "OK   messages.hidden_for\n";
} else {
    echo "skip messages.hidden_for already present\n";
}

if (!col_exists('event_messages', 'edited_at')) {
    db()->exec('ALTER TABLE event_messages
        ADD COLUMN edited_at  DATETIME NULL,
        ADD COLUMN deleted_at DATETIME NULL,
        ADD COLUMN hidden_for TEXT NULL');
    echo "OK   event_messages edited_at + deleted_at + hidden_for\n";
} else {
    echo "skip event_messages.edited_at already present\n";
}

if (!col_exists('messages', 'reply_to')) {
    db()->exec('ALTER TABLE messages ADD COLUMN reply_to INT NULL');
    echo "OK   messages.reply_to\n";
} else {
    echo "skip messages.reply_to already present\n";
}

if (!col_exists('event_messages', 'reply_to')) {
    db()->exec('ALTER TABLE event_messages ADD COLUMN reply_to INT NULL');
    echo "OK   event_messages.reply_to\n";
} else {
    echo "skip event_messages.reply_to already present\n";
}
echo "done\n";
