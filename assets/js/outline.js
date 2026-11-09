(function () {
  var doc = document.getElementById('doc');
  var pos = document.getElementById('pos');

  if (!doc || !pos) {
    return;
  }

  var content = doc.querySelector('.entry-content');
  var heads = Array.prototype.slice.call(doc.querySelectorAll('.entry-content h2[id]'));
  var toc = Array.prototype.slice.call(document.querySelectorAll('#toc a'));
  var headerHeight = document.querySelector('.site-header').offsetHeight;
  var reduceMotion = matchMedia('(prefers-reduced-motion: reduce)');
  var STEP = 84;
  var lastG = 0;
  var queued = false;
  var clicked = -1;
  var lines = null;
  var shownStatus = '';
  var shownSection = null;

  function buildLines() {
    var list = [];
    var n = -1;

    function add(el, step) {
      n += step;
      list.push({ el: el, n: n });
    }

    Array.prototype.forEach.call(content ? content.children : [], function (child) {
      if (child.matches('ul, ol')) {
        n += 1;
        Array.prototype.forEach.call(child.children, function (item) {
          add(item, 1);
        });
      } else if (child.matches('.code')) {
        child.querySelectorAll('.fence, .gutter span').forEach(function (line) {
          add(line, 1);
        });
      } else {
        add(child, 2);
      }
    });

    doc.querySelectorAll('.foot .l').forEach(function (line) {
      add(line, 1);
    });

    return list;
  }

  function firstVisibleLine() {
    var low = 0;
    var high = lines.length;

    while (low < high) {
      var middle = Math.floor((low + high) / 2);

      if (lines[middle].el.getBoundingClientRect().bottom > headerHeight + 1) {
        high = middle;
      } else {
        low = middle + 1;
      }
    }

    return low;
  }

  function sync() {
    var root = document.documentElement;
    var max = root.scrollHeight - innerHeight;
    var current = -1;

    lines = lines || buildLines();

    var first = firstVisibleLine();
    var line = lines.length ? lines[Math.min(first, lines.length - 1)].n : 1;

    heads.forEach(function (head, index) {
      if (head.getBoundingClientRect().top <= headerHeight + 60) {
        current = index;
      }
    });

    var status = 'Ln ' + line + ', ' + (max > 0 ? Math.round(scrollY / max * 100) + '%' : 'All');

    if (status !== shownStatus) {
      pos.textContent = status;
      shownStatus = status;
    }

    if (max > 0 && scrollY >= max - 2) {
      current = heads.length - 1;
    }

    if (clicked >= 0) {
      current = clicked;
    }

    if (current === shownSection) {
      return;
    }

    shownSection = current;

    toc.forEach(function (link, index) {
      if (index === current) {
        link.setAttribute('aria-current', 'location');
      } else {
        link.removeAttribute('aria-current');
      }
    });
  }

  function queue() {
    if (queued) {
      return;
    }

    queued = true;
    requestAnimationFrame(function () {
      queued = false;
      sync();
    });
  }

  addEventListener('scroll', queue, { passive: true });
  addEventListener('resize', queue);

  document.addEventListener('nosferatu:code-ready', function () {
    lines = null;
    queue();
  });

  function section(direction) {
    var edge = headerHeight + 12;
    var target = null;
    var i;

    if (direction > 0) {
      for (i = 0; i < heads.length; i++) {
        if (heads[i].getBoundingClientRect().top > edge + 4) {
          target = heads[i];
          break;
        }
      }
    } else {
      for (i = heads.length - 1; i >= 0; i--) {
        if (heads[i].getBoundingClientRect().top < edge - 4) {
          target = heads[i];
          break;
        }
      }

      if (!target) {
        scrollTo(0, 0);
        return;
      }
    }

    if (target) {
      target.scrollIntoView({ block: 'start' });
    }
  }

  document.addEventListener('keydown', function (event) {
    if (event.target.matches('input, textarea') || event.ctrlKey || event.metaKey || event.altKey) {
      return;
    }

    if ('j' === event.key) {
      scrollBy(0, STEP);
    } else if ('k' === event.key) {
      scrollBy(0, -STEP);
    } else if (']' === event.key) {
      section(1);
    } else if ('[' === event.key) {
      section(-1);
    } else if ('G' === event.key) {
      scrollTo(0, document.documentElement.scrollHeight);
    } else if ('g' === event.key) {
      var now = Date.now();

      if (now - lastG < 500) {
        scrollTo(0, 0);
        lastG = 0;
      } else {
        lastG = now;
      }
    }
  });

  toc.forEach(function (link, index) {
    link.addEventListener('click', function (event) {
      var target = document.getElementById(link.getAttribute('href').slice(1));

      if (!target) {
        return;
      }

      event.preventDefault();
      target.setAttribute('tabindex', '-1');
      target.focus({ preventScroll: true });
      target.scrollIntoView({ behavior: reduceMotion.matches ? 'auto' : 'smooth', block: 'start' });
      clicked = index;
      sync();
    });
  });

  ['wheel', 'touchstart', 'keydown'].forEach(function (type) {
    addEventListener(type, function () {
      if (clicked >= 0) {
        clicked = -1;
        queue();
      }
    }, { passive: true });
  });

  sync();

  if (document.fonts && document.fonts.ready) {
    document.fonts.ready.then(sync);
  }
})();
