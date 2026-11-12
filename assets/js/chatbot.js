/* Kangema High School — public website assistant
   Talks to api/chatbot.php. All replies are inserted as text (never HTML),
   so the endpoint cannot inject markup into the page. */
(function () {
  'use strict';

  var root = document.getElementById('khs-chatbot');
  if (!root) return;

  var launcher = document.getElementById('chatbot-launcher');
  var panel = document.getElementById('chatbot-panel');
  var closeBtn = document.getElementById('chatbot-close');
  var log = document.getElementById('chatbot-log');
  var form = document.getElementById('chatbot-form');
  var input = document.getElementById('chatbot-input');
  var suggestions = document.getElementById('chatbot-suggestions');
  var endpoint = root.getAttribute('data-endpoint') || '';

  if (!launcher || !panel || !log || !form || !input || !endpoint) return;

  var busy = false;

  function openPanel() {
    panel.hidden = false;
    launcher.setAttribute('aria-expanded', 'true');
    root.classList.add('chatbot-open');
    window.setTimeout(function () { input.focus(); }, 40);
    scrollToBottom();
  }

  function closePanel() {
    panel.hidden = true;
    launcher.setAttribute('aria-expanded', 'false');
    root.classList.remove('chatbot-open');
    launcher.focus();
  }

  function togglePanel() {
    if (panel.hidden) {
      openPanel();
    } else {
      closePanel();
    }
  }

  function scrollToBottom() {
    log.scrollTop = log.scrollHeight;
  }

  function addMessage(text, who) {
    var wrap = document.createElement('div');
    wrap.className = 'chatbot-msg chatbot-msg-' + who;
    var p = document.createElement('p');
    p.textContent = text;
    wrap.appendChild(p);
    log.appendChild(wrap);
    scrollToBottom();
    return wrap;
  }

  function addTyping() {
    var wrap = document.createElement('div');
    wrap.className = 'chatbot-msg chatbot-msg-bot chatbot-typing';
    wrap.setAttribute('aria-label', 'Assistant is typing');
    wrap.innerHTML = '<span></span><span></span><span></span>';
    log.appendChild(wrap);
    scrollToBottom();
    return wrap;
  }

  function renderLinks(links) {
    if (!links || !links.length) return;
    var box = document.createElement('div');
    box.className = 'chatbot-links';
    links.forEach(function (link) {
      if (!link || !link.url || !link.label) return;
      var a = document.createElement('a');
      a.className = 'chatbot-link';
      a.href = link.url;
      a.textContent = link.label;
      var arrow = document.createElement('span');
      arrow.setAttribute('aria-hidden', 'true');
      arrow.textContent = '\u2192';
      a.appendChild(arrow);
      box.appendChild(a);
    });
    if (box.childNodes.length) {
      log.lastElementChild.appendChild(box);
      scrollToBottom();
    }
  }

  function renderSuggestions(items) {
    if (!suggestions) return;
    suggestions.innerHTML = '';
    if (!items || !items.length) {
      suggestions.hidden = true;
      return;
    }
    suggestions.hidden = false;
    items.slice(0, 4).forEach(function (text) {
      if (!text) return;
      var chip = document.createElement('button');
      chip.type = 'button';
      chip.className = 'chatbot-chip';
      chip.setAttribute('data-message', text);
      chip.textContent = text;
      suggestions.appendChild(chip);
    });
  }

  function sendMessage(text) {
    text = (text || '').trim();
    if (!text || busy) return;

    if (panel.hidden) openPanel();
    addMessage(text, 'user');
    input.value = '';
    busy = true;
    input.disabled = true;
    var typing = addTyping();

    var body = JSON.stringify({ message: text });

    fetch(endpoint, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: body,
      credentials: 'same-origin'
    })
      .then(function (response) {
        return response.json().catch(function () { return null; }).then(function (data) {
          if (!response.ok || !data) {
            throw new Error('bad_response');
          }
          return data;
        });
      })
      .then(function (data) {
        if (typing && typing.parentNode) typing.parentNode.removeChild(typing);
        addMessage(
          data.reply || 'Sorry, I could not find an answer to that. Please try another question or contact the school office.',
          'bot'
        );
        renderLinks(data.links);
        renderSuggestions(data.suggestions);
      })
      .catch(function () {
        if (typing && typing.parentNode) typing.parentNode.removeChild(typing);
        addMessage(
          'Sorry, I could not reach the assistant just now. Please check your connection and try again, or use the Contact page to reach the school office.',
          'bot'
        );
        renderSuggestions(['Contact the school', 'Admissions', 'School fees']);
      })
      .then(function () {
        busy = false;
        input.disabled = false;
        input.focus();
      });
  }

  launcher.addEventListener('click', togglePanel);
  if (closeBtn) closeBtn.addEventListener('click', closePanel);

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && !panel.hidden) closePanel();
  });

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    sendMessage(input.value);
  });

  if (suggestions) {
    suggestions.addEventListener('click', function (event) {
      var chip = event.target.closest('.chatbot-chip');
      if (!chip) return;
      sendMessage(chip.getAttribute('data-message') || chip.textContent);
    });
  }
})();
