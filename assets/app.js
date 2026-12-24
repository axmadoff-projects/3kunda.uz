// Page behaviour: the layered scene, header, menu, sample sites, portfolio, order form. Lenis (MIT, assets/lenis.min.js) smooths the mouse wheel.
(function () {
  var d = document, root = d.documentElement, W = window;
  var calm = W.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var $ = function (s, el) { return (el || d).querySelector(s); }, $$ = function (s, el) { return [].slice.call((el || d).querySelectorAll(s)); };

  // Mouse wheel gets inertia (Lenis); touch keeps the native scroll, which is already smooth.
  var lenis = W.Lenis && !calm && W.matchMedia('(hover:hover) and (pointer:fine)').matches ? new W.Lenis({ autoRaf: true, lerp: .11, anchors: { offset: -40 } }) : null;

  var portraitQ = W.matchMedia('(max-width:760px),(max-aspect-ratio:1/1)');
  var clamp = function (v) { return Math.max(0, Math.min(1, v)); }, soft = function (v) { v = clamp(v); return v * v * v * (v * (6 * v - 15) + 10); };

  // The scene: every step is a sheet. It comes down from above, stands in front of you, then lies on the pile of finished work.
  var scene = $('#show'), stage = null;
  if (scene) (function () {
    var box = $('.stage', scene), deck = $('.deck', scene), sheets = $$('.deck>.sheet', scene), caps = $$('.caps>li', scene), rail = $$('.rail b', scene), railBox = $('.rail', scene), hero = $('.hx', scene);
    var washes = $$('.wash', scene).map(function (x) { return $$('i', x); }), nums = $$('.num b', scene), day = [.14, 2.1, 4.1]; // scene position at which each day's colour comes in
    var n = sheets.length, w, h, tall, bw, X, cur = -1, want = 0, raf = 0, mx = 0, my = 0, lx = 0, ly = 0, intro = calm ? 1 : 0, t0 = 0, end;
    function size() {
      var a = box.clientWidth, b = box.clientHeight; if (a === w && Math.abs(b - h) < 90) return; // phone toolbar
      w = a; h = b; tall = portraitQ.matches;
      var room = tall ? Math.min.apply(0, caps.map(function (c) { return c.offsetTop; })) - 70 : 0;
      bw = tall ? Math.min(w * .93, room * .86 / .75) : Math.min(w * .54, (h - 170) / .78); X = tall ? 0 : w * .195;
      box.style.setProperty('--bw', Math.round(bw) + 'px');
      // poses: x, y, scale, rotateX, rotateY, rotateZ, lift along the sheet's own normal (per sheet number)
      var go = $('.hx__go', box).getBoundingClientRect().bottom - box.getBoundingClientRect().top + (hero._y || 0), hs = tall ? 1.02 : Math.min(1.2, w * .66 / bw), ay = tall ? 70 + room / 2 - h / 2 - bw * .04 : 8;
      pose.hero = [0, go + bw * .375 * hs * .9 + (tall ? 26 : 44) - h / 2, hs, 30, 0, 0, tall ? 13 : 20];
      pose.front = [X, ay, tall ? .95 : 1, 5, tall ? -7 : -13, 0, 0];
      pose.pile = [X, tall ? ay + bw * .34 : h * .3, tall ? .7 : .74, 62, 0, -32, tall ? 13 : 20];
      pose.above = [X, -h * 1.15, 1, -32, tall ? -7 : -13, 0, 0];
      end = scene.offsetHeight - h;
    }
    var pose = {};
    function mix(a, b, t) { return a.map(function (v, k) { return v + (b[k] - v) * t; }); }
    function draw(p) {
      for (var i = 0; i < n; i++) {
        var a, late = n - 1 - i;
        if (p < 1) a = i ? mix(pose.hero, pose.above, soft((p - .12 - late * .05) / .6)) : mix(pose.hero, pose.front, soft((p - .28) / .62));
        else if (p < i + 1) a = mix(pose.above, pose.front, soft((p - i - .16) / .68));
        else a = mix(pose.front, pose.pile, soft((p - i - 1 - .16) / .68));
        var isHero = p < 1, lift = a[6] * (isHero ? -late : i), up = isHero ? (1 - intro) * (h * .5 + late * 60) : 0;
        var gone = a[1] < -h * .5 - bw * .6;
        sheets[i].style.transform = 'perspective(1900px) translate3d(' + a[0].toFixed(1) + 'px,' + (a[1] + up).toFixed(1) + 'px,0) rotateX(' + (a[3] - ly * 3).toFixed(2) + 'deg) rotateY(' + (a[4] + lx * 5).toFixed(2) + 'deg) rotateZ(' + a[5].toFixed(2) + 'deg) scale(' + a[2].toFixed(4) + ') translateZ(' + lift.toFixed(1) + 'px)';
        sheets[i].style.visibility = gone ? 'hidden' : '';
        if (gone && !calm) sheets[i].classList.remove('is-on'); else if (calm || p > i + .52 || (i && p < 1)) sheets[i].classList.add('is-on'); // the screen comes alive as it lands, and again next time
        var dd = p - i - 1, o = clamp(1 - (Math.abs(i === n - 1 && dd > 0 ? 0 : dd) - .14) * 4.6), c = caps[i].style;
        c.opacity = o; c.visibility = o ? 'visible' : 'hidden'; c.transform = 'translateY(' + (-dd * 70).toFixed(1) + 'px)' + (tall ? '' : ' translateY(-50%)');
        rail[i].style.transform = 'scaleX(' + clamp(p - i) + ')';
      }
      var pos = 0;
      washes.forEach(function (slabs, k) {
        slabs.forEach(function (x, j) { var t = soft((p - day[k] - j * .1) / .52); x.style.transform = 'translateX(' + ((1 - t) * (k % 2 ? -101 : 101)).toFixed(2) + '%)'; });
        pos += soft((p - day[k] - .1) / .7);
      });
      nums.forEach(function (x, k) { var y = (k + 1 - pos) * 112; x.style.transform = 'translateY(' + y.toFixed(2) + '%)'; x.style.visibility = Math.abs(y) > 108 ? 'hidden' : ''; });
      var c0 = caps[Math.max(0, Math.min(n - 1, Math.round(p) - 1))].className; if (railBox._c !== c0) { railBox._c = c0; railBox.className = 'rail ' + c0; }
      hero._y = p * 160; hero.style.transform = 'translateY(' + (-hero._y).toFixed(1) + 'px)'; hero.style.opacity = clamp(1.1 - p * 6); hero.style.visibility = p > .2 ? 'hidden' : ''; railBox.style.opacity = clamp((p - .6) * 4);
    }
    function tick(now) {
      raf = 0; var more = false;
      if (intro < 1) { t0 = t0 || now; var s = clamp((now - t0 - 150) / 1500); intro = 1 - Math.pow(1 - s, 4); more = true; }
      if (cur < 0 || calm) cur = calm ? Math.round(want) : want;
      var d = want - cur; if (Math.abs(d) > .0006) { cur += d * (lenis ? .5 : .24); more = true; } else cur = want;
      lx += (mx - lx) * .07; ly += (my - ly) * .07; if (Math.abs(mx - lx) + Math.abs(my - ly) > .003) more = true;
      draw(cur); if (more) ask();
    }
    function ask() { if (!raf) raf = requestAnimationFrame(tick); }
    stage = function () { var y = -scene.getBoundingClientRect().top; if (y > end + h) return; want = clamp(y / (end * .96)) * n; ask(); };
    if (!calm) box.addEventListener('pointermove', function (e) { if (e.pointerType === 'mouse') { mx = e.clientX / w - .5; my = e.clientY / h - .5; ask(); } });
    W.addEventListener('resize', function () { size(); stage(); }); size(); deck.classList.add('is-on'); stage();
    if (d.fonts) d.fonts.ready.then(function () { w = 0; size(); ask(); });
  })();

  // Header: shrinks to the name of the section you are in, the and hides while you read down.
  var lastY = W.scrollY, queued = false, walk = $$('.walk li'), win = $('.walk__win');
  var now = $('.hd__now span'), marks = now ? $$('b', now).map(function (b) { return d.getElementById(b.dataset.id); }) : [], off = false, rest = 0;
  var nav = $('.hd__nav');
  nav.addEventListener('pointerover', function (e) { var a = e.target.closest('a'); if (!a) return; nav.style.setProperty('--mx', a.offsetLeft + 'px'); nav.style.setProperty('--mw', a.offsetWidth + 'px'); nav.style.setProperty('--mo', 1); });
  nav.addEventListener('pointerleave', function () { nav.style.setProperty('--mo', 0); });

  // Works walk sideways while the page scrolls down (desktop); on touch the same row is swiped. Same query as in style.css.
  var sideQ = W.matchMedia('(min-width:1101px) and (hover:hover) and (pointer:fine)'), wk = $('.wk'), works = null;
  if (wk) (function () {
    var row = $('.wk__l', wk), view = $('.wk__v', wk), items = $$('.work', wk), n = items.length - 1, len = 0, vw = 0, at = [], head = $('.wk__h', wk), tabs = $$('.js-wt', wk), navRow = $('.wk__n', wk), cur = 0;
    function size() {
      if (sideQ.matches) row.prepend(head); else view.before(head); // on touch the heading stands above the row
      vw = innerWidth; at = items.map(function (x) { return x.offsetLeft + x.offsetWidth / 2; }); len = row.scrollWidth - vw;
      wk.style.height = sideQ.matches ? len + innerHeight + 'px' : ''; if (!sideQ.matches) row.style.transform = '';
    }
    function x() { return sideQ.matches ? Math.max(0, Math.min(len, -wk.getBoundingClientRect().top)) : view.scrollLeft; }
    works = function () {
      var q = wk.getBoundingClientRect(); if (q.top > innerHeight || q.bottom < 0) return;
      var pos = x(), best = 0, bd = 1e9;
      if (sideQ.matches) row.style.transform = 'translate3d(' + -pos.toFixed(1) + 'px,0,0)';
      items.forEach(function (it, i) {
        var r = (at[i] - pos - vw / 2) / vw; if (Math.abs(r) < bd) { bd = Math.abs(r); best = i; }
        r = calm || !sideQ.matches ? 0 : Math.sign(r) * Math.min(1, Math.max(0, Math.abs(r) - .2)); // near the middle a card stays flat and whole
        if (it._r !== r) { it._r = r; it.style.setProperty('--r', r.toFixed(3)); it.style.setProperty('--a', Math.abs(r).toFixed(3)); }
      });
      if (best !== cur) {
        tabs[cur].removeAttribute('aria-current'); cur = best; tabs[cur].setAttribute('aria-current', 'true');
        navRow.scrollTo({ left: tabs[cur].offsetLeft - navRow.clientWidth / 2, behavior: calm ? 'auto' : 'smooth' });
      }
    };
    function go(i) {
      i = Math.max(0, Math.min(n, i)); var to = i ? Math.max(0, Math.min(len, at[i] - vw / 2)) : 0; // the first one keeps the heading beside it
      if (!sideQ.matches) return view.scrollTo({ left: items[i].offsetLeft - 22, behavior: calm ? 'auto' : 'smooth' });
      to += wk.getBoundingClientRect().top + W.scrollY; if (lenis) lenis.scrollTo(to); else W.scrollTo({ top: to, behavior: calm ? 'auto' : 'smooth' });
    }
    tabs.forEach(function (b) { b.addEventListener('click', function () { go(+b.dataset.i); }); });
    $$('.js-wk', wk).forEach(function (b) { b.addEventListener('click', function () { go(cur + +b.dataset.d); }); });
    // Tab key reaches links in works that are off screen: bring that work in.
    row.addEventListener('focusin', function (e) { var i = items.indexOf(e.target.closest('.work')); if (i >= 0 && i !== cur && e.target.matches(':focus-visible')) { view.scrollLeft = 0; go(i); } });
    view.addEventListener('scroll', function () { if (sideQ.matches) view.scrollLeft = 0; else onScroll(); }, { passive: true });
    W.addEventListener('resize', function () { size(); onScroll(); }); size(); if (d.fonts) d.fonts.ready.then(size);
  })();

  function frame() {
    queued = false;
    var y = W.scrollY, vh = innerHeight;
    if (Math.abs(y - lastY) > 6) { off = y > lastY && y > vh * .5; root.classList.toggle('hd-off', off); if (off || y < vh * .5) root.classList.toggle('hd-min', !!now && off); lastY = y;
      clearTimeout(rest); if (!off && y > vh * .5) rest = setTimeout(function () { if (!root.classList.contains('menu-open') && !$('.hd').matches(':hover')) root.classList.add('hd-off', 'hd-min'); }, 2200); } // it leaves again by itself, headings stay readable
    if (now) { var k = 0; marks.forEach(function (m, i) { if (m && m.getBoundingClientRect().top < vh * .5) k = i; }); now.style.setProperty('--n', k); }
    if (stage) stage();
    if (works) works();
    if (win) { // the window follows the paragraph being read
      var best = null, bd = 1e9; walk.forEach(function (li) { var q = li.getBoundingClientRect(), dd = Math.abs((q.top + q.bottom) / 2 - vh * (portraitQ.matches ? .78 : .5)); if (dd < bd) { bd = dd; best = li; } });
      walk.forEach(function (li) { li.classList.toggle('is-on', li === best); }); var im = $('img', win); win.style.setProperty('--y', Math.min(best.dataset.y, im.offsetHeight ? 1 - im.parentNode.offsetHeight / im.offsetHeight : 1));
    }
  }
  function onScroll() { if (!queued) { queued = true; requestAnimationFrame(frame); } }
  W.addEventListener('scroll', onScroll, { passive: true }); W.addEventListener('resize', onScroll); frame();

  // Colours: dark (first visit), light, designed mix. The new ones open as a circle from the button.
  var th = $('.js-theme'), modes = ['dark', 'light', ''], names = th.dataset.l.split('|');
  function name() { var l = names[modes.indexOf(root.dataset.theme || '')]; th.setAttribute('aria-label', l); th.title = l; }
  function paint(m) { if (m) root.dataset.theme = m; else delete root.dataset.theme; name(); }
  th.addEventListener('click', function () {
    var m = modes[(modes.indexOf(root.dataset.theme || '') + 1) % 3], b = th.getBoundingClientRect(), x = b.left + b.width / 2, y = b.top + b.height / 2;
    try { localStorage.setItem('k3t', m || 'mix'); } catch (e) {}
    if (calm || !d.startViewTransition) return paint(m);
    root.classList.add('th-go');
    var v = d.startViewTransition(function () { paint(m); });
    v.ready.then(function () { root.animate({ clipPath: ['circle(0 at ' + x + 'px ' + y + 'px)', 'circle(' + Math.hypot(innerWidth, innerHeight) + 'px at ' + x + 'px ' + y + 'px)'] }, { duration: 800, easing: 'cubic-bezier(.6,0,.2,1)', pseudoElement: '::view-transition-new(root)' }); }).catch(function () {});
    v.finished.finally(function () { root.classList.remove('th-go'); });
  });
  name();

  // Menu.
  var menu = $('#menu'), mb = $('.js-menu');
  function setMenu(open) {
    if (open) { menu.hidden = false; void menu.offsetWidth; }
    root.classList.toggle('menu-open', open); if (lenis) lenis[open ? 'stop' : 'start'](); mb.setAttribute('aria-expanded', open);
    if (open) $('a', menu).focus({ preventScroll: true }); else setTimeout(function () { if (!root.classList.contains('menu-open')) menu.hidden = true; }, 650);
  }
  mb.addEventListener('click', function () { setMenu(!root.classList.contains('menu-open')); });
  menu.addEventListener('click', function (e) { if (e.target.closest('a')) setMenu(false); });
  d.addEventListener('keydown', function (e) { if (e.key === 'Escape' && root.classList.contains('menu-open')) { setMenu(false); mb.focus(); } });

  // Sample sites: tabs change by themselves until touched; the phone shows the same site; the pointer moves its parts (--mx, --my).
  var sm = $('.sm'); if (sm) (function () {
    var tabs = $$('.sm__tabs button', sm), panes = $$('.sm__win>div', sm), box = $('.sm__box', sm), win = $('.sm__win', sm), phone = $('.sm__ph', sm), strip = $('.sm__tabs', sm), smallQ = W.matchMedia('(max-width:760px)'), at = 0, timer = 0, auto = !calm, seen = false, was = null;
    function fit() { win.classList.toggle('tall', smallQ.matches); }
    function copy() { if (smallQ.matches) return; var old = phone.lastElementChild, c = d.createElement('div'); c.innerHTML = panes[at].innerHTML; if (old) old.className = 'is-was'; phone.appendChild(c); void c.offsetWidth; c.className = 'is-on'; if (old) setTimeout(function () { old.remove(); }, 1100); }
    function pick(i, focus) {
      if (focus) tabs[i].focus({ preventScroll: true }); if (i === at) return;
      if (was) was.classList.remove('is-was'); was = panes[at]; was.className = 'is-was'; at = i;
      tabs.forEach(function (t, k) { t.setAttribute('aria-selected', k === i); t.tabIndex = k === i ? 0 : -1; }); panes[i].className = 'is-on';
      sm.classList.add('is-go'); sm.dataset.d = panes[i].dataset.k; copy();
      strip.scrollTo({ left: tabs[i].offsetLeft - strip.offsetWidth / 2 + tabs[i].offsetWidth / 2, behavior: calm ? 'auto' : 'smooth' });
    }
    function wait() { clearTimeout(timer); sm.classList.toggle('is-auto', auto && seen); if (auto && seen) timer = setTimeout(function () { pick((at + 1) % tabs.length); wait(); }, 6000); }
    tabs.forEach(function (t, i) {
      t.addEventListener('click', function () { auto = false; wait(); pick(i); });
      t.addEventListener('keydown', function (e) { var s = { ArrowRight: 1, ArrowLeft: -1 }[e.key]; if (s) { auto = false; wait(); pick((i + s + tabs.length) % tabs.length, true); } });
    });
    box.addEventListener('pointermove', function (e) {
      if (e.pointerType !== 'mouse' || calm) return; if (auto) { auto = false; wait(); }
      box.classList.add('has-m'); var q = win.getBoundingClientRect(); box.style.setProperty('--mx', ((e.clientX - q.left) / q.width * 2 - 1).toFixed(3)); box.style.setProperty('--my', ((e.clientY - q.top) / q.height * 2 - 1).toFixed(3));
    });
    box.addEventListener('pointerleave', function () { box.classList.remove('has-m'); box.style.setProperty('--mx', 0); box.style.setProperty('--my', 0); });
    // "I want one like this": the order form already knows the business and the sample
    $('.sm__go a', sm).addEventListener('click', function () {
      var k = panes[at].dataset.k, biz = $('.js-quiz input[value=' + ({ burger: 'food', tish: 'med', nafis: 'med', kurs: 'edu', tour: 'service', auto: 'service', sport: 'service' }[k] || 'other') + ']'), note = $('.js-quiz textarea'), like = $('.sm__go', sm).dataset.like;
      if (biz) biz.checked = true;
      if (note && (!note.value || note.value.indexOf(like) === 0)) note.value = like + tabs[at].textContent;
    });
    // a swipe on the phone screen changes the site
    var sx = 0, sy = 0; win.addEventListener('touchstart', function (e) { sx = e.touches[0].clientX; sy = e.touches[0].clientY; }, { passive: true });
    win.addEventListener('touchend', function (e) { var m = e.changedTouches[0].clientX - sx; if (Math.abs(m) > 50 && Math.abs(m) > 2 * Math.abs(e.changedTouches[0].clientY - sy)) { auto = false; wait(); pick((at + (m < 0 ? 1 : -1) + tabs.length) % tabs.length); } }, { passive: true });
    new IntersectionObserver(function (x) { if (x[0].isIntersecting) { sm.classList.add('near'); if (!phone.firstChild) copy(); } }, { rootMargin: '900px' }).observe(sm);
    new IntersectionObserver(function (x) { seen = x[0].isIntersecting; sm.classList.toggle('run', seen); wait(); }, { threshold: .35 }).observe(box);
    smallQ.addEventListener('change', fit); fit();
  })();

  // Phone: "+998" is a fixed prefix, the field takes 9 digits as "90 123 45 67".
  function digits(v) {
    var x = v.replace(/\D/g, '');
    if (x.length > 9 && x.slice(0, 3) === '998') x = x.slice(3); // pasted with the country code
    return x.slice(0, 9);
  }
  var q = $('.js-quiz'); if (!q) return;
  var tel = $('input[name=phone]', q), msg = $('.lf__msg', q), errs = {};
  try { errs = JSON.parse($('#ax-i18n').textContent).err; } catch (e) {}
  tel.addEventListener('input', function () {
    var x = digits(tel.value);
    tel.value = [x.slice(0, 2), x.slice(2, 5), x.slice(5, 7), x.slice(7, 9)].filter(Boolean).join(' ');
    if (q.classList.contains('is-err') && x.length === 9) { q.classList.remove('is-err'); msg.textContent = ''; }
    tel.closest('.lf__f').classList.toggle('is-good', x.length === 9);
  });

  // One question per step, a single choice moves on by itself.
  var st = $$('.quiz__st', q), at = 0, next = $('.js-next-q', q), back = $('.js-back', q), send = $('.js-send', q);
  function show(n, focus) {
    st[at].classList.remove('is-on'); at = n; st[at].classList.add('is-on');
    q.style.setProperty('--p', (at + 1) / st.length); $('.js-qn', q).textContent = at + 1;
    back.hidden = at === 0; next.hidden = at === st.length - 1; send.hidden = !next.hidden;
    if (focus) $('input,textarea', st[at]).focus({ preventScroll: true });
  }
  next.addEventListener('click', function () {
    if ($('input:checked', st[at])) show(at + 1, true);
    else $('.opts', st[at]).animate([{ transform: 'translateX(-6px)' }, { transform: 'translateX(6px)' }, { transform: 'none' }], 300);
  });
  back.addEventListener('click', function () { show(at - 1, true); });
  // Only a click or tap moves on: arrow keys also change a radio and must not skip the question.
  q.addEventListener('click', function (e) { if (!e.detail || e.target.type !== 'radio') return; var from = at; setTimeout(function () { if (at === from) show(at + 1, true); }, 380); });
  show(0);

  // Confetti in the brand's shapes: little cubes and ticks fly out of the big cube, fall and are gone.
  function boom() {
    if ($$('.boom', q).length > 2) return;
    var c = d.createElement('canvas'), x = c.getContext('2d'), k = Math.min(W.devicePixelRatio || 1, 2), tick = new Path2D('M-10 1 -6 -3 -2 1 6 -8 10 -4 -2 9Z');
    c.className = 'boom'; q.appendChild(c); var r = c.getBoundingClientRect(), o = $('.done .cube', q).getBoundingClientRect(), t0 = 0;
    c.width = r.width * k; c.height = r.height * k; var ox = o.left + o.width / 2 - r.left, oy = o.top + o.height / 2 - r.top, wide = Math.min(r.width, 1200);
    var bits = Array.from({ length: wide > 700 ? 130 : 70 }, function (_, i) { var a = Math.random() * 6.283, v = .3 + Math.random() * .7; return { x: Math.cos(a) * v * wide * .95, y: Math.sin(a) * v * 460 - 300, s: .6 + Math.random() * 1.1, a: a, w: (Math.random() - .5) * 14, c: ['#000', '#fff', '#c6ff00', '#000'][i % 4], t: i % 3 === 0 }; });
    requestAnimationFrame(function f(now) {
      t0 = t0 || now; var t = (now - t0) / 1000, e = (1 - Math.exp(-2.6 * t)) / 2.6; x.setTransform(k, 0, 0, k, 0, 0); x.clearRect(0, 0, r.width, r.height);
      if (t > 3.4) return c.remove();
      bits.forEach(function (b) {
        x.setTransform(k, 0, 0, k, (ox + b.x * e * 1.6) * k, (oy + b.y * e * 2 + 210 * t * t) * k); x.rotate(b.a + b.w * e); x.scale(b.s, b.s * (b.t ? 1 : Math.cos(b.a + b.w * t))); x.globalAlpha = Math.min(1, (3.4 - t) * 2); x.fillStyle = b.c;
        if (b.t) x.fill(tick); else x.fillRect(-7, -7, 14, 14);
      });
      requestAnimationFrame(f);
    });
  }
  function fail(code) { q.classList.remove('is-busy'); q.classList.add('is-err'); msg.textContent = errs[code] || errs.net || ''; }
  q.addEventListener('submit', function (e) {
    e.preventDefault();
    if (at < st.length - 1) { next.click(); return; }
    if (q.classList.contains('is-busy') || q.classList.contains('is-ok')) return;
    if (digits(tel.value).length !== 9) { fail('phone'); tel.focus(); return; }
    q.classList.remove('is-err'); q.classList.add('is-busy'); msg.textContent = '';
    var fd = new FormData(q), src = W.k3src || {}; for (var k in src) fd.append(k, src[k]);
    fetch(q.action, { method: 'POST', body: fd, headers: { Accept: 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (!j.ok) return fail(j.error);
        if (W.k3lead) W.k3lead();
        var card = $('.quiz__q', q), box = card.getBoundingClientRect(), b = send.getBoundingClientRect(), h = $('.done__h span', q), nm = $('input[name=name]', q).value.trim().split(/\s+/)[0].slice(0, 18);
        card.style.setProperty('--bx', b.left + b.width / 2 - box.left + 'px'); card.style.setProperty('--by', b.top + b.height / 2 - box.top + 'px');
        if (nm) h.textContent = nm + ', ' + h.textContent.charAt(0).toLowerCase() + h.textContent.slice(1);
        q.classList.remove('is-busy'); q.classList.add('is-ok'); msg.textContent = msg.dataset.ok;
        if (!calm) { setTimeout(boom, 2780); $('.done .cube', q).addEventListener('click', boom); }
        if (lenis) lenis.scrollTo(q, { offset: -90 }); else q.scrollIntoView({ block: 'center', behavior: calm ? 'auto' : 'smooth' });
      })
      .catch(function () { fail('net'); });
  });
})();
