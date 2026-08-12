(function () {
  'use strict';

  var config = window.likeWidgetConfig || {};
  var buttons = document.querySelectorAll('.js-like-btn');

  function setError(button, message) {
    var errorNode = button.parentNode.querySelector('.js-like-error');

    if (errorNode) {
      errorNode.textContent = message || '';
    }
  }

  function setButtonState(button, isLiked, count) {
    button.classList.toggle('is-liked', isLiked);
    button.setAttribute('aria-pressed', isLiked ? 'true' : 'false');
    button.querySelector('.js-like-count').textContent = String(count);
  }

  function parseJsonResponse(response) {
    return response.json().catch(function () {
      throw new Error('Сервер вернул некорректный JSON.');
    }).then(function (payload) {
      if (!response.ok || !payload.success) {
        throw new Error(payload.error || 'Не удалось обновить лайк.');
      }

      return payload;
    });
  }

  function sendLikeRequest(button) {
    var elementId = button.dataset.elementId;
    var url = button.dataset.url || config.url || '/local/ajax/like-handler.php';
    var isLiked = button.classList.contains('is-liked');
    var body = new URLSearchParams();

    body.append('elementId', elementId);
    body.append('action', isLiked ? 'unlike' : 'like');

    if (config.sessid) {
      body.append('sessid', config.sessid);
    }

    button.disabled = true;
    button.setAttribute('aria-busy', 'true');
    setError(button, '');

    fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
        'Accept': 'application/json'
      },
      body: body.toString()
    })
      .then(parseJsonResponse)
      .then(function (payload) {
        setButtonState(button, Boolean(payload.liked), Number(payload.count || 0));
      })
      .catch(function (error) {
        setError(button, error.message);
        console.error(error);
      })
      .finally(function () {
        button.disabled = false;
        button.removeAttribute('aria-busy');
      });
  }

  buttons.forEach(function (button) {
    button.addEventListener('click', function () {
      sendLikeRequest(button);
    });
  });
}());
