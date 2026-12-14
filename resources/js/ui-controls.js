/* Seletor próprio: substitui o <select> visível por listbox acessível.
   O elemento nativo fica oculto como portador do valor, então handlers de
   change, validação e envio de formulário seguem sem alteração. */
(function () {
  if (window.__uiSelects) return;
  window.__uiSelects = true;
  function labelFor(select) {
    if (select.getAttribute('aria-label')) return select.getAttribute('aria-label');
    if (select.id) {
      var label = document.querySelector('label[for="' + CSS.escape(select.id) + '"]');
      if (label && label.textContent) return label.textContent.trim();
    }
    var host = select.closest('label');
    var sr = host && host.querySelector('.sr-only, .sr');
    return (sr && sr.textContent.trim()) || (host && host.childNodes[0] && host.childNodes[0].textContent.trim()) || '';
  }
  function enhance(select) {
    if (select.dataset.uiSelect) return;
    select.dataset.uiSelect = '1';
    var wrap = document.createElement('span');
    wrap.className = 'ui-select';
    select.before(wrap);
    wrap.append(select);
    select.classList.add('ui-select-native');
    select.setAttribute('aria-hidden', 'true');
    select.tabIndex = -1;
    var name = labelFor(select);
    var button = document.createElement('button');
    button.type = 'button';
    button.className = 'ui-select-btn';
    button.setAttribute('aria-haspopup', 'listbox');
    button.setAttribute('aria-expanded', 'false');
    var text = document.createElement('span');
    text.className = 'ui-select-text';
    var caret = document.createElement('span');
    caret.className = 'ui-select-caret';
    caret.setAttribute('aria-hidden', 'true');
    caret.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" aria-hidden="true"><path data-morph-chev d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    button.append(text, caret);
    var list = document.createElement('ul');
    list.className = 'ui-select-list';
    list.setAttribute('role', 'listbox');
    if (name) list.setAttribute('aria-label', name);
    list.hidden = true;
    wrap.append(button, list);
    var lastSync = null;
    function sync() {
      var key = select.value + '|' + select.options.length + '|' + select.disabled;
      if (key === lastSync) return;
      lastSync = key;
      var current = select.selectedOptions[0];
      text.textContent = current ? current.textContent : '';
      if (name) button.setAttribute('aria-label', name + ': ' + text.textContent);
      button.disabled = select.disabled;
      list.replaceChildren.apply(list, Array.from(select.options).map(function (option) {
        var item = document.createElement('li');
        item.setAttribute('role', 'option');
        item.tabIndex = -1;
        item.dataset.value = option.value;
        item.setAttribute('aria-selected', String(option.selected));
        item.className = option.selected ? 'selected' : '';
        item.textContent = option.textContent;
        item.addEventListener('click', function () { choose(option.value); });
        return item;
      }));
    }
    function close(focus) {
      list.hidden = true;
      button.setAttribute('aria-expanded', 'false');
      if (focus) button.focus();
    }
    function open() {
      sync();
      list.hidden = false;
      button.setAttribute('aria-expanded', 'true');
      var sel = list.querySelector('[aria-selected="true"]');
      if (sel) sel.focus();
    }
    function choose(value) {
      if (select.value !== value) {
        select.value = value;
        select.dispatchEvent(new Event('change', { bubbles: true }));
      }
      sync();
      close(true);
    }
    button.addEventListener('click', function () { list.hidden ? open() : close(); });
    button.addEventListener('keydown', function (event) {
      if (event.key === 'ArrowDown' || event.key === 'ArrowUp') { event.preventDefault(); open(); }
    });
    list.addEventListener('keydown', function (event) {
      var items = Array.from(list.querySelectorAll('[role="option"]'));
      var at = items.indexOf(document.activeElement);
      if (event.key === 'Escape') close(true);
      else if (event.key === 'ArrowDown') items[Math.min(at + 1, items.length - 1)].focus();
      else if (event.key === 'ArrowUp') items[Math.max(at - 1, 0)].focus();
      else if (event.key === 'Home') items[0].focus();
      else if (event.key === 'End') items[items.length - 1].focus();
      else if (event.key === 'Enter' || event.key === ' ') choose(document.activeElement.dataset.value);
      else return;
      event.preventDefault();
    });
    document.addEventListener('click', function (event) {
      if (!wrap.contains(event.target)) close();
    });
    select.addEventListener('change', sync);
    setInterval(sync, 600);
    new MutationObserver(sync).observe(select, { childList: true, subtree: true, attributes: true });
    var label = select.id && document.querySelector('label[for="' + CSS.escape(select.id) + '"]');
    if (label) label.addEventListener('click', function (event) { event.preventDefault(); button.focus(); });
    sync();
  }
  function scan(root) {
    if (root.querySelectorAll) root.querySelectorAll('select').forEach(enhance);
  }
  function start() {
    scan(document);
    new MutationObserver(function (records) {
      records.forEach(function (record) {
        record.addedNodes.forEach(function (node) {
          if (node instanceof HTMLElement) {
            if (node instanceof HTMLSelectElement) enhance(node);
            scan(node);
          }
        });
      });
    }).observe(document.body, { childList: true, subtree: true });
  }
  if (document.body) start();
  else document.addEventListener('DOMContentLoaded', start);
})();

/* Calendário e arquivo próprios: o input nativo fica oculto como valor. */
(function () {
  var MONTHS = ['janeiro','fevereiro','março','abril','maio','junho','julho','agosto','setembro','outubro','novembro','dezembro'];
  function fmt(iso) {
    var p = (iso || '').split('-');
    return p.length === 3 ? p[2] + '/' + p[1] + '/' + p[0] : 'Escolher data';
  }
  function enhanceDate(input) {
    if (input.dataset.uiDate) return;
    input.dataset.uiDate = '1';
    var wrap = document.createElement('span');
    wrap.className = 'ui-date';
    input.before(wrap);
    wrap.append(input);
    input.classList.add('ui-select-native');
    input.setAttribute('aria-hidden', 'true');
    input.tabIndex = -1;
    var button = document.createElement('button');
    button.type = 'button';
    button.className = 'ui-date-btn field';
    button.setAttribute('aria-haspopup', 'dialog');
    button.setAttribute('aria-expanded', 'false');
    var label = input.id && document.querySelector('label[for="' + CSS.escape(input.id) + '"]');
    var panel = document.createElement('div');
    panel.className = 'ui-date-panel';
    panel.setAttribute('role', 'dialog');
    panel.setAttribute('aria-label', 'Calendário');
    panel.hidden = true;
    wrap.append(button, panel);
    var view = null;
    function sync() {
      button.textContent = fmt(input.value);
      if (label) button.setAttribute('aria-label', label.textContent.trim() + ': ' + fmt(input.value));
    }
    function render() {
      var base = view || (input.value ? new Date(input.value + 'T12:00:00') : new Date());
      view = new Date(base.getFullYear(), base.getMonth(), 1);
      var first = (view.getDay() + 6) % 7;
      var days = new Date(view.getFullYear(), view.getMonth() + 1, 0).getDate();
      var html = '<div class="ui-date-head"><button type="button" data-nav="-1" aria-label="Mês anterior">‹</button><strong>' +
        MONTHS[view.getMonth()] + ' ' + view.getFullYear() + '</strong><button type="button" data-nav="1" aria-label="Próximo mês">›</button></div>' +
        '<div class="ui-date-week" aria-hidden="true"><span>S</span><span>T</span><span>Q</span><span>Q</span><span>S</span><span>S</span><span>D</span></div><div class="ui-date-grid">';
      for (var i = 0; i < first; i++) html += '<span></span>';
      for (var d = 1; d <= days; d++) {
        var iso = view.getFullYear() + '-' + String(view.getMonth() + 1).padStart(2, '0') + '-' + String(d).padStart(2, '0');
        var disabled = input.min && iso < input.min;
        html += '<button type="button" data-day="' + iso + '"' + (disabled ? ' disabled' : '') +
          (iso === input.value ? ' class="selected" aria-current="date"' : '') + '>' + d + '</button>';
      }
      panel.innerHTML = html + '</div>';
      panel.querySelectorAll('[data-nav]').forEach(function (b) {
        b.addEventListener('click', function () { view.setMonth(view.getMonth() + Number(b.dataset.nav)); render(); });
      });
      panel.querySelectorAll('[data-day]').forEach(function (b) {
        b.addEventListener('click', function () {
          input.value = b.dataset.day;
          input.dispatchEvent(new Event('input', { bubbles: true }));
          input.dispatchEvent(new Event('change', { bubbles: true }));
          sync(); close(true);
        });
      });
    }
    function close(focus) { panel.hidden = true; button.setAttribute('aria-expanded', 'false'); if (focus) button.focus(); }
    button.addEventListener('click', function () {
      sync();
      if (panel.hidden) { view = null; render(); panel.hidden = false; button.setAttribute('aria-expanded', 'true'); }
      else close();
    });
    panel.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(true); });
    document.addEventListener('click', function (e) { if (!wrap.contains(e.target)) close(); });
    if (label) label.addEventListener('click', function (e) { e.preventDefault(); button.focus(); });
    input.addEventListener('change', sync);
    setInterval(sync, 600);
    sync();
  }
  function enhanceFile(input) {
    if (input.dataset.uiFile) return;
    input.dataset.uiFile = '1';
    var wrap = document.createElement('span');
    wrap.className = 'ui-file';
    input.before(wrap);
    wrap.append(input);
    input.classList.add('ui-select-native');
    var button = document.createElement('button');
    button.type = 'button';
    button.className = 'btn btn-outline';
    button.textContent = 'Escolher arquivo';
    var name = document.createElement('span');
    name.className = 'ui-file-name';
    name.textContent = 'Nenhum arquivo escolhido';
    wrap.append(button, name);
    button.addEventListener('click', function () { input.click(); });
    input.addEventListener('change', function () {
      name.textContent = input.files && input.files[0] ? input.files[0].name : 'Nenhum arquivo escolhido';
    });
  }
  function scan(root) {
    if (!root.querySelectorAll) return;
    root.querySelectorAll('input[type="date"]').forEach(enhanceDate);
    root.querySelectorAll('input[type="file"]').forEach(enhanceFile);
  }
  function start() {
    scan(document);
    new MutationObserver(function (records) {
      records.forEach(function (r) { r.addedNodes.forEach(function (n) { if (n instanceof HTMLElement) scan(n); }); });
    }).observe(document.body, { childList: true, subtree: true });
  }
  if (document.body) start(); else document.addEventListener('DOMContentLoaded', start);
})();
