(function () {
  var posts = Array.prototype.slice.call(document.querySelectorAll('.fold-post'));
  var pos = document.getElementById('pos');

  if (!posts.length) {
    return;
  }

  var pinned = new Set();
  var current = 0;

  function setOpen(post, open) {
    var button = post.querySelector('.fold');
    var title = post.querySelector('h2 a').textContent.replace(/"/g, '');

    post.classList.toggle('open', open);
    button.setAttribute('aria-expanded', open ? 'true' : 'false');
    button.setAttribute('aria-label', (open ? window.nosferatuStrings.fold : window.nosferatuStrings.unfold).replace('%s', title));
  }

  function go(index, scroll) {
    var next = Math.max(0, Math.min(posts.length - 1, index));

    if (next !== current && !pinned.has(posts[current])) {
      setOpen(posts[current], false);
    }

    current = next;
    posts.forEach(function (post, n) {
      post.classList.toggle('on', n === current);
    });
    setOpen(posts[current], true);
    pos.textContent = window.nosferatuFormat(window.nosferatuStrings.linePostOf, posts[current].querySelector('.h').dataset.n, current + 1, posts.length);

    if (scroll) {
      posts[current].scrollIntoView({ block: 'nearest' });
    }
  }

  posts.forEach(function (post, n) {
    setOpen(post, 0 === n);

    post.addEventListener('click', function () {
      go(n, false);
    });

    post.addEventListener('focusin', function (event) {
      if (!event.target.classList.contains('fold')) {
        go(n, false);
      }
    });

    post.querySelector('.fold').addEventListener('click', function (event) {
      var open = !post.classList.contains('open');

      event.stopPropagation();
      setOpen(post, open);

      if (open) {
        pinned.add(post);
      } else {
        pinned.delete(post);
      }
    });
  });

  document.addEventListener('keydown', function (event) {
    if (event.target.matches('input, textarea') || event.ctrlKey || event.metaKey || event.altKey) {
      return;
    }

    if ('j' === event.key) {
      go(current + 1, true);
    } else if ('k' === event.key) {
      go(current - 1, true);
    } else if ('Enter' === event.key && event.target === document.body) {
      posts[current].querySelector('h2 a').click();
    }
  });
})();
