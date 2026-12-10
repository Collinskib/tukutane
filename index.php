<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

// legacy deep-link (?event=N opened the old modal) → event page
if (!empty($_GET['event'])) redirect('event.php?id=' . (int) $_GET['event']);

$view     = in_array($_GET['view'] ?? '', ['discover', 'mine'], true) ? $_GET['view'] : 'discover';
if ($view === 'mine' && !user()) $view = 'discover';
$scope    = in_array($_GET['scope'] ?? '', ['foryou', 'near', 'all'], true) ? $_GET['scope'] : 'foryou';
$interest = $_GET['interest'] ?? 'All interests';
if ($interest !== 'All interests' && !isset(categories()[$interest])) $interest = 'All interests';
$county = in_array($_GET['county'] ?? '', counties(), true) ? $_GET['county'] : '';
$areaIn = $_GET['area'] ?? '';
$area   = is_string($areaIn) && ($county === '' ? in_array($areaIn, areas(), true) : area_valid($county, $areaIn)) ? $areaIn : '';
$query = trim($_GET['q'] ?? '');
$when  = in_array($_GET['when'] ?? '', ['today', 'tomorrow', 'weekend'], true) ? $_GET['when'] : '';
$cost  = in_array($_GET['cost'] ?? '', ['free', 'paid'], true) ? $_GET['cost'] : '';
$sort  = in_array($_GET['sort'] ?? '', ['popular'], true) ? $_GET['sort'] : 'soon';
$page  = max(1, (int) ($_GET['page'] ?? 1));
$me    = user();
$interests = [];

// scope resolution — shortcuts on top of the same filter machinery.
// "near" defaults geo filters to the profile location; "foryou" matches interests.
$scopeNote = '';
if ($view === 'discover') {
    if ($scope === 'near') {
        if ($me && $me['county']) {
            $county = $county ?: $me['county'];
            $area   = $area ?: $me['area'];
        } else $scopeNote = $me ? 'Add your location in your profile to use Near Me.' : 'Log in and set your location to use Near Me.';
    } elseif ($scope === 'foryou' && $me) {
        $interests = array_values(array_filter(
            array_map('trim', explode(',', $me['interests'] ?? '')),
            fn($c) => isset(categories()[$c])
        ));
    }
}

$events = gatherings(compact('view', 'interest', 'area', 'county') + [
    'q' => $query, 'when' => $when, 'cost' => $cost, 'sort' => $sort,
    'interests' => $interests,
    'page' => $page, 'per' => 12,
]);
$hasMore = count($events) === 12;

$partial = !empty($_GET['partial']);
$dashboard = !$partial && $view === 'discover' && $scope === 'foryou'
    && $query === '' && $interest === 'All interests' && !$county && !$area && !$when && !$cost && $page === 1;

$planCounts = ['joined' => 0, 'saved' => 0, 'hosted' => 0];
$eventDayMap = [];
if ($dashboard && $me) {
    $myPlans = gatherings(['view' => 'mine', 'per' => 60]);
    foreach ($myPlans as $ev) {
        if (!empty($ev['event_at'])) $eventDayMap[substr((string) $ev['event_at'], 0, 10)] = true;
    }
    $planCounts['joined'] = count(array_filter($myPlans, fn($ev) => !empty($ev['joined'])));
    $planCounts['saved']  = count(gatherings(['view' => 'saved', 'per' => 60]));
    $planCounts['hosted'] = count(gatherings(['view' => 'hosted', 'per' => 60]));
} elseif ($dashboard) {
    foreach ($events as $ev) {
        if (!empty($ev['event_at'])) $eventDayMap[substr((string) $ev['event_at'], 0, 10)] = true;
    }
}

if (!$partial):
page_head($view === 'mine' ? 'My plans' : 'Home');
site_header('discover');
?>
<main<?= $dashboard ? ' class="uni-main-wide"' : '' ?>>
<?php endif; ?>
<?php if (!$partial): ?>
<div class="<?= $dashboard ? 'uni-dash' : 'uni-single' ?>">
  <div class="uni-dash-main">
  <?php if ($dashboard): ?>
  <section class="uni-hero">
    <div class="uni-hero-copy">
      <h1>Your City Life<br>in One App</h1>
      <div class="uni-hero-swoosh" aria-hidden="true"></div>
      <p>Events · People · Business · Groups</p>
    </div>
    <img class="uni-hero-img" src="/assets/hero.webp" alt="People gathering in Nairobi" loading="eager">
  </section>

  <div class="uni-quick" aria-label="Quick links">
    <a class="uni-qtile" href="#upcoming">
      <svg fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/></svg>
      <span>Events <i>›</i></span>
    </a>
    <a class="uni-qtile" href="/people.php">
      <svg fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z"/></svg>
      <span>People <i>›</i></span>
    </a>
    <a class="uni-qtile" href="/venues.php">
      <svg fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 0 1 .75-.75h3a.75.75 0 0 1 .75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349m-16.5 11.65V9.35m0 0a3.001 3.001 0 0 0 3.75-.615A2.993 2.993 0 0 0 9.75 9.75c.896 0 1.7-.393 2.25-1.016a2.993 2.993 0 0 0 2.25 1.016c.896 0 1.7-.393 2.25-1.016a3.001 3.001 0 0 0 3.75.614m-16.5 0a3.004 3.004 0 0 1-.621-4.72L4.318 3.44A1.5 1.5 0 0 1 5.378 3h13.243a1.5 1.5 0 0 1 1.06.44l1.19 1.189a3 3 0 0 1-.621 4.72m-13.5 8.65h3.75a.75.75 0 0 0 .75-.75V13.5a.75.75 0 0 0-.75-.75H6.75a.75.75 0 0 0-.75.75v3.75c0 .414.336.75.75.75Z"/></svg>
      <span>Business <i>›</i></span>
    </a>
    <a class="uni-qtile" href="/groups.php">
      <svg fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z"/></svg>
      <span>Groups <i>›</i></span>
    </a>
  </div>
  <?php endif; ?>

  <div class="sechead" id="upcoming">
    <h1 id="heading"><?= $view === 'mine' ? 'My plans'
        : ($dashboard ? 'Upcoming Events' : ['foryou' => 'Events for you', 'near' => 'Events near you', 'all' => 'All events'][$scope]) ?><i class="ul"></i></h1>
    <div class="sechead-acts">
      <?php if ($dashboard): ?><a class="uni-viewall" href="/index.php?scope=all">View all ›</a><?php endif; ?>
      <a class="btn-accent" href="<?= user() ? 'create.php' : 'auth.php?next=' . urlencode('create.php') ?>">+ Create event</a>
    </div>
  </div>
  <?php if ($view === 'discover'): ?>
  <nav class="chips scoperow" aria-label="Feed">
    <?php foreach ([
        'foryou' => '✨ For You',
        'near'   => '📍 Near Me',
        'all'    => '🌍 All Events',
      ] as $s => $label): ?>
    <a class="chip <?= $scope === $s ? 'on' : '' ?>" href="index.php?scope=<?= $s ?>"><?= $label ?></a>
    <?php endforeach; ?>
  </nav>
  <?php endif; ?>
  <?php $activeFCount = ($county?1:0)+($area?1:0)+($interest!=='All interests'?1:0)+($when?1:0)+($cost?1:0)+($sort==='popular'?1:0); ?>
  <form method="get" action="index.php" id="filter-form" x-data="{open: <?= $activeFCount ? 'true' : 'false' ?>, fdot: <?= $activeFCount ?>}">
    <?php if ($view === 'mine'): ?><input type="hidden" name="view" value="mine"><?php endif; ?>
    <?php if ($view === 'discover' && $scope !== 'foryou'): ?><input type="hidden" name="scope" value="<?= e($scope) ?>"><?php endif; ?>
    <?php if ($interest !== 'All interests'): ?><input type="hidden" name="interest" value="<?= e($interest) ?>"><?php endif; ?>
    <?php if ($when): ?><input type="hidden" name="when" value="<?= e($when) ?>"><?php endif; ?>
    <?php if ($cost): ?><input type="hidden" name="cost" value="<?= e($cost) ?>"><?php endif; ?>
    <?php if ($sort === 'popular'): ?><input type="hidden" name="sort" value="popular"><?php endif; ?>
    <div class="toolbar">
      <span class="search-wrap">
      <input id="search" name="q" type="search" aria-label="Search events"
             placeholder="Search events" value="<?= e($query) ?>" autocomplete="off">
      <div id="suggest" class="suggest" hidden></div>
      </span>
      <button type="button" class="filtertoggle" :class="{on:open}" @click="open=!open"
              :aria-expanded="open.toString()" aria-controls="filterpanel">
        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
          <line x1="4" y1="7" x2="20" y2="7"/><circle cx="9" cy="7" r="2.4" fill="currentColor" stroke="none"/>
          <line x1="4" y1="12" x2="20" y2="12"/><circle cx="15" cy="12" r="2.4" fill="currentColor" stroke="none"/>
          <line x1="4" y1="17" x2="20" y2="17"/><circle cx="6" cy="17" r="2.4" fill="currentColor" stroke="none"/>
        </svg>
        <span x-text="open ? 'Hide' : 'Filters'">Filters</span>
        <span class="fdot" x-show="!open && fdot > 0" x-text="fdot" x-cloak><?= $activeFCount ?></span>
      </button>
    </div>
    <div class="filterpanel" id="filterpanel" x-show="open" x-transition.opacity.scale.95.origin.top <?= $activeFCount ? '' : 'x-cloak' ?>>
      <div class="fp-row"><?php location_picker($county, $area, '', 'filter'); ?></div>
      <div class="filters" id="filters" aria-label="Interests">
        <?php foreach (['All interests', ...array_keys(categories())] as $cat): ?>
        <button type="submit" name="interest" value="<?= e($cat) ?>"
                class="<?= $cat === $interest ? 'active' : '' ?>"
                aria-pressed="<?= $cat === $interest ? 'true' : 'false' ?>"><?= e($cat) ?></button>
        <?php endforeach; ?>
      </div>
      <div class="chips" role="group" aria-label="Quick filters">
        <?php foreach (['' => 'Upcoming', 'today' => 'Today', 'tomorrow' => 'Tomorrow', 'weekend' => 'This weekend'] as $w => $label): ?>
        <button type="submit" name="when" value="<?= $w ?>" class="chip <?= $when === $w ? 'on' : '' ?>"><?= $label ?></button>
        <?php endforeach; ?>
        <span style="width:6px"></span>
        <button type="submit" name="cost" value=""    class="chip <?= $cost === '' ? 'on' : '' ?>">Any price</button>
        <button type="submit" name="cost" value="free" class="chip <?= $cost === 'free' ? 'on' : '' ?>">Free</button>
        <button type="submit" name="cost" value="paid" class="chip <?= $cost === 'paid' ? 'on' : '' ?>">Paid</button>
        <span style="width:6px"></span>
        <button type="submit" name="sort" value="<?= $sort === 'popular' ? 'soon' : 'popular' ?>"
                class="chip <?= $sort === 'popular' ? 'on' : '' ?>">🔥 Popular</button>
      </div>
    </div>
  </form>
  <div id="feedzone">
<?php endif; ?>

  <?php if ($scopeNote): ?><p class="scopenote"><?= e($scopeNote) ?></p><?php endif; ?>

  <?php if ($query || $interest !== 'All interests' || $county || $area || $when || $cost): ?>
  <div class="chips">
    <?php
      $active = array_filter([
        $query ? '“' . $query . '”' : null,
        $interest !== 'All interests' ? $interest : null,
        $county ? ($area ? "$area, $county" : $county) : null,
        $when ? ucfirst($when === 'weekend' ? 'This weekend' : $when) : null,
        $cost ? ucfirst($cost) . ' events' : null,
      ]);
      foreach ($active as $a): ?>
    <span class="chip on rv in"><?= e($a) ?></span>
    <?php endforeach; ?>
    <a class="chip" href="index.php<?= $view === 'mine' ? '?view=mine' : '' ?>">✕ Clear all</a>
  </div>
  <?php endif; ?>

  <div class="grid" id="cards">
    <?php if (!$events):
      $place = $area && $county ? "$area, $county" : ($county ?: $area);
      $createHref = 'create.php' . ($place
          ? '?' . http_build_query(array_filter(['county' => $county, 'area' => $area]))
          : ''); ?>
      <div class="empty rv in" style="grid-column:1/-1">
        <span class="big">🫂</span>
        <p><?= $place
            ? 'No events in ' . e($place) . ' yet — be the first to post one.'
            : 'No events match these filters' . ($view === 'mine' ? ' — join or create one!' : '') . '.' ?></p>
        <a class="primary btn" href="<?= e($createHref) ?>"><?= $place ? '+ Create a plan here' : '+ Create a plan' ?></a>
      </div>
    <?php endif; ?>
    <?php foreach ($events as $i => $event):
      [$emoji, $ribbon] = categories()[$event['category']] ?? ['📅', '#e4e6db'];
      $joined = (bool) $event['joined'];
      $mine   = (bool) $event['mine']; ?>
    <article class="card rv" style="--d:<?= min($i * 45, 400) ?>ms">
      <?php if (!empty($event['cover'])): ?>
      <a class="ribbon cover" href="event.php?id=<?= (int) $event['id'] ?>">
        <img src="<?= img_url($event['cover'], 800) ?>" alt="" loading="lazy" decoding="async">
        <span class="ov-chip"><?= $emoji ?> <?= e($event['category']) ?></span>
        <span class="ov-price <?= $event['cost'] ? 'paid' : '' ?>"><?= e(price((int) $event['cost'])) ?></span>
      </a>
      <?php else: ?>
      <a class="ribbon nocov" href="event.php?id=<?= (int) $event['id'] ?>" style="background:<?= e($ribbon) ?>">
        <span><?= e($event['category']) ?></span><span class="emo"><?= $emoji ?></span>
        <span class="ov-price <?= $event['cost'] ? 'paid' : '' ?>"><?= e(price((int) $event['cost'])) ?></span>
      </a>
      <?php endif; ?>
      <div class="body">
        <h3><a href="event.php?id=<?= (int) $event['id'] ?>" style="color:inherit;text-decoration:none"><?= e($event['title']) ?></a><?= !empty($event['series_id']) ? ' <span title="Repeats — next date shown">🔁 ' . e(ucfirst($event['series_freq'] ?? 'series')) . '</span>' : '' ?></h3>
        <p class="mrow"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/></svg><?= e(when($event['event_at'])) ?> · <?= e(place_label($event)) ?></p>
        <p class="mrow"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z"/></svg><?= $mine
            ? '<span class="status-pill going">Hosted by you</span>'
            : e(going_count($event) . ' going' . ($event['sample'] ? ' · Sample' : '')) ?></p>
        <div class="actions">
          <?php if (!$mine): ?>
            <?php if (user()): ?>
            <form method="post" action="rsvp.php">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int) $event['id'] ?>">
              <input type="hidden" name="back" value="<?= e(keep()) ?>">
              <input type="hidden" name="action" value="<?= $joined ? 'cancel' : 'join' ?>">
              <button class="<?= $joined ? 'btn-going' : 'btn-accent' ?>" type="submit" <?= $joined ? 'title="Cancel RSVP"' : '' ?>><?= $joined ? '✓ Going' : 'Join →' ?></button>
            </form>
            <?php else: ?>
            <a class="btn-accent" href="auth.php?next=<?= urlencode('event.php?id=' . $event['id']) ?>">Join →</a>
            <?php endif; ?>
          <?php else: ?>
            <a class="btn-ghost" href="edit.php?id=<?= (int) $event['id'] ?>">Edit</a>
          <?php endif; ?>
          <a class="btn-ghost" href="event.php?id=<?= (int) $event['id'] ?>">Details</a>
        </div>
      </div>
    </article>
    <?php endforeach; ?>
  </div>

  <?php if ($page > 1 || $hasMore): ?>
  <nav class="pager" aria-label="Pages">
    <a class="<?= $page <= 1 ? 'dis' : '' ?>" href="<?= e(keep([], ['page' => $page - 1])) ?>">← Prev</a>
    <span class="on">Page <?= $page ?></span>
    <a class="<?= !$hasMore ? 'dis' : '' ?>" href="<?= e(keep([], ['page' => $page + 1])) ?>">Next →</a>
  </nav>
  <?php endif; ?>
<?php if ($partial) exit; ?>
</div>
  </div>
  <?php if ($dashboard): ?>
  <aside class="uni-rail">
    <section class="uni-rail-card">
      <h2>
        <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0z"/></svg>
        My Location
      </h2>
      <?php
        $railLoc = ($me && !empty($me['county'])) ? place_label($me) : ($me ? 'Set your location' : 'Explore Kenya');
        $railHref = ($me && !empty($me['county'])) ? '/index.php?scope=near' : ($me ? '/profile.php' : '/index.php?scope=all');
      ?>
      <a class="uni-rail-pill" href="<?= e($railHref) ?>">
        <span><?= e($railLoc) ?></span>
        <i>›</i>
      </a>
    </section>

    <section class="uni-rail-card">
      <h2>
        <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/></svg>
        My Plans
      </h2>
      <?php if ($me): ?>
      <a class="uni-rail-row" href="/plans.php?tab=joined">
        <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
        <span><?= $planCounts['joined'] ?> <?= $planCounts['joined'] === 1 ? 'event' : 'events' ?> joined</span>
        <i>›</i>
      </a>
      <a class="uni-rail-row" href="/plans.php?tab=saved">
        <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17.593 3.322c1.1.128 1.907 1.077 1.907 2.185V21L12 17.25 4.5 21V5.507c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0 1 11.186 0Z"/></svg>
        <span><?= $planCounts['saved'] ?> saved <?= $planCounts['saved'] === 1 ? 'event' : 'events' ?></span>
        <i>›</i>
      </a>
      <a class="uni-rail-row" href="/plans.php?tab=hosted">
        <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
        <span><?= $planCounts['hosted'] ?> hosted <?= $planCounts['hosted'] === 1 ? 'event' : 'events' ?></span>
        <i>›</i>
      </a>
      <?php else: ?>
      <p class="uni-rail-note">Join events, meet people nearby, and save your weekend plans in one place.</p>
      <a class="btn-accent uni-rail-cta" href="/auth.php?mode=register">Join Nipange — Free</a>
      <?php endif; ?>

      <div class="uni-week">
        <div class="uni-week-lbl"><?= $me ? 'Your week at a glance' : 'Upcoming this week' ?></div>
        <div class="uni-week-grid">
          <?php $now = new DateTimeImmutable('now', new DateTimeZone('Africa/Nairobi'));
          for ($d = 0; $d < 7; $d++):
            $day = $now->modify("+$d days");
            $iso = $day->format('Y-m-d');
            $hasEv = isset($eventDayMap[$iso]); ?>
          <div class="uni-wday<?= $d === 0 ? ' today' : '' ?>" title="<?= e($day->format('D j M')) ?>">
            <span class="wd"><?= e($day->format('D')) ?></span>
            <span class="wn"><?= e($day->format('j')) ?></span>
            <span class="wdot<?= $hasEv ? ' on' : '' ?>"></span>
          </div>
          <?php endfor; ?>
        </div>
      </div>
    </section>
  </aside>
  <?php endif; ?>
</div>
</main>
<script>
let _t, _st, _seq = 0;
const _zone = document.getElementById('feedzone');

// The filter form lives outside #feedzone so its selects never get destroyed
// mid-interaction. Mirror the refreshed query state back onto the static form:
// hidden inputs carry interest/when/cost/sort forward, chip states stay honest,
// and the fdot badge tracks the active-filter count.
const _HID = {interest: 'All interests', when: '', cost: '', sort: 'soon'};
function syncControls(params) {
  const form = document.getElementById('filter-form');
  if (!form) return;
  const eff = {
    interest: params.get('interest') || 'All interests',
    when: params.get('when') || '',
    cost: params.get('cost') || '',
    sort: params.get('sort') || 'soon',
  };
  form.querySelectorAll('button[name="interest"]').forEach(b =>
    b.classList.toggle('active', b.value === eff.interest));
  ['when', 'cost'].forEach(k =>
    form.querySelectorAll('button[name="' + k + '"]').forEach(b =>
      b.classList.toggle('on', b.value === eff[k])));
  const sb = form.querySelector('button[name="sort"]');
  if (sb) {
    sb.classList.toggle('on', eff.sort === 'popular');
    sb.value = eff.sort === 'popular' ? 'soon' : 'popular';
  }
  ['interest', 'when', 'cost', 'sort'].forEach(k => {
    const v = params.get(k) || '', def = _HID[k];
    let inp = form.querySelector('input[type="hidden"][name="' + k + '"]');
    if (v && v !== def) {
      if (!inp) {
        inp = document.createElement('input');
        inp.type = 'hidden'; inp.name = k;
        form.appendChild(inp);
      }
      inp.value = v;
    } else if (inp) inp.remove();
  });
  const n = (params.get('county') ? 1 : 0) + (params.get('area') ? 1 : 0)
    + (eff.interest !== 'All interests' ? 1 : 0) + (eff.when ? 1 : 0)
    + (eff.cost ? 1 : 0) + (eff.sort === 'popular' ? 1 : 0);
  if (window.Alpine && Alpine.$data) Alpine.$data(form).fdot = n;
}

function bindSearch() {
  const _s = document.getElementById('search'), _sg = document.getElementById('suggest');
  if (!_s) return;
  _s.oninput = () => {
    clearTimeout(_t); clearTimeout(_st);
    _t = setTimeout(refreshFeed, 500);
    const q = _s.value.trim();
    if (q.length < 2) { _sg.hidden = true; return; }
    _st = setTimeout(async () => {
      try {
        const r = await fetch('api/suggest.php?q=' + encodeURIComponent(q));
        if (!r.ok) { _sg.hidden = true; return; }
        const items = await r.json();
        if (!items.length) { _sg.hidden = true; return; }
        const esc = s => s.replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
        _sg.innerHTML = items.map(i =>
          `<a class="sg-item" href="event.php?id=${i.id}"><b>${esc(i.title)}</b><small>${esc(i.meta)}</small></a>`).join('');
        _sg.hidden = false;
      } catch { _sg.hidden = true; }
    }, 180);
  };
  _s.onblur = () => setTimeout(() => _sg.hidden = true, 150);
}
bindSearch();

// Swap just the feed zone in place — the filter form stays put so its
// selects are never destroyed mid-interaction. No full page reload.
async function refreshFeed(extra) {
  const form = document.getElementById('filter-form');
  if (!form || !_zone) return;
  const params = new URLSearchParams(new FormData(form));
  if (extra) for (const k in extra) params.set(k, extra[k]);
  params.set('partial', '1');
  const my = ++_seq;
  _zone.style.opacity = '.55';
  try {
    const r = await fetch('index.php?' + params.toString());
    if (my !== _seq) return;
    if (!r.ok) throw 0;
    _zone.innerHTML = await r.text();
    params.delete('partial');
    const qs = params.toString();
    history.replaceState(null, '', 'index.php' + (qs ? '?' + qs : ''));
    _zone.querySelectorAll('.rv').forEach(el => el.classList.add('in'));
    syncControls(params);
    bindSearch();
  } catch {} finally { _zone.style.opacity = ''; }
}

document.addEventListener('submit', e => {
  if (e.target.id !== 'filter-form') return;
  e.preventDefault();
  const s = e.submitter;
  refreshFeed(s && s.name ? { [s.name]: s.value } : null);
});

document.addEventListener('change', e => {
  const t = e.target;
  if (!e.isTrusted || !t.classList) return;
  if ((t.classList.contains('loccounty') || t.classList.contains('locarea'))
      && t.closest('#filter-form')) refreshFeed();
});

document.addEventListener('click', e => {
  const a = e.target.closest && e.target.closest('.pager a');
  if (!a || a.classList.contains('dis')) return;
  e.preventDefault();
  fetch(a.href + (a.href.includes('?') ? '&' : '?') + 'partial=1')
    .then(r => r.text()).then(async html => {
      _zone.innerHTML = html;
      history.replaceState(null, '', a.href);
      _zone.querySelectorAll('.rv').forEach(el => el.classList.add('in'));
      bindSearch();
      _zone.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }).catch(() => location.href = a.href);
});
</script>
<?php bottom_nav('discover'); site_footer(); ?>
