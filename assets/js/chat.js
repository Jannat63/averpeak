(function () {
  'use strict';
  if (window.__AVP_CHAT_LOADED__) return;
  window.__AVP_CHAT_LOADED__ = true;

  var API = '/api/chat';
  var KEY = 'avp-chat-v1';
  var NUDGE_KEY = 'avp-chat-nudge-v1';
  var MAX_TURNS = 15;

  var scriptEl = document.currentScript || document.querySelector('script[src*="chat.js"]');
  var cssHref = scriptEl && scriptEl.src ? scriptEl.src.replace(/js\/chat\.js(\?.*)?$/, 'css/chat.css?v=2') : '/assets/css/chat.css?v=2';

  var NEEDS = ['SEO', 'AEO / GEO', 'Meta Ads', 'Technical SEO', 'Local SEO', 'Free SEO Audit', 'Something else'];

  function randKey() {
    var s = '';
    for (var i = 0; i < 4; i++) s += Math.random().toString(16).slice(2, 10);
    return s.slice(0, 32);
  }
  function fresh() {
    return { sessionKey: randKey(), step: 0, mode: 'script', data: { name: '', need: '', site: '', contact: '' }, log: [], chat: [], turns: 0 };
  }
  function load() {
    try {
      var s = JSON.parse(sessionStorage.getItem(KEY));
      return s && Array.isArray(s.log) && Array.isArray(s.chat) ? s : fresh();
    } catch (e) { return fresh(); }
  }
  function save() { try { sessionStorage.setItem(KEY, JSON.stringify(state)); } catch (e) {} }

  var state = load();
  var cssLoaded = false, open = false, busy = false;
  var launchBtn, nudgeEl, box, logEl, formEl, inputEl, sendBtn, typingEl;

  function loadCss() {
    if (cssLoaded) return;
    cssLoaded = true;
    var link = document.createElement('link');
    link.rel = 'stylesheet';
    link.href = cssHref;
    document.head.appendChild(link);
  }

  function extractContact(t) {
    var email = t.match(/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i);
    if (email) return email[0];
    var phone = t.match(/\+?\d[\d\s().-]{7,}\d/);
    if (phone) {
      var digits = phone[0].replace(/\D/g, '');
      if (digits.length >= 9 && digits.length <= 15) return phone[0].trim();
    }
    return '';
  }

  function syncBackend(reason, beacon) {
    if (!state.log.length) return;
    var payload = JSON.stringify({
      action: 'sync',
      reason: reason || 'sync',
      session_key: state.sessionKey,
      turns: state.turns,
      lead: state.data,
      page: location.pathname,
      transcript: state.log.slice(-40)
    });
    try {
      if (beacon && navigator.sendBeacon) {
        navigator.sendBeacon(API, new Blob([payload], { type: 'application/json' }));
        return;
      }
    } catch (e) {}
    fetch(API, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: payload, keepalive: true }).catch(function () {});
  }

  function addRow(role, text, source, skipSave) {
    if (!skipSave) {
      state.log.push({ role: role === 'me' ? 'visitor' : 'bot', text: text, source: source || 'script' });
      save();
    }
    var row = document.createElement('div');
    row.className = 'avp-chat-row ' + (role === 'me' ? 'me' : 'bot');
    var bub = document.createElement('div');
    bub.className = 'avp-chat-bub';
    bub.textContent = text;
    row.appendChild(bub);
    logEl.appendChild(row);
    logEl.scrollTop = logEl.scrollHeight;
  }

  function addChips(items) {
    if (!items || !items.length) return;
    var wrap = document.createElement('div');
    wrap.className = 'avp-chat-chips';
    items.forEach(function (label) {
      var b = document.createElement('button');
      b.type = 'button';
      b.className = 'avp-chat-chip';
      b.textContent = label;
      b.addEventListener('click', function () {
        wrap.remove();
        handleUserInput(label);
      });
      wrap.appendChild(b);
    });
    logEl.appendChild(wrap);
    logEl.scrollTop = logEl.scrollHeight;
  }

  function showTyping() {
    if (typingEl) return;
    typingEl = document.createElement('div');
    typingEl.className = 'avp-chat-row bot';
    typingEl.innerHTML = '<div class="avp-chat-bub avp-chat-typing"><i></i><i></i><i></i></div>';
    logEl.appendChild(typingEl);
    logEl.scrollTop = logEl.scrollHeight;
  }
  function hideTyping() {
    if (typingEl) { typingEl.remove(); typingEl = null; }
  }

  function startOnboarding() {
    if (state.log.length) {
      state.log.forEach(function (m) { addRow(m.role === 'visitor' ? 'me' : 'bot', m.text, m.source, true); });
      if (state.mode === 'script') {
        if (state.step === 1) addChips(NEEDS);
        else if (state.step === 2) addChips(['No website yet']);
      } else if (state.turns === 0) {
        addChips(['How much does SEO cost?', 'How do AEO & GEO work?']);
      }
      return;
    }
    addRow('bot', "Hi! I'm Averpeak AI — the growth assistant for Ahsan Jannat & Siam Samin. Ask me about SEO, AEO, GEO, Meta Ads, or pricing.\n\nFirst, what's your name?", 'script');
    inputEl.placeholder = 'Type your name...';
  }

  function handleUserInput(raw) {
    var text = String(raw || '').trim();
    if (!text || busy) return;
    var oldChips = logEl.querySelector('.avp-chat-chips');
    if (oldChips) oldChips.remove();

    addRow('me', text, 'visitor');
    var foundContact = extractContact(text);
    if (foundContact && !state.data.contact) {
      state.data.contact = foundContact;
      save();
    }

    if (state.mode === 'script') {
      if (state.step === 0) {
        state.data.name = text.replace(/^(hi|hello|hey|i'?m|my name is)\s+/i, '').slice(0, 50) || text.slice(0, 50);
        state.step = 1;
        save();
        addRow('bot', 'Nice to meet you, ' + state.data.name.split(' ')[0] + '. What can Averpeak help you with?', 'script');
        addChips(NEEDS);
        inputEl.placeholder = 'Or type your goal...';
        syncBackend('onboarding');
        return;
      }
      if (state.step === 1) {
        state.data.need = text.slice(0, 100);
        state.step = 2;
        save();
        addRow('bot', "Got it — " + state.data.need + ". What's your website URL? (If you don't have one yet, tap below.)", 'script');
        addChips(['No website yet']);
        inputEl.placeholder = 'yourwebsite.com';
        syncBackend('onboarding');
        return;
      }
      if (state.step === 2) {
        state.data.site = /^no website/i.test(text) ? 'None yet' : text.slice(0, 180);
        state.step = 3;
        state.mode = 'ai';
        save();
        addRow('bot', 'Thanks! Ask any question about our services, case studies, or pricing — or leave your email/WhatsApp anytime for Ahsan & Siam.', 'script');
        addChips(['How much does SEO cost?', 'How do AEO & GEO work?']);
        inputEl.placeholder = 'Ask a question...';
        syncBackend(foundContact ? 'lead' : 'onboarding');
        return;
      }
    }

    if (state.turns >= MAX_TURNS) {
      addRow('bot', 'We have covered a lot in this chat! Please send your project details via /contact or email hello@averpeak.com so Ahsan or Siam can follow up directly.', 'script');
      syncBackend('limit');
      return;
    }

    state.chat.push({ role: 'user', content: text });
    state.turns += 1;
    save();

    busy = true;
    sendBtn.disabled = true;
    showTyping();

    fetch(API, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        action: 'chat',
        session_key: state.sessionKey,
        turns: state.turns,
        lead: state.data,
        page: location.pathname,
        messages: state.chat.slice(-16),
        transcript: state.log.slice(-30)
      })
    })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        hideTyping();
        var reply = (res && res.reply) ? res.reply : 'Thanks for your message! Leave your email or WhatsApp here and our team will follow up within 24 hours.';
        var src = (res && res.source) ? res.source : 'faq';
        if (res && res.session_key) state.sessionKey = res.session_key;
        state.chat.push({ role: 'assistant', content: reply });
        save();
        addRow('bot', reply, src);
        if (foundContact) syncBackend('lead');
      })
      .catch(function () {
        hideTyping();
        addRow('bot', 'Connection hiccup — you can reach us anytime at hello@averpeak.com or /contact.', 'faq');
      })
      .finally(function () {
        busy = false;
        sendBtn.disabled = false;
        inputEl.focus();
      });
  }

  function buildUI() {
    if (box) return;
    loadCss();

    box = document.createElement('section');
    box.className = 'avp-chat';
    box.setAttribute('role', 'dialog');
    box.setAttribute('aria-label', 'Averpeak AI Assistant');
    box.innerHTML =
      '<div class="avp-chat-head">' +
        '<div class="avp-chat-av" aria-hidden="true">A</div>' +
        '<div class="avp-chat-title"><strong>Averpeak AI</strong><span>SEO, AEO, GEO &amp; Paid Growth Assistant</span></div>' +
        '<button type="button" class="avp-chat-hbtn" data-act="reset" title="New chat" aria-label="Start new chat">&#8635;</button>' +
        '<button type="button" class="avp-chat-hbtn" data-act="close" title="Close chat" aria-label="Close chat">&times;</button>' +
      '</div>' +
      '<div class="avp-chat-log" id="avp-chat-log"></div>' +
      '<div class="avp-chat-foot">' +
        '<form class="avp-chat-form" id="avp-chat-form">' +
          '<input class="avp-chat-input" id="avp-chat-input" type="text" maxlength="700" placeholder="Ask a question..." autocomplete="off">' +
          '<button class="avp-chat-send" id="avp-chat-send" type="submit" aria-label="Send message">&#10148;</button>' +
        '</form>' +
        '<div class="avp-chat-subbar"><span>Chats saved for Ahsan &amp; Siam</span><a href="/contact">Contact Form &rarr;</a></div>' +
      '</div>';

    document.body.appendChild(box);
    logEl = box.querySelector('#avp-chat-log');
    formEl = box.querySelector('#avp-chat-form');
    inputEl = box.querySelector('#avp-chat-input');
    sendBtn = box.querySelector('#avp-chat-send');

    box.querySelector('[data-act="close"]').addEventListener('click', toggleChat);
    box.querySelector('[data-act="reset"]').addEventListener('click', function () {
      state = fresh();
      save();
      logEl.textContent = '';
      startOnboarding();
    });
    formEl.addEventListener('submit', function (e) {
      e.preventDefault();
      var v = inputEl.value;
      inputEl.value = '';
      handleUserInput(v);
    });
    startOnboarding();
  }

  function toggleChat() {
    if (!box) buildUI();
    open = !open;
    box.classList.toggle('is-open', open);
    launchBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (nudgeEl) { nudgeEl.remove(); nudgeEl = null; }
    if (open) setTimeout(function () { inputEl && inputEl.focus(); }, 80);
    else syncBackend('closed', true);
  }

  function init() {
    loadCss();
    launchBtn = document.createElement('button');
    launchBtn.type = 'button';
    launchBtn.className = 'avp-chat-launch';
    launchBtn.setAttribute('aria-expanded', 'false');
    launchBtn.setAttribute('aria-label', 'Open Averpeak AI Assistant');
    launchBtn.innerHTML =
      '<span class="avp-chat-launch-ico" aria-hidden="true"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 6h16v10H8l-4 4V6z" stroke-linejoin="round"/></svg></span>' +
      '<span>Ask Averpeak AI</span>' +
      '<span class="avp-chat-dot" aria-hidden="true"></span>';

    launchBtn.addEventListener('click', toggleChat);
    launchBtn.addEventListener('mouseenter', loadCss, { once: true });
    document.body.appendChild(launchBtn);

    try {
      if (!sessionStorage.getItem(NUDGE_KEY)) {
        setTimeout(function () {
          if (open) return;
          sessionStorage.setItem(NUDGE_KEY, '1');
          nudgeEl = document.createElement('div');
          nudgeEl.className = 'avp-chat-nudge';
          nudgeEl.innerHTML = '<span>Need an SEO, AEO, GEO or Meta Ads quote? Ask Averpeak AI.</span><button type="button" class="avp-chat-nudge-x" aria-label="Dismiss">&times;</button>';
          nudgeEl.addEventListener('click', function (e) {
            if (e.target && e.target.classList.contains('avp-chat-nudge-x')) {
              nudgeEl.remove(); nudgeEl = null; return;
            }
            toggleChat();
          });
          document.body.appendChild(nudgeEl);
        }, 3200);
      }
    } catch (e) {}

    window.addEventListener('pagehide', function () {
      if (state.log.length) syncBackend('closed', true);
    });
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
