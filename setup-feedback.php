<?php
// One-off setup: write FEEDBACK_WEBHOOK / FEEDBACK_SECRET into the external
// config file (same file as DB creds, outside docroot). Admin-gated.
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
require_login();
require_admin();

$cfgPath = dirname(__DIR__) . '/nipange-config.php';
$done = false; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $url    = trim($_POST['url'] ?? '');
    $secret = trim($_POST['secret'] ?? '');
    if (!preg_match('#^https://script\.google(usercontent)?\.com/#', $url)) {
        $err = 'That does not look like an Apps Script /exec URL.';
    } elseif (strlen($secret) < 12) {
        $err = 'Secret must be at least 12 characters.';
    } else {
        $block = "\ndefine('FEEDBACK_WEBHOOK', '" . addslashes($url) . "');\n"
               . "define('FEEDBACK_SECRET', '" . addslashes($secret) . "');\n";
        if (is_file($cfgPath)) {
            $src = file_get_contents($cfgPath);
            if (strpos($src, 'FEEDBACK_WEBHOOK') !== false) {
                $src = preg_replace("#\ndefine\('FEEDBACK_(WEBHOOK|SECRET)', '[^']*'\);#", '', $src);
            }
            $ok = file_put_contents($cfgPath, rtrim($src) . $block);
        } else {
            $ok = file_put_contents($cfgPath, "<?php\n" . ltrim($block));
        }
        if ($ok === false) $err = 'Could not write ' . basename($cfgPath) . ' — check file permissions.';
        else $done = true;
    }
}

page_head('Feedback setup');
site_header();
?>
<main>
<div class="form rv in">
  <h2>Feedback webhook</h2>
  <?php if ($done): ?>
    <p>Webhook saved — feedback now forwards to the doc.</p>
    <p class="alt"><a href="index.php">← Back home</a></p>
  <?php else: ?>
    <p style="color:var(--ink-soft);margin:0 0 14px">Paste the Apps Script <b>/exec</b> URL and the shared secret from the script.</p>
    <?php if ($err): ?><p style="color:#a33a1f"><?= e($err) ?></p><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <div class="field"><label for="url">Webhook URL</label>
      <input id="url" name="url" type="url" required placeholder="https://script.google.com/macros/s/…/exec"></div>
    <div class="field"><label for="secret">Shared secret</label>
      <input id="secret" name="secret" type="text" required minlength="12"></div>
    <button class="btn-block" type="submit">Save webhook</button>
  </form>
  <?php endif; ?>
</div>
</main>
<?php bottom_nav(''); site_footer(); ?>
