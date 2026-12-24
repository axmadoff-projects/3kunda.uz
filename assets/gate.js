// PIN dots follow the hidden input; 4 digits submit the form.
(function () {
  var i = document.getElementById('pin'), dots = document.querySelectorAll('.g-pin b'), f = i.form;
  function paint() {
    i.value = i.value.replace(/\D/g, '').slice(0, 4);
    dots.forEach(function (d, k) { d.className = k < i.value.length ? 'on' : (k === i.value.length ? 'cur' : ''); });
    if (i.value.length === 4) { f.classList.add('is-sending'); f.submit(); }
  }
  i.addEventListener('input', function () { f.classList.remove('is-err'); paint(); });
  document.querySelector('.g-pin').addEventListener('click', function () { i.focus(); });
  paint();
})();
