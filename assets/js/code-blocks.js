(function () {
  var strings = window.nosferatuCode || {};
  var blocks = document.querySelectorAll('.entry-content pre');

  if (!blocks.length) {
    return;
  }

  function fallbackCopy(value) {
    var area = document.createElement('textarea');
    var ok = false;

    area.value = value;
    area.style.position = 'fixed';
    area.style.opacity = '0';
    document.body.appendChild(area);
    area.select();

    try {
      ok = document.execCommand('copy');
    } catch (error) {
      ok = false;
    }

    area.remove();

    return ok;
  }

  function languageOf(code) {
    var match = (code.className + ' ' + code.parentNode.className).match(/\blang(?:uage)?-([\w-]+)/);

    return match ? match[1] : '';
  }

  function fence(text) {
    var row = document.createElement('div');
    var label = document.createElement('span');

    row.className = 'fence';
    label.textContent = text;
    row.appendChild(label);

    return row;
  }

  var highlighter = new IntersectionObserver(function (entries) {
    entries.forEach(function (entry) {
      if (entry.isIntersecting) {
        highlighter.unobserve(entry.target);
        window.Prism.highlightElement(entry.target);
      }
    });
  }, { rootMargin: '800px 0px' });

  blocks.forEach(function (pre) {
    var code = pre.querySelector('code');

    if (!code) {
      code = document.createElement('code');
      code.textContent = pre.textContent;
      pre.textContent = '';
      pre.appendChild(code);
    }

    var language = languageOf(code);
    var source = code.textContent.replace(/\n$/, '');
    var lineCount = source.split('\n').length;
    var wrapper = document.createElement('div');
    var body = document.createElement('div');
    var gutter = document.createElement('div');
    var open = fence('```' + language);
    var close = fence('```');
    var copy = document.createElement('button');

    wrapper.className = 'code';
    body.className = 'code-body';
    gutter.className = 'gutter';
    gutter.setAttribute('aria-hidden', 'true');

    for (var i = 0; i < lineCount; i++) {
      gutter.appendChild(document.createElement('span'));
    }

    copy.type = 'button';
    copy.className = 'copy';
    copy.textContent = strings.copy;
    open.appendChild(copy);

    copy.addEventListener('click', function () {
      function report(ok) {
        copy.textContent = ok ? strings.copied : strings.copyFailed;
        copy.classList.toggle('done', ok);
        setTimeout(function () {
          copy.textContent = strings.copy;
          copy.classList.remove('done');
        }, 1600);
      }

      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(source).then(function () {
          report(true);
        }, function () {
          report(fallbackCopy(source));
        });
      } else {
        report(fallbackCopy(source));
      }
    });

    pre.parentNode.insertBefore(wrapper, pre);
    wrapper.appendChild(open);
    wrapper.appendChild(body);
    body.appendChild(gutter);
    body.appendChild(pre);
    wrapper.appendChild(close);

    pre.tabIndex = 0;
    pre.setAttribute('aria-label', (strings.label || '%s').replace('%s', language || 'text'));
    code.textContent = source;

    if (language && window.Prism && window.Prism.languages[language]) {
      code.className = 'language-' + language;
      highlighter.observe(code);
    }
  });

  document.dispatchEvent(new Event('nosferatu:code-ready'));
})();
