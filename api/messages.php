<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';

header('Content-Type: application/json');
header('Cache-Control: no-store');
if (!user()) { http_response_code(401); exit(json_encode(['error' => 'login'])); }

$uid = user_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try { csrf_verify(); } catch (Throwable) { http_response_code(419); exit(json_encode(['error' => 'refresh the page'])); }
    $conv = conversation_for((int) ($_POST['conv'] ?? 0), $uid);
    $body = trim($_POST['body'] ?? '');
    if (!$conv) { http_response_code(403); exit(json_encode(['error' => 'no conversation'])); }
    $otherId = (int) ($conv['user_one'] === $uid ? $conv['user_two'] : $conv['user_one']);
    $rel = friendship($uid, $otherId);
    if (!$rel || $rel['status'] !== 'accepted' || is_blocked($uid, $otherId)) {
        http_response_code(403); exit(json_encode(['error' => 'friends only']));
    }
    $do = $_POST['do'] ?? '';
    if ($do === 'typing') {
        set_typing((int) $conv['id'], $uid);
        exit(json_encode(['ok' => true]));
    }
    if ($do === 'edit') {
        $b = trim($_POST['body'] ?? '');
        if ($b === '') { http_response_code(422); exit(json_encode(['error' => 'Say something.'])); }
        if (!edit_message((int) ($_POST['id'] ?? 0), $uid, $b)) { http_response_code(403); exit(json_encode(['error' => 'Cannot edit that message.'])); }
        exit(json_encode(['ok' => true]));
    }
    if ($do === 'delete') {
        $raw = trim((string) ($_POST['ids'] ?? '')) !== '' ? (string) $_POST['ids'] : (string) ($_POST['id'] ?? '');
        $ids = array_values(array_filter(array_map('intval', explode(',', $raw))));
        if (!$ids) { http_response_code(422); exit(json_encode(['error' => 'Nothing selected.'])); }
        if (($_POST['for'] ?? '') === 'everyone') {
            $done = delete_messages_for_everyone($uid, (int) $conv['id'], $ids);
            if (!$done) { http_response_code(403); exit(json_encode(['error' => 'Cannot delete those messages.'])); }
            exit(json_encode(['ok' => true, 'deleted' => $done]));
        }
        exit(json_encode(['ok' => true, 'hidden' => hide_messages_for_me($uid, (int) $conv['id'], $ids)]));
    }
    $viewOnce = !empty($_POST['view_once']) ? 1 : 0;
    $att = upload_attachment('attach', $viewOnce === 1);
    if (is_string($att) && str_starts_with($att, '!')) {
        http_response_code(422); exit(json_encode(['error' => substr($att, 1)]));
    }
    if ($body === '' && !$att) exit(json_encode(['error' => 'empty']));
    if (!$att) $viewOnce = 0; // view-once only applies to media
    $tStart = isset($_POST['trim_start']) && $_POST['trim_start'] !== '' ? (float) $_POST['trim_start'] : null;
    $tEnd   = isset($_POST['trim_end']) && $_POST['trim_end'] !== '' ? (float) $_POST['trim_end'] : null;
    $replyTo = (int) ($_POST['reply_to'] ?? 0);
    if ($replyTo && !message_in_conv($replyTo, (int) $conv['id'])) $replyTo = null;
    $id = send_message((int) $conv['id'], $uid, $body, $att ?: null, $viewOnce, $tStart, $tEnd, $replyTo);
    set_typing((int) $conv['id'], $uid, false);
    // notify the other party (once per unread burst, unless they muted the chat)
    $pending = db()->prepare('SELECT COUNT(*) FROM messages WHERE conversation_id = :c AND sender_id = :s AND read_at IS NULL');
    $pending->execute([':c' => $conv['id'], ':s' => $uid]);
    if ((int) $pending->fetchColumn() === 1 && !conversation_muted((int) $conv['id'], $otherId)) {
        notify($otherId, 'message', user()['name'] . ': ' . message_preview($body, is_array($att) ? $att : null), 'messages.php?c=' . $conv['id']);
    }
    echo json_encode(['ok' => true, 'message' => [
        'id' => $id, 'sender_id' => $uid, 'body' => mb_substr($body, 0, 1000),
        'time' => date('g:i A'),
        'attachment' => $att[0] ?? null, 'attachment_name' => $att[1] ?? null,
        'attachment_kind' => $att[2] ?? null,
        'view_once' => $viewOnce, 'consumed_at' => null, 'status' => 'sent',
        'trim_start' => $tStart, 'trim_end' => $tEnd,
        'reply' => reply_out(message_get($id), $uid),
    ]]);
    exit;
}

// GET: poll new messages
$conv = conversation_for((int) ($_GET['conv'] ?? 0), $uid);
if (!$conv) { http_response_code(403); exit(json_encode(['error' => 'no conversation'])); }
$otherIdGet = (int) ($conv['user_one'] === $uid ? $conv['user_two'] : $conv['user_one']);
if (is_blocked($uid, $otherIdGet)) { http_response_code(403); exit(json_encode(['error' => 'blocked'])); }
mark_delivered((int) $conv['id'], $uid);
$rows = messages_since((int) $conv['id'], (int) ($_GET['after'] ?? 0), 50, $uid);
// mark incoming as read when fetched
db()->prepare('UPDATE messages SET read_at = NOW() WHERE conversation_id = :c AND sender_id != :u AND read_at IS NULL')
    ->execute([':c' => $conv['id'], ':u' => $uid]);
$otherId = (int) ($conv['user_one'] === $uid ? $conv['user_two'] : $conv['user_one']);
touch_presence($uid);
echo json_encode(['typing' => peer_typing((int) $conv['id'], $otherId),
    'presence' => presence_out(find_user($otherId)),
    'updates' => conv_updates((int) $conv['id']),
    'messages' => array_map(fn($m) => [
    'id' => (int) $m['id'], 'sender_id' => (int) $m['sender_id'],
    'body' => $m['body'], 'time' => date('g:i A', strtotime((string) $m['created_at']) ?: time()),
    'attachment' => $m['attachment'], 'attachment_name' => $m['attachment_name'],
    'attachment_kind' => $m['attachment_kind'],
    'view_once' => (int) ($m['view_once'] ?? 0), 'consumed_at' => $m['consumed_at'] ?? null,
    'status' => !empty($m['read_at']) ? 'read' : (!empty($m['delivered_at'] ?? null) ? 'delivered' : 'sent'),
    'edited' => !empty($m['edited_at']), 'deleted' => !empty($m['deleted_at']),
    'trim_start' => ($m['trim_start'] ?? null) !== null ? (float) $m['trim_start'] : null,
    'trim_end' => ($m['trim_end'] ?? null) !== null ? (float) $m['trim_end'] : null,
    'reply' => reply_out($m, $uid),
], $rows)]);
