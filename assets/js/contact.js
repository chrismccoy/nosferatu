(function () {
  var settings = window.nosferatuContact;
  var form = document.getElementById('contact-form');
  var status = document.getElementById('contact-status');

  if (!settings || !form || !status) {
    return;
  }

  var send = form.querySelector('.send');

  function show(message, isError) {
    status.textContent = message;
    status.classList.toggle('is-error', !!isError);
  }

  form.addEventListener('submit', function (event) {
    var body = {};
    var headers = { 'Content-Type': 'application/json' };

    event.preventDefault();

    if (settings.nonce) {
      headers['X-WP-Nonce'] = settings.nonce;
    }

    new FormData(form).forEach(function (value, key) {
      body[key] = value;
    });

    send.disabled = true;
    show(settings.sending, false);

    fetch(settings.url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: headers,
      body: JSON.stringify(body),
    })
      .then(function (response) {
        return response.json().then(function (result) {
          return { ok: response.ok, result: result };
        });
      })
      .then(function (reply) {
        var result = reply.result || {};
        var message = 'rest_cookie_invalid_nonce' === result.code ? settings.expired : result.message || settings.failed;

        show(message, !reply.ok);

        if (reply.ok) {
          form.reset();
        }
      })
      .catch(function () {
        show(settings.failed, true);
      })
      .finally(function () {
        send.disabled = false;
      });
  });
})();
