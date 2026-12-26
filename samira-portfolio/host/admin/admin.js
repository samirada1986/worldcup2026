/* Admin panel: confirmations, drag-and-drop ordering, auto-saving selects. Everything also works without it. */
(function () {
  'use strict';

  // Ask before destructive actions: <form data-confirm="...">
  document.addEventListener('submit', function (e) {
    var msg = e.target.getAttribute && e.target.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) e.preventDefault();
  });

  // <select data-autosubmit>: save as soon as it changes.
  document.querySelectorAll('select[data-autosubmit]').forEach(function (s) {
    s.addEventListener('change', function () { s.form.submit(); });
  });

  // Films: read each video's pixel size in the browser before upload (the host cannot).
  document.querySelectorAll('input[data-video-dims]').forEach(function (inp) {
    var out = inp.form.querySelector('input[name=dims]');
    inp.addEventListener('change', function () {
      var dims = {};
      Array.prototype.forEach.call(inp.files, function (f) {
        if (!/^video\//.test(f.type)) return;
        var v = document.createElement('video');
        v.preload = 'metadata';
        v.onloadedmetadata = function () { dims[f.name] = [v.videoWidth, v.videoHeight]; out.value = JSON.stringify(dims); URL.revokeObjectURL(v.src); };
        v.src = URL.createObjectURL(f);
      });
    });
  });

  // Drag-and-drop ordering: children of [data-sortable] carry data-sort-id; the order form appears once moved.
  var list = document.querySelector('[data-sortable]');
  var form = document.querySelector('[data-sort-form]');
  if (!list || !form) return;
  var output = form.querySelector('[data-sort-output]');
  var dragged = null;

  function save() {
    var ids = [];
    list.querySelectorAll('[data-sort-id]').forEach(function (el) { ids.push(el.getAttribute('data-sort-id')); });
    if (output.value !== ids.join(',')) {
      output.value = ids.join(',');
      form.hidden = false;
      form.classList.add('sticky-save');
    }
  }

  list.addEventListener('dragstart', function (e) {
    var item = e.target.closest && e.target.closest('[data-sort-id]');
    if (!item) return;
    dragged = item;
    item.classList.add('dragging');
    e.dataTransfer.effectAllowed = 'move';
    try { e.dataTransfer.setData('text/plain', item.getAttribute('data-sort-id')); } catch (err) { /* old browsers */ }
  });
  list.addEventListener('dragover', function (e) {
    if (!dragged) return;
    e.preventDefault();
    var over = e.target.closest && e.target.closest('[data-sort-id]');
    if (!over || over === dragged) return;
    var r = over.getBoundingClientRect();
    var grid = getComputedStyle(list).display === 'grid';
    // In a grid compare along the row; in a list, vertically. The page is right-to-left.
    var after = grid ? (e.clientX < r.left + r.width / 2) : (e.clientY > r.top + r.height / 2);
    over.parentNode.insertBefore(dragged, after ? over.nextSibling : over);
  });
  list.addEventListener('drop', function (e) { e.preventDefault(); });
  list.addEventListener('dragend', function () {
    if (dragged) dragged.classList.remove('dragging');
    dragged = null;
    save();
  });
})();
