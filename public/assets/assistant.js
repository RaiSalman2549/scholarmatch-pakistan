/* Page-memory-only conversation. No cookies, localStorage or sessionStorage for chat. */
(() => {
  'use strict';
  const panel = document.getElementById('assistant-panel');
  if (!panel) return;
  const byId = id => document.getElementById(id);
  const input = byId('assistant-question'), form = byId('assistant-form');
  const log = byId('assistant-messages'), scroller = byId('assistant-scroll');
  const welcome = byId('assistant-welcome'), followups = byId('assistant-followups');
  const language = byId('assistant-language'), send = byId('assistant-send'), stop = byId('assistant-stop');
  const resetConfirm = byId('assistant-reset-confirm'), newChat = byId('assistant-new');
  const launchers = [...document.querySelectorAll('[data-assistant-open]')];
  const mobile = window.matchMedia('(max-width: 575px)');
  const base = document.querySelector('meta[name="app-url"]').content;
  const csrf = document.querySelector('meta[name="csrf-token"]').content;
  let history = [], opener, activeRequest, expanded = false, replyLanguage = 'en';
  const inertState = new Map();
  const node = (tag, text, className = '') => {
    const result = document.createElement(tag);
    if (text !== undefined) result.textContent = text;
    if (className) result.className = className;
    return result;
  };
  const icon = name => { const result = node('i', undefined, `bi bi-${name}`); result.setAttribute('aria-hidden', 'true'); return result; };
  const text = (english, roman) => (language.value === 'ur-Latn' || (language.value === 'auto' && replyLanguage === 'ur-Latn')) ? roman : english;
  const announce = message => { byId('assistant-status').textContent = message; };
  const trimMessage = (value, length) => Array.from(value).slice(0, length).join('');
  const nearBottom = () => scroller.scrollHeight - scroller.scrollTop - scroller.clientHeight < 100;
  const scrollBottom = () => { scroller.scrollTop = scroller.scrollHeight; byId('assistant-jump').hidden = true; };
  const link = (title, address, internal = false) => {
    try {
      const url = new URL(address, base);
      if (!['https:', 'http:'].includes(url.protocol) || (internal && url.origin !== location.origin)) return null;
      const result = node('a', title); result.href = url.href;
      if (!internal) { result.target = '_blank'; result.rel = 'noopener noreferrer'; }
      return result;
    } catch { return null; }
  };
  const focusInput = () => { if (!panel.hidden) input.focus({preventScroll: true}); };
  function updateComposer() {
    input.style.height = 'auto';
    input.style.height = `${Math.min(input.scrollHeight, 100)}px`;
    byId('assistant-count').textContent = `${Array.from(input.value).length} / 1000`;
    send.disabled = input.value.trim().length < 2 || !!activeRequest;
  }
  function updateModal() {
    const modal = !panel.hidden && (mobile.matches || expanded);
    panel.setAttribute('aria-modal', String(modal));
    if (modal) {
      [...document.body.children].filter(child => child !== panel && !['SCRIPT','LINK','STYLE'].includes(child.tagName)).forEach(child => {
        if (!inertState.has(child)) inertState.set(child, child.inert);
        child.inert = true;
      });
    } else { inertState.forEach((value, child) => { child.inert = value; }); inertState.clear(); }
    document.body.classList.toggle('sm-advisor-open', !panel.hidden);
  }
  function open(source) {
    opener = source; panel.hidden = false;
    launchers.forEach(button => button.setAttribute('aria-expanded', 'true'));
    document.querySelector('.sm-advisor-launch').hidden = true;
    updateModal(); updateComposer(); focusInput();
  }
  function close() {
    panel.hidden = true; resetConfirm.hidden = true;
    launchers.forEach(button => button.setAttribute('aria-expanded', 'false'));
    document.querySelector('.sm-advisor-launch').hidden = false;
    updateModal(); if (opener?.isConnected) opener.focus({preventScroll: true});
  }
  document.addEventListener('click', event => {
    const launcher = event.target.closest('[data-assistant-open]');
    if (launcher) open(launcher);
    if (event.target.closest('[data-assistant-close]')) close();
  });
  document.addEventListener('keydown', event => {
    if (panel.hidden) return;
    if (event.key === 'Escape') { event.preventDefault(); close(); }
    if (event.key === 'Tab' && panel.getAttribute('aria-modal') === 'true') {
      const focusable = [...panel.querySelectorAll('button:not(:disabled),a[href],textarea,select')].filter(el => el.getClientRects().length);
      const first = focusable[0], last = focusable[focusable.length - 1];
      if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
      else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
    }
  });
  byId('assistant-expand').addEventListener('click', () => {
    expanded = !expanded; panel.classList.toggle('is-expanded', expanded);
    const button = byId('assistant-expand'); button.setAttribute('aria-pressed', String(expanded));
    button.setAttribute('aria-label', expanded ? 'Restore compact guidance' : 'Expand guidance');
    button.title = button.getAttribute('aria-label'); button.replaceChildren(icon(expanded ? 'arrows-angle-contract' : 'arrows-angle-expand'));
    updateModal(); updateComposer();
  });
  mobile.addEventListener('change', updateModal);
  scroller.addEventListener('scroll', () => { byId('assistant-jump').hidden = nearBottom() || !log.children.length; });
  byId('assistant-jump').addEventListener('click', scrollBottom);
  newChat.addEventListener('click', () => { resetConfirm.hidden = false; byId('assistant-reset-cancel').focus(); });
  byId('assistant-reset-cancel').addEventListener('click', () => { resetConfirm.hidden = true; newChat.focus(); });
  byId('assistant-reset-yes').addEventListener('click', () => {
    const request = activeRequest; activeRequest = null; request?.controller.abort();
    history = []; log.replaceChildren(); followups.replaceChildren(); welcome.hidden = false;
    resetConfirm.hidden = true; newChat.disabled = true; input.value = ''; replyLanguage = 'en';
    byId('assistant-mode').replaceChildren(node('span'), document.createTextNode('Catalogue guidance'));
    setBusy(false); updateComposer(); scrollBottom(); focusInput(); announce('Conversation cleared.');
  });
  function setBusy(value) {
    send.hidden = value; stop.hidden = !value;
    panel.querySelectorAll('[data-chat-prompt]').forEach(button => { button.disabled = value; });
    updateComposer();
  }
  stop.addEventListener('click', () => { if (activeRequest) { activeRequest.stopped = true; activeRequest.controller.abort(); } });
  input.addEventListener('input', updateComposer);
  input.addEventListener('keydown', event => {
    if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) { event.preventDefault(); if (!activeRequest && input.value.trim().length >= 2) form.requestSubmit(); }
  });
  const starterCopy = {
    en: [
      ['Explore my options','Find a place to begin','Find need-based scholarships'],
      ['Get documents ready','Build your checklist','What documents should I prepare?'],
      ['Check deadlines','Plan with recorded dates','Which scholarships are open?'],
      ['Understand eligibility','See what matters','How does scholarship eligibility work?']
    ],
    'ur-Latn': [
      ['Options dhoondein','Yahan se shuru karein','Mujhe need based scholarship chahiye'],
      ['Documents tayyar karein','Apni checklist dekhein','Documents kya chahiye?'],
      ['Deadlines dekhein','Dates ke mutabiq plan karein','Kaunsi scholarships open hain?'],
      ['Eligibility samjhein','Requirements check karein','Eligibility kaise check karun?']
    ]
  };
  language.addEventListener('change', () => {
    const lang = language.value === 'ur-Latn' ? 'ur-Latn' : 'en';
    byId('assistant-starters').querySelectorAll('button').forEach((button, i) => {
      const [title, subtitle, prompt] = starterCopy[lang][i];
      button.querySelector('strong').textContent = title; button.querySelector('small').textContent = subtitle; button.dataset.chatPrompt = prompt;
    });
    input.placeholder = lang === 'ur-Latn' ? 'Scholarship ke baare mein poochein…' : 'Ask about a scholarship…';
    announce(lang === 'ur-Latn' ? 'Replies will use Roman Urdu.' : language.value === 'auto' ? 'Reply language will follow your message.' : 'Replies will use English.');
  });
  panel.addEventListener('click', event => {
    const suggestion = event.target.closest('[data-chat-prompt]');
    if (suggestion && !activeRequest) { input.value = suggestion.dataset.chatPrompt; form.requestSubmit(); }
  });
  function renderReply(container, result) {
    const label = node('div', undefined, 'sm-reply-label'); label.append(icon('mortarboard'), document.createTextNode('SCHOLARMATCH'), node('small', result.mode));
    const body = node('div', undefined, 'sm-reply-content');
    result.answer.split(/\n\s*\n/).forEach(paragraph => body.append(node('p', paragraph)));
    container.replaceChildren(label);
    if (result.notice) container.append(node('div', result.notice, 'sm-reply-notice'));
    container.append(body);
    if (result.programmes?.length) {
      const cards = node('div', undefined, 'sm-programmes');
      result.programmes.slice(0, 3).forEach(programme => {
        const card = link('', programme.url, true); if (!card) return;
        card.className = 'sm-programme';
        card.append(node('span', programme.provider, 'sm-programme-provider'), node('strong', programme.name), icon('arrow-up-right'));
        card.append(node('small', `${programme.type} · ${programme.status}`, programme.status === 'Open' ? 'is-open' : ''));
        cards.append(card);
      });
      container.append(cards);
    }
    const actions = node('div', undefined, 'sm-reply-actions');
    result.actions?.slice(0, 3).forEach(action => { const button = link(action.label, action.url, true); if (button) { button.append(icon('arrow-right')); actions.append(button); } });
    if (actions.children.length) container.append(actions);
    if (result.sources?.length) {
      const sources = node('details', undefined, 'sm-sources'); sources.append(node('summary', text('Official sources','Official sources') + ` (${result.sources.length})`));
      result.sources.forEach(source => { const anchor = link(source.title, source.url); if (anchor) { anchor.append(document.createTextNode(' ↗')); sources.append(anchor); } });
      container.append(sources);
    }
    const footer = node('div', undefined, 'sm-reply-footer'), copy = node('button', undefined, 'sm-copy'); copy.type = 'button';
    copy.setAttribute('aria-label', 'Copy reply'); copy.append(icon('copy'), document.createTextNode('Copy reply'));
    copy.addEventListener('click', async () => {
      try {
        await navigator.clipboard.writeText(result.answer);
        copy.replaceChildren(icon('check2'), document.createTextNode('Copied')); announce('Reply copied.');
        setTimeout(() => copy.replaceChildren(icon('copy'), document.createTextNode('Copy reply')), 2000);
      } catch {
        const range = document.createRange(); range.selectNodeContents(body);
        const selection = window.getSelection(); selection.removeAllRanges(); selection.addRange(range);
        announce('Reply selected. Use your device’s Copy command.');
      }
    });
    footer.append(copy); container.append(footer);
    followups.replaceChildren();
    result.suggestions?.slice(0, 3).forEach(question => {
      const button = node('button', question); button.type = 'button'; button.dataset.chatPrompt = question; followups.append(button);
    });
  }
  form.addEventListener('submit', async event => {
    event.preventDefault();
    const question = input.value.trim();
    if (activeRequest || Array.from(question).length < 2 || !input.reportValidity()) return;
    log.querySelectorAll('.sm-chat-retry').forEach(button => button.remove());
    welcome.hidden = true; followups.replaceChildren(); newChat.disabled = false;
    const userRow = node('div', undefined, 'sm-chat-turn user'); userRow.append(node('div', question, 'sm-user-bubble')); log.append(userRow);
    const pending = node('div', undefined, 'sm-chat-turn assistant');
    const typing = node('div', undefined, 'sm-typing'); typing.append(node('i'),node('i'),node('i'),node('span', text('Checking the catalogue…','Catalogue check kar raha hoon…'))); pending.append(typing); log.append(pending);
    while (log.children.length > 40) log.firstElementChild.remove();
    input.value = ''; updateComposer(); scrollBottom();
    const request = {controller: new AbortController(), stopped: false}; activeRequest = request; setBusy(true);
    const timeout = setTimeout(() => { request.timedOut = true; request.controller.abort(); }, 25000);
    try {
      const response = await fetch(`${base}api.php?action=assistant`, {
        method: 'POST', credentials: 'same-origin', signal: request.controller.signal,
        headers: {'Content-Type': 'application/json', 'X-CSRF-Token': csrf},
        body: JSON.stringify({question, history, language: language.value})
      });
      let result; try { result = await response.json(); } catch { throw new Error(text('The service could not respond. Please try again.','Service se jawab nahi mila. Dobara try karein.')); }
      if (!response.ok) { const error = new Error(result.error || 'Unable to answer right now.'); error.status = response.status; throw error; }
      if (typeof result.answer !== 'string') throw new Error('The service returned an incomplete reply. Please try again.');
      if (activeRequest !== request) return;
      const shouldScroll = nearBottom(); replyLanguage = result.language;
      renderReply(pending, result);
      history = [...history, {role: 'user', content: question}, {role: 'assistant', content: trimMessage(result.answer, 1800)}].slice(-6);
      byId('assistant-mode').replaceChildren(node('span'), document.createTextNode(result.mode));
      if (shouldScroll) scrollBottom(); else byId('assistant-jump').hidden = false;
    } catch (error) {
      if (activeRequest !== request) return;
      const message = request.stopped
        ? text('Response stopped. You can edit your question or send it again.','Jawab rok diya gaya. Sawal edit karke dobara bhej sakte hain.')
        : request.timedOut
          ? text('That took longer than expected. Please try again.','Jawab mein der ho gayi. Dobara try karein.')
          : error instanceof TypeError
            ? text('We couldn’t connect. Check your connection, then try your question again.','Connection nahi ho saka. Apna connection check karke sawal dobara bhejein.')
            : error.message;
      pending.replaceChildren(node('div', message, 'sm-chat-error'));
      const retry = node('button', text('Edit and try again','Sawal edit karke dobara bhejein'), 'sm-chat-retry'); retry.type = 'button';
      retry.addEventListener('click', () => { input.value = question; updateComposer(); focusInput(); }); pending.append(retry); scrollBottom();
    } finally {
      clearTimeout(timeout);
      if (activeRequest === request) { activeRequest = null; setBusy(false); }
    }
  });
})();
