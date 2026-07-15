document.addEventListener('submit', function (ev) {
  var form = ev.target;
  if (!form.dataset.confirm || form.dataset.confirmed === '1') return;
  ev.preventDefault();
  var backdrop = document.getElementById('confirm-modal');
  backdrop.querySelector('.modal p').textContent = form.dataset.confirm;
  backdrop.classList.add('open');
  backdrop.querySelector('[data-yes]').onclick = function () {
    form.dataset.confirmed = '1';
    form.submit();
  };
  backdrop.querySelector('[data-no]').onclick = function () {
    backdrop.classList.remove('open');
  };
});

document.querySelectorAll('.toast').forEach(function (t) {
  setTimeout(function () { t.classList.add('hide'); }, 4000);
  setTimeout(function () { t.remove(); }, 4600);
});

document.querySelectorAll('[data-print]').forEach(function (btn) {
  btn.addEventListener('click', function () { window.print(); });
});

document.querySelectorAll('[data-reload-captcha]').forEach(function (el) {
  el.addEventListener('click', function () {
    var img = document.getElementById('captcha-img');
    img.src = img.src.split('?')[0] + '?' + Date.now();
  });
});
