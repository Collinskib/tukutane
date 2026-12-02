// Nipange — progressive enhancement (no build step, shared-hosting friendly)
(function () {
  'use strict';

  // Sticky header shadow
  var hdr = document.querySelector('header.site');
  if (hdr) {
    var onScroll = function () { hdr.classList.toggle('scrolled', window.scrollY > 8); };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  // Scroll reveals — IntersectionObserver, once per element
  var io = 'IntersectionObserver' in window
    ? new IntersectionObserver(function (entries) {
        entries.forEach(function (en) {
          if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); }
        });
      }, { rootMargin: '0px 0px -8% 0px' })
    : null;
  document.querySelectorAll('.rv').forEach(function (el) {
    if (io) io.observe(el); else el.classList.add('in');
  });
  // Safety net: IO never fires in hidden tabs/webviews — reveal everything
  // rather than leave the page blank.
  setTimeout(function () {
    if (!document.querySelector('.rv.in')) {
      document.querySelectorAll('.rv').forEach(function (el) { el.classList.add('in'); });
    }
  }, 1600);

  // Auto-open dialogs marked [data-open]
  document.querySelectorAll('dialog[data-open]').forEach(function (d) {
    if (typeof d.showModal === 'function') d.showModal();
  });

  // Any button/link with [data-dialog="#id"] opens that dialog; [data-close] closes parent
  document.addEventListener('click', function (ev) {
    var t = ev.target.closest('[data-dialog]');
    if (t) {
      var dlg = document.querySelector(t.getAttribute('data-dialog'));
      if (dlg && typeof dlg.showModal === 'function') dlg.showModal();
    }
    var c = ev.target.closest('[data-close]');
    if (c) {
      var p = c.closest('dialog');
      if (p) p.close();
    }
  });

  // Small popovers — [data-pop-btn="#id"] toggles a .pickpop; emoji grid
  // buttons ([data-e]) insert into the picker’s data-target input.
  var closePops = function () {
    document.querySelectorAll('.pickpop').forEach(function (p) { p.hidden = true; });
  };
  document.addEventListener('click', function (ev) {
    var btn = ev.target.closest('[data-pop-btn]');
    if (btn) {
      var pop = document.querySelector(btn.getAttribute('data-pop-btn'));
      if (pop) { var was = !pop.hidden; closePops(); pop.hidden = was; }
      return;
    }
    var em = ev.target.closest('.emojipop [data-e]');
    if (em) {
      var host = em.closest('.emojipop');
      var inp = document.querySelector(host.getAttribute('data-target') || '');
      if (inp && typeof inp.setRangeText === 'function') {
        inp.setRangeText(em.getAttribute('data-e'),
          inp.selectionStart == null ? inp.value.length : inp.selectionStart,
          inp.selectionEnd == null ? inp.value.length : inp.selectionEnd, 'end');
        inp.dispatchEvent(new Event('input', { bubbles: true }));
        inp.focus();
      }
      return; // keep the grid open for more emojis
    }
    if (!ev.target.closest('.pickpop')) closePops();
  });
  document.addEventListener('keydown', function (ev) {
    if (ev.key === 'Escape') closePops();
  });

  // Save/bookmark + RSVP via fetch where enhanced (progressive: forms still POST)
  document.addEventListener('submit', function (ev) {
    var f = ev.target.closest('form[data-ajax]');
    if (!f) return;
    ev.preventDefault();
    var btn = f.querySelector('[type=submit]');
    if (btn) { btn.disabled = true; btn.dataset.orig = btn.textContent; btn.textContent = '…'; }
    fetch(f.action, { method: 'POST', body: new FormData(f), headers: { 'X-Requested-With': 'fetch' } })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (j.reload) { location.reload(); return; }
        if (j.redirect) { location.href = j.redirect; return; }
        if (btn) { btn.disabled = false; btn.textContent = j.label || btn.dataset.orig; }
        if (j.label && f.dataset.swapLabel !== undefined) btn.textContent = j.label;
        if (j.message) toast(j.message, j.ok === false);
        if (j.ok === false && btn) btn.textContent = btn.dataset.orig;
      })
      .catch(function () { if (btn) { btn.disabled = false; btn.textContent = btn.dataset.orig; } f.submit(); });
  });

  // Toast helper
  window.toast = function (msg, bad) {
    var t = document.createElement('div');
    t.className = 'toast' + (bad ? ' err' : '');
    t.textContent = msg;
    document.body.appendChild(t);
    setTimeout(function () { t.style.opacity = '0'; }, 3800);
    setTimeout(function () { t.remove(); }, 4300);
  };

  // Badge polling (45s — light on shared hosting; skip when tab hidden)
  function pollBadges() {
    if (document.hidden) return;
    if (document.body.dataset.signedIn !== '1') return;
    fetch('/api/notifications.php?count=1', { headers: { 'X-Requested-With': 'fetch' } })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        bump('bell-badge', j.unread);
        bump('msg-badge', j.unreadMsg);
        var dot = document.getElementById('msg-dot');
        if (dot) dot.hidden = !j.unreadMsg;
        friendReq(j.friendReqs || 0);
      })
      .catch(function () {});
  }
  function bump(id, n) {
    var el = document.getElementById(id);
    if (!el) return;
    var prev = parseInt(el.textContent || '0', 10);
    el.hidden = !n;
    el.textContent = n > 99 ? '99+' : n;
    if (n > prev) { el.classList.add('bump'); setTimeout(function () { el.classList.remove('bump'); }, 400); }
  }
  // Friend-request icon — only visible while requests are pending
  function friendReq(n) {
    var ic = document.getElementById('freq');
    if (ic) ic.hidden = !n;
    bump('freq-badge', n);
    var d = document.getElementById('freq-dot');
    if (d) d.hidden = !n;
  }
  // seed from server-rendered values
  bump('bell-badge', parseInt(document.body.dataset.unread || '0', 10));
  bump('msg-badge', parseInt(document.body.dataset.unreadMsg || '0', 10));
  var dot0 = document.getElementById('msg-dot');
  if (dot0) dot0.hidden = !(parseInt(document.body.dataset.unreadMsg || '0', 10) > 0);
  friendReq(parseInt(document.body.dataset.friendReqs || '0', 10));
  setInterval(pollBadges, 45000);

  // Image preview for file inputs [data-preview]
  document.querySelectorAll('input[type=file][data-preview]').forEach(function (inp) {
    inp.addEventListener('change', function () {
      var img = document.querySelector(inp.dataset.preview);
      if (!img || !inp.files[0]) return;
      img.src = URL.createObjectURL(inp.files[0]);
      img.hidden = false;
    });
  });

  // Photo crop editor for file inputs [data-crop] — pan/zoom/rotate, 512px out
  document.querySelectorAll('input[type=file][data-crop]').forEach(function (inp) {
    var dlg = document.getElementById('cropdlg');
    if (!dlg) return;
    var img = dlg.querySelector('.cropimg'), view = dlg.querySelector('.cropview'), range = dlg.querySelector('.cropzoom');
    var natW = 0, natH = 0, rot = 0, zoom = 1, off = { x: 0, y: 0 }, file = null;
    var V = function () { return view.clientWidth; };
    var fit = function () { return V() / Math.min(natW, natH); };
    var dims = function (r, z) { var f = fit() * z, w = natW * f, h = natH * f; return r % 180 ? { w: h, h: w } : { w: w, h: h }; };
    var clampPt = function (x, y, z, r) {
      var d = dims(r === undefined ? rot : r, z === undefined ? zoom : z), v = V();
      return { x: Math.max(-(d.w - v) / 2, Math.min((d.w - v) / 2, x)), y: Math.max(-(d.h - v) / 2, Math.min((d.h - v) / 2, y)) };
    };
    var render = function () {
      var f = fit() * zoom, w = natW * f, h = natH * f, v = V();
      img.style.width = w + 'px'; img.style.height = h + 'px';
      img.style.left = (v - w) / 2 + off.x + 'px'; img.style.top = (v - h) / 2 + off.y + 'px';
      img.style.transform = 'rotate(' + rot + 'deg)';
    };
    var setZoom = function (z) { zoom = Math.max(1, Math.min(4, z)); off = clampPt(off.x, off.y); range.value = zoom; render(); };

    inp.addEventListener('change', function () {
      if (inp.dataset.done) { inp.dataset.done = ''; return; }
      file = inp.files[0];
      if (!file) return;
      var probe = new Image();
      probe.onload = function () {
        natW = probe.naturalWidth; natH = probe.naturalHeight;
        rot = 0; zoom = 1; off = { x: 0, y: 0 };
        img.src = probe.src; render();
        if (!dlg.open) dlg.showModal();
      };
      probe.src = URL.createObjectURL(file);
    });

    var drag = null;
    view.addEventListener('pointerdown', function (e) { drag = { x: e.clientX, y: e.clientY, ox: off.x, oy: off.y }; view.setPointerCapture(e.pointerId); });
    view.addEventListener('pointermove', function (e) { if (drag) { off = clampPt(drag.ox + e.clientX - drag.x, drag.oy + e.clientY - drag.y); render(); } });
    view.addEventListener('pointerup', function () { drag = null; });
    view.addEventListener('wheel', function (e) { e.preventDefault(); setZoom(zoom - e.deltaY * 0.003); }, { passive: false });
    range.addEventListener('input', function () { setZoom(parseFloat(range.value)); });
    dlg.querySelector('.rotl').addEventListener('click', function () { rot = (rot + 270) % 360; off = clampPt(off.x, off.y); render(); });
    dlg.querySelector('.rotr').addEventListener('click', function () { rot = (rot + 90) % 360; off = clampPt(off.x, off.y); render(); });
    dlg.querySelector('.cropcancel').addEventListener('click', function () { inp.value = ''; dlg.close(); });
    dlg.querySelector('.cropok').addEventListener('click', function () {
      var rW = rot % 180 ? natH : natW, rH = rot % 180 ? natW : natH;
      var px = fit() * zoom, crop = V() / px;
      var ox = rW / 2 - crop / 2 - off.x / px, oy = rH / 2 - crop / 2 - off.y / px;
      var t = document.createElement('canvas'); t.width = rW; t.height = rH;
      var tc = t.getContext('2d'); tc.translate(rW / 2, rH / 2); tc.rotate(rot * Math.PI / 180); tc.drawImage(img, -natW / 2, -natH / 2);
      var out = document.createElement('canvas'); out.width = out.height = 512;
      out.getContext('2d').drawImage(t, Math.max(0, ox), Math.max(0, oy), crop, crop, 0, 0, 512, 512);
      out.toBlob(function (b) {
        var f2 = new File([b], (file.name || 'photo').replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' });
        var dt = new DataTransfer(); dt.items.add(f2); inp.files = dt.files;
        inp.dataset.done = '1';
        inp.dispatchEvent(new Event('change'));
        dlg.close();
      }, 'image/jpeg', 0.9);
    });
  });

  // Chromium/Linux quirk: native <select> popups open on mousedown and
  // dismiss on mouseup, so a plain click flashes the list shut. Where
  // showPicker() exists, suppress press-to-open and reopen on click;
  // other browsers keep the native press-to-open behavior.
  document.addEventListener('mousedown', function (ev) {
    var t = ev.target;
    if (t && t.tagName === 'SELECT' && !t.multiple && t.size <= 1
        && typeof t.showPicker === 'function') ev.preventDefault();
  });
  document.addEventListener('click', function (ev) {
    var t = ev.target;
    if (t && t.tagName === 'SELECT' && !t.multiple && t.size <= 1
        && typeof t.showPicker === 'function') {
      t.focus({ preventScroll: true });
      try { t.showPicker(); } catch (err) {}
    }
  });

  // Password visibility toggles
  document.querySelectorAll('.pw-wrap .peek').forEach(function (b) {
    b.addEventListener('click', function () {
      var i = b.parentElement.querySelector('input');
      i.type = i.type === 'password' ? 'text' : 'password';
      b.textContent = i.type === 'password' ? 'Show' : 'Hide';
    });
  });
})();
