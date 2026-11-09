(function () {
  var settings = window.nosferatuComments;
  var form = document.getElementById('commentform');

  if (!settings || !form) {
    return;
  }

  var submit = form.querySelector('[type="submit"]');
  var status = document.createElement('p');

  status.className = 'comment-form-status';
  status.setAttribute('role', 'status');
  form.insertBefore(status, form.querySelector('.form-submit'));

  function show(message, isError) {
    status.textContent = message;
    status.classList.toggle('is-error', !!isError);
  }

  function parse(html) {
    var template = document.createElement('template');

    template.innerHTML = html.trim();

    return template.content.firstElementChild;
  }

  function listFor(parentId) {
    var respond = document.getElementById('respond');
    var list;

    if (parentId) {
      var parent = document.getElementById('comment-' + parentId);

      if (parent) {
        list = parent.querySelector(':scope > ol.children');

        if (!list) {
          list = document.createElement('ol');
          list.className = 'children';
          parent.appendChild(list);
        }

        return list;
      }
    }

    list = document.querySelector('#comments > .comment-list');

    if (!list) {
      list = document.createElement('ol');
      list.className = 'comment-list';
      respond.parentNode.insertBefore(list, respond);
    }

    return list;
  }

  function updateTitle(text) {
    var title = document.querySelector('.comments-title');

    if (!title) {
      var area = document.getElementById('comments');

      title = document.createElement('h2');
      title.className = 'comments-title';
      area.insertBefore(title, area.firstChild);
    }

    title.textContent = text;
  }

  form.addEventListener('submit', function (event) {
    var headers = settings.nonce ? { 'X-WP-Nonce': settings.nonce } : {};

    event.preventDefault();

    submit.disabled = true;
    show('', false);

    fetch(settings.url, { method: 'POST', body: new FormData(form), headers: headers, credentials: 'same-origin' })
      .then(function (response) {
        return response.json().then(function (result) {
          return { ok: response.ok, result: result };
        });
      })
      .then(function (reply) {
        var result = reply.result;

        if (!reply.ok) {
          show('rest_cookie_invalid_nonce' === result.code ? settings.expired : result.message || settings.error, true);
          return;
        }

        var comment = parse(result.html);
        var list = listFor(result.parent);
        var cancel = document.getElementById('cancel-comment-reply-link');

        if ('desc' === settings.order && !result.parent) {
          list.insertBefore(comment, list.firstChild);
        } else {
          list.appendChild(comment);
        }

        updateTitle(result.title);
        form.querySelector('textarea[name="comment"]').value = '';
        show(result.message, false);

        if (cancel && 'none' !== cancel.style.display) {
          cancel.click();
        }

        comment.tabIndex = -1;
        comment.focus();
      })
      .catch(function () {
        show(settings.error, true);
      })
      .finally(function () {
        submit.disabled = false;
      });
  });
})();
