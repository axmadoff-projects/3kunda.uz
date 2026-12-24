// /api-doc/ viewer: loads /api-doc/spec.json (cookie-protected) and renders a Swagger-like reference. No dependencies.
(function () {
  'use strict';
  var app = document.getElementById('app'), S, OPS = {}, OPKEY = {}, SCH, ST = { sev: 'all', method: 'all', tab: 'all', tg: '', sn: 'curl' }, bound = false;
  var COLORS = { GET: 'get', POST: 'post', PUT: 'put', PATCH: 'patch', DELETE: 'del' };
  var store = { get: function (k) { try { return localStorage.getItem('adoc_' + k) || ''; } catch (e) { return ''; } }, set: function (k, v) { try { localStorage.setItem('adoc_' + k, v); } catch (e) {} } };

  var LANG = (function () { try { return localStorage.getItem('adoc_lang') || (/^uz/i.test(navigator.language) ? 'uz' : 'ru'); } catch (e) { return 'ru'; } })();
  var UZ = window.ADOC_UZ || {};
  function t(k) { var v = LANG === 'uz' && UZ[k] ? UZ[k] : k; for (var i = 1; i < arguments.length; i++) v = v.replace('{' + (i - 1) + '}', arguments[i]); return v; }
  function trNode(n) {
    if (LANG !== 'uz') return;
    if (n.nodeType === 3) {
      var raw = n.nodeValue, c = raw.trim();
      if (c && UZ[c]) n.nodeValue = raw.replace(c, UZ[c]);
    } else if (n.nodeType === 1 && !/^(CODE|PRE|SCRIPT|STYLE|TEXTAREA)$/.test(n.tagName) && !(n.classList && (n.classList.contains('pr__d') || n.classList.contains('nospan')))) {
      ['placeholder', 'title', 'aria-label'].forEach(function (a) { var v = n.getAttribute(a); if (v && UZ[v]) n.setAttribute(a, UZ[v]); });
      for (var c = n.firstChild; c; c = c.nextSibling) trNode(c);
    }
  }
  new MutationObserver(function (ms) { ms.forEach(function (m) { m.addedNodes.forEach(trNode); }); }).observe(app, { childList: true, subtree: true });
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function md(s) { return esc(s).replace(/\*\*(.+?)\*\*/g, '<b>$1</b>').replace(/\n/g, '<br>'); }
  function $(s, r) { return (r || document).querySelector(s); }
  function $$(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }
  function copy(t, btn) {
    (navigator.clipboard ? navigator.clipboard.writeText(t) : Promise.reject()).catch(function () {
      var a = document.createElement('textarea'); a.value = t; document.body.appendChild(a); a.select(); try { document.execCommand('copy'); } catch (e) {} a.remove();
    });
    if (btn) { var o = btn.textContent; btn.textContent = t('Скопировано'); btn.classList.add('is-ok'); setTimeout(function () { btn.textContent = o; btn.classList.remove('is-ok'); }, 1200); }
  }

  /* ---------- types ---------- */
  function parseT(t) {
    t = String(t || 'string').trim();
    var a = /^array of (.+)$/.exec(t);
    if (a) return { k: 'arr', of: parseT(a[1]) };
    if (t === 'array') return { k: 'arr', of: { k: 'p', t: 'any' } };
    if (SCH[t]) return { k: 'ref', n: t };
    var f = /\(([^)]+)\)/.exec(t), base = t.split(/[\s(\[]/)[0], en = /\[(.+)\]/.exec(t);
    return { k: 'p', t: base, f: f ? f[1] : '', en: en ? en[1] : '' };
  }
  function typeHtml(t) {
    var p = parseT(t);
    return (function r(p) {
      if (p.k === 'arr') return '<span class="ty-arr">array&lt;</span>' + r(p.of) + '<span class="ty-arr">&gt;</span>';
      if (p.k === 'ref') return '<a class="ty-ref" href="#/schema/' + encodeURIComponent(p.n) + '">' + esc(p.n) + '</a>';
      return '<span class="ty-p">' + esc(p.t) + '</span>' + (p.f ? '<i class="ty-f">' + esc(p.f) + '</i>' : '') + (p.en ? '<i class="ty-f" title="варианты">' + esc(p.en) + '</i>' : '');
    })(p);
  }
  function refOf(p) { return p.k === 'ref' ? p.n : p.k === 'arr' ? refOf(p.of) : null; }

  /* ---------- examples + validation ---------- */
  function exPrim(p, name) {
    var n = (name || '').toLowerCase();
    if (p.en) { var e = p.en.split(/[\s,]+/)[0]; return /^-?\d+$/.test(e) ? +e : e; }
    if (p.t === 'integer') return /id$/.test(n) ? 1 : 0;
    if (p.t === 'number') return 0;
    if (p.t === 'boolean') return true;
    if (p.t === 'object') return {};
    if (/date|time|dt$/.test(n)) return /time/.test(n) ? '2026-01-28T10:00:00' : '2026-01-28';
    return 'string';
  }
  function exOf(t, name, depth, stack) {
    var p = typeof t === 'string' ? parseT(t) : t;
    if (p.k === 'arr') return [exOf(p.of, name, depth, stack)];
    if (p.k === 'ref') return exSchema(p.n, depth, stack);
    return exPrim(p, name);
  }
  function exSchema(n, depth, stack) {
    stack = stack || [];
    if (stack.indexOf(n) > -1 || (depth || 0) > 5 || !SCH[n]) return {};
    var o = {}, st = stack.concat(n);
    SCH[n].p.forEach(function (p) { o[p[0]] = exOf(p[1], p[0], (depth || 0) + 1, st); });
    return o;
  }
  function exRows(rows) { var o = {}; rows.forEach(function (p) { o[p[0]] = exOf(p[1], p[0], 1, []); }); return o; }
  function bodyEx(b) { return b ? (b.ref ? exSchema(b.ref, 0, []) : exRows(b.in || [])) : null; }

  function validate(v, t, path, errs, d) {
    var p = typeof t === 'string' ? parseT(t) : t;
    if (d > 8 || errs.length > 40) return;
    if (v === null || v === undefined) return;
    if (p.k === 'arr') {
      if (!Array.isArray(v)) { errs.push(path + t(': ожидается массив')); return; }
      v.slice(0, 3).forEach(function (x, i) { validate(x, p.of, path + '[' + i + ']', errs, d + 1); });
    } else if (p.k === 'ref') {
      if (typeof v !== 'object' || Array.isArray(v)) { errs.push(path + t(': ожидается объект ') + p.n); return; }
      checkObj(v, SCH[p.n].p, path, errs, d + 1);
    } else if (p.t === 'integer') { if (typeof v !== 'number' || v % 1) errs.push(path + t(': ожидается integer')); }
    else if (p.t === 'number') { if (typeof v !== 'number') errs.push(path + t(': ожидается number')); }
    else if (p.t === 'boolean') { if (typeof v !== 'boolean') errs.push(path + t(': ожидается boolean')); }
    else if (p.t === 'string') { if (typeof v !== 'string') errs.push(path + t(': ожидается string')); }
  }
  function checkObj(v, rows, path, errs, d) {
    var known = {};
    rows.forEach(function (p) {
      known[p[0]] = 1;
      if (v[p[0]] === undefined || v[p[0]] === null) { if (p[2]) errs.push((path ? path + '.' : '') + p[0] + t(': обязательное поле отсутствует')); return; }
      validate(v[p[0]], p[1], (path ? path + '.' : '') + p[0], errs, d);
    });
    Object.keys(v).forEach(function (k) { if (!known[k]) errs.push((path ? path + '.' : '') + k + t(': поля нет в схеме')); });
  }
  function validateBody(v, b) {
    var errs = [];
    if (b.ref) { if (typeof v !== 'object' || v === null || Array.isArray(v)) return [t('ожидается объект ') + b.ref]; checkObj(v, SCH[b.ref].p, '', errs, 0); }
    else if (b.in) checkObj(v, b.in, '', errs, 0);
    return errs;
  }

  /* ---------- schema tree ---------- */
  function rowHtml(p, depth) {
    var r = refOf(parseT(p[1])), nest = r && depth < 8;
    var h = '<div class="pr"><div class="pr__n"><code>' + esc(p[0]) + '</code>' + (p[2] ? '<b class="req" title="обязательное">*</b>' : '') + '</div><div class="pr__t">' + typeHtml(p[1]) + '</div><div class="pr__d">' + md(p[3]) + '</div></div>';
    if (nest) h += '<details class="nest" data-ref="' + esc(r) + '" data-d="' + (depth + 1) + '"><summary>' + esc(r) + '</summary><div class="nest__b"></div></details>';
    return h;
  }
  function rowsHtml(rows, depth) {
    if (!rows.length) return '<p class="muted">Нет полей.</p>';
    return '<div class="pt"><div class="pt__h"><span>Поле</span><span>Тип</span><span>Описание</span></div>' + rows.map(function (p) { return rowHtml(p, depth || 0); }).join('') + '</div>';
  }
  function fillNest(d) {
    if (d.dataset.f) return; d.dataset.f = 1;
    var s = SCH[d.dataset.ref]; $('.nest__b', d).innerHTML = s ? rowsHtml(s.p, +d.dataset.d) : '';
  }
  document.addEventListener('toggle', function (e) { if (e.target.classList && e.target.classList.contains('nest') && e.target.open) fillNest(e.target); }, true);
  function expandAll(root, levels) {
    (function go(r, l) {
      $$('details.nest', r).forEach(function (d) { if (d.closest('.nest__b') && d.parentNode.closest('.nest') && l < 0) return; d.open = true; fillNest(d); if (l > 0) go(d, l - 1); });
    })(root, levels);
  }

  /* ---------- views ---------- */
  function mBadge(m) { return '<b class="mb mb--' + COLORS[m] + '">' + m + '</b>'; }
  function opHref(o) { return '#/op/' + encodeURIComponent(o.id); }
  function opLink(o) { return '<a class="oplink" href="' + opHref(o) + '">' + mBadge(o.m) + '<code>' + esc(o.path) + '</code></a>'; }

  function lsGet(k, d) { try { return JSON.parse(localStorage.getItem('adoc_' + k)) || d; } catch (e) { return d; } }
  function lsSet(k, v) { try { localStorage.setItem('adoc_' + k, JSON.stringify(v)); } catch (e) {} }
  function parseQ(q) {
    var f = {}, rest = [];
    q.split(/\s+/).filter(Boolean).forEach(function (w) { var m = /^(tag|m|method|path):(.+)$/.exec(w); if (m) f[m[1] === 'method' ? 'm' : m[1]] = m[2]; else rest.push(w); });
    return { f: f, rest: rest.join(' ') };
  }
  function opMatch(o, pq) {
    if (pq.f.tag && o.tag.toLowerCase().indexOf(pq.f.tag) < 0) return false;
    if (pq.f.m && o.m.toLowerCase() !== pq.f.m) return false;
    if (pq.f.path && o.path.toLowerCase().indexOf(pq.f.path) < 0) return false;
    return !pq.rest || pq.rest.split(' ').every(function (x) { return o._s.indexOf(x) > -1; });
  }
  function toggleFav(id) { var f = lsGet('fav', []), i = f.indexOf(id); if (i > -1) f.splice(i, 1); else f.push(id); lsSet('fav', f); }
  function pushRecent(id) { var r = lsGet('rec', []).filter(function (x) { return x !== id; }); r.unshift(id); lsSet('rec', r.slice(0, 15)); }

  /* ---------- export + code snippets ---------- */
  function jsType(tt) {
    var p = typeof tt === 'string' ? parseT(tt) : tt;
    if (p.k === 'arr') return { type: 'array', items: jsType(p.of) };
    if (p.k === 'ref') return { $ref: '#/components/schemas/' + p.n };
    var o = { type: p.t === 'any' ? undefined : p.t };
    if (p.f) o.format = p.f;
    return o;
  }
  function jsSchema(rows) {
    var pr = {}, rq = []; rows.forEach(function (p) { var x = jsType(p[1]); if (p[3]) x.description = p[3]; pr[p[0]] = x; if (p[2]) rq.push(p[0]); });
    var o = { type: 'object', properties: pr }; if (rq.length) o.required = rq; return o;
  }
  function toOpenAPI() {
    var paths = {}, comp = {};
    Object.keys(SCH).forEach(function (n) { comp[n] = jsSchema(SCH[n].p); });
    S.ops.forEach(function (o) {
      var ps = [];
      o.h.concat(o.q, o.pa).forEach(function (p) { var kind = o.h.indexOf(p) > -1 ? 'header' : o.q.indexOf(p) > -1 ? 'query' : 'path'; ps.push({ name: p[0], in: kind, required: kind === 'path' || !!p[2], description: p[3], schema: jsType(p[1]) }); });
      var rs = {};
      Object.keys(o.r).forEach(function (c) { var r = o.r[c], e = { description: r.desc || 'OK' }; if (r.ref || r.in) { var sc = r.ref ? { $ref: '#/components/schemas/' + r.ref } : jsSchema(r.in); e.content = {}; e.content[r.ct && r.ct !== '/' ? r.ct : 'application/json'] = { schema: sc }; } rs[c] = e; });
      ['400', '401', '403', '404', '500'].forEach(function (c) { rs[c] = { description: S.errors.codes[c], content: { 'application/json': { schema: { $ref: '#/components/schemas/ResultAsync' } } } }; });
      var op = { operationId: o.id, summary: o.s, description: o.d || undefined, tags: o.tags, parameters: ps, responses: rs };
      if (o.auth) op.security = [{ bearerAuth: [] }]; else op.security = [];
      if (o.rb) { var ct = o.rb.ct && o.rb.ct !== '/' ? o.rb.ct : 'application/json', c = {}; c[ct] = { schema: o.rb.ref ? { $ref: '#/components/schemas/' + o.rb.ref } : jsSchema(o.rb.in || []) }; op.requestBody = { required: !!o.rb.req, content: c }; }
      (paths[o.path] = paths[o.path] || {})[o.m.toLowerCase()] = op;
    });
    return { openapi: '3.0.3', info: { title: S.info.title, version: S.info.version }, servers: [{ url: S.info.server }], paths: paths, components: { schemas: comp, securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer' } } } };
  }
  function toPostman() {
    var by = {};
    S.ops.forEach(function (o) {
      var hd = o.h.map(function (p) { return { key: p[0], value: p[0] === 'Accept-Language' ? 'ru' : (p[0] === 'requestId' ? '{{$guid}}' : '') }; });
      if (o.rb) hd.push({ key: 'Content-Type', value: 'application/json' });
      var item = { name: o.s || o.id, request: { method: o.m, header: hd, url: { raw: '{{baseUrl}}' + o.path, host: ['{{baseUrl}}'], path: o.path.replace(/^\//, '').split('/') } } };
      if (o.auth) item.request.auth = { type: 'bearer', bearer: [{ key: 'token', value: '{{token}}', type: 'string' }] };
      if (o.rb) item.request.body = { mode: 'raw', raw: JSON.stringify(bodyEx(o.rb), null, 2), options: { raw: { language: 'json' } } };
      (by[o.tag] = by[o.tag] || []).push(item);
    });
    return { info: { name: S.info.title, schema: 'https://schema.getpostman.com/json/collection/v2.1.0/collection.json' }, variable: [{ key: 'baseUrl', value: S.info.server }, { key: 'token', value: '' }], item: S.tags.map(function (g) { return { name: g, item: by[g] }; }) };
  }
  function download(name, obj) {
    var a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([JSON.stringify(obj, null, 2)], { type: 'application/json' })); a.download = name; document.body.appendChild(a); a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 500);
  }
  function snippet(lang, r) {
    var hk = Object.keys(r.headers), q = function (v) { return JSON.stringify(v); };
    if (lang === 'js') return "const res = await fetch(" + q(r.url) + ", {\n  method: " + q(r.method) + ",\n  headers: " + JSON.stringify(r.headers, null, 2).replace(/\n/g, '\n  ') + (r.body ? ",\n  body: JSON.stringify(" + JSON.stringify(safeJson(r.body), null, 2).replace(/\n/g, '\n  ') + ")" : '') + "\n});\nconsole.log(res.status, await res.json());";
    if (lang === 'py') return "import requests\n\nres = requests.request(\n    " + q(r.method) + ", " + q(r.url) + ",\n    headers=" + JSON.stringify(r.headers, null, 4).replace(/\n/g, '\n    ') + (r.body ? ",\n    json=" + JSON.stringify(safeJson(r.body), null, 4).replace(/\n/g, '\n    ').replace(/\btrue\b/g, 'True').replace(/\bfalse\b/g, 'False').replace(/\bnull\b/g, 'None') : '') + "\n)\nprint(res.status_code, res.text)";
    if (lang === 'php') return "<?php\n$ch = curl_init(" + q(r.url) + ");\ncurl_setopt_array($ch, [\n    CURLOPT_CUSTOMREQUEST => " + q(r.method) + ",\n    CURLOPT_RETURNTRANSFER => true,\n    CURLOPT_HTTPHEADER => [" + hk.map(function (k) { return '\n        ' + q(k + ': ' + r.headers[k]); }).join(',') + "\n    ]," + (r.body ? "\n    CURLOPT_POSTFIELDS => " + q(JSON.stringify(safeJson(r.body))) + "," : '') + "\n]);\necho curl_exec($ch);";
    return curl(r);
  }
  function safeJson(b) { try { return JSON.parse(b); } catch (e) { return b; } }
  function mdOp(o) {
    var L = ['## ' + o.m + ' ' + o.path, '', o.s, ''];
    if (o.d) L.push(o.d, '');
    var tb = function (title, rows) { if (rows.length) { L.push('### ' + title, '', '| ' + t('Имя') + ' | ' + t('Тип') + ' | ' + t('Описание') + ' |', '|---|---|---|'); rows.forEach(function (p) { L.push('| `' + p[0] + '`' + (p[2] ? ' *' : '') + ' | ' + p[1] + ' | ' + String(p[3] || '').replace(/\n/g, ' ').replace(/\|/g, '\\|') + ' |'); }); L.push(''); } };
    tb(t('Заголовки'), o.h); tb('Path', o.pa); tb('Query', o.q);
    if (o.rb) { tb(t('Тело запроса') + (o.rb.ref ? ' (' + o.rb.ref + ')' : ''), o.rb.ref ? SCH[o.rb.ref].p : o.rb.in || []); L.push('```json', JSON.stringify(bodyEx(o.rb), null, 2), '```', ''); }
    Object.keys(o.r).forEach(function (c) { var r = o.r[c]; if (r.ref) { tb(t('Ответы') + ' ' + c + ' (' + r.ref + ')', SCH[r.ref].p); } });
    return L.join('\n');
  }

  function sidebar() {
    var q = ($('#q') && $('#q').value || '').trim().toLowerCase(), tags = {}, pq = parseQ(q), fav = lsGet('fav', []), rec = lsGet('rec', []);
    S.ops.forEach(function (o) {
      if (ST.method !== 'all' && o.m !== ST.method) return;
      if (ST.tab === 'fav' && fav.indexOf(o.id) < 0) return;
      if (ST.tab === 'rec' && rec.indexOf(o.id) < 0) return;
      if (!opMatch(o, pq)) return;
      (tags[o.tag] = tags[o.tag] || []).push(o);
    });
    var cur = decodeURIComponent((/^#\/op\/(.+)$/.exec(location.hash) || [])[1] || '');
    var h = '<div class="stabs">' + [['all', 'Все'], ['fav', '★ Избранное'], ['rec', 'Недавние']].map(function (x) { return '<button type="button" class="' + (ST.tab === x[0] ? 'on' : '') + '" data-tab="' + x[0] + '">' + t(x[1]) + (x[0] === 'fav' && fav.length ? ' <i>' + fav.length + '</i>' : '') + '</button>'; }).join('') + '</div><div class="mf">' + ['all', 'GET', 'POST', 'PUT', 'PATCH', 'DELETE'].map(function (m) { return '<button type="button" class="chip' + (ST.method === m ? ' on' : '') + '" data-m="' + m + '">' + (m === 'all' ? t('Все') : m) + '</button>'; }).join('') + '<button type="button" class="chip chip--g" data-tgall="1" title="Свернуть/развернуть всё">⇅</button></div>';
    var keys = S.tags.filter(function (t) { return tags[t]; });
    h += keys.map(function (t) {
      var l = tags[t], open = q || ST.tab !== 'all' || ST.tg === 'open' || (ST.tg !== 'closed' && ST.method !== 'all') || l.some(function (o) { return o.id === cur; });
      return '<details class="tg"' + (open ? ' open' : '') + '><summary><span>' + esc(t) + '</span><i>' + l.length + '</i></summary>' + l.map(function (o) {
        return '<a class="si' + (o.id === cur ? ' on' : '') + '" href="' + opHref(o) + '">' + (fav.indexOf(o.id) > -1 ? '<u class="fv">★</u>' : '') + mBadge(o.m) + '<span><code>' + esc(o.path.replace(/^\/1\.0\.0/, '')) + '</code><em>' + esc(o.s) + '</em></span></a>';
      }).join('') + '</details>';
    }).join('') || '<p class="muted pad">' + t(ST.tab === 'fav' ? 'Пока пусто: нажмите ★ на странице метода.' : 'Ничего не найдено.') + '</p>';
    $('#side').innerHTML = h;
  }

  function home() {
    var by = {}; S.ops.forEach(function (o) { by[o.tag] = (by[o.tag] || 0) + 1; });
    var errs = S.findings.filter(function (f) { return f.sev === 'warn' || f.sev === 'error'; }).length;
    return '<section class="hero"><p class="kick">Справочник API</p><h1>' + esc(S.info.title) + '</h1><p class="lead">Все методы, запросы и ответы связаны со схемами. Ищите по пути, названию, полю или описанию, смотрите вложенные структуры, проверяйте JSON по схеме и отправляйте запросы прямо отсюда.</p>' +
      '<div class="kpis"><div><b>' + S.ops.length + '</b><span>методов</span></div><div><b>' + Object.keys(S.schemas).length + '</b><span>схем</span></div><div><b>' + S.tags.length + '</b><span>разделов</span></div><div><a href="#/findings"><b>' + errs + '</b><span>замечаний к документу</span></a></div></div></section>' +
      '<section class="card"><h2>Авторизация</h2><p>В исходном PDF схема авторизации не описана, хотя у каждого метода есть ответ 401. Принято: токен из <a href="#/op/getToken">POST /getToken</a> передаётся в заголовке <code>Authorization: Bearer &lt;token&gt;</code>. Укажите токен в поле «Доступ» вверху, он подставится в запросы. Формат нужно подтвердить у разработчиков.</p>' +
      '<p>Заголовки <code>requestId</code> и <code>Accept-Language</code> нужны почти во всех методах, подставляются автоматически.</p></section>' +
      '<section class="card"><h2>Общий формат ответа и ошибок</h2><p>Успешный ответ: <code>{ code, msg, responseBody }</code>. Ошибки 400, 401, 403, 404 и 500 у всех методов одинаковы: схема <a class="ty-ref" href="#/schema/ResultAsync">ResultAsync</a> <code>{ code, msg, oraMsg }</code>.</p>' +
      '<div class="errs">' + Object.keys(S.errors.codes).map(function (c) { return '<div><b class="sc sc--e">' + c + '</b><span>' + esc(S.errors.codes[c]) + '</span></div>'; }).join('') + '</div></section>' +
      '<h2 class="sh">Разделы</h2><div class="tbars">' + S.tags.slice().sort(function (a, b) { return by[b] - by[a]; }).slice(0, 8).map(function (g) { return '<a href="#/tag/' + encodeURIComponent(g) + '"><span>' + esc(g) + '</span><i style="width:' + Math.round(by[g] / Math.max.apply(null, Object.keys(by).map(function (k) { return by[k]; })) * 100) + '%"></i><b>' + by[g] + '</b></a>'; }).join('') + '</div><div class="tcards">' + S.tags.map(function (g) { return '<a class="tcard" href="#/tag/' + encodeURIComponent(g) + '"><b>' + esc(g) + '</b><span>' + by[g] + ' ' + t('методов') + '</span></a>'; }).join('') + '</div>';
  }

  function tagView(tg) {
    var l = S.ops.filter(function (o) { return o.tag === tg; });
    return '<section class="hero hero--s"><p class="kick">Раздел</p><h1>' + esc(tg) + '</h1><p class="lead">' + l.length + ' ' + t('методов') + '</p></section><div class="card nopad">' + l.map(function (o) {
      return '<a class="orow" href="' + opHref(o) + '">' + mBadge(o.m) + '<code>' + esc(o.path) + '</code><span>' + esc(o.s) + '</span></a>';
    }).join('') + '</div>';
  }

  function paramTable(title, rows) {
    if (!rows.length) return '';
    return '<h4>' + title + '</h4><div class="pt pt--p"><div class="pt__h"><span>Имя</span><span>Тип</span><span>Описание</span></div>' + rows.map(function (p) {
      return '<div class="pr"><div class="pr__n"><code>' + esc(p[0]) + '</code>' + (p[2] ? '<b class="req">*</b>' : '') + '</div><div class="pr__t">' + typeHtml(p[1]) + '</div><div class="pr__d">' + md(p[3]) + '</div></div>';
    }).join('') + '</div>';
  }
  function bodyBlock(b, kind) {
    var ex = bodyEx(b);
    return '<div class="bb"><div class="bb__h"><span class="ct">' + esc(b.ct || 'application/json') + '</span>' + (b.ref ? '<a class="ty-ref big" href="#/schema/' + encodeURIComponent(b.ref) + '">' + esc(b.ref) + '</a>' : '<span class="muted">схема описана в методе</span>') + (b.assumed ? '<span class="tag-warn" title="В PDF связи нет, установлена по имени">предположение</span>' : '') + '</div>' +
      '<div class="tabs2" data-t="' + kind + '"><button type="button" class="on" data-p="s">Схема</button><button type="button" data-p="e">Пример</button></div>' +
      '<div class="tp tp--s">' + (b.ref ? '<div class="tools"><button type="button" class="lnk" data-expand>Развернуть вложенные</button></div>' + rowsHtml(SCH[b.ref] ? SCH[b.ref].p : [], 0) : rowsHtml(b.in || [], 0)) + '</div>' +
      '<div class="tp tp--e" hidden><div class="tools"><button type="button" class="lnk" data-copy="' + esc(JSON.stringify(ex, null, 2)) + '">Копировать</button></div><pre class="code">' + esc(JSON.stringify(ex, null, 2)) + '</pre></div></div>';
  }

  function opView(o) {
    var h = '<div class="crumbs"><a href="#/">Справочник</a><i>/</i><a href="#/tag/' + encodeURIComponent(o.tag) + '">' + esc(o.tag) + '</a></div>';
    h += '<header class="oph"><div class="oph__l">' + mBadge(o.m) + '<code class="oph__p">' + esc(o.path) + '</code><button type="button" class="lnk" data-copy="' + esc(o.path) + '">Копировать</button><button type="button" class="lnk" data-fav="' + esc(o.id) + '">' + (lsGet('fav', []).indexOf(o.id) > -1 ? '★ В избранном' : '☆ В избранное') + '</button><button type="button" class="lnk" data-md="' + esc(o.id) + '">Копировать как Markdown</button></div><h1>' + esc(o.s || o.id) + '</h1>' +
      '<div class="meta"><span title="operationId">' + esc(o.id) + '</span>' + o.tags.map(function (t) { return '<a href="#/tag/' + encodeURIComponent(t) + '">' + esc(t) + '</a>'; }).join('') + (o.auth ? '<span class="lock">Bearer-токен</span>' : '<span class="lock lock--o">Без токена</span>') + '</div>' +
      (o.d ? '<p class="desc">' + md(o.d) + '</p>' : '') + '</header>';
    h += '<div class="opg"><div class="opg__d">';
    h += '<section class="card"><h3>Запрос</h3>' + paramTable('Заголовки', o.h) + paramTable('Path-параметры', o.pa) + paramTable('Query-параметры', o.q);
    if (!o.h.length && !o.pa.length && !o.q.length && !o.rb) h += '<p class="muted">Параметров нет.</p>';
    if (o.rb) h += '<h4>Тело запроса' + (o.rb.req ? ' <b class="req">*</b>' : '') + '</h4>' + bodyBlock(o.rb, 'rq');
    h += '</section><section class="card"><h3>Ответы</h3>';
    Object.keys(o.r).forEach(function (c) {
      var r = o.r[c];
      h += '<div class="resp"><div class="resp__h"><b class="sc sc--' + (c[0] === '2' ? 'ok' : 'e') + '">' + c + '</b><span>' + esc(r.desc) + '</span></div>' + (r.ref || r.in ? bodyBlock(r, 'rs') : '<p class="muted">Схема ответа в документе не описана.</p>') + '</div>';
    });
    h += '<details class="resp resp--e"><summary><span class="sc sc--e">400</span><span class="sc sc--e">401</span><span class="sc sc--e">403</span><span class="sc sc--e">404</span><span class="sc sc--e">500</span><em>Ошибки, одинаковы у всех методов</em></summary><p class="muted">Тело: <a class="ty-ref" href="#/schema/ResultAsync">ResultAsync</a> <code>{ code, msg, oraMsg }</code></p>' + '<div class="errs">' + Object.keys(S.errors.codes).map(function (c) { return '<div><b class="sc sc--e">' + c + '</b><span>' + esc(S.errors.codes[c]) + '</span></div>'; }).join('') + '</div></details></section>';
    var sib = S.ops.filter(function (x) { return x.tag === o.tag; }), si = sib.indexOf(o), pv = sib[si - 1], nx = sib[si + 1];
    h += '<div class="pn">' + (pv ? '<a href="' + opHref(pv) + '"><small>← ' + t('Предыдущий') + '</small>' + mBadge(pv.m) + ' <code>' + esc(pv.path) + '</code></a>' : '<span></span>') + (nx ? '<a class="pn__r" href="' + opHref(nx) + '"><small>' + t('Следующий') + ' →</small>' + mBadge(nx.m) + ' <code>' + esc(nx.path) + '</code></a>' : '') + '</div>';
    h += '</div><aside class="opg__t">' + tryIt(o) + '<div class="card snip"><h3>Код запроса</h3><div class="tabs2" id="sn">' + [['curl', 'cURL'], ['js', 'JavaScript'], ['py', 'Python'], ['php', 'PHP']].map(function (x) { return '<button type="button" class="' + (ST.sn === x[0] ? 'on' : '') + '" data-sn="' + x[0] + '">' + x[1] + '</button>'; }).join('') + '</div><div class="tools"><button type="button" class="lnk" data-snc="1">Копировать</button></div><pre class="code sm nospan" id="snb"></pre></div></aside></div>';
    return h;
  }

  /* ---------- try it ---------- */
  function uuid() { return (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : 'req-' + Date.now(); }
  function tryIt(o) {
    var ex = o.rb ? JSON.stringify(bodyEx(o.rb), null, 2) : '';
    var f = function (rows, kind) {
      return rows.map(function (p) {
        var v = kind === 'h' ? (p[0] === 'requestId' ? uuid() : p[0] === 'Accept-Language' ? 'ru' : '') : '';
        return '<label class="tf"><span>' + esc(p[0]) + (p[2] ? '<b class="req">*</b>' : '') + '</span><input data-k="' + kind + '" data-n="' + esc(p[0]) + '" data-r="' + p[2] + '" value="' + esc(v) + '" placeholder="' + esc(parseT(p[1]).t || '') + '" autocomplete="off" spellcheck="false"></label>';
      }).join('');
    };
    return '<div class="card try"><h3>Проверить запрос</h3><p class="muted sm">Запрос уходит из вашего браузера на указанный сервер. Сервер из PDF (localhost:9191) — заглушка: укажите тестовый стенд в поле «Доступ». Боевые данные не отправляйте.</p>' +
      (o.h.length ? '<h5>Заголовки</h5>' + f(o.h, 'h') : '') + (o.pa.length ? '<h5>Path</h5>' + f(o.pa, 'p') : '') + (o.q.length ? '<h5>Query</h5>' + f(o.q, 'q') : '') +
      (o.rb ? '<h5>Тело (JSON)</h5><textarea class="tbody" spellcheck="false" rows="12">' + esc(ex) + '</textarea><div class="vrow"><button type="button" class="btn2" data-act="val">Проверить по схеме</button><button type="button" class="lnk" data-act="reset">Сбросить пример</button></div><div class="vres" hidden></div>' : '') +
      '<div class="tact"><button type="button" class="btn1" data-act="send">Отправить</button><button type="button" class="btn2" data-act="mock">Mock-ответ</button><button type="button" class="btn2" data-act="curl">Копировать cURL</button></div><div class="tout" hidden></div><details class="hist"><summary>История запросов</summary><div class="hl">' + histHtml(o) + '</div></details></div>';
  }
  function histHtml(o) {
    var l = lsGet('hist', []).filter(function (x) { return x.id === o.id; });
    return l.length ? l.map(function (x, i) { return '<div class="hi"><b class="sc sc--' + (x.ok ? 'ok' : 'e') + '">' + x.st + '</b><span>' + new Date(x.ts).toLocaleTimeString() + ' · ' + x.ms + ' ' + t('мс') + '</span>' + (x.body ? '<button type="button" class="lnk" data-hb="' + x.ts + '">' + t('Подставить тело') + '</button>' : '') + '</div>'; }).join('') : '<p class="muted sm">' + t('Пока пусто.') + '</p>';
  }
  function pushHist(o, st, ok, ms, body) { var l = lsGet('hist', []); l.unshift({ id: o.id, st: st, ok: ok, ms: ms, body: body || '', ts: Date.now() }); lsSet('hist', l.slice(0, 40)); var el = $('.hl'); if (el) el.innerHTML = histHtml(o); }
  function curOp() { return OPS[decodeURIComponent((/^#\/op\/(.+)$/.exec(location.hash) || [])[1] || '')]; }
  function refreshSnip() { var o = curOp(), root = $('.try'), el = $('#snb'); if (o && root && el) el.textContent = snippet(ST.sn, collect(o, root)); }
  function settings() {
    return { server: ($('#srv').value || '').replace(/\/+$/, ''), token: $('#tok').value.trim() };
  }
  function collect(o, root) {
    var st = settings(), path = o.path, qs = [], hd = {}, miss = [];
    $$('input[data-k]', root).forEach(function (i) {
      var v = i.value.trim(), n = i.dataset.n;
      if (!v && i.dataset.r === '1') miss.push(n);
      if (i.dataset.k === 'p') path = path.replace('{' + n + '}', encodeURIComponent(v));
      else if (i.dataset.k === 'q' && v) qs.push(encodeURIComponent(n) + '=' + encodeURIComponent(v));
      else if (i.dataset.k === 'h' && v) hd[n] = v;
    });
    if (o.auth && st.token) hd.Authorization = 'Bearer ' + st.token;
    var body = null, ta = $('.tbody', root);
    if (ta && ta.value.trim()) body = ta.value;
    if (body) hd['Content-Type'] = (o.rb && o.rb.ct && o.rb.ct !== '/') ? o.rb.ct : 'application/json';
    return { url: st.server + path + (qs.length ? '?' + qs.join('&') : ''), method: o.m, headers: hd, body: body, miss: miss, noauth: o.auth && !st.token };
  }
  function curl(r) {
    var c = "curl -X " + r.method + " '" + r.url + "'";
    Object.keys(r.headers).forEach(function (k) { c += " \\\n  -H '" + k + ': ' + r.headers[k].replace(/'/g, "'\\''") + "'"; });
    if (r.body) c += " \\\n  -d '" + r.body.replace(/'/g, "'\\''") + "'";
    return c;
  }
  function pretty(t) { try { return JSON.stringify(JSON.parse(t), null, 2); } catch (e) { return t; } }
  function onAct(e) {
    var b = e.target.closest('[data-act]'); if (!b) return;
    var root = b.closest('.try'), o = OPS[decodeURIComponent((/^#\/op\/(.+)$/.exec(location.hash) || [])[1] || '')];
    if (!o) return;
    var act = b.dataset.act, out = $('.tout', root), ta = $('.tbody', root);
    if (act === 'reset') { ta.value = JSON.stringify(bodyEx(o.rb), null, 2); $('.vres', root).hidden = true; return; }
    if (act === 'val') {
      var vr = $('.vres', root); vr.hidden = false;
      try {
        var errs = validateBody(JSON.parse(ta.value), o.rb);
        vr.className = 'vres ' + (errs.length ? 'bad' : 'good');
        vr.innerHTML = errs.length ? '<b>' + t('Не совпадает со схемой') + ' (' + errs.length + '):</b><ul>' + errs.map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ul>' : t('JSON соответствует схеме.');
      } catch (x) { vr.className = 'vres bad'; vr.textContent = t('Некорректный JSON: ') + x.message; }
      return;
    }
    if (act === 'mock') {
      var ok = o.r['200'] || o.r[Object.keys(o.r)[0]], mk = ok && ok.ref ? exSchema(ok.ref, 0, []) : ok && ok.in ? exRows(ok.in) : {};
      out.hidden = false; out.innerHTML = '<p class="vres good">' + t('Mock: пример ответа по схеме, запрос не отправлялся.') + '</p><pre class="code">' + esc(JSON.stringify(mk, null, 2)) + '</pre>'; return;
    }
    var r = collect(o, root);
    if (act === 'curl') { copy(curl(r), b); return; }
    if (act !== 'send') return;
    out.hidden = false;
    if (r.miss.length) { out.innerHTML = '<p class="vres bad">' + t('Заполните обязательные: ') + esc(r.miss.join(', ')) + '</p>'; return; }
    if (!settings().server) { out.innerHTML = '<p class="vres bad">Укажите сервер в поле «Доступ».</p>'; return; }
    out.innerHTML = '<p class="muted">Отправляю…</p>'; b.disabled = true;
    var t0 = performance.now(), ac = new AbortController(), to = setTimeout(function () { ac.abort(); }, 30000);
    fetch(r.url, { method: r.method, headers: r.headers, body: r.body, signal: ac.signal }).then(function (res) {
      return res.text().then(function (txt) { return { res: res, txt: txt }; });
    }).then(function (x) {
      var ms = Math.round(performance.now() - t0), txt = pretty(x.txt), hs = []; pushHist(o, x.res.status, x.res.ok, ms, r.body);
      x.res.headers.forEach(function (v, k) { hs.push(k + ': ' + v); });
      var chk = '', s = o.r[String(x.res.status)] || (x.res.status < 300 ? o.r['200'] : null);
      if (x.res.ok && s && s.ref) {
        try { var er = []; checkObj(JSON.parse(x.txt), SCH[s.ref].p, '', er, 0); chk = er.length ? '<div class="vres bad"><b>' + t('Ответ не совпадает со схемой') + ' ' + esc(s.ref) + ' (' + er.length + '):</b><ul>' + er.map(function (z) { return '<li>' + esc(z) + '</li>'; }).join('') + '</ul></div>' : '<div class="vres good">' + t('Ответ соответствует схеме') + ' ' + esc(s.ref) + '.</div>'; } catch (z) { chk = '<div class="vres bad">Ответ не JSON.</div>'; }
      }
      out.innerHTML = '<div class="stat"><b class="sc sc--' + (x.res.ok ? 'ok' : 'e') + '">' + x.res.status + '</b><span>' + esc(x.res.statusText) + '</span><i>' + ms + ' ' + t('мс') + ' · ' + x.txt.length + ' ' + t('байт') + '</i></div>' + (r.noauth ? '<p class="muted sm">Токен не указан: метод может вернуть 401.</p>' : '') + chk + '<details><summary>Заголовки ответа</summary><pre class="code sm">' + esc(hs.join('\n')) + '</pre></details><div class="tools"><button type="button" class="lnk" data-copy="' + esc(txt) + '">Копировать</button></div><pre class="code">' + esc(txt.slice(0, 60000)) + '</pre>';
      if (o.path === '/getToken' || o.path === '/1.0.0/getToken') { try { var j = JSON.parse(x.txt), tk = (j.responseBody || j).token || j.token; if (tk) out.insertAdjacentHTML('afterbegin', '<p class="vres good">Токен получен. <button type="button" class="lnk" data-use="' + esc(tk) + '">Использовать</button></p>'); } catch (z) {} }
    }).catch(function (err) {
      pushHist(o, 'ERR', false, Math.round(performance.now() - t0), r.body);
      out.innerHTML = '<p class="vres bad"><b>' + t('Запрос не выполнен:') + '</b> ' + esc(err.name === 'AbortError' ? t('таймаут 30 с') : err.message) + '. ' + t('Частые причины: сервер недоступен, CORS не разрешён для 3kunda.uz, адрес по http с https-страницы. Скопируйте cURL и выполните в терминале.') + '</p>';
    }).then(function () { clearTimeout(to); b.disabled = false; });
  }

  /* ---------- schemas ---------- */
  function schemaView(n) {
    var s = SCH[n]; if (!s) return notFound(t('Схема {0} не найдена', n));
    var u = s.u, link = function (id) { var o = OPS[id]; return o ? '<li>' + opLink(o) + '<span>' + esc(o.s) + '</span></li>' : ''; };
    var h = '<div class="crumbs"><a href="#/">Справочник</a><i>/</i><a href="#/schemas">Схемы</a></div><header class="oph"><div class="oph__l"><b class="mb mb--sch">schema</b><code class="oph__p">' + esc(n) + '</code><button type="button" class="lnk" data-copy="' + esc(n) + '">Копировать</button></div>' + (s.t ? '<h1>' + esc(s.t) + '</h1>' : '') + '</header>';
    h += '<div class="opg"><div class="opg__d"><section class="card"><h3>Поля <i class="cnt">' + s.p.length + '</i></h3><div class="tools"><button type="button" class="lnk" data-expand>Развернуть вложенные</button><button type="button" class="lnk" data-copy="' + esc(JSON.stringify(Object.assign({ $schema: 'http://json-schema.org/draft-07/schema#', title: n }, jsSchema(s.p)), null, 2)) + '">Копировать JSON Schema</button></div>' + rowsHtml(s.p, 0) + '</section></div><aside class="opg__t">';
    h += '<section class="card"><h3>Где используется</h3>';
    if (u.req.length) h += '<h5>В запросах</h5><ul class="ul">' + u.req.map(link).join('') + '</ul>';
    if (u.res.length) h += '<h5>В ответах</h5><ul class="ul">' + u.res.map(link).join('') + '</ul>';
    if (u.in.length) h += '<h5>Входит в схемы</h5><ul class="ul ul--s">' + u.in.map(function (x) { return '<li><a class="ty-ref" href="#/schema/' + encodeURIComponent(x) + '">' + esc(x) + '</a></li>'; }).join('') + '</ul>';
    if (!u.req.length && !u.res.length && !u.in.length) h += '<p class="muted">Нигде не используется.</p>';
    h += '</section><section class="card"><h3>Пример</h3><div class="tools"><button type="button" class="lnk" data-copy="' + esc(JSON.stringify(exSchema(n, 0, []), null, 2)) + '">Копировать</button></div><pre class="code">' + esc(JSON.stringify(exSchema(n, 0, []), null, 2)) + '</pre></section></aside></div>';
    return h;
  }
  function schemasView() {
    var q = (ST.sq || '').toLowerCase();
    var l = Object.keys(SCH).filter(function (n) { return !q || n.toLowerCase().includes(q) || (SCH[n].t || '').toLowerCase().includes(q); }).sort();
    return '<section class="hero hero--s"><p class="kick">Модели данных</p><h1>Схемы</h1><p class="lead">' + Object.keys(SCH).length + ' ' + t('схем запросов и ответов') + '</p></section><div class="card"><input id="sq" class="fi" placeholder="Фильтр по названию схемы" value="' + esc(ST.sq || '') + '" autocomplete="off"><div class="chips2" id="sl">' + schemaChips(l) + '</div></div>';
  }
  function schemaChips(l) { return l.slice(0, 600).map(function (n) { return '<a href="#/schema/' + encodeURIComponent(n) + '">' + esc(n) + '</a>'; }).join('') + (l.length > 600 ? '<p class="muted">' + t('Показаны первые 600 из {0}, уточните фильтр.', l.length) + '</p>' : '') || '<p class="muted">Ничего не найдено.</p>'; }

  /* ---------- findings ---------- */
  var SEVN = { error: 'Ошибка', warn: 'Замечание', info: 'Заметка', fixed: 'Исправлено' };
  function findingsView() {
    var l = S.findings, cnt = {}; l.forEach(function (f) { cnt[f.sev] = (cnt[f.sev] || 0) + 1; });
    var show = l.filter(function (f) { return ST.sev === 'all' || f.sev === ST.sev; });
    var h = '<section class="hero hero--s"><p class="kick">Проверка документа</p><h1>Замечания к документации</h1><p class="lead">Результат сверки всех 238 методов и 1236 схем: связи запрос — ответ — схема, имена, пути, заголовки.</p></section>';
    h += '<div class="card"><p>Внутренние ссылки в документе целы: нет «висящих» ссылок на схемы, нет расхождений между телом запроса и схемой. Ниже то, что стоит поправить на стороне разработчиков API, и что уже исправлено при сборке этого справочника.</p><div class="mf mf--f">' +
      ['all', 'error', 'warn', 'info', 'fixed'].map(function (s) { return '<button type="button" class="chip' + (ST.sev === s ? ' on' : '') + '" data-sev="' + s + '">' + (s === 'all' ? 'Все' : SEVN[s]) + ' <i>' + (s === 'all' ? l.length : (cnt[s] || 0)) + '</i></button>'; }).join('') + '</div></div>';
    h += '<div class="fl">' + show.map(function (f) {
      var w = esc(f.where), m = /^(GET|POST|PUT|PATCH|DELETE) (\S+)/.exec(f.where), o = m && OPKEY[m[1] + ' ' + m[2]];
      if (o) w = '<a href="' + opHref(o) + '">' + w + '</a>'; else if (SCH[f.where]) w = '<a href="#/schema/' + encodeURIComponent(f.where) + '">' + w + '</a>';
      return '<div class="fi2 fi2--' + f.sev + '"><b class="sv sv--' + f.sev + '">' + SEVN[f.sev] + '</b><div><div class="fi2__c">' + esc(LANG === 'uz' && f.cu ? f.cu : f.cat) + '</div><div class="fi2__w">' + w + '</div><p>' + esc(LANG === 'uz' && f.mu ? f.mu : f.msg) + '</p></div></div>';
    }).join('') + '</div>';
    return h;
  }

  function notFound(m) { return '<section class="hero hero--s"><h1>' + esc(m) + '</h1><p><a href="#/">На главную</a></p></section>'; }

  /* ---------- search ---------- */
  var FIELDS;
  function searchAll(q) {
    var t = q.toLowerCase().split(/\s+/).filter(Boolean), res = { ops: [], sch: [], fld: [] };
    if (!t.length) return res;
    var all = function (s) { return t.every(function (x) { return s.includes(x); }); };
    S.ops.forEach(function (o) {
      if (!all(o._s)) return;
      var sc = (o.path.toLowerCase().includes(t[0]) ? 3 : 0) + (o.id.toLowerCase() === t[0] ? 5 : 0) + (o.s.toLowerCase().includes(t[0]) ? 2 : 0);
      res.ops.push([sc, o]);
    });
    Object.keys(SCH).forEach(function (n) { var s = (n + ' ' + (SCH[n].t || '')).toLowerCase(); if (all(s)) res.sch.push([n.toLowerCase().indexOf(t[0]) === 0 ? 2 : 1, n]); });
    if (!FIELDS) { FIELDS = []; Object.keys(SCH).forEach(function (n) { SCH[n].p.forEach(function (p) { FIELDS.push([n, p[0], p[3], (p[0] + ' ' + p[3]).toLowerCase()]); }); }); }
    FIELDS.forEach(function (f) { if (all(f[3])) res.fld.push([f[1].toLowerCase() === t[0] ? 2 : 1, f]); });
    ['ops', 'sch', 'fld'].forEach(function (k) { res[k].sort(function (a, b) { return b[0] - a[0]; }); });
    return res;
  }
  function renderSearch() {
    var q = $('#q').value.trim(), box = $('#sr');
    if (q.length < 2) { box.hidden = true; return; }
    var r = searchAll(q), h = '';
    var hl = function (s) { return esc(s); };
    if (r.ops.length) h += '<h6>Методы <i>' + r.ops.length + '</i></h6>' + r.ops.slice(0, 7).map(function (x) { return '<a class="sri" href="' + opHref(x[1]) + '">' + mBadge(x[1].m) + '<span><code>' + hl(x[1].path) + '</code><em>' + hl(x[1].s) + '</em></span></a>'; }).join('');
    if (r.sch.length) h += '<h6>Схемы <i>' + r.sch.length + '</i></h6>' + r.sch.slice(0, 6).map(function (x) { return '<a class="sri" href="#/schema/' + encodeURIComponent(x[1]) + '"><b class="mb mb--sch">schema</b><span><code>' + hl(x[1]) + '</code></span></a>'; }).join('');
    if (r.fld.length) h += '<h6>Поля <i>' + r.fld.length + '</i></h6>' + r.fld.slice(0, 6).map(function (x) { return '<a class="sri" href="#/schema/' + encodeURIComponent(x[1][0]) + '"><b class="mb mb--fld">поле</b><span><code>' + hl(x[1][1]) + '</code><em>' + hl(x[1][0]) + (x[1][2] ? ' · ' + hl(x[1][2]) : '') + '</em></span></a>'; }).join('');
    box.innerHTML = h || '<p class="muted pad">Ничего не найдено.</p>'; box.hidden = false;
  }

  /* ---------- shell + routing ---------- */
  function srvList() { var l = lsGet('srvs', []); if (l.indexOf(S.info.server) < 0) l.unshift(S.info.server); var cur = store.get('srv'); if (cur && l.indexOf(cur) < 0) l.push(cur); return l; }
  function setLang(l) { LANG = l; store.set('lang', l); document.documentElement.lang = l; shell(); route(); }
  function setTheme(d) { document.documentElement.dataset.th = d ? 'dark' : ''; store.set('th', d ? 'dark' : 'light'); }
  function helpBox() {
    var k = [['/', 'Поиск'], ['j / k', 'Следующий / предыдущий метод'], ['f', 'Добавить в избранное'], ['t', 'Тема'], ['l', 'Язык'], ['?', 'Эта подсказка'], ['Esc', 'Закрыть']];
    var d = document.createElement('div'); d.className = 'modal'; d.innerHTML = '<div class="modal__b"><h3>' + t('Горячие клавиши') + '</h3>' + k.map(function (x) { return '<div class="kb"><kbd>' + x[0] + '</kbd><span>' + t(x[1]) + '</span></div>'; }).join('') + '<p class="muted sm">' + t('Поиск понимает фильтры: tag:Loan  m:post  path:/card') + '</p></div>';
    d.addEventListener('click', function () { d.remove(); }); document.body.appendChild(d);
  }
  function step(dir) { var cur = curOp(), l = S.ops.slice().sort(function (a, b) { return S.tags.indexOf(a.tag) - S.tags.indexOf(b.tag) || (a.path < b.path ? -1 : a.path > b.path ? 1 : 0); }), i = l.indexOf(cur); var n = l[(i < 0 ? (dir > 0 ? -1 : 0) : i) + dir]; if (n) location.hash = opHref(n); }
  function shell() {
    var info = S.info;
    app.innerHTML = '<header class="top"><button type="button" class="burger" aria-label="Меню" id="bg"><i></i><i></i><i></i></button><a class="brand" href="#/"><span class="brand__m"><svg viewBox="0 0 24 24" width="62%" height="62%" aria-hidden="true"><path d="M4.6 20 12 3.9 19.4 20" fill="none" stroke="#fff" stroke-width="2.3"/><path d="M8.1 14.4h7.8" stroke="#7fe3ec" stroke-width="2.3"/></svg></span><b>' + esc(info.title) + '</b><i>v' + esc(info.version) + '</i></a>' +
      '<div class="srch"><input id="q" type="search" placeholder="Поиск: путь, метод, поле, описание   ( / )" autocomplete="off" spellcheck="false"><div id="sr" class="sr" hidden></div></div>' +
      '<nav class="tnav"><a href="#/schemas">Схемы</a><a href="#/findings">Замечания</a></nav>' +
      '<details class="acc" id="exp"><summary>Экспорт</summary><div class="acc__b exp"><button type="button" data-exp="openapi">OpenAPI 3.0 (JSON)</button><button type="button" data-exp="postman">Postman Collection</button><button type="button" data-exp="spec">Исходная спецификация (JSON)</button></div></details>' +
      '<details class="acc" id="acc"><summary>Доступ</summary><div class="acc__b"><label>Сервер<div class="srvr"><select id="srvl">' + srvList().map(function (x) { return '<option>' + esc(x) + '</option>'; }).join('') + '</select><button type="button" class="lnk" data-srvsave="1" title="Сохранить сервер в список">＋</button><button type="button" class="lnk" data-srvdel="1" title="Удалить из списка">✕</button></div><input id="srv" value="' + esc(store.get('srv') || info.server) + '" autocomplete="off" spellcheck="false"></label><label>Bearer-токен<input id="tok" type="password" value="' + esc(sessionStorage.getItem('adoc_tok') || '') + '" autocomplete="off" placeholder="не сохраняется на диск"></label><p class="muted sm">Сервер хранится в браузере, токен только до закрытия вкладки.</p></div></details><button type="button" class="ibtn" id="lg" title="Язык / Til">' + (LANG === 'ru' ? 'UZ' : 'RU') + '</button><button type="button" class="ibtn" id="th" title="Тема"><svg viewBox="0 0 24 24" width="17" height="17" aria-hidden="true"><circle cx="12" cy="12" r="8.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="M12 3.5a8.5 8.5 0 0 1 0 17z" fill="currentColor"/></svg></button><button type="button" class="ibtn ibtn--h" id="hp" title="Горячие клавиши">?</button></header>' +
      '<div class="lay"><aside class="side" id="side"></aside><main class="main" id="main"></main></div><div class="scrim" id="scr"></div>';
    $('#srv').addEventListener('change', function () { store.set('srv', this.value); });
    $('#tok').addEventListener('input', function () { sessionStorage.setItem('adoc_tok', this.value); });
    var qi = $('#q'), tm;
    if (!bound) bindGlobal();
    qi.addEventListener('input', function () { clearTimeout(tm); tm = setTimeout(function () { renderSearch(); sidebar(); }, 120); });
    qi.addEventListener('keydown', function (e) {
      var items = $$('.sri', $('#sr')), i = items.findIndex(function (x) { return x.classList.contains('on'); });
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); if (!items.length) return; if (i > -1) items[i].classList.remove('on'); i = (i + (e.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length; items[i].classList.add('on'); items[i].scrollIntoView({ block: 'nearest' }); }
      else if (e.key === 'Enter') { var t = items[i > -1 ? i : 0]; if (t) { location.hash = t.getAttribute('href'); $('#sr').hidden = true; qi.blur(); } }
      else if (e.key === 'Escape') { $('#sr').hidden = true; qi.blur(); }
    });
    sidebar();
  }
  function bindGlobal() {
    bound = true;
    document.addEventListener('keydown', function (e) {
      if (e.ctrlKey || e.metaKey || e.altKey || /INPUT|TEXTAREA|SELECT/.test((document.activeElement || {}).tagName)) return;
      var qi = $('#q');
      if (e.key === '/') { e.preventDefault(); qi.focus(); qi.select(); }
      else if (e.key === '?') helpBox();
      else if (e.key === 't') setTheme(document.documentElement.dataset.th !== 'dark');
      else if (e.key === 'l') setLang(LANG === 'ru' ? 'uz' : 'ru');
      else if (e.key === 'j') step(1); else if (e.key === 'k') step(-1);
      else if (e.key === 'f') { var o = curOp(); if (o) { toggleFav(o.id); route(); } }
      else if (e.key === 'Escape') { var m = $('.modal'); if (m) m.remove(); }
    });
    document.addEventListener('click', function (e) {
      if (!e.target.closest('.srch')) $('#sr').hidden = true;
      else if (e.target.closest('.sri')) $('#sr').hidden = true;
      if (e.target.id === 'scr' || e.target.closest('#side a')) document.body.classList.remove('nav-open');
      var c = e.target.closest('[data-copy]'); if (c) copy(c.dataset.copy, c);
      var u = e.target.closest('[data-use]'); if (u) { $('#tok').value = u.dataset.use; sessionStorage.setItem('adoc_tok', u.dataset.use); u.textContent = 'Подставлен'; }
      var m = e.target.closest('[data-m]'); if (m) { ST.method = m.dataset.m; sidebar(); }
      var sv = e.target.closest('[data-sev]'); if (sv) { ST.sev = sv.dataset.sev; route(); }
      var ex = e.target.closest('[data-expand]'); if (ex) { expandAll(ex.closest('.card, .bb'), 2); ex.remove(); }
      var tb = e.target.closest('.tabs2 button'); if (tb) { var w = tb.closest('.bb'); $$('.tabs2 button', w).forEach(function (b) { b.classList.toggle('on', b === tb); }); $('.tp--s', w).hidden = tb.dataset.p !== 's'; $('.tp--e', w).hidden = tb.dataset.p !== 'e'; }
      var tb2 = e.target.closest('[data-tab]'); if (tb2) { ST.tab = tb2.dataset.tab; sidebar(); }
      if (e.target.closest('[data-tgall]')) { ST.tg = ST.tg === 'open' ? 'closed' : 'open'; sidebar(); }
      var fv = e.target.closest('[data-fav]'); if (fv) { toggleFav(fv.dataset.fav); route(); }
      var md2 = e.target.closest('[data-md]'); if (md2) copy(mdOp(OPS[md2.dataset.md]), md2);
      var sn = e.target.closest('[data-sn]'); if (sn) { ST.sn = sn.dataset.sn; $$('#sn button').forEach(function (b) { b.classList.toggle('on', b === sn); }); refreshSnip(); }
      var snc = e.target.closest('[data-snc]'); if (snc) copy($('#snb').textContent, snc);
      var ex2 = e.target.closest('[data-exp]'); if (ex2) { var k = ex2.dataset.exp; download(k === 'openapi' ? 'openapi.json' : k === 'postman' ? 'postman_collection.json' : 'spec.json', k === 'openapi' ? toOpenAPI() : k === 'postman' ? toPostman() : S); var dx = $('#exp'); if (dx) dx.open = false; }
      if (e.target.closest('#lg')) setLang(LANG === 'ru' ? 'uz' : 'ru');
      if (e.target.closest('#th')) setTheme(document.documentElement.dataset.th !== 'dark');
      if (e.target.closest('#hp')) helpBox();
      if (e.target.closest('#bg')) document.body.classList.toggle('nav-open');
      if (e.target.closest('[data-srvsave]')) { var v = $('#srv').value.replace(/\/+$/, ''), l = srvList(); if (v && l.indexOf(v) < 0) { l.push(v); lsSet('srvs', l); store.set('srv', v); $('#srvl').innerHTML = l.map(function (x) { return '<option' + (x === v ? ' selected' : '') + '>' + esc(x) + '</option>'; }).join(''); } }
      if (e.target.closest('[data-srvdel]')) { var cv = $('#srvl').value, l2 = lsGet('srvs', []).filter(function (x) { return x !== cv; }); lsSet('srvs', l2); $('#srvl').innerHTML = srvList().filter(function (x) { return x !== cv; }).map(function (x) { return '<option>' + esc(x) + '</option>'; }).join(''); }
      var hb = e.target.closest('[data-hb]'); if (hb) { var he = lsGet('hist', []).filter(function (x) { return String(x.ts) === hb.dataset.hb; })[0], ta2 = $('.tbody'); if (he && ta2) { ta2.value = pretty(he.body); refreshSnip(); } }
      onAct(e);
    });
    document.addEventListener('change', function (e) { if (e.target.id === 'srvl') { $('#srv').value = e.target.value; store.set('srv', e.target.value); refreshSnip(); } });
    document.addEventListener('input', function (e) { if (e.target.closest && e.target.closest('.try')) refreshSnip(); if (e.target.id === 'sq') { ST.sq = e.target.value; var l = Object.keys(SCH).filter(function (n) { var q = ST.sq.toLowerCase(); return !q || n.toLowerCase().includes(q) || (SCH[n].t || '').toLowerCase().includes(q); }).sort(); $('#sl').innerHTML = schemaChips(l); } });
  }
  function route() {
    var h = location.hash || '#/', m, v;
    if ((m = /^#\/op\/(.+)$/.exec(h))) { var o = OPS[decodeURIComponent(m[1])]; if (o) pushRecent(o.id); v = o ? opView(o) : notFound(t('Метод не найден')); document.title = (o ? o.s : 'Метод') + ' | API'; }
    else if ((m = /^#\/schema\/(.+)$/.exec(h))) { v = schemaView(decodeURIComponent(m[1])); document.title = decodeURIComponent(m[1]) + ' | API'; }
    else if ((m = /^#\/tag\/(.+)$/.exec(h))) { v = tagView(decodeURIComponent(m[1])); }
    else if (h === '#/schemas') v = schemasView();
    else if (h === '#/findings') v = findingsView();
    else { v = home(); document.title = 'API-документация | Axmadoff'; }
    $('#main').innerHTML = '<div class="main__in">' + v + '</div>';
    window.scrollTo(0, 0); sidebar();
    var cur = $('.si.on'); if (cur) cur.scrollIntoView({ block: 'nearest' });
    refreshSnip();
  }

  function empty(msg, up) {
    app.innerHTML = '<main class="empty"><h1>Данные не загружены</h1><p>' + esc(msg) + '</p><p class="muted">Файл спецификации должен лежать на сервере в <code>storage/apidoc/spec.json</code> (в публичный репозиторий не попадает).</p>' + (up ? '<p><label class="btn1 upl">' + t('Загрузить spec.json') + '<input type="file" id="upf" accept=".json,application/json" hidden></label></p><p id="ups" class="muted"></p>' : '') + '</main>';
    if (up) $('#upf').addEventListener('change', function () {
      var fd = new FormData(); fd.append('spec', this.files[0]); $('#ups').textContent = t('Загружаю…');
      fetch('/api-doc/upload', { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json().then(function (j) { return [r.ok, j]; }); }).then(function (x) { if (x[0]) location.reload(); else $('#ups').textContent = x[1].error || t('Ошибка'); }).catch(function () { $('#ups').textContent = t('Ошибка сети'); });
    });
  }
  if (store.get('th') ? store.get('th') === 'dark' : window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches) document.documentElement.dataset.th = 'dark';
  document.documentElement.lang = LANG;
  fetch('/api-doc/spec.json', { credentials: 'same-origin' }).then(function (r) {
    if (r.status === 404) { var er = new Error(t('Файл спецификации на сервере не найден. Загрузите spec.json здесь, это делается один раз.')); er.up = 1; throw er; }
    if (!r.ok) throw new Error(t('Ошибка загрузки ({0}). Обновите страницу и введите PIN заново.', r.status));
    return r.json();
  }).then(function (d) {
    S = d; SCH = d.schemas;
    S.ops.forEach(function (o) { OPS[o.id] = o; OPKEY[o.m + ' ' + o.path] = o; o._s = (o.m + ' ' + o.path + ' ' + o.id + ' ' + o.tag + ' ' + o.s + ' ' + o.d).toLowerCase(); });
    shell(); route(); window.addEventListener('hashchange', route);
  }).catch(function (e) { empty(e.message, e.up); });
})();
