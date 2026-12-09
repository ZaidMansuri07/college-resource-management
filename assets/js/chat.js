(function () {
  var box = document.getElementById('chatBox');
  if (!box) return;
  var log = document.getElementById('chatLog');
  var form = document.getElementById('chatForm');
  var input = document.getElementById('chatInput');
  var toggle = document.getElementById('chatToggle');
  var closeBtn = document.getElementById('chatClose');
  function add(text, who) {
    var d = document.createElement('div');
    d.className = 'msg ' + who;
    d.textContent = text;
    log.appendChild(d);
    log.scrollTop = log.scrollHeight;
    return d;
  }
  function ensureHello() { if (!log.children.length) add(box.getAttribute('data-hello'), 'bot'); }
  function ask(text) {
    add(text, 'me');
    var wait = add('Thinking…', 'bot wait');
    fetch(box.getAttribute('data-url'), {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ message: text, csrf: box.getAttribute('data-csrf') })
    }).then(function (r) { return r.json(); }).then(function (j) {
      wait.className = 'msg bot'; wait.textContent = j.reply || 'No answer.';
      log.scrollTop = log.scrollHeight;
    }).catch(function () { wait.className = 'msg bot'; wait.textContent = 'Could not reach the server. Please try again.'; });
  }
  if (toggle) toggle.addEventListener('click', function () { box.classList.toggle('open'); if (box.classList.contains('open')) { ensureHello(); input.focus(); } });
  if (closeBtn && !box.classList.contains('embedded')) closeBtn.addEventListener('click', function () { box.classList.remove('open'); });
  if (box.classList.contains('embedded')) { ensureHello(); if (closeBtn) closeBtn.style.display = 'none'; }
  form.addEventListener('submit', function (e) { e.preventDefault(); var t = input.value.trim(); if (!t) return; input.value = ''; ask(t); });
  box.querySelectorAll('.chip-btn').forEach(function (b) { b.addEventListener('click', function () { ensureHello(); ask(b.textContent); }); });
})();
