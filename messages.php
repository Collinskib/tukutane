<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
require_login('messages.php');

$uid  = user_id();
$conv = null;
$other = null;

// ?to=N → open/create conversation with that friend
if (!empty($_GET['to'])) {
    $to = (int) $_GET['to'];
    $rel = friendship($uid, $to);
    if ((!$rel || $rel['status'] !== 'accepted') && !is_business_owner($to)) {
        flash('You can only message friends.', 'err');
        redirect('user.php?id=' . $to);
    }
    if (is_blocked($uid, $to)) {
        flash('That conversation is unavailable.', 'err');
        redirect('friends.php');
    }
    $conv  = get_conversation($uid, $to);
    $other = find_user($to);
} elseif (!empty($_GET['c'])) {
    $conv = conversation_for((int) $_GET['c'], $uid);
    if ($conv) {
        $other = find_user((int) ($conv['user_one'] === $uid ? $conv['user_two'] : $conv['user_one']));
        if ($other && is_blocked($uid, (int) $other['id'])) {
            flash('That conversation is unavailable.', 'err');
            redirect('messages.php');
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $conv) {
    csrf_verify();
    if (in_array($_POST['do'] ?? '', ['mute', 'unmute'], true)) {
        set_conversation_muted((int) $conv['id'], $uid, $_POST['do'] === 'mute');
        flash($_POST['do'] === 'mute' ? 'Conversation muted.' : 'Conversation unmuted.');
    }
    redirect('messages.php?c=' . (int) $conv['id']);
}

$tab   = ($_GET['tab'] ?? '') === 'groups' ? 'groups' : 'chats';
$convs = my_conversations($uid);
$eventChats = my_event_chats($uid);
if ($conv) mark_conversation_read((int) $conv['id'], $uid);
$messages = $conv ? messages_since((int) $conv['id'], 0, 80, $uid) : [];
$convMuted = $conv ? conversation_muted((int) $conv['id'], $uid) : false;

page_head($other ? 'Chat with ' . $other['name'] : 'Messages', '', 'chatpage');
site_header();
?>
<main>
<h2 style="margin-top:6px">Messages</h2>
<div class="tabs" style="border:0;margin:0 0 14px;display:inline-flex">
  <a href="messages.php" class="<?= $tab === 'chats' ? 'active' : '' ?>">Chats</a>
  <a href="messages.php?tab=groups" class="<?= $tab === 'groups' ? 'active' : '' ?>">Groups</a>
</div>
<?php if ($tab === 'groups'): ?>
<div class="conv-list" style="width:100%;border-right:0">
  <?php if (!$eventChats): ?>
  <div class="empty" style="margin:40px auto"><span class="big">👥</span>
    <p>No group chats yet — join an event and its chat appears here.</p>
    <a class="primary btn" href="index.php">Browse events</a></div>
  <?php endif; ?>
  <?php foreach ($eventChats as $g): ?>
  <a href="event.php?id=<?= (int) $g['id'] ?>#chat">
    <span class="avatar ph" aria-label="<?= e($g['title']) ?>">🎉</span>
    <span class="who"><b><?= e($g['title']) ?></b>
      <small><?= (int) $g['creator_id'] === $uid ? 'You host · ' : '' ?><?= e($g['last_msg'] ? mb_strimwidth($g['last_msg'], 0, 40, '…') : 'Event ' . date('j M', strtotime((string) $g['event_at']) ?: time())) ?></small></span>
    <?php if ($g['unread']): ?><span class="unread"><?= (int) $g['unread'] ?></span><?php endif; ?>
    <?php if ($g['muted']): ?><small title="Muted">🔇</small><?php endif; ?>
  </a>
  <?php endforeach; ?>
</div>
<?php else: ?>
<div class="chat-layout <?= $conv && $other ? 'open' : '' ?>" <?php if (!$convs && !$conv) echo 'style="display:block"'; ?>>
  <?php if ($convs || $conv): ?>
  <div class="conv-list" id="convlist">
    <?php foreach ($convs as $c): ?>
    <a href="messages.php?c=<?= (int) $c['id'] ?>" class="<?= $conv && (int) $conv['id'] === (int) $c['id'] ? 'on' : '' ?>">
      <?= avatar_html(['name' => $c['other_name'], 'photo' => $c['other_photo']]) ?>
      <span class="who"><b><?= e($c['other_name']) ?></b>
        <small><?= e(mb_strimwidth((string) ($c['last_msg'] ?? 'Say hello 👋'), 0, 40, '…')) ?></small></span>
      <?php if ($c['unread']): ?><span class="unread"><?= (int) $c['unread'] ?></span><?php endif; ?>
      <?php if ($c['muted']): ?><small title="Muted">🔇</small><?php endif; ?>
    </a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <?php if ($conv && $other): ?>
  <div class="thread" data-conv="<?= (int) $conv['id'] ?>">
    <div class="thread-head">
      <a class="back" href="messages.php" aria-label="Back to chats">‹</a>
      <?= avatar_html($other) ?>
      <div class="who"><b><?= e($other['name']) ?></b><small id="presence" class="presence"><?= e(last_seen_label($other['last_seen_at'] ?? null)) ?></small><?php if ($convMuted): ?><small>🔇 muted</small><?php endif; ?></div>
      <form method="post" style="display:inline"><?= csrf_field() ?>
        <input type="hidden" name="do" value="<?= $convMuted ? 'unmute' : 'mute' ?>">
        <button class="btn-mini" type="submit"><?= $convMuted ? 'Unmute' : 'Mute' ?></button></form>
      <button class="btn-mini" type="button" data-dialog="#reportdlg" id="headreport">Report</button>
      <form method="post" action="friend.php" style="display:inline"
            onsubmit="return confirm('Block <?= e($other['name']) ?>? You won\\'t see or message each other.')"><?= csrf_field() ?>
        <input type="hidden" name="uid" value="<?= (int) $other['id'] ?>"><input type="hidden" name="do" value="block">
        <button class="btn-mini" type="submit" title="Block">🚫</button></form>
      <a class="btn-mini" href="user.php?id=<?= (int) $other['id'] ?>">Profile</a>
    </div>
    <div class="selbar" id="selbar" hidden>
      <button type="button" class="icon-btn" id="selcancel" aria-label="Cancel selection">✕</button>
      <b id="selcount">0 selected</b>
      <button type="button" class="icon-btn" id="selreply" hidden title="Reply">↩</button>
      <button type="button" class="icon-btn" id="seledit" hidden title="Edit">✏️</button>
      <button type="button" class="icon-btn" id="selrep" hidden title="Report">⚑</button>
      <button type="button" class="icon-btn" id="seldel" title="Delete">🗑</button>
    </div>
    <div class="msgs" id="msgs" data-last="<?= $messages ? (int) end($messages)['id'] : 0 ?>">
      <?php foreach ($messages as $m): ?>
      <?php $mMine = (int) $m['sender_id'] === $uid; $mDel = !empty($m['deleted_at'] ?? null); ?>
      <div class="bubble <?= $mMine ? 'me' : 'them' ?><?= $mDel ? ' deleted' : '' ?>" data-mid="<?= (int) $m['id'] ?>">
        <input type="checkbox" class="selcheck" tabindex="-1" aria-label="Select message">
        <div class="msgmenu"><button type="button" class="msg-op" aria-label="Message options" title="Options">⋮</button>
          <div class="msgops" hidden>
            <button type="button" data-sel-msg>✓ Select</button>
          </div>
        </div>
        <?php if ($mDel): ?>
          <span class="msg-del">🚫 This message was deleted</span>
          <small><?= e(date('g:i A', strtotime((string) $m['created_at']) ?: time())) ?></small>
        <?php else: ?>
        <?php if ($m['view_once'] && $m['attachment']): ?>
          <?php
            $voIcon = match ($m['attachment_kind']) { 'audio' => '🎤 voice note', 'video' => '🎬 video', default => '📷 photo' };
            $voLabel = 'View once ' . $voIcon;
            $voOpened = !empty($m['consumed_at']);
            $voMine = (int) $m['sender_id'] === $uid;
          ?>
          <?php if ($voOpened): ?><span class="attach-once opened">✓ <?= e($voLabel) ?> — opened</span>
          <?php elseif ($voMine): ?><span class="attach-once">🔥 <?= e($voLabel) ?></span>
          <?php else: ?><button type="button" class="attach-once unopened" data-viewonce="<?= (int) $m['id'] ?>" data-kind="<?= e($m['attachment_kind']) ?>">🔥 <?= e($voLabel) ?> — tap to open</button>
          <?php endif; ?>
        <?php elseif ($m['attachment'] && $m['attachment_kind'] === 'image'): ?>
        <a href="uploads/<?= e($m['attachment']) ?>" target="_blank"><img class="attach-img" src="<?= img_url($m['attachment'], 480) ?>" alt="<?= e($m['attachment_name'] ?? 'image') ?>" loading="lazy" decoding="async"></a>
        <?php elseif ($m['attachment'] && $m['attachment_kind'] === 'audio'): ?>
        <audio class="attach-audio" controls preload="metadata" src="uploads/<?= e($m['attachment']) ?>"></audio>
        <?php elseif ($m['attachment'] && $m['attachment_kind'] === 'video'): ?>
        <video class="attach-video" controls preload="metadata" playsinline src="uploads/<?= e($m['attachment']) ?>"></video>
        <?php elseif ($m['attachment']): ?>
        <a class="attach-file" href="uploads/<?= e($m['attachment']) ?>" target="_blank" download="<?= e($m['attachment_name'] ?? 'file') ?>">📄 <?= e($m['attachment_name'] ?? 'attachment') ?></a>
        <?php endif; ?>
        <?php if (!empty($m['reply_to']) && ($m['r_sender'] ?? null) !== null): ?>
        <?php
          $rDel = !empty($m['r_deleted']);
          $rTxt = $rDel ? '🚫 deleted'
            : ((string) ($m['r_body'] ?? '') !== '' ? mb_strimwidth((string) $m['r_body'], 0, 80, '…')
            : match ($m['r_kind'] ?? '') { 'image' => '📷 Photo', 'audio' => '🎤 Voice note', 'video' => '🎬 Video', default => '📄 File' });
        ?>
        <span class="msg-quote" data-rid="<?= (int) $m['reply_to'] ?>">
          <b><?= e((int) $m['r_sender'] === $uid ? 'You' : ($m['r_name'] ?? '')) ?></b>
          <i><?= e($rTxt) ?></i>
        </span>
        <?php endif; ?>
        <span class="msg-text"><?= nl2br(e($m['body'])) ?></span><small><?= e(date('g:i A', strtotime((string) $m['created_at']) ?: time())) ?><?php if (!empty($m['edited_at'] ?? null)): ?><em class="edited-mark">edited</em><?php endif; ?><?php if ($mMine): ?><?php $st = !empty($m['read_at']) ? 'read' : (!empty($m['delivered_at'] ?? null) ? 'delivered' : 'sent'); ?><span class="tick <?= $st === 'read' ? 'read' : '' ?>" title="<?= $st ?>"><?= $st === 'sent' ? '✓' : '✓✓' ?></span><?php else: ?><button class="msg-flag" type="button" data-dialog="#reportdlg" data-report-msg="<?= (int) $m['id'] ?>" title="Report this message">⚑</button><?php endif; ?></small>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
      <?php if (!$messages): ?><div class="empty" style="margin:auto"><span class="big">👋</span><p>Say hi to <?= e($other['name']) ?>!</p></div><?php endif; ?>
      <div class="bubble them typing-bubble" id="tind" hidden aria-label="<?= e($other['name']) ?> is typing"><span class="td"></span><span class="td"></span><span class="td"></span></div>
    </div>
    <form class="composer" id="composer" action="/api/messages.php" method="post" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="conv" value="<?= (int) $conv['id'] ?>">
      <input type="file" name="attach" id="attach" hidden
             accept="image/jpeg,image/png,image/webp,.pdf,.doc,.docx,.txt,.csv,.xls,.xlsx,.ppt,.pptx,.zip">
      <button type="button" class="icon-btn" data-pop-btn="#attachpop" title="Attach a photo or file" aria-label="Attach" aria-haspopup="menu">📎</button>
      <button type="button" class="icon-btn" data-pop-btn="#emojipop" title="Add an emoji" aria-label="Emoji" aria-haspopup="dialog">😊</button>
      <button type="button" class="icon-btn" id="micbtn" title="Record a voice note" aria-label="Record a voice note">🎤</button>
      <span class="attach-chip" id="attachchip" hidden></span>
      <span class="attach-prev" id="attachprev" hidden></span>
      <span class="attach-chip" id="editchip" hidden>✏️ Editing message <button type="button" id="editcancel" title="Cancel edit">✕</button></span>
      <span class="attach-chip" id="replychip" hidden>↩ <span id="replytxt"></span> <button type="button" id="replycancel" title="Cancel reply">✕</button></span>
      <label class="once-toggle" id="oncetoggle" hidden><input type="checkbox" name="view_once" value="1"> 🔥 view once</label>
      <input name="body" id="msgbody" autocomplete="off" maxlength="1000" placeholder="Write a message…">
      <button type="submit" id="sendbtn">Send</button>
      <div class="pickpop" id="attachpop" hidden role="menu" aria-label="Attach">
        <button type="button" class="pickitem" data-accept="image/jpeg,image/png,image/webp">🖼️<span>Photo</span></button>
        <button type="button" class="pickitem" data-accept="video/mp4,video/webm,video/quicktime,video/3gpp">🎬<span>Video</span></button>
        <button type="button" class="pickitem" data-accept="audio/mpeg,audio/mp4,audio/x-m4a,audio/ogg,audio/webm,audio/wav,.m4a,.mp3,.aac,.ogg,.opus,.wav">🎵<span>Audio</span></button>
        <button type="button" class="pickitem" data-accept=".pdf,.txt,.csv,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip">📄<span>File</span></button>
      </div>
      <?php emoji_picker('#msgbody'); ?>
    </form>
  </div>
  <?php else: ?>
  <div class="empty" style="margin:auto;min-height:300px">
    <span class="big">💬</span>
    <p>Pick a conversation, or message a friend from <a href="friends.php">Friends</a>.</p>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>
</main>

<?php if ($conv && $other): ?>
<dialog id="reportdlg">
  <form method="post" action="report.php">
    <h3>Report this message</h3>
    <?= csrf_field() ?>
    <input type="hidden" name="type" value="message">
    <input type="hidden" name="id" id="repmsgid" value="0">
    <input type="hidden" name="back" value="messages.php?c=<?= (int) $conv['id'] ?>">
    <div class="field"><label>What's wrong?</label>
      <textarea name="reason" required maxlength="300" rows="3" placeholder="Harassment, spam, unsafe…"></textarea></div>
    <div class="actions">
      <button type="button" class="btn-ghost" data-close>Cancel</button>
      <button class="btn-danger" type="submit">Send report</button>
    </div>
  </form>
</dialog>
<dialog id="deldlg">
  <h3>Delete <span id="delcount">1 message</span>?</h3>
  <div class="actions" style="margin-top:14px">
    <button type="button" class="btn-ghost" id="delforme">Delete for me</button>
    <button type="button" class="btn-danger" id="delall">Delete for everyone</button>
    <button type="button" class="btn-ghost" data-close>Cancel</button>
  </div>
</dialog>
<script>
(function(){
  // keep the thread above the on-screen keyboard: browsers that expose
  // visualViewport tell us how much of the screen the keyboard took
  var vv = window.visualViewport;
  if (vv) {
    var kb = function(){
      document.documentElement.style.setProperty('--kb', Math.max(0, window.innerHeight - vv.height - vv.offsetTop) + 'px');
    };
    vv.addEventListener('resize', kb); vv.addEventListener('scroll', kb); kb();
  }
  var box = document.getElementById('msgs');
  var conv = <?= (int) $conv['id'] ?>;
  var last = +box.dataset.last || 0;
  box.scrollTop = box.scrollHeight;

  function esc(s){var d=document.createElement('div');d.textContent=s;return d.innerHTML.replace(/\n/g,'<br>');}
  function escAttr(s){return esc(s).replace(/"/g,'&quot;');}
  // MediaRecorder webm has no duration header → players show 0:00. Seeking to
  // the end forces the browser to compute the real duration, then snap back.
  function fixAudioDur(el){
    var fix=function(){
      if(!el.paused||isFinite(el.duration)&&el.duration>0)return;
      el.currentTime=1e7;
      el.addEventListener('durationchange',function h(){
        el.removeEventListener('durationchange',h);el.currentTime=0;
      });
    };
    if(el.readyState>=1)fix();else el.addEventListener('loadedmetadata',fix);
  }
  var voLabel = function(k){return 'View once '+(k==='audio'?'🎤 voice note':k==='video'?'🎬 video':'📷 photo');};
  function attachHtml(m){
    if(m.view_once&&m.attachment){
      var mine=m.sender_id==<?= $uid ?>;
      if(m.consumed_at)return '<span class="attach-once opened">✓ '+voLabel(m.attachment_kind)+' — opened</span>';
      if(mine)return '<span class="attach-once">🔥 '+voLabel(m.attachment_kind)+'</span>';
      return '<button type="button" class="attach-once unopened" data-viewonce="'+m.id+'" data-kind="'+m.attachment_kind+'">🔥 '+voLabel(m.attachment_kind)+' — tap to open</button>';
    }
    if(!m.attachment)return '';
    if(m.attachment_kind==='image')
      return '<a href="uploads/'+m.attachment+'" target="_blank"><img class="attach-img" src="/img.php?f='+m.attachment+'&s=480" loading="lazy" decoding="async" alt="image"></a>';
    if(m.attachment_kind==='audio')
      return '<audio class="attach-audio" controls preload="metadata" src="uploads/'+m.attachment+'"></audio>';
    if(m.attachment_kind==='video')
      return '<video class="attach-video" controls preload="metadata" playsinline src="uploads/'+m.attachment+'"></video>';
    return '<a class="attach-file" href="uploads/'+m.attachment+'" target="_blank" download="'+escAttr(m.attachment_name||'file')+'">📄 '+esc(m.attachment_name||'attachment')+'</a>';
  }
  function replyHtml(m){
    if(!m.reply)return '';
    var r=m.reply,txt=r.deleted?'🚫 deleted'
      :(r.body?r.body.substr(0,80):({image:'📷 Photo',audio:'🎤 Voice note',video:'🎬 Video'})[r.kind]||'📄 File');
    var nm=r.mine?'You':r.name;
    return '<span class="msg-quote" data-rid="'+r.id+'"><b>'+esc(nm)+'</b><i>'+esc(txt)+'</i></span>';
  }
  function tickHtml(m){
    if(!m.status||m.status==='sent')return '<span class="tick" title="sent">✓</span>';
    if(m.status==='read')return '<span class="tick read" title="read">✓✓</span>';
    return '<span class="tick" title="delivered">✓✓</span>';
  }
  function menuHtml(){
    return '<input type="checkbox" class="selcheck" tabindex="-1" aria-label="Select message">'
      +'<div class="msgmenu"><button type="button" class="msg-op" aria-label="Message options" title="Options">⋮</button>'
      +'<div class="msgops" hidden>'
      +'<button type="button" data-sel-msg>✓ Select</button>'
      +'</div></div>';
  }
  function add(m){
    var b=document.createElement('div');
    var mine = m.sender_id==<?= $uid ?>;
    b.className='bubble '+(mine?'me':'them')+(m.deleted?' deleted':'');
    b.dataset.mid=m.id;
    if(m.deleted){
      b.innerHTML=menuHtml()+'<span class="msg-del">🚫 This message was deleted</span><small>'+m.time+'</small>';
    } else {
      b.innerHTML=menuHtml()+attachHtml(m)+replyHtml(m)+'<span class="msg-text">'+esc(m.body||'')+'</span>'
        +'<small>'+m.time+(m.edited?'<em class="edited-mark">edited</em>':'')
        +(mine?tickHtml(m):'<button class="msg-flag" type="button" data-dialog="#reportdlg" data-report-msg="'+m.id+'" title="Report this message">⚑</button>')+'</small>';
    }
    b.querySelectorAll('audio').forEach(fixAudioDur);
    b.style.opacity='0';b.style.transform='translateY(6px)';
    box.insertBefore(b, tind);
    requestAnimationFrame(function(){b.style.transition='opacity .2s ease-out,transform .2s ease-out';b.style.opacity='1';b.style.transform='none';});
    box.scrollTop=box.scrollHeight;
  }
  // apply an edit to a rendered bubble: swap text + mark it edited
  function applyEdit(bub,body){
    var t=bub.querySelector('.msg-text');if(t)t.innerHTML=esc(body);
    var sm=bub.querySelector('small');
    if(sm&&!sm.querySelector('.edited-mark')){
      var em=document.createElement('em');em.className='edited-mark';em.textContent='edited';
      var before=sm.querySelector('.tick')||sm.querySelector('.msg-flag');
      before?sm.insertBefore(em,before):sm.appendChild(em);
    }
  }
  // collapse a bubble into the deleted placeholder, keeping its timestamp
  function applyDeleted(bub){
    if(bub.classList.contains('deleted'))return;
    var sm=bub.querySelector('small'),t=sm&&sm.childNodes.length?sm.childNodes[0].nodeValue:'';
    bub.classList.add('deleted');
    bub.innerHTML='<span class="msg-del">🚫 This message was deleted</span><small>'+esc((t||'').trim())+'</small>';
  }
  var tind = document.getElementById('tind'), pres = document.getElementById('presence');
  box.querySelectorAll('.attach-audio').forEach(fixAudioDur);
  function seenLabel(ts){
    if(!ts)return '';
    var d = new Date(ts.replace(' ','T')), diff = (Date.now()-d.getTime())/1000;
    if(diff<90)return 'online';
    var today = new Date().toDateString()===d.toDateString();
    var yday = new Date(Date.now()-864e5).toDateString()===d.toDateString();
    var hm = d.toLocaleTimeString([], {hour:'numeric',minute:'2-digit'});
    return 'last seen ' + (today?'':(yday?'yesterday ':d.toLocaleDateString([],{weekday:'short'})+' ')) + hm;
  }
  function poll(){
    if(document.hidden)return;
    fetch('/api/messages.php?conv='+conv+'&after='+last,{headers:{'X-Requested-With':'fetch'}})
      .then(function(r){return r.json()})
      .then(function(j){
        (j.messages||[]).forEach(function(m){if(+m.id>last){last=+m.id;add(m);}});
        if(j.updates)Object.keys(j.updates).forEach(function(mid){
          var bub=box.querySelector('.bubble[data-mid="'+mid+'"]');if(!bub)return;
          var u=j.updates[mid];
          if(u.deleted){applyDeleted(bub);return;}
          var t=bub.querySelector('.msg-text');
          if(t&&u.body!==undefined){
            var norm=function(s){return String(s||'').replace(/\s+$/,'');};
            if(norm(t.innerText)!==norm(u.body)||(u.edited&&!bub.querySelector('.edited-mark')))applyEdit(bub,u.body);
          }
          if(bub.classList.contains('me')&&u.status){
            var el=bub.querySelector('.tick');
            if(el){el.textContent=u.status==='sent'?'✓':'✓✓';el.classList.toggle('read',u.status==='read');el.title=u.status;}
          }
        });
        var was = !tind.hidden;
        tind.hidden = !j.typing;
        if(j.typing&&!was)box.scrollTop=box.scrollHeight;
        if(pres&&j.presence)pres.textContent = j.typing ? 'typing…' : (j.presence.online ? 'online' : seenLabel(j.presence.lastSeen));
        if(pres)pres.classList.toggle('online', !!(j.typing || (j.presence&&j.presence.online)));
      })
      .catch(function(){});
  }
  setInterval(poll,5000);

  // typing presence: ping at most once every 2.5s while the box has text
  var _tp = 0, csrf = document.querySelector('#composer input[name=csrf]').value;
  document.getElementById('msgbody').addEventListener('input', function(){
    var now = Date.now();
    if (!this.value.trim() || now - _tp < 2500) return;
    _tp = now;
    var fd = new FormData();
    fd.append('csrf', csrf); fd.append('conv', conv); fd.append('do', 'typing');
    fetch('/api/messages.php', {method:'POST', body:fd, headers:{'X-Requested-With':'fetch'}}).catch(function(){});
  });

  // message reporting: per-bubble flags pick that message; head button picks the last incoming one
  var repInput = document.getElementById('repmsgid');
  document.addEventListener('click', function(ev){
    // ⋮ opens that bubble's mini-menu; any click elsewhere closes open menus
    var op=ev.target.closest('.msg-op');
    if(op){var menu=op.nextElementSibling,was=menu.hidden;
      box.querySelectorAll('.msgops').forEach(function(x){x.hidden=true;});
      menu.hidden=!was;return;}
    if(!ev.target.closest('.msgops'))box.querySelectorAll('.msgops').forEach(function(x){x.hidden=true;});
    var flag = ev.target.closest('[data-report-msg]');
    if (flag) { repInput.value = flag.getAttribute('data-report-msg'); return; }
    if (ev.target.closest('#headreport')) {
      var thems = box.querySelectorAll('.bubble.them[data-mid]');
      if (thems.length) repInput.value = thems[thems.length-1].dataset.mid;
      else { ev.preventDefault(); ev.stopImmediatePropagation(); toast('No message from them to report yet', true); }
    }
  });

  // selection mode: ⋮ → "Select" enters it, clicking bubbles toggles, the top
  // bar shows edit (single own message) or delete (any count) actions
  var editId=0,editChip=document.getElementById('editchip');
  function clearEdit(){editId=0;editChip.hidden=true;document.getElementById('sendbtn').textContent='Send';}
  function startEdit(bub){
    var t=bub.querySelector('.msg-text');if(!t)return;
    editId=+bub.dataset.mid;
    var inp=document.getElementById('msgbody');
    inp.value=t.innerText;editChip.hidden=false;
    document.getElementById('sendbtn').textContent='Save';inp.focus();
  }
  document.getElementById('editcancel').addEventListener('click',function(){clearEdit();});

  // reply state: the id we're quoting + the composer's reply chip
  var replyTo=0,replyChip=document.getElementById('replychip'),replyTxt=document.getElementById('replytxt');
  function clearReply(){replyTo=0;replyChip.hidden=true;}
  function startReply(bub){
    var t=bub.querySelector('.msg-text');
    replyTo=+bub.dataset.mid;
    var nm=bub.classList.contains('me')?'You':document.querySelector('.thread-head .who b').textContent;
    var snip=bub.classList.contains('deleted')?'🚫 deleted'
      :(t&&t.innerText.trim()?t.innerText.trim().substr(0,60):(bub.querySelector('.attach-img')?'📷 Photo':bub.querySelector('.attach-audio')?'🎤 Voice note':bub.querySelector('.attach-video')?'🎬 Video':bub.querySelector('.attach-once')?'🔥 View once media':bub.querySelector('.attach-file')?'📄 File':'message'));
    replyTxt.textContent=nm+': '+snip;
    replyChip.hidden=false;
    clearEdit();
    document.getElementById('msgbody').focus();
  }
  document.getElementById('replycancel').addEventListener('click',clearReply);

  var selSet={},selBar=document.getElementById('selbar'),
      selCount=document.getElementById('selcount'),selEditBtn=document.getElementById('seledit'),
      selReplyBtn=document.getElementById('selreply'),selRepBtn=document.getElementById('selrep');
  var threadEl=box.closest('.thread');
  function selIds(){return Object.keys(selSet);}
  function updateSel(){
    var ids=selIds(),on=ids.length>0;
    selBar.hidden=!on;
    if(threadEl)threadEl.classList.toggle('selmode',on);
    box.querySelectorAll('.bubble').forEach(function(b){
      var on=!!selSet[b.dataset.mid];
      b.classList.toggle('sel',on);
      var c=b.querySelector('.selcheck');if(c)c.checked=on;
    });
    selCount.textContent=ids.length+' selected';
    var editable=false,replyable=false,reportable=false;
    if(ids.length===1){
      var b=box.querySelector('.bubble[data-mid="'+ids[0]+'"]'),t=b&&b.querySelector('.msg-text');
      replyable=!!(b&&!b.classList.contains('deleted'));
      reportable=!!(b&&!b.classList.contains('me'));
      editable=!!(b&&b.classList.contains('me')&&!b.classList.contains('deleted')&&t&&t.innerText.trim());
    }
    selEditBtn.hidden=!editable;
    selReplyBtn.hidden=!replyable;
    selRepBtn.hidden=!reportable;
  }
  function exitSel(){selSet={};updateSel();}
  document.getElementById('selcancel').addEventListener('click',exitSel);
  selEditBtn.addEventListener('click',function(){
    var b=box.querySelector('.bubble[data-mid="'+selIds()[0]+'"]');
    exitSel();if(b)startEdit(b);
  });
  selReplyBtn.addEventListener('click',function(){
    var b=box.querySelector('.bubble[data-mid="'+selIds()[0]+'"]');
    exitSel();if(b)startReply(b);
  });
  selRepBtn.addEventListener('click',function(){
    repInput.value=selIds()[0]||0;
    exitSel();
    document.getElementById('reportdlg').showModal();
  });
  document.getElementById('seldel').addEventListener('click',function(){
    var ids=selIds();
    var allDel=ids.length>0&&ids.every(function(mid){
      var b=box.querySelector('.bubble[data-mid="'+mid+'"]');
      return b&&b.classList.contains('me')&&!b.classList.contains('deleted');
    });
    document.getElementById('delcount').textContent=ids.length+' message'+(ids.length===1?'':'s');
    document.getElementById('delall').hidden=!allDel;
    document.getElementById('deldlg').showModal();
  });
  function doDel(forWhom){
    var ids=selIds(),fd=new FormData();
    fd.append('csrf',csrf);fd.append('conv',conv);fd.append('do','delete');
    fd.append('for',forWhom);fd.append('ids',ids.join(','));
    fetch('/api/messages.php',{method:'POST',body:fd,headers:{'X-Requested-With':'fetch'}})
      .then(function(r){return r.json()})
      .then(function(j){
        if(j.ok){
          (j.hidden||[]).forEach(function(mid){
            var b=box.querySelector('.bubble[data-mid="'+mid+'"]');if(b)b.remove();
          });
          (j.deleted||[]).forEach(function(mid){
            var b=box.querySelector('.bubble[data-mid="'+mid+'"]');if(b)applyDeleted(b);
          });
          document.getElementById('deldlg').close();exitSel();
        } else if(j.error)toast(j.error,true);
      })
      .catch(function(){toast('Could not delete — try again',true);});
  }
  document.getElementById('delforme').addEventListener('click',function(){doDel('me');});
  document.getElementById('delall').addEventListener('click',function(){doDel('everyone');});

  box.addEventListener('click',function(ev){
    // tap a quote → jump to the original bubble
    var q=ev.target.closest('.msg-quote');
    if(q){
      var orig=box.querySelector('.bubble[data-mid="'+q.dataset.rid+'"]');
      if(orig){orig.scrollIntoView({block:'center',behavior:'smooth'});
        orig.classList.add('flash');setTimeout(function(){orig.classList.remove('flash');},900);}
      return;
    }
    var sBtn=ev.target.closest('[data-sel-msg]');
    if(sBtn){
      var bub=ev.target.closest('.bubble');
      ev.target.closest('.msgops').hidden=true;
      if(bub){selSet={};selSet[bub.dataset.mid]=1;updateSel();}
      return;
    }
    // hover checkbox → fastest path into selection (also toggles in selmode)
    var chk=ev.target.closest('.selcheck');
    if(chk){
      var cb=ev.target.closest('.bubble');if(!cb)return;
      if(selSet[cb.dataset.mid])delete selSet[cb.dataset.mid];else selSet[cb.dataset.mid]=1;
      updateSel();return;
    }
    // in selection mode a plain click on the bubble toggles it — ignore
    // clicks that land on media, links, buttons or the ⋮ itself
    if(selBar.hidden)return;
    if(ev.target.closest('a,button,audio,video,img,.msgmenu'))return;
    var tb=ev.target.closest('.bubble');
    if(!tb||!tb.dataset.mid)return;
    if(selSet[tb.dataset.mid])delete selSet[tb.dataset.mid];else selSet[tb.dataset.mid]=1;
    updateSel();
  });

  document.getElementById('composer').addEventListener('submit',function(ev){
    ev.preventDefault();
    var inp=document.getElementById('msgbody'),btn=document.getElementById('sendbtn'),
        fileInp=document.getElementById('attach'),chip=document.getElementById('attachchip');
    var body=inp.value.trim();
    // edit mode: patch the existing message instead of sending a new one
    if(editId){
      if(!body)return;
      btn.disabled=true;
      var efd=new FormData();
      efd.append('csrf',csrf);efd.append('conv',conv);efd.append('do','edit');efd.append('id',editId);efd.append('body',body);
      var bub=box.querySelector('.bubble[data-mid="'+editId+'"]'),eb=body;
      fetch('/api/messages.php',{method:'POST',body:efd,headers:{'X-Requested-With':'fetch'}})
        .then(function(r){return r.json()})
        .then(function(j){
          btn.disabled=false;
          if(j.ok){if(bub)applyEdit(bub,eb);clearEdit();inp.value='';inp.focus();}
          else if(j.error)toast(j.error,true);
        })
        .catch(function(){btn.disabled=false;toast('Could not edit — try again',true);});
      return;
    }
    if(!body&&!fileInp.files.length)return;
    btn.disabled=true;
    var sfd=new FormData(this);
    if(replyTo)sfd.append('reply_to',replyTo);
    fetch('/api/messages.php',{method:'POST',body:sfd,headers:{'X-Requested-With':'fetch'}})
      .then(function(r){return r.json()})
      .then(function(j){
        btn.disabled=false;
        if(j.ok&&j.message){add(j.message);last=+j.message.id;inp.value='';fileInp.value='';chip.hidden=true;syncOnce();syncPrev();clearReply();inp.focus();}
        else if(j.error)toast(j.error,true);
      })
      .catch(function(){btn.disabled=false;toast('Could not send — try again',true);});
  });

  // attachment picker: 📎 opens the Photo/File menu, chip shows the pick
  var fileInp2=document.getElementById('attach'),chip2=document.getElementById('attachchip'),
      attpop=document.getElementById('attachpop');
  attpop.addEventListener('click',function(ev){
    var b=ev.target.closest('[data-accept]');if(!b)return;
    fileInp2.accept=b.getAttribute('data-accept');
    attpop.hidden=true;
    fileInp2.click();
  });
  // staged media preview — audio/video get an inline player before send
  var prevBox=document.getElementById('attachprev'),prevUrl=null;
  function syncPrev(){
    if(prevUrl){URL.revokeObjectURL(prevUrl);prevUrl=null;}
    prevBox.hidden=true;prevBox.innerHTML='';
    var f=fileInp2.files[0];if(!f)return;
    var t=f.type||'';
    if(t.startsWith('audio/')||t.startsWith('video/')){
      prevUrl=URL.createObjectURL(f);
      var el=document.createElement(t.startsWith('audio/')?'audio':'video');
      el.controls=true;el.src=prevUrl;
      el.className=t.startsWith('audio/')?'attach-prev-a':'attach-prev-v';
      if(t.startsWith('audio/'))fixAudioDur(el);
      prevBox.appendChild(el);prevBox.hidden=false;
    }
  }
  fileInp2.addEventListener('change',function(){
    chip2.hidden=!this.files.length;
    if(this.files.length)chip2.textContent='📎 '+this.files[0].name;
    syncOnce();syncPrev();
  });
  // view-once toggle only makes sense for image/audio/video attachments
  var oncetoggle=document.getElementById('oncetoggle');
  function syncOnce(){
    var ok=fileInp2.files.length&&/^(image|audio|video)\//.test(fileInp2.files[0].type||'x/');
    oncetoggle.hidden=!ok;
    if(!ok)oncetoggle.querySelector('input').checked=false;
  }

  // voice note recorder — 🎤 starts, tap again stops and stages the file
  var mic=document.getElementById('micbtn'),rec=null,recChunks=[],recTimer=null,recStart=0;
  mic.addEventListener('click',function(){
    if(rec&&rec.state==='recording'){rec.stop();return;}
    if(!navigator.mediaDevices||!window.MediaRecorder){toast('Recording needs a modern browser',true);return;}
    navigator.mediaDevices.getUserMedia({audio:true}).then(function(stream){
      rec=new MediaRecorder(stream);recChunks=[];
      rec.ondataavailable=function(e){if(e.data.size)recChunks.push(e.data);};
      rec.onstop=function(){
        stream.getTracks().forEach(function(t){t.stop()});
        clearInterval(recTimer);mic.classList.remove('rec');mic.textContent='🎤';
        var blob=new Blob(recChunks,{type:rec.mimeType||'audio/webm'});
        var ext=(rec.mimeType||'').includes('mp4')?'m4a':(rec.mimeType||'').includes('ogg')?'ogg':'webm';
        var dt=new DataTransfer();dt.items.add(new File([blob],'voice-note.'+ext,{type:blob.type}));
        fileInp2.files=dt.files;fileInp2.dispatchEvent(new Event('change'));
        chip2.textContent='🎤 voice note ('+Math.round((Date.now()-recStart)/1000)+'s)';
      };
      rec.start();recStart=Date.now();mic.classList.add('rec');mic.textContent='⏹';
      chip2.hidden=false;chip2.textContent='⏺ recording…';
      recTimer=setInterval(function(){chip2.textContent='⏺ '+Math.round((Date.now()-recStart)/1000)+'s — tap 🎤 to stop';},1000);
    }).catch(function(){toast('Microphone permission denied',true);});
  });

  // view-once open: stream the bytes once, show them, then it's gone
  box.addEventListener('click',function(ev){
    var b=ev.target.closest('[data-viewonce]');if(!b)return;
    var mid=b.getAttribute('data-viewonce'),kind=b.getAttribute('data-kind');
    b.disabled=true;b.textContent='opening…';
    fetch('/media.php?m='+mid,{credentials:'same-origin'})
      .then(function(r){if(!r.ok)throw 0;return r.blob();})
      .then(function(blob){
        var url=URL.createObjectURL(blob),el;
        if(kind==='video'){el=document.createElement('video');el.controls=true;el.playsInline=true;el.className='attach-video';}
        else if(kind==='audio'){el=document.createElement('audio');el.controls=true;el.className='attach-audio';}
        else{el=document.createElement('img');el.className='attach-img';el.alt='view once photo';}
        if(kind==='audio')fixAudioDur(el);
        el.src=url;b.replaceWith(el);
        if(el.play)el.play().catch(function(){});
      })
      .catch(function(){b.disabled=false;b.textContent='🔥 '+voLabel(kind)+' — tap to open';toast('Could not open — it may already be viewed',true);});
  });
})();
</script>
<?php endif; ?>
<?php bottom_nav('messages'); site_footer(); ?>
