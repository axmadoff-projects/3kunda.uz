// Admin panel behaviour: theme, dialogs, dragging leads between stages, recording a call through the microphone.
(function () {
  var d = document, root = d.documentElement;
  root.classList.add('js');
  try { if (localStorage.k3a === 'light') root.dataset.theme = 'light'; } catch (e) {}
  d.addEventListener('click', function (e) {
    var b = e.target.closest('button'), c = function (x) { return b && b.classList.contains(x); };
    if (!b) return;
    if (c('js-theme')) { root.dataset.theme = root.dataset.theme === 'light' ? 'dark' : 'light'; try { localStorage.k3a = root.dataset.theme; } catch (x) {} }
    if (c('js-open')) d.getElementById(b.dataset.d).showModal();
    if (c('js-close')) b.closest('dialog').close();
    if (c('js-set')) { b.form.elements.next.value = b.dataset.v; b.form.requestSubmit(); }
    if (c('js-del') && !confirm(b.dataset.q)) e.preventDefault();
    if (c('js-copy')) navigator.clipboard.writeText(b.dataset.v).then(function () { var t = b.textContent; b.textContent = 'Скопировано'; setTimeout(function () { b.textContent = t; }, 1500); }, function () { prompt('Скопируйте ссылку', b.dataset.v); });
  });
  d.addEventListener('submit', function (e) { if (e.target.matches('.js-site') && e.target.dataset.open === '0' && e.target.elements.open.checked && !confirm('Открыть сайт для всех, Google и Яндекса?')) e.preventDefault(); });
  d.addEventListener('submit', function (e) { if (e.target.matches('.js-sure') && !confirm(e.target.dataset.q)) e.preventDefault(); });

  d.addEventListener('DOMContentLoaded', function () {
    var board = d.querySelector('.js-board');
    if (board) {
      var tabs = [].slice.call(d.querySelectorAll('.js-tabs button')), drag = null;
      var open = function (s) { tabs.forEach(function (t) { t.setAttribute('aria-selected', t.dataset.s === s); }); board.querySelectorAll('.col').forEach(function (c) { c.classList.toggle('is-on', c.dataset.s === s); }); try { sessionStorage.k3tab = s; } catch (e) {} };
      tabs.forEach(function (t) { t.onclick = function () { open(t.dataset.s); }; });
      var was = 'new'; try { was = sessionStorage.k3tab || was; } catch (e) {} open(was);
      var col = function (e) { return drag && e.target.closest && e.target.closest('.col'); };
      board.addEventListener('dragstart', function (e) { drag = e.target.closest('.card'); if (drag) { drag.classList.add('is-drag'); e.dataTransfer.setData('text/plain', drag.dataset.id); e.dataTransfer.effectAllowed = 'move'; } });
      var clear = function () { board.querySelectorAll('.is-over').forEach(function (c) { c.classList.remove('is-over'); }); };
      board.addEventListener('dragover', function (e) { var c = col(e); if (!c) return; e.preventDefault(); clear(); c.classList.add('is-over'); });
      board.addEventListener('dragend', function () { clear(); if (drag) drag.classList.remove('is-drag'); drag = null; });
      board.addEventListener('drop', function (e) {
        var c = col(e); if (!c) return; e.preventDefault();
        if (c === drag.closest('.col')) return;
        var f = new FormData(); f.append('csrf', board.dataset.csrf); f.append('a', 'stage'); f.append('id', drag.dataset.id); f.append('stage', c.dataset.s); f.append('js', '1');
        fetch('/admin/', { method: 'POST', body: f }).then(function (r) { if (r.status !== 204) throw 0; location.reload(); }).catch(function () { alert('Этап не сохранился. Обновите страницу и попробуйте ещё раз.'); });
      });
    }

    d.querySelectorAll('.js-auto').forEach(function (f) { f.addEventListener('change', function () { f.requestSubmit(); }); });
    d.querySelectorAll('.js-plan').forEach(function (f) {
      f.addEventListener('change', function (e) {
        var b = new FormData(f); b.append('js', '1');
        fetch('/admin/', { method: 'POST', body: b }).then(function (r) { if (r.status !== 204) throw 0; }).catch(function () { e.target.checked = !e.target.checked; alert('Отметка не сохранилась. Обновите страницу и попробуйте ещё раз.'); });
      });
    });

    var m = d.querySelector('.js-msg');
    if (m) {
      var t = m.querySelector('.js-t'), l = m.querySelector('.js-l'), x = m.querySelector('.js-x');
      var fill = function () { x.value = t.selectedOptions[0].getAttribute('data-' + l.value).replace(/,\s*(?=[!,])|^,\s*/g, ''); };
      t.onchange = l.onchange = fill; fill();
      m.querySelectorAll('[data-to]').forEach(function (b) {
        b.onclick = function () {
          var to = b.dataset.to, s = encodeURIComponent(x.value);
          if (to === 'copy') navigator.clipboard.writeText(x.value).then(function () { b.textContent = 'Скопировано'; });
          else window.open(to === 'wa' ? 'https://wa.me/' + m.dataset.phone + '?text=' + s : 'https://t.me/+' + m.dataset.phone + '?text=' + s, '_blank', 'noopener');
          var f = new FormData(); f.append('csrf', m.dataset.csrf); f.append('a', 'msg'); f.append('id', m.dataset.id); f.append('text', t.selectedOptions[0].textContent + { tg: ', Telegram', wa: ', WhatsApp', copy: ', скопировано' }[to]);
          fetch('/admin/', { method: 'POST', body: f });
        };
      });
    }

    var cur = d.querySelector('.nav [aria-current]'); if (cur && innerWidth <= 760) cur.parentNode.scrollLeft = cur.offsetLeft - 90;
    // A new order while the panel is open: the title and a line on top say so.
    var nav = d.querySelector('.js-fresh');
    if (nav) setInterval(function () {
      fetch('/admin/?fresh=1').then(function (r) { return r.json(); }).then(function (j) {
        if (j.last === nav.dataset.last || !j.n) return;
        nav.dataset.last = j.last; d.title = '(' + j.n + ') Новая заявка';
        var a = d.createElement('a'); a.className = 'flash'; a.href = '/admin/?p=lead&id=' + encodeURIComponent(j.last); a.textContent = 'Пришла новая заявка, открыть';
        d.querySelector('.main').prepend(a);
      }).catch(function () {});
    }, 60000);

    d.querySelectorAll('.js-rec').forEach(function (box) {
      var go = box.querySelector('.js-rec-go'), text = go.querySelector('span'), file = box.querySelector('input'), play = box.querySelector('audio'), rec = null, tick;
      if (!window.MediaRecorder || !navigator.mediaDevices) { go.hidden = true; return; }
      var use = function (f) {
        if (f.size > +box.dataset.max) { file.value = ''; play.hidden = true; alert('Файл больше, чем принимает сервер. Сожмите запись или приложите её часть.'); return; }
        play.src = URL.createObjectURL(f); play.hidden = false;
      };
      file.addEventListener('change', function () { if (file.files[0]) use(file.files[0]); });
      go.addEventListener('click', function () {
        if (rec) { rec.stop(); return; }
        // Echo and noise filters would cut the voice that comes from the phone's speaker.
        navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: false, noiseSuppression: false, autoGainControl: true } }).then(function (s) {
          var parts = [], t0 = Date.now(), type = MediaRecorder.isTypeSupported('audio/webm') ? 'audio/webm' : 'audio/mp4';
          rec = new MediaRecorder(s, { mimeType: type, audioBitsPerSecond: 24000 });
          rec.ondataavailable = function (e) { parts.push(e.data); };
          rec.onstop = function () {
            clearInterval(tick); s.getTracks().forEach(function (t) { t.stop(); });
            var f = new File(parts, 'call.' + (type === 'audio/webm' ? 'webm' : 'm4a'), { type: type }), dt = new DataTransfer();
            dt.items.add(f); file.files = dt.files; use(f);
            box.closest('form').elements.min.value = Math.max(1, Math.round((Date.now() - t0) / 60000));
            rec = null; go.classList.remove('is-on'); text.textContent = 'Записать заново';
          };
          rec.start(1000); go.classList.add('is-on');
          var show = function () { var x = Math.floor((Date.now() - t0) / 1000); text.textContent = 'Остановить, ' + Math.floor(x / 60) + ':' + ('0' + x % 60).slice(-2); };
          show(); tick = setInterval(show, 1000);
        }, function () { alert('Нет доступа к микрофону. Разрешите его в настройках браузера или приложите файл записи.'); });
      });
      // Saving in the middle of a recording would lose it.
      box.closest('form').addEventListener('submit', function (e) { if (rec) { e.preventDefault(); alert('Сначала остановите запись.'); } });
    });
  });
})();
