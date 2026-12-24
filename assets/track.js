// Visit log for the admin panel (api/track.php), where the visitor came from (goes with the order), and the ad counters switched on in /admin/.
(function () {
  if (/bot|headless/i.test(navigator.userAgent) && !window.k3test) return;
  var S = {}, sid = Math.random().toString(36).slice(2, 12), n = 1, q = [], timer, deep = 0, d = document, src, who;
  try {
    S = localStorage; who = S.k3v = S.k3v || sid;
    if (sessionStorage.k3s) { sid = sessionStorage.k3s; n = +S.k3n || 1; } else { sessionStorage.k3s = sid; n = S.k3n = (+S.k3n || 0) + 1; }
  } catch (e) { S = {}; }
  var host = ''; try { host = new URL(d.referrer).host; } catch (e) {}
  var u = location.search.slice(1, 600), r = host && host !== location.host ? d.referrer.slice(0, 300) : '';
  // The last ad or site that brought this person is remembered for 30 days: people often order on the second visit.
  try { src = JSON.parse(S.k3src || 'null'); } catch (e) {}
  if (!src || Date.now() - src.t > 2592e6 || r || /(^|&)(utm_|gclid|yclid|fbclid|ttclid)/.test(u)) { src = { u: u, r: r, p: location.pathname, t: Date.now() }; try { S.k3src = JSON.stringify(src); } catch (e) {} }
  window.k3src = { sid: sid, u: src.u, r: src.r, p: src.p };

  function send(o) { o.s = sid; o.v = who; o.e = q.splice(0, 40); try { navigator.sendBeacon('/api/track.php', new Blob([JSON.stringify(o)], { type: 'application/json' })); } catch (e) {} }
  function ev(x) { q.push(x.replace(/[^A-Za-z0-9@._/:-]/g, '').slice(0, 70)); clearTimeout(timer); timer = setTimeout(send, 3000, {}); }
  send({ p: location.pathname, u: u, r: r, n: n, sc: screen.width + 'x' + screen.height });
  addEventListener('scroll', function () { deep = Math.max(deep, (scrollY + innerHeight) / d.documentElement.scrollHeight); }, { passive: true });
  d.addEventListener('visibilitychange', function () { if (d.visibilityState === 'hidden') { q.push('read:' + Math.min(100, Math.round(deep * 100))); send({}); } });
  d.addEventListener('click', function (e) {
    var a = e.target.closest('a,button,summary,.opt'); if (!a) return;
    var h = a.getAttribute('href') || '';
    if (/^tel:/.test(h)) ev('tel');
    else if (/^https?:/.test(h)) ev('out:' + h.replace(/^https?:\/\//, ''));
    else if (/#brif$/.test(h)) ev('order');
    else if (a.matches('.opt')) { var i = a.querySelector('input'); if (i && !i.disabled) ev('quiz:' + i.name.replace('[]', '') + '/' + i.value); }
    else if (a.matches('summary')) ev(a.closest('.fq') ? 'faq' : 'service');
    else if (a.matches('.js-theme')) ev('theme');
    else if (a.matches('.sm__go')) ev('sample');
  }, true);

  // Which blocks were really seen, and the last step of the order form: the phone field.
  if (window.IntersectionObserver) { var io = new IntersectionObserver(function (l) { l.forEach(function (x) { if (x.isIntersecting) { io.unobserve(x.target); ev('see:' + x.target.id); } }); }, { rootMargin: '-45% 0px -45% 0px' }); d.querySelectorAll('main section[id],#etaplar').forEach(function (x) { io.observe(x); }); }
  var tel = d.querySelector('.js-quiz [name=phone]'); if (tel) tel.addEventListener('focus', function () { ev('quiz:phone'); }, { once: true });

  // Counters load after the page is ready, so they never slow the first screen.
  var c = {}; try { c = JSON.parse(d.getElementById('k3-ads').textContent); } catch (e) {}
  function js(x) { var s = d.createElement('script'); s.async = true; s.src = x; d.head.appendChild(s); }
  function load() {
    var w = window;
    if (c.google) { js('https://www.googletagmanager.com/gtag/js?id=' + c.google); w.dataLayer = w.dataLayer || []; w.gtag = function () { w.dataLayer.push(arguments); }; w.gtag('js', new Date()); w.gtag('config', c.google); }
    if (c.meta) { var f = w.fbq = w._fbq = function () { f.callMethod ? f.callMethod.apply(f, arguments) : f.queue.push(arguments); }; f.push = f; f.loaded = true; f.version = '2.0'; f.queue = []; js('https://connect.facebook.net/en_US/fbevents.js'); f('init', c.meta); f('track', 'PageView'); }
    if (c.yandex) { w.ym = w.ym || function () { (w.ym.a = w.ym.a || []).push(arguments); }; w.ym.l = +new Date(); js('https://mc.yandex.ru/metrika/tag.js'); w.ym(+c.yandex, 'init', { clickmap: true, trackLinks: true, accurateTrackBounce: true }); }
    if (c.tiktok) { var t = w.ttq = w.ttq || []; w.TiktokAnalyticsObject = 'ttq'; ['page', 'track', 'identify', 'ready'].forEach(function (m) { t[m] = function () { t.push([m].concat([].slice.call(arguments))); }; }); t._i = {}; t._i[c.tiktok] = []; t._i[c.tiktok]._u = 'https://analytics.tiktok.com/i18n/pixel/events.js'; t._t = {}; t._t[c.tiktok] = +new Date(); t._o = {}; js('https://analytics.tiktok.com/i18n/pixel/events.js?sdkid=' + c.tiktok + '&lib=ttq'); t.page(); }
  }
  if (d.readyState === 'complete') load(); else addEventListener('load', load);
  // app.js calls this once the order is accepted.
  window.k3lead = function () {
    ev('lead');
    if (window.gtag) { gtag('event', 'generate_lead'); if (c.label) gtag('event', 'conversion', { send_to: c.google + '/' + c.label }); }
    if (window.fbq) fbq('track', 'Lead');
    if (window.ym) ym(+c.yandex, 'reachGoal', 'lead');
    if (window.ttq) ttq.track('SubmitForm');
  };
})();
