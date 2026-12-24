// Bahar admin — small helpers (no libraries).
(function () {
  'use strict';
  var body = document.body;
  var MAX_FILE = +body.getAttribute('data-max-file') || 0;
  var MAX_POST = +body.getAttribute('data-max-post') || 0;
  var MAX_COUNT = +body.getAttribute('data-max-count') || 0;
  var TYPES = ['image/jpeg', 'image/png', 'image/webp'];

  function fa(n) { return String(n).replace(/\d/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[d]; }); }
  function mb(b) { return fa((b / 1048576).toFixed(b < 10485760 ? 1 : 0)) + ' مگابایت'; }

  // 1. Ask before destructive actions: <form data-confirm="...">
  document.addEventListener('submit', function (e) {
    var f = e.target;
    var msg = f.getAttribute && f.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) { e.preventDefault(); return; }
    // 2. Never send a form the host would reject: check chosen files first.
    var problems = [];
    var total = 0, count = 0;
    Array.prototype.forEach.call(f.querySelectorAll('input[type=file]'), function (inp) {
      Array.prototype.forEach.call(inp.files || [], function (file) {
        total += file.size; count++;
        problems = problems.concat(fileProblems(file));
      });
    });
    if (MAX_POST && total > MAX_POST * 0.95) {
      problems.push('حجم کل عکس‌های انتخاب‌شده ' + mb(total) + ' است ولی هاست حداکثر ' + mb(MAX_POST) + ' را در یک بار قبول می‌کند. تعداد کمتری عکس انتخاب کنید.');
    }
    if (MAX_COUNT && count > MAX_COUNT) {
      problems.push('هاست حداکثر ' + fa(MAX_COUNT) + ' فایل را در یک بار قبول می‌کند؛ شما ' + fa(count) + ' فایل انتخاب کرده‌اید.');
    }
    if (problems.length) {
      e.preventDefault();
      window.alert('ارسال نشد:\n\n' + problems.join('\n'));
      return;
    }
    var btn = f.querySelector('button.btn:not(.small)') || f.querySelector('button');
    if (count && btn) { btn.disabled = true; btn.textContent = 'در حال آپلود و پردازش عکس… صبر کنید'; }
  });

  function fileProblems(file) {
    var p = [];
    if (TYPES.indexOf(file.type) < 0) {
      p.push('«' + file.name + '» عکس JPEG، PNG یا WebP نیست' + (/heic|heif/i.test(file.type + file.name) ? ' (فرمت HEIC آیفون است؛ در تنظیمات دوربین آیفون Most Compatible را انتخاب کنید یا عکس را به JPEG تبدیل کنید).' : '.'));
    }
    if (MAX_FILE && file.size > MAX_FILE) {
      p.push('حجم «' + file.name + '» ' + mb(file.size) + ' است؛ حداکثر مجاز ' + mb(MAX_FILE) + '. عکس را کوچک‌تر کنید.');
    }
    return p;
  }

  // 3. Show each chosen file's size, and problems, right under the file input.
  document.addEventListener('change', function (e) {
    var inp = e.target;
    if (!inp.matches || !inp.matches('input[type=file]')) return;
    var box = inp.parentNode.querySelector('.filelist');
    if (!box) { box = document.createElement('div'); box.className = 'filelist'; inp.insertAdjacentElement('afterend', box); }
    box.innerHTML = '';
    Array.prototype.forEach.call(inp.files || [], function (file) {
      var probs = fileProblems(file);
      var row = document.createElement('div');
      row.className = probs.length ? 'bad' : 'okf';
      row.textContent = (probs.length ? '✕ ' : '✓ ') + file.name + ' — ' + mb(file.size) + (probs.length ? ' — ' + probs.join(' ') : '');
      box.appendChild(row);
    });
    if (MAX_FILE) {
      var note = document.createElement('div');
      note.className = 'help';
      note.textContent = 'حداکثر حجم هر عکس روی این هاست: ' + mb(MAX_FILE);
      box.appendChild(note);
    }
  });

  // 4. Show / hide password buttons.
  Array.prototype.forEach.call(document.querySelectorAll('input[type=password]'), function (inp) {
    var wrap = document.createElement('div');
    wrap.className = 'pw';
    inp.parentNode.insertBefore(wrap, inp);
    wrap.appendChild(inp);
    var b = document.createElement('button');
    b.type = 'button';
    b.className = 'pw-toggle';
    b.textContent = 'نمایش';
    b.setAttribute('aria-label', 'نمایش رمز');
    b.addEventListener('click', function () {
      var show = inp.type === 'password';
      inp.type = show ? 'text' : 'password';
      b.textContent = show ? 'پنهان' : 'نمایش';
      b.setAttribute('aria-label', show ? 'پنهان کردن رمز' : 'نمایش رمز');
      inp.focus();
    });
    wrap.appendChild(b);
  });
})();
