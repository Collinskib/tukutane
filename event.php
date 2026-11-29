<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$id = (int) ($_GET['id'] ?? 0);
$ev = find_gathering($id);
if (!$ev) {
    http_response_code(404);
    page_head('Not found'); site_header();
    echo '<main><div class="empty"><span class="big">🗺️</span><p>That event doesn\'t exist or was removed.</p><a class="primary btn" href="index.php">Back to Discover</a></div></main>';
    bottom_nav(); site_footer(); exit;
}

// invite-only gate: only creator/invitees/admins may view
$uid = user_id();
$myInvite = null;
if ($ev['invite_only'] && !$ev['mine'] && !is_admin()) {
    $stmt = db()->prepare('SELECT status FROM invites WHERE gathering_id = :g AND user_id = :u');
    $stmt->execute([':g' => $id, ':u' => $uid]);
    $myInvite = $stmt->fetchColumn();
    if (!$myInvite || $myInvite === 'declined') {
        page_head('Private event'); site_header();
        echo '<main><div class="empty"><span class="big">🔒</span><p>This event is invite-only.</p><a class="primary btn" href="index.php">Back to Discover</a></div></main>';
        bottom_nav(); site_footer(); exit;
    }
}

[$emoji, $ribbon] = categories()[$ev['category']] ?? ['📅', '#e4e6db'];
$host   = $ev['creator_id'] ? find_user((int) $ev['creator_id']) : null;
$going  = going_count($ev);
$full   = $ev['capacity'] !== null && $going >= (int) $ev['capacity'];
$wl     = user() ? waitlist_status($id, user_id()) : null;
$attendees = attendees_of($id);
$related = array_filter(
    gatherings(['interest' => $ev['category'], 'per' => 4, 'sort' => 'soon']),
    fn($r) => (int) $r['id'] !== $id
);
$shareUrl = absolute_url('event.php?id=' . $id);

page_head($ev['title']);
site_header('discover');
?>
<main class="ev-wrap">
  <div class="ev-cover rv in<?= $ev['cover'] ? '' : ' nocov' ?>" <?= $ev['cover'] ? '' : 'style="background-color:' . e($ribbon) . '"' ?>>
    <?php if ($ev['cover']): ?><img src="<?= img_url($ev['cover'], 800) ?>" alt="" decoding="async"><?php endif; ?>
    <div class="grad"></div>
    <div class="cap">
      <small><?= e($ev['category']) ?> <?= $emoji ?><?= $ev['invite_only'] ? ' · 🔒 Invite only' : '' ?><?= $ev['series_id'] ? ' · 🔁 ' . e(ucfirst($ev['series_freq'] ?? 'series')) : '' ?></small>
      <h1><?= e($ev['title']) ?></h1>
    </div>
  </div>

  <div class="ev-meta rv" style="--d:80ms">
    <div class="m"><b>When</b><?= e(when($ev['event_at'])) ?></div>
    <div class="m"><b>Where</b><?php if ($ev['venue_id']): ?><a href="venue.php?id=<?= (int) $ev['venue_id'] ?>" style="color:inherit"><?= e($ev['venue']) ?></a><?php else: ?><?= e($ev['venue']) ?><?php endif; ?>, <?= e(place_label($ev)) ?></div>
    <div class="m"><b>Cost</b><?= e(price((int) $ev['cost'])) ?></div>
    <div class="m"><b>Going</b><?= $going ?><?= $ev['capacity'] ? ' / ' . (int) $ev['capacity'] : '' ?></div>
  </div>

  <?php if ($ev['venue_id'] && ($evVenue = venue_get((int) $ev['venue_id'])) && $evVenue['creator_id']
          && (int) $evVenue['creator_id'] === user_id() && (int) $ev['creator_id'] !== user_id()): ?>
  <div class="card rv" style="--d:120ms;padding:13px 16px;display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap">
    <span style="font-size:14px">🏪 This plan is at your business <b><?= e($evVenue['name']) ?></b></span>
    <form method="post" action="venue-plan.php"
          onsubmit="return confirm('Decline this plan at your business? The host will be asked to pick another venue.')">
      <?= csrf_field() ?><input type="hidden" name="g" value="<?= (int) $id ?>">
      <input type="hidden" name="back" value="<?= e('event.php?id=' . $id) ?>">
      <button class="btn-mini warn" type="submit">Decline plan</button>
    </form>
  </div>
  <?php endif; ?>

  <p class="rv" style="--d:140ms;color:var(--ink-soft);font-size:17px;line-height:1.55"><?= nl2br(e($ev['description'])) ?></p>

  <?php if (!empty($ev['series_id'])):
      $sib = db()->prepare('SELECT id, event_at FROM gatherings WHERE series_id = :s AND id != :i AND status = "active" AND event_at >= NOW() ORDER BY event_at LIMIT 8');
      $sib->execute([':s' => $ev['series_id'], ':i' => $id]);
      $others = $sib->fetchAll(PDO::FETCH_ASSOC);
      if ($others): ?>
  <p class="rv" style="--d:160ms;color:var(--ink-soft)">🔁 Also coming up:
    <?php foreach ($others as $o): ?><a href="event.php?id=<?= (int) $o['id'] ?>" style="white-space:nowrap"><?= e(date('D j M', strtotime($o['event_at']))) ?></a> · <?php endforeach; ?></p>
  <?php endif; endif; ?>

  <div class="hostcard rv" style="--d:180ms">
    <?= avatar_html($host) ?>
    <div class="who">
      <b><?= e($host['name'] ?? 'Nipange member') ?></b>
      <small> · Host<?= place_label($host ?: []) ? ' · ' . e(place_label($host ?: [])) : '' ?></small>
    </div>
    <?php if ($host && (int) $host['id'] !== $uid): ?>
    <a class="btn-mini" href="user.php?id=<?= (int) $host['id'] ?>">View profile</a>
    <?php endif; ?>
  </div>

  <?php if ($ev['status'] === 'cancelled'): ?>
    <p class="rv status-pill warn" style="--d:200ms">This event was cancelled by the host.</p>
  <?php endif; ?>

  <div class="share-row rv" style="--d:220ms">
    <?php if ($ev['mine']): ?>
      <a class="btn-mini solid" href="edit.php?id=<?= $id ?>">Edit event</a>
    <?php elseif ($ev['status'] !== 'cancelled'): ?>
      <?php if (user()): ?>
        <?php if ($ev['invite_only'] && $myInvite === 'pending'): ?>
        <form method="post" action="rsvp.php" style="display:inline">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= $id ?>">
          <input type="hidden" name="back" value="event.php?id=<?= $id ?>">
          <input type="hidden" name="action" value="accept_invite">
          <button class="primary" type="submit">Accept invitation</button>
        </form>
        <form method="post" action="rsvp.php" style="display:inline">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= $id ?>">
          <input type="hidden" name="back" value="event.php?id=<?= $id ?>">
          <input type="hidden" name="action" value="decline_invite">
          <button class="btn-ghost" type="submit">Decline</button>
        </form>
        <?php else: ?>
          <?php if ($wl && $wl['status'] === 'offered'): ?>
          <form method="post" action="rsvp.php" style="display:inline">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <input type="hidden" name="back" value="event.php?id=<?= $id ?>">
            <input type="hidden" name="action" value="claim">
            <button class="primary" type="submit">Claim your spot</button>
          </form>
          <form method="post" action="rsvp.php" style="display:inline">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <input type="hidden" name="back" value="event.php?id=<?= $id ?>">
            <input type="hidden" name="action" value="decline_offer">
            <button class="btn-ghost" type="submit">Pass</button>
          </form>
          <small style="display:block;width:100%;color:var(--ink-soft)">🎉 A spot opened for you — claim within 2 hours.</small>
          <?php elseif ($wl && $wl['status'] === 'waiting'): ?>
          <button class="primary" type="submit" disabled>On the waitlist</button>
          <form method="post" action="rsvp.php" style="display:inline">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <input type="hidden" name="back" value="event.php?id=<?= $id ?>">
            <input type="hidden" name="action" value="unwaitlist">
            <button class="btn-ghost" type="submit">Leave waitlist</button>
          </form>
          <?php else: ?>
          <form method="post" action="rsvp.php" style="display:inline">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <input type="hidden" name="back" value="event.php?id=<?= $id ?>">
            <input type="hidden" name="action" value="<?= $ev['joined'] ? 'cancel' : ($full ? 'waitlist' : 'join') ?>">
            <button class="primary" type="submit">
              <?= $ev['joined'] ? 'Cancel RSVP' : ($full ? 'Join waitlist' : 'Join event') ?></button>
          </form>
          <?php endif; ?>
        <?php endif; ?>
        <form method="post" action="save.php" data-ajax data-swap-label style="display:inline">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= $id ?>">
          <button class="btn-ghost" type="submit"><?= $ev['saved'] ? '★ Saved' : '☆ Save' ?></button>
        </form>
      <?php else: ?>
        <a class="primary btn" href="auth.php?next=<?= urlencode('event.php?id=' . $id) ?>">Join event</a>
      <?php endif; ?>
    <?php endif; ?>
    <a class="btn-ghost" href="<?= e(whatsapp_share($ev['title'], $shareUrl)) ?>" target="_blank" rel="noopener">Share on WhatsApp</a>
    <?php if (user() && !$ev['mine']): ?>
    <button class="btn-ghost" type="button" data-dialog="#reportdlg">Report</button>
    <?php endif; ?>
  </div>

  <?php if ($attendees): ?>
  <section class="rv" style="--d:260ms">
    <h3 style="font-family:var(--serif);font-weight:400">Who's going (<?= count($attendees) ?>)</h3>
    <div class="attendees">
      <?php foreach (array_slice($attendees, 0, 14) as $j => $a): ?>
      <span class="rv" style="--d:<?= $j * 40 ?>ms"><?= $a['user_id']
          ? '<a href="user.php?id=' . (int) $a['user_id'] . '">' . avatar_html($a) . '</a>'
          : avatar_html($a) ?></span>
      <?php endforeach; ?>
      <?php if (count($attendees) > 14): ?><span class="more">+<?= count($attendees) - 14 ?> more</span><?php endif; ?>
    </div>
  </section>
  <?php endif; ?>

  <?php if (user() && can_event_chat($ev, $uid)): ?>
  <section class="rv echat" id="chat" style="--d:280ms">
    <div class="chat-head" id="ehead">
      <h3>Group chat</h3>
      <small>host + everyone going</small>
      <button class="btn-mini" id="chatmute" type="button"><?= event_chat_muted($id, $uid) ? 'Unmute' : 'Mute' ?></button>
    </div>
    <div class="selbar" id="eselbar" hidden>
      <button type="button" class="icon-btn" id="eselcancel" aria-label="Cancel selection">✕</button>
      <b id="eselcount">0 selected</b>
      <button type="button" class="icon-btn" id="eselreply" hidden title="Reply">↩</button>
      <button type="button" class="icon-btn" id="eselpin" hidden title="Pin">📌</button>
      <button type="button" class="icon-btn" id="eseledit" hidden title="Edit">✏️</button>
      <button type="button" class="icon-btn" id="eselrep" hidden title="Report">⚑</button>
      <button type="button" class="icon-btn" id="eseldel" title="Delete">🗑</button>
    </div>
    <div class="pinbar" id="pinbar" hidden></div>
    <div class="msgs emsgs" id="emsgs" data-g="<?= $id ?>"><div class="empty" style="margin:auto"><p>Say hi to the group 👋</p></div></div>
    <?php if ($ev['status'] !== 'cancelled'): ?>
    <form class="composer" id="ecomposer">
      <?= csrf_field() ?>
      <button type="button" class="icon-btn" data-pop-btn="#emojipop" title="Add an emoji" aria-label="Emoji">😊</button>
      <span class="attach-chip" id="eeditchip" hidden>✏️ Editing message <button type="button" id="eeditcancel" title="Cancel edit">✕</button></span>
      <span class="attach-chip" id="ereplychip" hidden>↩ <span id="ereplytxt"></span> <button type="button" id="ereplycancel" title="Cancel reply">✕</button></span>
      <input name="body" id="emsg" autocomplete="off" maxlength="1000" placeholder="Message the group…" required>
      <button type="submit">Send</button>
      <?php emoji_picker('#emsg'); ?>
    </form>
    <?php endif; ?>
  </section>
  <script>
  (function(){
    var box=document.getElementById('emsgs'),G=<?= $id ?>,UID=<?= $uid ?>,last=0;
    var pinbar=document.getElementById('pinbar'),muteBtn=document.getElementById('chatmute');
    var csrf='<?= csrf_token() ?>',isHost=false;
    var echat=document.getElementById('chat');
    function esc(s){var d=document.createElement('div');d.textContent=s;return d.innerHTML.replace(/\n/g,'<br>');}
    function quoteHtml(r){
      if(!r)return '';
      var nm=r.mine?'You':(r.name||'');
      var txt=r.deleted?'🚫 deleted':(r.body||'…');
      return '<span class="msg-quote" data-rid="'+r.id+'"><b>'+esc(nm)+'</b><i>'+esc(txt)+'</i></span>';
    }
    function add(m){
      var e=box.querySelector('.empty');if(e)e.remove();
      var b=document.createElement('div');var mine=m.sender_id===UID;
      b.className='bubble '+(mine?'me':'them')+(m.pinned?' pinned':'')+(m.deleted?' deleted':'');
      b.dataset.mid=m.id;
      var h='<input type="checkbox" class="selcheck" tabindex="-1" aria-label="Select message">';
      h+='<div class="msgmenu"><button type="button" class="msg-op" aria-label="Message options" title="Options">⋮</button>'
        +'<div class="msgops" hidden><button type="button" data-sel-msg>✓ Select</button></div></div>';
      if(m.deleted){
        h+='<span class="msg-del">🚫 This message was deleted</span><small>'+m.time+'</small>';
      }else{
        if(!mine)h+='<b class="esender">'+esc(m.sender_name)+(m.host?' <span class="orgtag">Event organizer</span>':'')+'</b>';
        else if(m.host)h+='<b class="esender">You <span class="orgtag">Event organizer</span></b>';
        h+=quoteHtml(m.reply);
        h+='<span class="msg-text">'+esc(m.body)+'</span><small>'+m.time;
        if(m.edited)h+='<em class="edited-mark">edited</em>';
        if(m.pinned)h+=' 📌';
        if(!mine)h+='<button class="msg-flag" type="button" data-dialog="#msgreportdlg" data-report-msg="'+m.id+'" title="Report this message">⚑</button>';
        h+='</small>';
      }
      b.innerHTML=h;
      box.appendChild(b);
    }
    function applyDeleted(bub){
      if(bub.classList.contains('deleted'))return;
      var t=bub.querySelector('small');t=t?t.innerText:'';
      bub.classList.add('deleted');
      bub.innerHTML='<input type="checkbox" class="selcheck" tabindex="-1" aria-label="Select message"><span class="msg-del">🚫 This message was deleted</span><small>'+esc(t.trim())+'</small>';
    }
    function applyEdit(bub,body){
      var t=bub.querySelector('.msg-text');if(t)t.innerHTML=esc(body);
      var sm=bub.querySelector('small');
      if(sm&&!sm.querySelector('.edited-mark'))sm.insertAdjacentHTML('afterbegin','<em class="edited-mark">edited</em>');
    }
    function renderPin(p){
      if(p){pinbar.hidden=false;pinbar.innerHTML='📌 <b>'+esc(p.sender_name)+'</b>: '+esc(p.body);}
      else pinbar.hidden=true;
    }
    // selection mode — same contract as the DM thread
    var selSet={},selBar=document.getElementById('eselbar'),selCount=document.getElementById('eselcount'),
        selReplyBtn=document.getElementById('eselreply'),selPinBtn=document.getElementById('eselpin'),
        selEditBtn=document.getElementById('eseledit'),selRepBtn=document.getElementById('eselrep');
    function selIds(){return Object.keys(selSet);}
    function updateSel(){
      var ids=selIds(),on=ids.length>0;
      selBar.hidden=!on;
      document.getElementById('ehead').style.display=on?'none':'';
      echat.classList.toggle('selmode',on);
      box.querySelectorAll('.bubble').forEach(function(b){
        b.classList.toggle('sel',!!selSet[b.dataset.mid]);
        var c=b.querySelector('.selcheck');if(c)c.checked=!!selSet[b.dataset.mid];
      });
      selCount.textContent=ids.length+' selected';
      var editable=false,replyable=false,reportable=false,pinnable=false;
      if(ids.length===1){
        var b=box.querySelector('.bubble[data-mid="'+ids[0]+'"]');
        replyable=!!(b&&!b.classList.contains('deleted'));
        reportable=!!(b&&!b.classList.contains('me'));
        editable=!!(b&&b.classList.contains('me')&&!b.classList.contains('deleted'));
        pinnable=!!(isHost&&b&&!b.classList.contains('deleted'));
      }
      selEditBtn.hidden=!editable;selReplyBtn.hidden=!replyable;
      selRepBtn.hidden=!reportable;selPinBtn.hidden=!pinnable;
    }
    function exitSel(){selSet={};updateSel();}
    document.getElementById('eselcancel').addEventListener('click',exitSel);
    var editId=0,replyTo=0,
        editChip=document.getElementById('eeditchip'),replyChip=document.getElementById('ereplychip'),
        replyTxt=document.getElementById('ereplytxt');
    function clearEdit(){editId=0;if(editChip)editChip.hidden=true;}
    function clearReply(){replyTo=0;if(replyChip)replyChip.hidden=true;}
    document.getElementById('eeditcancel').addEventListener('click',function(){clearEdit();document.getElementById('emsg').value='';});
    document.getElementById('ereplycancel').addEventListener('click',clearReply);
    selEditBtn.addEventListener('click',function(){
      var b=box.querySelector('.bubble[data-mid="'+selIds()[0]+'"]');if(!b)return;
      var t=b.querySelector('.msg-text');editId=+b.dataset.mid;
      document.getElementById('emsg').value=t?t.innerText:'';
      if(editChip)editChip.hidden=false;clearReply();
      exitSel();document.getElementById('emsg').focus();
    });
    selReplyBtn.addEventListener('click',function(){
      var b=box.querySelector('.bubble[data-mid="'+selIds()[0]+'"]');if(!b)return;
      replyTo=+b.dataset.mid;
      var who=b.classList.contains('me')?'You':(b.querySelector('.esender')?b.querySelector('.esender').innerText:'');
      var snip=b.classList.contains('deleted')?'🚫 deleted':(b.querySelector('.msg-text')?b.querySelector('.msg-text').innerText:'…');
      replyTxt.textContent=who+': '+snip.slice(0,80);
      if(replyChip)replyChip.hidden=false;clearEdit();
      exitSel();document.getElementById('emsg').focus();
    });
    selRepBtn.addEventListener('click',function(){
      rep.value=selIds()[0]||0;exitSel();
      document.getElementById('msgreportdlg').showModal();
    });
    selPinBtn.addEventListener('click',function(){
      var b=box.querySelector('.bubble[data-mid="'+selIds()[0]+'"]');if(!b)return;
      var fd=new FormData();fd.append('csrf',csrf);fd.append('g',G);
      fd.append('do',b.classList.contains('pinned')?'unpin':'pin');fd.append('mid',b.dataset.mid);
      exitSel();
      fetch('/api/event_chat.php',{method:'POST',body:fd}).then(function(){poll();});
    });
    document.getElementById('eseldel').addEventListener('click',function(){
      var ids=selIds();
      var allDel=ids.length>0&&ids.every(function(mid){
        var b=box.querySelector('.bubble[data-mid="'+mid+'"]');
        return b&&(b.classList.contains('me')||isHost)&&!b.classList.contains('deleted');
      });
      document.getElementById('edelcount').textContent=ids.length+' message'+(ids.length===1?'':'s');
      document.getElementById('edelall').hidden=!allDel;
      document.getElementById('edeldlg').showModal();
    });
    function doDel(forWhom){
      var ids=selIds(),fd=new FormData();
      fd.append('csrf',csrf);fd.append('g',G);fd.append('do','delete');
      fd.append('for',forWhom);fd.append('ids',ids.join(','));
      fetch('/api/event_chat.php',{method:'POST',body:fd})
        .then(function(r){return r.json()})
        .then(function(j){
          if(j.ok){
            (j.hidden||[]).forEach(function(mid){
              var b=box.querySelector('.bubble[data-mid="'+mid+'"]');if(b)b.remove();
            });
            (j.deleted||[]).forEach(function(mid){
              var b=box.querySelector('.bubble[data-mid="'+mid+'"]');if(b)applyDeleted(b);
            });
            document.getElementById('edeldlg').close();exitSel();
          } else if(j.error)toast(j.error,true);
        })
        .catch(function(){toast('Could not delete — try again',true);});
    }
    document.getElementById('edelforme').addEventListener('click',function(){doDel('me');});
    document.getElementById('edelall').addEventListener('click',function(){doDel('everyone');});
    function poll(){
      if(document.hidden)return;
      fetch('/api/event_chat.php?g='+G+'&after='+last,{headers:{'X-Requested-With':'fetch'}})
        .then(function(r){return r.json()})
        .then(function(j){
          if(j.error)return;
          isHost=!!j.host;
          renderPin(j.pinned);
          muteBtn.textContent=j.muted?'Unmute':'Mute';
          (j.messages||[]).forEach(function(m){if(+m.id>last){last=+m.id;add(m);}});
          if(j.messages&&j.messages.length)box.scrollTop=box.scrollHeight;
          if(j.updates)box.querySelectorAll('.bubble[data-mid]').forEach(function(b){
            var u=j.updates[b.dataset.mid];if(!u)return;
            if(u.deleted){applyDeleted(b);return;}
            var t=b.querySelector('.msg-text');
            if(u.edited||u.body!==(t?t.innerText:''))applyEdit(b,u.body);
          });
        }).catch(function(){});
    }
    poll();setInterval(poll,5000);
    muteBtn.addEventListener('click',function(){
      var fd=new FormData();fd.append('csrf',csrf);fd.append('g',G);fd.append('do',muteBtn.textContent==='Mute'?'mute':'unmute');
      fetch('/api/event_chat.php',{method:'POST',body:fd}).then(function(r){return r.json()}).then(function(j){if(j.ok)muteBtn.textContent=muteBtn.textContent==='Mute'?'Unmute':'Mute';});
    });
    var rep=document.getElementById('erepmsgid');
    box.addEventListener('click',function(ev){
      // tap a quote → jump to the original bubble
      var q=ev.target.closest('.msg-quote');
      if(q){
        var orig=box.querySelector('.bubble[data-mid="'+q.dataset.rid+'"]');
        if(orig){orig.scrollIntoView({block:'center',behavior:'smooth'});
          orig.classList.add('flash');setTimeout(function(){orig.classList.remove('flash');},900);}
        return;
      }
      var fl=ev.target.closest('[data-report-msg]');if(fl){rep.value=fl.getAttribute('data-report-msg');return;}
      var sBtn=ev.target.closest('[data-sel-msg]');
      if(sBtn){
        var bub=ev.target.closest('.bubble');
        ev.target.closest('.msgops').hidden=true;
        if(bub){selSet={};selSet[bub.dataset.mid]=1;updateSel();}
        return;
      }
      var chk=ev.target.closest('.selcheck');
      if(chk){
        var cb=ev.target.closest('.bubble');if(!cb)return;
        if(selSet[cb.dataset.mid])delete selSet[cb.dataset.mid];else selSet[cb.dataset.mid]=1;
        updateSel();return;
      }
      // in selection mode a plain click on the bubble toggles it
      if(selBar.hidden)return;
      if(ev.target.closest('a,button,audio,video,img,.msgmenu'))return;
      var tb=ev.target.closest('.bubble');
      if(!tb||!tb.dataset.mid)return;
      if(selSet[tb.dataset.mid])delete selSet[tb.dataset.mid];else selSet[tb.dataset.mid]=1;
      updateSel();
    });
    // ⋮ menu open/close (delegated, one menu at a time)
    document.addEventListener('click',function(ev){
      var op=ev.target.closest('.msg-op');
      if(op){
        var m=op.parentElement.querySelector('.msgops');
        var was=m.hidden;
        document.querySelectorAll('.msgops').forEach(function(x){x.hidden=true;});
        m.hidden=!was;return;
      }
      if(!ev.target.closest('.msgmenu'))document.querySelectorAll('.msgops').forEach(function(x){x.hidden=true;});
    });
    var comp=document.getElementById('ecomposer');
    if(comp)comp.addEventListener('submit',function(ev){
      ev.preventDefault();
      var inp=document.getElementById('emsg'),body=inp.value.trim();if(!body)return;
      if(editId){
        var efd=new FormData();efd.append('csrf',csrf);efd.append('g',G);
        efd.append('do','edit');efd.append('mid',editId);efd.append('body',body);
        var eb=body,eid=editId;
        fetch('/api/event_chat.php',{method:'POST',body:efd})
          .then(function(r){return r.json()})
          .then(function(j){
            if(j.ok){var b=box.querySelector('.bubble[data-mid="'+eid+'"]');if(b)applyEdit(b,eb);
              clearEdit();inp.value='';inp.focus();}
            else if(j.error)toast(j.error,true);
          })
          .catch(function(){toast('Could not edit — try again',true);});
        return;
      }
      var fd=new FormData(comp);fd.append('do','send');fd.append('g',G);
      if(replyTo)fd.append('reply_to',replyTo);
      fetch('/api/event_chat.php',{method:'POST',body:fd})
        .then(function(r){return r.json()})
        .then(function(j){if(j.ok&&j.message){add(j.message);last=Math.max(last,+j.message.id);inp.value='';clearReply();inp.focus();box.scrollTop=box.scrollHeight;}else if(j.error)toast(j.error,true);})
        .catch(function(){toast('Could not send — try again',true);});
    });
  })();
  </script>
  <?php endif; ?>

  <?php if ($related): ?>
  <section class="related rv" style="--d:300ms">
    <h3>More <?= e($ev['category']) ?> events</h3>
    <div class="grid" style="grid-template-columns:repeat(auto-fill,minmax(220px,1fr))">
      <?php foreach (array_slice($related, 0, 3) as $j => $r):
        [, $rc] = categories()[$r['category']] ?? ['', '#e4e6db']; ?>
      <article class="card rv" style="--d:<?= $j * 60 ?>ms">
        <div class="ribbon" style="background:<?= e($rc) ?>"><span><?= e($r['category']) ?></span><span><?= e((categories()[$r['category']] ?? ['📅'])[0]) ?></span></div>
        <div class="body">
          <h3><a href="event.php?id=<?= (int) $r['id'] ?>" style="color:inherit;text-decoration:none"><?= e($r['title']) ?></a></h3>
          <p><?= e(when($r['event_at'])) ?></p>
          <p><?= e(place_label($r)) ?> · <?= e(price((int) $r['cost'])) ?></p>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>
</main>

<?php if (user() && can_event_chat($ev, $uid)): ?>
<dialog id="edeldlg">
  <h3>Delete <span id="edelcount">1 message</span>?</h3>
  <div class="actions" style="margin-top:14px">
    <button type="button" class="btn-ghost" id="edelforme">Delete for me</button>
    <button type="button" class="btn-danger" id="edelall">Delete for everyone</button>
    <button type="button" class="btn-ghost" data-close>Cancel</button>
  </div>
</dialog>
<dialog id="msgreportdlg">
  <form method="post" action="report.php">
    <h3>Report this message</h3>
    <?= csrf_field() ?>
    <input type="hidden" name="type" value="event_message">
    <input type="hidden" name="id" id="erepmsgid" value="0">
    <input type="hidden" name="back" value="event.php?id=<?= $id ?>#chat">
    <div class="field"><label>What's wrong?</label>
      <textarea name="reason" required maxlength="300" rows="3" placeholder="Harassment, spam, unsafe…"></textarea></div>
    <div class="actions">
      <button type="button" class="btn-ghost" data-close>Cancel</button>
      <button class="btn-danger" type="submit">Send report</button>
    </div>
  </form>
</dialog>
<?php endif; ?>

<?php if (user() && !$ev['mine']): ?>
<dialog id="reportdlg">
  <form method="post" action="report.php">
    <h3>Report this event</h3>
    <?= csrf_field() ?>
    <input type="hidden" name="type" value="gathering">
    <input type="hidden" name="id" value="<?= $id ?>">
    <input type="hidden" name="back" value="event.php?id=<?= $id ?>">
    <div class="field"><label>What's wrong?</label>
      <textarea name="reason" required maxlength="300" rows="3" placeholder="Spam, unsafe, wrong details…"></textarea></div>
    <div class="actions">
      <button type="button" class="btn-ghost" data-close>Cancel</button>
      <button class="btn-danger" type="submit">Send report</button>
    </div>
  </form>
</dialog>
<?php endif; ?>

<?php bottom_nav('discover'); site_footer(); ?>
