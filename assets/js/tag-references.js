(function () {
  var buttons = Array.prototype.slice.call(document.querySelectorAll('[data-ref]'));
  var previews = Array.prototype.slice.call(document.querySelectorAll('.pv'));
  var pos = document.getElementById('pos');
  var current = 0;

  if (!buttons.length) {
    return;
  }

  function go(index) {
    current = Math.max(0, Math.min(buttons.length - 1, index));

    buttons.forEach(function (button, n) {
      button.setAttribute('aria-pressed', n === current ? 'true' : 'false');
    });
    previews.forEach(function (preview, n) {
      preview.classList.toggle('on', n === current);
    });

    pos.textContent = window.nosferatuFormat(window.nosferatuStrings.refOf, current + 1, buttons.length);
    buttons[current].scrollIntoView({ block: 'nearest' });
  }

  buttons.forEach(function (button, n) {
    button.addEventListener('click', function () {
      go(n);
    });
  });

  document.addEventListener('keydown', function (event) {
    if (event.target.matches('input, textarea') || event.ctrlKey || event.metaKey || event.altKey) {
      return;
    }

    if ('j' === event.key) {
      go(current + 1);
    } else if ('k' === event.key) {
      go(current - 1);
    } else if ('Enter' === event.key && event.target === document.body) {
      previews[current].querySelector('h3 a').click();
    }
  });
})();
