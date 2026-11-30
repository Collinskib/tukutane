<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
require_login('feedback.php');

$done = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    if (feedback_submit(user_id(), 'web', $_POST['message'] ?? '')) {
        $done = true;
    } else {
        flash('Say a few words first — keep it under 4000 characters.', 'err');
    }
}

page_head('Send feedback');
site_header();
?>
<main>
<div class="form rv in">
  <h2>Send feedback</h2>
  <?php if ($done): ?>
    <p>Asante — your note is in. We read every one.</p>
    <p class="alt"><a href="index.php">← Back home</a></p>
  <?php else: ?>
    <p style="color:var(--ink-soft);margin:0 0 14px">What's working, what's broken, what you wish Nipange did — tell us straight.</p>
  <form method="post">
    <?= csrf_field() ?>
    <div class="field"><label for="message">Your feedback</label>
      <textarea id="message" name="message" rows="6" required maxlength="4000"
        placeholder="e.g. The message button on profiles didn't open my chat…"></textarea></div>
    <button class="btn-block" type="submit">Send feedback</button>
  </form>
  <?php endif; ?>
</div>
</main>
<?php bottom_nav(''); site_footer(); ?>
