<?php
// Logged-out marketing landing — single-screen page in the UniLife layout
// (minimal nav, left copy, 2×2 feature cards, one-line footer), Nipange palette.

function landing_page(): void {
    $ev = '/index.php?view=discover';
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#163e31">
<title>Nipange: Life is happening. Don’t miss out.</title>
<meta name="description" content="Discover businesses, events, hangouts and new experiences around you. Nipange is Kenya’s business, event and social discovery platform, free to join.">
<link rel="canonical" href="<?= e(absolute_url('/')) ?>">
<meta property="og:type" content="website">
<meta property="og:site_name" content="Nipange">
<meta property="og:title" content="Nipange: Life is happening. Don’t miss out.">
<meta property="og:description" content="From local businesses to hangouts, live events and new discoveries, find what’s happening around you.">
<meta property="og:image" content="<?= e(absolute_url('/assets/landing/hero.jpg')) ?>">
<meta property="og:url" content="<?= e(absolute_url('/')) ?>">
<meta name="twitter:card" content="summary_large_image">
<link rel="manifest" href="/manifest.webmanifest">
<link rel="icon" href="/assets/icons/icon-192.png">
<link rel="apple-touch-icon" href="/assets/icons/icon-192.png">
<link rel="stylesheet" href="/assets/landing.css?v=15">
</head>
<body class="lp">

<header class="lp-nav">
  <a class="lp-logo" href="/index.php"><img src="/assets/icons/logo.png" alt="Nipange"><span>Nipange<i>.</i></span></a>
  <nav class="lp-links" aria-label="Main">
    <a class="lp-quiet" href="<?= e($ev) ?>">Explore</a>
    <a href="/auth.php">Log in</a>
    <a class="lp-join" href="/auth.php?mode=register">Get started</a>
  </nav>
</header>

<main class="lp-main">
  <div class="lp-in">
    <div class="lp-copy">
      <p class="lp-eyebrow">Across Kenya</p>
      <h1>Life is happening.<br><i>Don’t miss out.</i></h1>
      <p class="lp-lead">Find a game to watch, a place to dance, a business to try, or a group to spend your Saturday with — all in one place.</p>
      <div class="lp-ctas">
        <a class="lp-btn hot" href="/auth.php?mode=register">Get started — it’s free</a>
        <a class="lp-btn ghost" href="<?= e($ev) ?>">Explore events</a>
      </div>
    </div>
    <div class="lp-grid" aria-hidden="false">
      <div class="lp-feat"><span class="em">🎉</span><b>Events near you</b><small>Hangouts, matchdays, quizzes — RSVP in a tap.</small></div>
      <div class="lp-feat"><span class="em">🧑‍🤝‍🧑</span><b>Find people</b><small>Meet people who share your interests.</small></div>
      <div class="lp-feat"><span class="em">🏪</span><b>Local businesses</b><small>Shops, cafés and spots — message the owners.</small></div>
      <div class="lp-feat"><span class="em">👥</span><b>Groups</b><small>Join communities and plan together.</small></div>
    </div>
  </div>
</main>

<footer class="lp-foot">Nipange <?= date('Y') ?> · Made for Kenya 🇰🇪 · <a style="color:inherit" href="/about.php">About</a> · <a style="color:inherit" href="/privacy.php">Privacy</a> · <a style="color:inherit" href="/terms.php">Terms</a></footer>

</body>
</html>
<?php }
