<?php
// Shared chrome: <head>, UniLife-style collapsible sidebar + topbar + mobile header,
// mobile bottom nav, and footer.

function page_head(string $title, string $head = '', string $bodyClass = ''): void {
    $unread = user() ? unread_notifications(user_id()) : 0;
    $unreadMsg = user() ? unread_messages(user_id()) : 0;
    $friendReqs = user() ? friend_request_count(user_id()) : 0; ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
<meta name="theme-color" content="#0B3D3A">
<meta name="description" content="Nipange — discover events, people, businesses and local groups around you in Kenya.">
<title><?= e($title) ?> · Nipange</title>
<link rel="manifest" href="/manifest.webmanifest">
<link rel="icon" href="/assets/icons/icon-192.png">
<link rel="apple-touch-icon" href="/assets/icons/icon-192.png">
<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/style.css?v=55">
<?= $head ?>
<script defer src="/assets/alpine.min.js?v=1"></script>
<script defer src="/assets/app.js?v=15"></script>
</head>
<body<?= $bodyClass !== '' ? ' class="' . e($bodyClass) . '"' : '' ?> data-unread="<?= $unread ?>" data-unread-msg="<?= $unreadMsg ?>" data-friend-reqs="<?= $friendReqs ?>" data-signed-in="<?= user() ? '1' : '0' ?>">
<?php }

function site_header(string $active = ''): void {
    $GLOBALS['_uni_shell_open'] = true;
    $u = user();
    $unread = $u ? unread_notifications(user_id()) : 0;
    $unreadMsg = $u ? unread_messages(user_id()) : 0;
    $friendReqs = $u ? friend_request_count(user_id()) : 0;
    [$fmsg, $fkind] = flash() ?: [null, 'ok'];
    $firstName = $u ? explode(' ', trim($u['name']))[0] : '';
    $qVal = trim($_GET['q'] ?? '');

    if ($u && !empty($u['county'])) { $loc = place_label($u); $lochref = '/index.php?scope=near'; }
    elseif ($u)                     { $loc = 'Set your location'; $lochref = '/profile.php'; }
    else                            { $loc = 'Explore Kenya'; $lochref = '/index.php?scope=all'; }

    $script = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
    $isAllEvents = ($script === 'index.php' && ($_GET['scope'] ?? '') === 'all');
    $isHome = ($script === 'index.php' && $active === 'discover' && !$isAllEvents);
    $isFriends = ($script === 'people.php' && ($_GET['tab'] ?? '') === 'friends') || $script === 'friends.php';

    $sideItems = [
        ['Home',     '/index.php',               $isHome,                                 'M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75'],
        ['Events',   '/index.php?scope=all',     $isAllEvents || $script === 'event.php', 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5'],
        ['People',   '/people.php',              $active === 'people' && !$isFriends,     'M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z'],
        ['Business', '/venues.php',              $active === 'venues',                    'M13.5 21v-7.5a.75.75 0 0 1 .75-.75h3a.75.75 0 0 1 .75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349m-16.5 11.65V9.35m0 0a3.001 3.001 0 0 0 3.75-.615A2.993 2.993 0 0 0 9.75 9.75c.896 0 1.7-.393 2.25-1.016a2.993 2.993 0 0 0 2.25 1.016c.896 0 1.7-.393 2.25-1.016a3.001 3.001 0 0 0 3.75.614m-16.5 0a3.004 3.004 0 0 1-.621-4.72L4.318 3.44A1.5 1.5 0 0 1 5.378 3h13.243a1.5 1.5 0 0 1 1.06.44l1.19 1.189a3 3 0 0 1-.621 4.72m-13.5 8.65h3.75a.75.75 0 0 0 .75-.75V13.5a.75.75 0 0 0-.75-.75H6.75a.75.75 0 0 0-.75.75v3.75c0 .414.336.75.75.75Z'],
        ['Groups',   '/groups.php',              $active === 'groups',                    'M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z'],
        ['My Plans', '/plans.php',               $active === 'plans',                     'M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'],
        ['Messages', '/messages.php',            $active === 'messages' || $script === 'messages.php', 'M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z'],
        ['Friends',  '/people.php?tab=friends',  $isFriends,                              'M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z'],
    ];
    $sideBottom = $u ? [
        ['Profile',  '/profile.php',  $script === 'profile.php',  'm16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10'],
        ['Feedback', '/feedback.php', $script === 'feedback.php', 'M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z'],
        ['About',    '/about.php',    $active === 'about',        'm11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z'],
    ] : [
        ['Log in',       '/auth.php',               false,              'M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9'],
        ['Join Nipange', '/auth.php?mode=register', false,              'M18 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0ZM3 19.235v-.11a6.375 6.375 0 0 1 12.75 0v.109A12.318 12.318 0 0 1 9.374 21c-2.331 0-4.512-.645-6.374-1.766Z'],
        ['About',        '/about.php',              $active === 'about','m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z'],
    ];
    if ($u && is_admin()) {
        $sideBottom[] = ['Admin', '/admin/index.php', str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/admin/'), 'M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z'];
    }
?>
<div class="uni-shell" x-data="{ sideCollapsed: localStorage.getItem('nip-side-collapsed') === '1' }">
  <aside class="uni-side" :class="sideCollapsed && 'collapsed'">
    <a class="uni-brand" href="/index.php">
      <img class="brand-logo" src="/assets/icons/logo.png" alt="">
      <span class="uni-brand-txt" x-show="!sideCollapsed" x-cloak>Nipange<i>.</i></span>
    </a>

    <nav class="uni-sidenav" aria-label="Primary">
      <?php foreach ($sideItems as [$label, $href, $on, $icon]): ?>
      <a href="<?= e($href) ?>" title="<?= e($label) ?>" class="uni-sidelink<?= $on ? ' on' : '' ?>">
        <svg class="ic" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="<?= $icon ?>"/></svg>
        <span class="lbl" x-show="!sideCollapsed" x-cloak><?= e($label) ?></span>
      </a>
      <?php endforeach; ?>

      <div class="uni-sidediv"></div>

      <?php foreach ($sideBottom as [$label, $href, $on, $icon]): ?>
      <a href="<?= e($href) ?>" title="<?= e($label) ?>" class="uni-sidelink<?= $on ? ' on' : '' ?>">
        <svg class="ic" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="<?= $icon ?>"/></svg>
        <span class="lbl" x-show="!sideCollapsed" x-cloak><?= e($label) ?></span>
      </a>
      <?php endforeach; ?>
    </nav>

    <button type="button" class="uni-collapse"
            @click="sideCollapsed = !sideCollapsed; localStorage.setItem('nip-side-collapsed', sideCollapsed ? '1' : '0')"
            :title="sideCollapsed ? 'Expand sidebar' : 'Collapse sidebar'">
      <svg class="ic" :class="sideCollapsed && 'rot'" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18.75 19.5 8.25 12l10.5-7.5"/></svg>
      <span x-show="!sideCollapsed" x-cloak>Collapse</span>
    </button>

    <div class="uni-side-art" aria-hidden="true"></div>
  </aside>

  <div class="uni-col" :class="sideCollapsed && 'collapsed'">
    <header class="uni-topbar">
      <form method="get" action="/index.php" class="uni-topsearch">
        <input type="hidden" name="scope" value="all">
        <svg class="ic" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/></svg>
        <input type="search" name="q" value="<?= e($qVal) ?>" placeholder="Search events…" autocomplete="off">
      </form>
      <div class="uni-topacts">
        <?php if ($u): ?>
        <a class="uni-topicon" href="/plans.php?tab=notifications" aria-label="Notifications" id="bell" title="Notifications">
          <svg fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/></svg>
          <span class="badge" id="bell-badge" <?= $unread ? '' : 'hidden' ?>><?= $unread > 99 ? '99+' : $unread ?></span>
        </a>
        <span class="uni-topsep" aria-hidden="true"></span>
        <a class="uni-topicon" href="/messages.php" aria-label="Messages" id="chat" title="Messages">
          <svg fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z"/></svg>
          <span class="badge" id="msg-badge" <?= $unreadMsg ? '' : 'hidden' ?>><?= $unreadMsg > 99 ? '99+' : $unreadMsg ?></span>
        </a>
        <a class="uni-topicon" href="/friends.php" aria-label="Friend requests" id="freq" title="Friend requests" <?= $friendReqs ? '' : 'hidden' ?>>
          <svg fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0ZM3 19.235v-.11a6.375 6.375 0 0 1 12.75 0v.109A12.318 12.318 0 0 1 9.374 21c-2.331 0-4.512-.645-6.374-1.766Z"/></svg>
          <span class="badge" id="freq-badge" <?= $friendReqs ? '' : 'hidden' ?>><?= $friendReqs > 99 ? '99+' : $friendReqs ?></span>
        </a>
        <span class="uni-topsep" aria-hidden="true"></span>
        <div class="uni-userdd" x-data="{open:false}" @click.outside="open=false">
          <button type="button" class="uni-userbtn" @click="open=!open" aria-label="Account menu">
            <?= avatar_html($u, 'sm', true) ?>
            <strong>Hi, <?= e($firstName) ?> ⌄</strong>
          </button>
          <div class="dropdown" x-show="open" x-transition.opacity.duration.150ms x-cloak>
            <a href="/profile.php">My profile</a>
            <a href="/people.php?tab=friends">Friends</a>
            <a href="/groups.php">Groups</a>
            <a href="/venues.php">Business</a>
            <a href="/messages.php">Messages</a>
            <a href="/feedback.php">Send feedback</a>
            <?php if (is_admin()): ?><a href="/admin/index.php">Admin</a><?php endif; ?>
            <a href="/logout.php">Log out</a>
          </div>
        </div>
        <?php else: ?>
        <a class="uni-btn-login" href="/auth.php">Log in</a>
        <a class="btn-accent" href="/auth.php?mode=register">Join Nipange</a>
        <?php endif; ?>
      </div>
    </header>

    <header class="site uni-mobhead" x-data="{mmenu:false}">
      <div class="uni-mobin">
        <div class="uni-mobrow">
          <button type="button" class="uni-burger" @click="mmenu=!mmenu" aria-label="Menu">
            <svg fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
          </button>
          <a class="brand" href="/index.php"><img class="brand-logo" src="/assets/icons/logo.png" alt=""><span>Nipange<i>.</i></span></a>
          <div class="uni-mobspacer"></div>
          <?php if ($u): ?>
          <a class="uni-mobbell" href="/plans.php?tab=notifications" aria-label="Notifications">
            <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/></svg>
            <?php if ($unread): ?><span class="uni-mobdot"></span><?php endif; ?>
          </a>
          <div class="uni-userdd" x-data="{open:false}" @click.outside="open=false">
            <button type="button" class="avatar-btn" @click="open=!open" aria-label="Account menu">
              <?= avatar_html($u, 'sm', true) ?>
            </button>
            <div class="dropdown" x-show="open" x-transition.opacity.duration.150ms x-cloak>
              <a href="/profile.php">My profile</a>
              <a href="/people.php?tab=friends">Friends</a>
              <a href="/feedback.php">Send feedback</a>
              <?php if (is_admin()): ?><a href="/admin/index.php">Admin</a><?php endif; ?>
              <a href="/logout.php">Log out</a>
            </div>
          </div>
          <?php else: ?>
          <a class="uni-moblogin" href="/auth.php">Log in</a>
          <a class="btn-accent uni-mobjoin" href="/auth.php?mode=register">Join</a>
          <?php endif; ?>
        </div>

        <a class="locpill" href="<?= e($lochref) ?>">
          <svg class="pin" viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0z"/><path d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0z"/></svg>
          <span class="lbl"><?= e($loc) ?></span>
          <svg class="chev" viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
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
          <a href="/groups.php" class="<?= $active === 'groups' ? 'on' : '' ?>">
            <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z"/></svg>
            Groups</a>
        </nav>
      </div>

      <div class="uni-mobdrawer" x-show="mmenu" x-transition.opacity.duration.150ms x-cloak @click.outside="mmenu=false">
        <div class="uni-mobdrawer-grid">
          <a href="/index.php" @click="mmenu=false">Home</a>
          <a href="/index.php?scope=all" @click="mmenu=false">All Events</a>
          <a href="/people.php" @click="mmenu=false">People</a>
          <a href="/venues.php" @click="mmenu=false">Business</a>
          <a href="/groups.php" @click="mmenu=false">Groups</a>
          <a href="/plans.php" @click="mmenu=false">My Plans</a>
          <a href="/messages.php" @click="mmenu=false">Messages</a>
          <a href="/people.php?tab=friends" @click="mmenu=false">Friends</a>
          <a href="/create.php" @click="mmenu=false">+ Create Event</a>
          <a href="/about.php" @click="mmenu=false">About</a>
          <?php if ($u): ?>
          <a href="/profile.php" @click="mmenu=false">Profile</a>
          <a href="/feedback.php" @click="mmenu=false">Feedback</a>
          <?php if (is_admin()): ?><a href="/admin/index.php" @click="mmenu=false">Admin</a><?php endif; ?>
          <a href="/logout.php" @click="mmenu=false">Log out</a>
          <?php else: ?>
          <a href="/auth.php" @click="mmenu=false">Log in</a>
          <a href="/auth.php?mode=register" @click="mmenu=false">Join Nipange</a>
          <?php endif; ?>
        </div>
      </div>
    </header>

<?php if ($u && empty($u['email_verified'])): ?>
<div class="verifybar">
  <span>Verify your email — we sent a link to <b><?= e($u['email']) ?></b></span>
  <form method="post" action="/verify.php"><?= csrf_field() ?><button type="submit">Resend</button></form>
</div>
<?php endif; ?>
<?php if ($fmsg): ?>
<div class="toast <?= e($fkind) ?>" x-data="{show:true}" x-show="show" x-init="setTimeout(()=>show=false,4500)" x-transition><?= e($fmsg) ?></div>
<?php endif; ?>
<?php }

function bottom_nav(string $active = ''): void {
    $u = user();
    $bnav = [
        ['Home',     '/index.php',    $active === 'discover', 'm2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75', ''],
        ['People',   '/people.php',   $active === 'people',   'M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z', 'freq-dot'],
        ['Groups',   '/groups.php',   $active === 'groups',   'M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z', ''],
        ['Chats',    '/messages.php', $active === 'messages', 'M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z', 'msg-dot'],
        [$u ? 'Plans' : 'Join', $u ? '/plans.php' : '/auth.php', $active === 'plans', $u ? 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5' : 'M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z', ''],
    ]; ?>
<nav class="bottomnav" aria-label="Main">
  <?php foreach ($bnav as [$label, $href, $on, $icon, $dotId]): ?>
  <a href="<?= e($href) ?>" class="<?= $on ? 'active' : '' ?>">
    <svg fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="<?= $icon ?>"/></svg>
    <span><?= e($label) ?></span>
    <?php if ($dotId): ?><i class="badge dot" id="<?= e($dotId) ?>" hidden></i><?php endif; ?>
  </a>
  <?php endforeach; ?>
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

function site_footer(): void {
    if (!empty($GLOBALS['_uni_shell_open'])) {
        $GLOBALS['_uni_shell_open'] = false;
        echo "  </div>\n</div>\n";
    } ?>
<script>if('serviceWorker' in navigator)navigator.serviceWorker.register('/sw.js').catch(()=>{})</script>
</body>
</html>
<?php }
