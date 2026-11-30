<?php
// One-off migration: event group-chat media — same attachment surface as 1:1
// messages, plus per-member view-once tracking. Admin-gated; safe to re-run.
require_once __DIR__ . '/includes/bootstrap.php';
$deployCli = PHP_SAPI === 'cli' || getenv('NIP_DEPLOY') === '1';
if (!$deployCli) {
    require_login('migrate-event-media.php');
    if (!is_admin()) exit('admin only');
}

header('Content-Type: text/plain');
echo "migrating event media...\n";

function col_exists(string $table, string $col): bool {
    $s = db()->prepare('SHOW COLUMNS FROM ' . $table . ' LIKE :c');
    $s->execute([':c' => $col]);
    return (bool) $s->fetch();
}

if (!col_exists('event_messages', 'attachment')) {
    db()->exec('ALTER TABLE event_messages
        ADD COLUMN attachment      VARCHAR(255) NULL,
        ADD COLUMN attachment_name VARCHAR(255) NULL,
        ADD COLUMN attachment_kind VARCHAR(20)  NULL,
        ADD COLUMN view_once       TINYINT(1) NOT NULL DEFAULT 0,
        ADD COLUMN trim_start      DECIMAL(8,3) NULL,
        ADD COLUMN trim_end        DECIMAL(8,3) NULL');
    echo "OK   event_messages attachment + view_once + trim\n";
} else {
    echo "skip event_messages.attachment already present\n";
}

// Per-member view-once: each attendee may open the media once, for themselves.
db()->exec('CREATE TABLE IF NOT EXISTS event_message_views (
    mid      INT UNSIGNED NOT NULL,
    user_id  INT UNSIGNED NOT NULL,
    viewed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (mid, user_id),
    CONSTRAINT fk_emv_msg  FOREIGN KEY (mid)     REFERENCES event_messages (id) ON DELETE CASCADE,
    CONSTRAINT fk_emv_user FOREIGN KEY (user_id) REFERENCES users (id)          ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
echo "OK   event_message_views\n";

echo "done\n";
