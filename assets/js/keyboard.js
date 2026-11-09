(function () {
  var search = document.querySelector('[data-nosferatu-search]');
  var mode = document.querySelector('.mode');
  var pos = document.getElementById('pos');
  var FIELD = ':is(input, textarea):not([type="submit"], [type="checkbox"], [type="hidden"])';
  var strings = window.nosferatuStrings;

  function format(template) {
    var values = arguments;

    return template.replace(/%(\d)\$d/g, function (match, index) {
      return values[index];
    });
  }

  window.nosferatuFormat = format;

  if (!mode) {
    return;
  }

  var modeName = mode.textContent;

  document.addEventListener('keydown', function (event) {
    if (event.target.matches('input, textarea')) {
      if ('Escape' === event.key) {
        event.target.blur();
      }
      return;
    }

    if ('/' === event.key && search && !event.ctrlKey && !event.metaKey && !event.altKey) {
      event.preventDefault();
      search.focus();
      search.select();
    }
  });

  document.querySelectorAll('input[name="s"]').forEach(function (field) {
    field.addEventListener('focus', function () {
      mode.textContent = 'SEARCH';
    });
    field.addEventListener('blur', function () {
      mode.textContent = modeName;
    });
  });

  document.querySelectorAll('.contact-form ' + FIELD + ', .comment-form ' + FIELD).forEach(function (field) {
    field.addEventListener('focus', function () {
      mode.textContent = 'INSERT';
      document.body.classList.add('is-insert');
    });
    field.addEventListener('blur', function () {
      mode.textContent = modeName;
      document.body.classList.remove('is-insert');
    });
  });

  function typing(event) {
    return event.target.matches('input, textarea') || event.ctrlKey || event.metaKey || event.altKey;
  }

  function selectable(rows, nextKey, prevKey, wrap, onChange) {
    var current = 0;

    function go(index) {
      var next = wrap ? (index + rows.length) % rows.length : Math.max(0, Math.min(rows.length - 1, index));

      current = next;
      rows.forEach(function (row, n) {
        row.classList.toggle('on', n === current);
      });
      pos.textContent = format(strings.postOf, current + 1, rows.length);
      rows[current].scrollIntoView({ block: 'nearest' });

      if (onChange) {
        onChange(rows[current]);
      }
    }

    rows.forEach(function (row, n) {
      row.addEventListener('click', function () {
        go(n);
      });
      row.addEventListener('focusin', function () {
        go(n);
      });
    });

    document.addEventListener('keydown', function (event) {
      if (typing(event)) {
        return;
      }

      if (nextKey === event.key) {
        go(current + 1);
      } else if (prevKey === event.key) {
        go(current - 1);
      } else if ('Enter' === event.key && event.target === document.body) {
        rows[current].querySelector('a').click();
      }
    });

    if (onChange) {
      onChange(rows[current]);
    }
  }

  var results = Array.prototype.slice.call(document.querySelectorAll('.file-group'));

  if (results.length) {
    selectable(results, 'n', 'N', true);
  }

  var commits = Array.prototype.slice.call(document.querySelectorAll('.commit'));
  var show = document.getElementById('show');

  if (!commits.length || !show) {
    return;
  }

  function el(tag, className, text) {
    var node = document.createElement(tag);

    if (className) {
      node.className = className;
    }
    if (undefined !== text) {
      node.textContent = text;
    }

    return node;
  }

  function link(text, href) {
    var node = el('a', '', text);

    node.href = href;

    return node;
  }

  function text(value) {
    return document.createTextNode(value);
  }

  function renderDetails(row) {
    var data = row.dataset;
    var title = row.querySelector('h3 a');
    var pre = el('pre');
    var meta = el('span', 'meta');
    var heading = el('span', 'ttl');

    show.textContent = '';
    pre.appendChild(el('span', 'h', 'commit ' + data.hash));
    pre.appendChild(text('\n'));

    meta.appendChild(text('Author: '));
    meta.appendChild(link(data.by, data.byUrl));
    meta.appendChild(text('\nDate:   ' + data.on + '\n\n    '));
    pre.appendChild(meta);

    heading.appendChild(link(title.textContent, title.href));
    pre.appendChild(heading);
    pre.appendChild(text('\n'));

    if (data.gist) {
      pre.appendChild(text('\n    ' + data.gist + '\n'));
    }

    if (data.cat) {
      var category = el('span', 'add');

      pre.appendChild(text('\n'));
      category.appendChild(text('+ category: '));
      category.appendChild(link(data.cat, data.catUrl));
      pre.appendChild(category);
    }

    JSON.parse(data.tags || '[]').forEach(function (tag) {
      var line = el('span', 'add');

      pre.appendChild(text('\n'));
      line.appendChild(text('+ tag: '));
      line.appendChild(link('#' + tag.name, tag.url));
      pre.appendChild(line);
    });

    show.appendChild(pre);
  }

  selectable(commits, 'j', 'k', false, renderDetails);
})();
