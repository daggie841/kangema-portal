/**
 * Char counter — attaches to every input/textarea that has a maxlength
 * attribute.  Shows "X / Y" below the field; turns red at ≥ 90 %;
 * blocks paste / keystroke once at the limit.
 */
document.addEventListener('DOMContentLoaded', function () {
  var fields = document.querySelectorAll('input[maxlength], textarea[maxlength]');
  fields.forEach(function (el) {
    var max = parseInt(el.getAttribute('maxlength'), 10);
    if (!max) return;

    /* badge */
    var badge = document.createElement('span');
    badge.className = 'char-counter';
    el.parentNode.insertBefore(badge, el.nextSibling);

    function update() {
      var len = el.value.length;
      badge.textContent = len + ' / ' + max;
      badge.classList.toggle('over', len > max);
      badge.classList.toggle('warn', len >= max * 0.9 && len <= max);
    }

    el.addEventListener('input', update);
    el.addEventListener('paste', function () {
      setTimeout(update, 0);
    });

    /* enforce hard limit on keypress */
    el.addEventListener('keydown', function (e) {
      if (el.value.length >= max && !isShortcut(e)) {
        e.preventDefault();
      }
    });

    update();
  });

  function isShortcut(e) {
    return e.ctrlKey || e.metaKey || e.key === 'Tab' || e.key === 'Escape'
      || e.key === 'Backspace' || e.key === 'Delete'
      || e.key.startsWith('Arrow');
  }
});
