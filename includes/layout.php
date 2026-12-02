<?php
// Shared chrome: <head>, top nav, mobile bottom nav, footer.

function page_head(string $title, string $head = '', string $bodyClass = ''): void {
    $unread = user() ? unread_notifications(user_id()) : 0;
    $unreadMsg = user() ? unread_messages(user_id()) : 0;
    $friendReqs = user() ? friend_request_count(user_id()) : 0; ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
<meta name="theme-color" content="#163e31">
<meta name="description" content="Nipange — find gatherings, meetups and new friends near you in Nairobi.">
<title><?= e($title) ?> · Nipange</title>
<link rel="manifest" href="/manifest.webmanifest">
<link rel="icon" href="/assets/icons/icon-192.png">
<link rel="apple-touch-icon" href="/assets/icons/icon-192.png">
<link rel="stylesheet" href="/assets/style.css?v=54">
<?= $head ?>
<script defer src="/assets/alpine.min.js?v=1"></script>
<script defer src="/assets/app.js?v=14"></script>
</head>
<body<?= $bodyClass !== '' ? ' class="' . e($bodyClass) . '"' : '' ?> data-unread="<?= $unread ?>" data-unread-msg="<?= $unreadMsg ?>" data-friend-reqs="<?= $friendReqs ?>" data-signed-in="<?= user() ? '1' : '0' ?>">
<?php }

function site_header(string $active = ''): void {
    $u = user();
    $friendReqs = $u ? friend_request_count(user_id()) : 0;
    [$fmsg, $fkind] = flash() ?: [null, 'ok']; ?>
<header class="site">
  <nav>
    <a class="brand" href="/index.php"><img class="brand-logo" src="/assets/icons/logo.png" alt="">Nipange<i>.</i></a>
    <?php if ($u): ?>
    <span class="nav-right" x-data="{open:false}">
      <a class="icon-btn" href="/index.php" aria-label="Home" id="home" title="Home">🏠</a>
      <a class="icon-btn" href="/messages.php" aria-label="Messages" id="chat">
        💬<span class="badge" id="msg-badge" hidden>0</span>
      </a>
      <a class="icon-btn" href="/friends.php" aria-label="Friend requests" id="freq" title="Friend requests" <?= $friendReqs ? '' : 'hidden' ?>>
        🤝<span class="badge" id="freq-badge" <?= $friendReqs ? '' : 'hidden' ?>><?= $friendReqs > 99 ? '99+' : $friendReqs ?></span>
      </a>
      <a class="icon-btn" href="/plans.php?tab=notifications" aria-label="Notifications" id="bell">
        🔔<span class="badge" id="bell-badge" hidden>0</span>
      </a>
      <button class="avatar-btn" @click="open=!open" aria-label="Account menu">
        <?= avatar_html($u, 'sm', true) ?>
      </button>
      <span class="dropdown" x-show="open" x-transition @click.outside="open=false" x-cloak>
        <a href="/profile.php">My profile</a>
        <a href="/people.php?tab=friends">Friends</a>
        <a href="/groups.php">Groups</a>
        <a href="/venues.php">Business</a>
        <a href="/messages.php">Messages</a>
        <a href="/feedback.php">Send feedback</a>
        <?php if (is_admin()): ?><a href="/admin/index.php">Admin</a><?php endif; ?>
        <a href="/logout.php">Log out</a>
      </span>
    </span>
    <?php else: ?>
    <span class="nav-right">
      <a class="icon-btn" href="/index.php" aria-label="Home" title="Home">🏠</a>
      <a class="btn" href="/auth.php">Log in</a>
      <a class="primary nav-join" href="/auth.php?mode=register">Join Nipange</a>
    </span>
    <?php endif; ?>
  </nav>
  <div class="subnav">
    <div class="subnav-in">
      <?php
        if ($u && !empty($u['county'])) { $loc = place_label($u); $lochref = '/index.php?scope=near'; }
        elseif ($u)                     { $loc = 'Set your location'; $lochref = '/profile.php'; }
        else                            { $loc = 'Explore Kenya'; $lochref = '/index.php?view=discover'; } ?>
      <a class="locpill" href="<?= e($lochref) ?>">
        <svg class="pin" viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0z"/><path d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0z"/></svg>
        <span class="lbl"><?= e($loc) ?></span>
        <svg class="chev" viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
      </a>
      <nav class="segnav" aria-label="Sections">
        <a href="/index.php" class="<?= $active === 'discover' ? 'on' : '' ?>">
          <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/></svg>
          Events</a>
        <a href="/people.php" class="<?= $active === 'people' ? 'on' : '' ?>">
          <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z"/></svg>
          People</a>
        <a href="/venues.php" class="<?= $active === 'venues' ? 'on' : '' ?>">
          <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13.5 21v-7.5a.75.75 0 0 1 .75-.75h3a.75.75 0 0 1 .75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349m-16.5 11.65V9.35m0 0a3.001 3.001 0 0 0 3.75-.615A2.993 2.993 0 0 0 9.75 9.75c.896 0 1.7-.393 2.25-1.016a2.993 2.993 0 0 0 2.25 1.016c.896 0 1.7-.393 2.25-1.016a3.001 3.001 0 0 0 3.75.614m-16.5 0a3.004 3.004 0 0 1-.621-4.72L4.318 3.44A1.5 1.5 0 0 1 5.378 3h13.243a1.5 1.5 0 0 1 1.06.44l1.19 1.189a3 3 0 0 1-.621 4.72m-13.5 8.65h3.75a.75.75 0 0 0 .75-.75V13.5a.75.75 0 0 0-.75-.75H6.75a.75.75 0 0 0-.75.75v3.75c0 .414.336.75.75.75Z"/></svg>
          Business</a>
      </nav>
    </div>
  </div>
</header>
<?php if ($u && empty($u['email_verified'])): ?>
<div class="verifybar">
  ✉️ Verify your email — we sent a link to <b><?= e($u['email']) ?></b>
  <form method="post" action="/verify.php"><?= csrf_field() ?><button type="submit">Resend</button></form>
</div>
<?php endif; ?>
<?php if ($fmsg): ?>
<div class="toast <?= e($fkind) ?>" x-data="{show:true}" x-show="show" x-init="setTimeout(()=>show=false,4500)" x-transition><?= e($fmsg) ?></div>
<?php endif; ?>
<?php }

function bottom_nav(string $active = ''): void {
    $u = user(); ?>
<nav class="bottomnav" aria-label="Main">
  <a href="<?= $u ? '/index.php' : '/index.php?view=discover' ?>" class="<?= $active === 'discover' ? 'active' : '' ?>">
    <span>🏠</span>Home</a>
  <a href="/people.php" class="<?= $active === 'people' ? 'active' : '' ?>">
    <span>🧑‍🤝‍🧑</span>People<i class="badge dot" id="freq-dot" hidden></i></a>
  <a href="/groups.php" class="<?= $active === 'groups' ? 'active' : '' ?>">
    <span>👥</span>Groups</a>
  <a href="/messages.php" class="<?= $active === 'messages' ? 'active' : '' ?>">
    <span>💬</span>Messages<i class="badge dot" id="msg-dot" hidden></i></a>
  <a href="<?= $u ? '/plans.php' : '/auth.php' ?>" class="<?= $active === 'plans' ? 'active' : '' ?>">
    <span><?= $u ? '📅' : '👤' ?></span><?= $u ? 'My Plans' : 'Join' ?></a>
</nav>
<?php }

function emoji_picker(string $target): void {
    static $emojis = ['😀','😂','🤣','😊','😍','🥰','😘','😜','🤔','😎','🥳','😅','😢','😭','😡','🙄','😴','🤗',
        '👍','👎','🙏','👏','🙌','💪','🤝','✌️','👌','🔥','❤️','💛','💚','💙','💜','🤍','💔','💯',
        '🎉','🎊','🎂','🍾','🥂','⚽','🏀','🎵','🎶','🇰🇪','☕','🍵','🍛','🥑','🍍','📱','📚','✅','⭐','🌙','☀️','🌈']; ?>
<div class="pickpop emojipop" id="emojipop" hidden data-target="<?= e($target) ?>">
  <div class="emojigrid"><?php foreach ($emojis as $e): ?><button type="button" data-e="<?= e($e) ?>"><?= e($e) ?></button><?php endforeach; ?></div>
</div>
<?php }

function site_footer(): void { ?>
<script>if('serviceWorker' in navigator)navigator.serviceWorker.register('/sw.js').catch(()=>{})</script>
</body>
</html>
<?php }
