/* Framework-free interactions; matcher profiles never enter browser storage. */
(() => {
  'use strict';
  const $ = (selector, root = document) => root.querySelector(selector);
  const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
  const base = $('meta[name="app-url"]').content;
  const csrf = $('meta[name="csrf-token"]').content;
  const page = (name, params = {}) => `${base}index.php?${new URLSearchParams({page: name, ...params})}`;
  const element = (tag, text, className = '') => {
    const node = document.createElement(tag);
    if (text !== undefined) node.textContent = text;
    if (className) node.className = className;
    return node;
  };
  const toast = (message) => {
    const node = element('div', message, 'app-toast');
    $('#toast-region')?.append(node);
    setTimeout(() => node.remove(), 5000);
  };
  const api = async (action, {data, params, signal} = {}) => {
    const response = await fetch(`${base}api.php?${new URLSearchParams({action, ...params})}`, {
      method: data ? 'POST' : 'GET', credentials: 'same-origin', signal,
      headers: data ? {'Content-Type': 'application/json', 'X-CSRF-Token': csrf} : {},
      body: data ? JSON.stringify(data) : undefined
    });
    let result;
    try { result = await response.json(); }
    catch { throw new Error('The service could not respond. Please refresh and try again.'); }
    if (!response.ok) throw new Error(result.error || 'Unable to complete this request.');
    return result;
  };

  $$('[data-password-toggle]').forEach(button => {
    const input = document.getElementById(button.dataset.passwordToggle);
    if (!input || input.type !== 'password') return;
    button.hidden = false;
    button.addEventListener('click', () => {
      const reveal = input.type === 'password';
      input.type = reveal ? 'text' : 'password';
      button.textContent = reveal ? 'Hide password' : 'Show password';
      button.setAttribute('aria-pressed', String(reveal));
    });
  });

  // Store only numeric programme IDs. Corrupt or disabled storage has a safe fallback.
  const storageKeys = {saved: 'scholarmatch_saved', compare: 'scholarmatch_compare'};
  const memory = {saved: [], compare: []};
  let storageWarned = false;
  const read = (kind) => {
    try {
      const parsed = JSON.parse(localStorage.getItem(storageKeys[kind]) || '[]');
      memory[kind] = Array.isArray(parsed) ? [...new Set(parsed.filter(n => Number.isSafeInteger(n) && n > 0))].slice(0, kind === 'compare' ? 3 : 100) : [];
    } catch { /* Keep this page's in-memory collection. */ }
    return [...memory[kind]];
  };
  const write = (kind, ids) => {
    memory[kind] = ids;
    try { localStorage.setItem(storageKeys[kind], JSON.stringify(ids)); }
    catch {
      if (!storageWarned) toast('Browser storage is unavailable. Your selections will last only on this page.');
      storageWarned = true;
    }
  };
  const sync = () => {
    const saved = read('saved'), compared = read('compare');
    $$('[data-save]').forEach(button => {
      const active = saved.includes(Number(button.dataset.save));
      button.setAttribute('aria-pressed', String(active));
      const label = $('span', button);
      if (label) label.textContent = active ? 'Saved' : 'Save';
      const icon = $('i', button);
      if (icon) icon.className = `bi bi-bookmark${active ? '-fill' : ''}`;
      if (!button.dataset.originalLabel) button.dataset.originalLabel = button.getAttribute('aria-label') || 'Save scholarship';
      button.setAttribute('aria-label', active ? button.dataset.originalLabel.replace(/^Save/, 'Remove saved') : button.dataset.originalLabel);
    });
    $$('[data-compare]').forEach(input => { input.checked = compared.includes(Number(input.dataset.compare)); });
    $('#compare-tray')?.classList.toggle('d-none', compared.length === 0);
    if ($('#compare-count')) $('#compare-count').textContent = compared.length;
  };
  let confirmation;
  const modalNode = $('#confirm-modal');
  const confirmAction = (message, action) => {
    if (!window.bootstrap || !modalNode) { if (window.confirm(message)) action(); return; }
    $('#confirm-message').textContent = message;
    confirmation = action;
    $('#confirm-accept').disabled = true;
    bootstrap.Modal.getOrCreateInstance(modalNode).show();
  };
  modalNode?.addEventListener('shown.bs.modal', () => { $('#confirm-accept').disabled = false; });
  $('#confirm-accept')?.addEventListener('click', () => {
    if ($('#confirm-accept').disabled) return;
    $('#confirm-accept').disabled = true;
    const action = confirmation;
    confirmation = null;
    modalNode.addEventListener('hidden.bs.modal', () => action?.(), {once: true});
    bootstrap.Modal.getInstance(modalNode).hide();
  });
  modalNode?.addEventListener('hidden.bs.modal', () => { confirmation = null; });
  document.addEventListener('submit', event => {
    const form = event.target.closest('form[data-confirm]');
    if (!form || form.dataset.confirmed === 'yes') return;
    event.preventDefault();
    const submitter = event.submitter;
    confirmAction(form.dataset.confirm, () => {
      form.dataset.confirmed = 'yes';
      form.requestSubmit(submitter);
    });
  });
  document.addEventListener('click', event => {
    const button = event.target.closest('[data-save]');
    if (!button) return;
    const id = Number(button.dataset.save), ids = read('saved'), removing = ids.includes(id);
    if (!removing && ids.length >= 100) { toast('You can save up to 100 programmes. Remove one to add another.'); return; }
    write('saved', removing ? ids.filter(n => n !== id) : [...ids, id]);
    sync();
    toast(removing ? 'Scholarship removed from saved.' : 'Scholarship saved in this browser.');
    if ($('#collection-results')?.dataset.kind === 'saved') loadCollection();
  });
  document.addEventListener('change', event => {
    const input = event.target.closest('[data-compare]');
    if (!input) return;
    const id = Number(input.dataset.compare), ids = read('compare');
    if (input.checked && !ids.includes(id)) {
      if (ids.length >= 3) { input.checked = false; toast('Compare up to three scholarships. Remove one first.'); return; }
      write('compare', [...ids, id]);
    } else write('compare', ids.filter(n => n !== id));
    sync();
  });
  window.addEventListener('storage', event => {
    if (Object.values(storageKeys).includes(event.key) || event.key === null) { sync(); loadCollection(); }
  });

  // Live catalogue filtering, cancellation and browser history.
  const filterForm = $('#filters');
  let filterRequest, filterTimer;
  const loadListing = async (number = 1, updateHistory = true) => {
    if (!filterForm) return;
    clearTimeout(filterTimer);
    filterRequest?.abort();
    const controller = new AbortController();
    filterRequest = controller;
    const params = Object.fromEntries(new FormData(filterForm));
    params.p = String(number);
    delete params.page;
    const target = $('#scholarship-results');
    target.setAttribute('aria-busy', 'true'); target.classList.add('is-loading');
    try {
      const result = await api('scholarships', {params, signal: controller.signal});
      target.innerHTML = result.html;
      if (!result.items.length) target.append(emptyState('No programmes found', 'Try a broader search or clear one of your filters.'));
      $('#result-count').textContent = `${result.total} programmes to explore`;
      $('#pagination').replaceChildren();
      for (let n = 1; n <= result.pages; n++) {
        const link = element('a', String(n), `btn ${n === result.page ? 'btn-primary' : 'btn-light'}`);
        link.href = page('scholarships', {...params, p: n});
        link.dataset.pageNumber = n;
        if (n === result.page) link.setAttribute('aria-current', 'page');
        $('#pagination').append(link);
      }
      if (updateHistory) history.pushState(null, '', page('scholarships', params));
      sync();
    } catch (error) { if (error.name !== 'AbortError') toast(error.message); }
    finally { if (filterRequest === controller) { target.removeAttribute('aria-busy'); target.classList.remove('is-loading'); } }
  };
  filterForm?.addEventListener('submit', event => { event.preventDefault(); loadListing(); });
  filterForm?.addEventListener('change', () => loadListing());
  $('#filter-q')?.addEventListener('input', () => { clearTimeout(filterTimer); filterTimer = setTimeout(() => loadListing(), 350); });
  $('#clear-filters')?.addEventListener('click', event => {
    event.preventDefault();
    $$('input:not([type=hidden]),select', filterForm).forEach(input => { input.value = input.name === 'sort' ? 'deadline' : ''; });
    loadListing();
  });
  $('#pagination')?.addEventListener('click', event => {
    const link = event.target.closest('[data-page-number]');
    if (!link || event.ctrlKey || event.metaKey) return;
    event.preventDefault(); loadListing(Number(link.dataset.pageNumber));
  });
  window.addEventListener('popstate', () => {
    if (!filterForm) return;
    const params = new URL(location.href).searchParams;
    $$('input:not([type=hidden]),select', filterForm).forEach(input => { input.value = params.get(input.name) || (input.name === 'sort' ? 'deadline' : ''); });
    loadListing(Number(params.get('p') || 1), false);
  });

  function emptyState(title, text) {
    const container = element('div', undefined, 'empty-state');
    container.append(element('i', undefined, 'bi bi-bookmark'), element('h2', title), element('p', text));
    const link = element('a', 'Explore scholarships', 'btn btn-primary');
    link.href = page('scholarships'); container.append(link);
    return container;
  }
  const names = list => list?.map(item => item.name).join(', ') || 'No recorded restriction';
  const date = value => value ? new Intl.DateTimeFormat('en-GB', {day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC'}).format(new Date(`${value}T00:00:00Z`)) : 'Dates unconfirmed';
  const externalLink = (title, href) => {
    const link = element('a', title);
    try {
      const parsed = new URL(href);
      if (!['https:', 'http:'].includes(parsed.protocol)) return element('span', 'Source unavailable');
      link.href = parsed.href;
    } catch { return element('span', 'Source unavailable'); }
    link.target = '_blank'; link.rel = 'noopener noreferrer';
    return link;
  };
  function comparison(items) {
    const wrapper = element('div', undefined, 'comparison-wrap');
    const table = element('table', undefined, 'table compare-table mb-0');
    const caption = element('caption', 'Compare programme requirements and confirm the latest official rules.', 'visually-hidden');
    const head = document.createElement('thead'), header = document.createElement('tr');
    const first = element('th', 'At a glance'); first.scope = 'col'; header.append(first);
    items.forEach(item => {
      const cell = document.createElement('th'); cell.scope = 'col';
      const link = element('a', item.name); link.href = page('scholarship', {id: item.id}); cell.append(link);
      const remove = element('button', 'Remove', 'btn btn-sm btn-light mt-3 d-block'); remove.type = 'button';
      remove.addEventListener('click', () => { write('compare', read('compare').filter(id => id !== Number(item.id))); sync(); loadCollection(); });
      cell.append(remove); header.append(cell);
    });
    head.append(header);
    const body = document.createElement('tbody');
    const rows = [
      ['Provider', s => s.provider_name], ['Scholarship type', s => s.type_name], ['Application status', s => s.status],
      ['Verification', s => Number(s.is_verified) ? `Verified ${date(s.last_verified_date)}` : 'Verification Required'],
      ['Education / degree', s => `${names(s.education_levels)}\n${s.eligible_degree || 'No recorded degree restriction'}`],
      ['Minimum marks / CGPA', s => `${s.min_marks === null ? 'Marks: not recorded' : `Marks: ${s.min_marks}%`}\n${s.min_cgpa === null ? 'CGPA: not recorded' : `CGPA: ${s.min_cgpa} / ${s.cgpa_scale}`}`],
      ['Monthly income ceiling', s => s.income_limit === null ? 'Not recorded' : `PKR ${Number(s.income_limit).toLocaleString('en-PK')}`],
      ['Gender / institution', s => `${s.gender} / ${s.institution_type}${s.institution_provider_id ? '\nAdmission at the named institution required' : ''}`],
      ['Special requirements', s => [s.disability_required == 1 && 'Disability required', s.orphan_required == 1 && 'Orphan status required', s.minority_required == 1 && 'Minority status required'].filter(Boolean).join(', ') || 'None recorded'],
      ['Study years', s => `${s.min_year || 'Any'} – ${s.max_year || 'Any'}`],
      ['Benefits', s => s.benefits], ['Required documents', s => s.documents.length ? names(s.documents) : 'Confirm current checklist with provider'],
      ['Opens', s => date(s.opening_date)], ['Closes', s => date(s.closing_date)], ['Eligible domicile', s => names(s.domiciles)],
      ['Fields of study', s => names(s.fields)], ['Important instructions', s => s.instructions],
      ['Official source', s => externalLink('Check official source ↗', s.source_url)]
    ];
    rows.forEach(([title, value]) => {
      const row = document.createElement('tr'), label = element('th', title); label.scope = 'row'; row.append(label);
      items.forEach(item => { const cell = document.createElement('td'), content = value(item); cell.append(content instanceof Node ? content : document.createTextNode(content)); row.append(cell); });
      body.append(row);
    });
    table.append(caption, head, body); wrapper.append(table); return wrapper;
  }
  let collectionSequence = 0;
  async function loadCollection() {
    const target = $('#collection-results'); if (!target) return;
    const sequence = ++collectionSequence, kind = target.dataset.kind, ids = read(kind);
    $('#clear-collection').disabled = ids.length === 0;
    if (!ids.length) {
      target.replaceChildren(emptyState(kind === 'saved' ? 'Your next opportunity belongs here.' : 'Choose a few possibilities.', kind === 'saved' ? 'Save a programme from the catalogue to build your own shortlist.' : 'Select Compare on up to three scholarship cards to see their requirements side by side.'));
      return;
    }
    target.setAttribute('aria-busy', 'true');
    try {
      const result = await api('scholarships', {params: {ids: ids.join(','), per_page: 100}});
      if (sequence !== collectionSequence) return;
      target.replaceChildren();
      if (!result.items.length) target.append(emptyState('These programmes are no longer listed.', 'The administrator may have archived the records. You can clear your collection and explore current catalogue entries.'));
      else if (kind === 'saved') { const grid = element('div', undefined, 'scholarship-grid'); grid.innerHTML = result.html; target.append(grid); }
      else target.append(comparison(result.items.sort((a, b) => ids.indexOf(Number(a.id)) - ids.indexOf(Number(b.id)))));
      if (result.items.length < ids.length) target.append(element('p', 'Some selected records are no longer public and cannot be displayed.', 'collection-notice'));
      sync();
    } catch (error) {
      if (sequence === collectionSequence) {
        const panel = emptyState('Unable to load your collection', error.message);
        const retry = element('button', 'Try again', 'btn btn-outline-primary ms-2'); retry.type = 'button'; retry.addEventListener('click', loadCollection); panel.append(retry);
        target.replaceChildren(panel);
      }
    } finally { if (sequence === collectionSequence) target.removeAttribute('aria-busy'); }
  }
  $('#clear-collection')?.addEventListener('click', () => {
    const kind = $('#collection-results').dataset.kind;
    confirmAction(`Clear all ${kind === 'saved' ? 'saved scholarships' : 'comparison selections'} from this browser?`, () => { write(kind, []); sync(); loadCollection(); toast('Collection cleared.'); });
  });

  const matcher = $('#matcher-form');
  if (matcher) {
    let step = 0;
    const steps = $$('[data-step]', matcher), results = $('#matching-results');
    const showStep = (next) => {
      step = next;
      steps.forEach((fieldset, index) => { fieldset.hidden = index !== step; });
      $$('[data-step-indicator]').forEach((indicator, index) => {
        indicator.classList.toggle('active', index === step); indicator.classList.toggle('complete', index < step);
        if (index === step) indicator.setAttribute('aria-current', 'step'); else indicator.removeAttribute('aria-current');
      });
      $('#matcher-back').disabled = step === 0;
      $('#matcher-next').hidden = step === 3; $('#matcher-submit').hidden = step !== 3;
      $('#step-label').textContent = `Step ${step + 1} of 4`;
      $('#matcher-error').classList.add('d-none');
      if (step === 3) {
        const review = $('#profile-review'); review.replaceChildren();
        $$('input[name]:not([type=hidden]),select[name]', matcher).forEach(input => {
          const label = $(`label[for="${input.id}"]`, matcher)?.textContent || 'Verified open scholarships only';
          const value = input.type === 'checkbox' ? (input.checked ? 'Yes' : 'No') : input.value ? (input.tagName === 'SELECT' ? input.selectedOptions[0].textContent : input.value) : 'Not provided';
          const item = document.createElement('div'); item.append(element('dt', label), element('dd', value)); review.append(item);
        });
      }
      const legend = $('legend', steps[step]); legend.tabIndex = -1; legend.focus({preventScroll: true});
    };
    const validate = () => {
      const cgpa = $('#cgpa'), scale = $('#cgpa_scale'); cgpa.setCustomValidity('');
      if (step === 0 && cgpa.value && (!scale.value || Number(cgpa.value) > Number(scale.value))) cgpa.setCustomValidity('Choose a CGPA scale at least as large as your CGPA.');
      const invalid = $$('input,select', steps[step]).find(input => !input.checkValidity());
      if (invalid) { invalid.reportValidity(); return false; }
      return true;
    };
    $('#matcher-next').addEventListener('click', () => { if (validate()) showStep(Math.min(3, step + 1)); });
    $('#matcher-back').addEventListener('click', () => showStep(Math.max(0, step - 1)));
    matcher.addEventListener('submit', async event => {
      event.preventDefault();
      if (step < 3) { if (validate()) showStep(step + 1); return; }
      const button = $('#matcher-submit'); if (button.disabled) return;
      button.disabled = true; button.textContent = 'Finding your matches…'; matcher.setAttribute('aria-busy', 'true');
      try {
        const result = await api('match', {data: Object.fromEntries(new FormData(matcher))});
        results.innerHTML = result.html; results.classList.remove('d-none'); matcher.classList.add('d-none'); sync();
        history.replaceState(null, '', page('results')); document.title = 'Your scholarship matches | ScholarMatch Pakistan';
        results.focus(); results.scrollIntoView({block: 'start', behavior: 'auto'});
        $('#edit-profile').addEventListener('click', () => {
          results.classList.add('d-none'); matcher.classList.remove('d-none');
          history.replaceState(null, '', page('matcher')); document.title = 'Find your scholarship match | ScholarMatch Pakistan'; showStep(0);
        });
      } catch (error) {
        const box = $('#matcher-error'); box.textContent = error.message; box.classList.remove('d-none'); box.tabIndex = -1; box.focus();
      } finally { button.disabled = false; button.textContent = 'Find my matches ↗'; matcher.removeAttribute('aria-busy'); }
    });
  }

  $$('canvas[data-chart]').forEach(canvas => {
    if (!window.Chart) return;
    try {
      const values = JSON.parse(canvas.dataset.chart), entries = Object.entries(values);
      new Chart(canvas, {type: 'bar', data: {
        labels: entries.map(([name]) => name),
        datasets: [{label: 'Scholarships', data: entries.map(([, value]) => Number(value)), backgroundColor: ['#1565c0','#16836e','#527696','#7ca6b8','#b2c9c2','#bc9b68'], borderRadius: 4}]
      }, options: {responsive: true, maintainAspectRatio: false, indexAxis: entries.length > 6 ? 'y' : 'x',
        animation: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? false : {duration: 300},
        plugins: {legend: {display: false}, tooltip: {enabled: true}},
        scales: {x: {grid: {display: false}, ticks: {font: {size: 10}, callback(value) { const label = this.getLabelForValue(value); return label.length > 25 ? `${label.slice(0, 23)}…` : label; }}},
          y: {beginAtZero: true, ticks: {precision: 0, font: {size: 9}}, grid: {color: '#eaf0f5'}}}
      }});
    } catch { /* Accessible chart-data tables remain available. */ }
  });
  sync(); loadCollection();
})();
