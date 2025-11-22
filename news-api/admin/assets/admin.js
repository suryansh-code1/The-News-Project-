// news-api/admin/assets/admin.js
// Compact/expanded toggle, client-side search, pagination, and CSRF injection

(function () {
  // helpers
  function qs(sel, ctx) { return (ctx || document).querySelector(sel); }
  function qsa(sel, ctx) { return Array.from((ctx || document).querySelectorAll(sel)); }

  // Add a compact toggle control to header (if header exists)
  function addToggle() {
    const header = qs('header');
    if (!header) return;
    const btn = document.createElement('button');
    btn.className = 'btn btn-outline';
    btn.type = 'button';
    btn.innerText = 'Toggle Compact';
    btn.style.cursor = 'pointer';
    btn.onclick = function () {
      document.body.classList.toggle('compact');
      localStorage.setItem('dashboard_compact', document.body.classList.contains('compact') ? '1' : '0');
    };
    header.querySelector('.actions') ? header.querySelector('.actions').prepend(btn) : header.appendChild(btn);
    // load saved state
    if (localStorage.getItem('dashboard_compact') === '1') document.body.classList.add('compact');
  }

  // Add a search input above tables with data-search-target attribute
  function initSearch() {
    const searchables = qsa('[data-search-target]');
    searchables.forEach(container => {
      const targetSelector = container.getAttribute('data-search-target');
      const placeholder = container.getAttribute('data-search-placeholder') || 'Search...';
      const controls = document.createElement('div');
      controls.className = 'controls';
      const input = document.createElement('input');
      input.type = 'search';
      input.placeholder = placeholder;
      input.style.minWidth = '220px';
      controls.appendChild(input);
      container.prepend(controls);

      // pagination size selector
      const pageSize = container.getAttribute('data-page-size') || 8;
      const select = document.createElement('select');
      [5,8,10,15,20].forEach(n => {
        const o = document.createElement('option'); o.value = n; o.text = n + ' / page'; if (n == pageSize) o.selected = true;
        select.appendChild(o);
      });
      controls.appendChild(select);

      // live search
      input.addEventListener('input', function () {
        filterTable(targetSelector, input.value.trim().toLowerCase());
        paginateTable(targetSelector, parseInt(select.value, 10));
      });

      select.addEventListener('change', function () {
        paginateTable(targetSelector, parseInt(select.value, 10));
      });

      // init pagination
      paginateTable(targetSelector, parseInt(select.value, 10));
    });
  }

  // filter rows by text
  function filterTable(selector, q) {
    const rows = qsa(selector + ' tbody tr');
    rows.forEach(r => {
      const txt = r.innerText.toLowerCase();
      r.style.display = txt.indexOf(q) === -1 ? 'none' : '';
    });
  }

  // simple pagination: hides rows not on the current page and builds controls
  function paginateTable(selector, pageSize) {
    const table = qs(selector);
    if (!table) return;
    const tbody = table.tBodies[0];
    const allRows = Array.from(tbody.querySelectorAll('tr')).filter(r => r.style.display !== 'none');
    const total = allRows.length;
    const pages = Math.max(1, Math.ceil(total / pageSize));
    const containerId = selector.replace(/[^\w]/g, '_') + '_pager';
    let pager = document.getElementById(containerId);
    if (!pager) {
      pager = document.createElement('div'); pager.id = containerId; pager.className = 'pagination';
      table.parentNode.insertBefore(pager, table.nextSibling);
    }
    // read current page from dataset or default 1
    let current = parseInt(table.dataset.currentPage || '1', 10);
    if (current > pages) current = 1;
    // show/hide rows
    allRows.forEach((row, idx) => {
      const page = Math.floor(idx / pageSize) + 1;
      row.style.display = (page === current) ? '' : 'none';
    });

    // build pager
    pager.innerHTML = '';
    // prev
    const prev = document.createElement('button'); prev.textContent = '‹ Prev';
    prev.disabled = (current === 1);
    prev.addEventListener('click', function(){ table.dataset.currentPage = Math.max(1, current - 1); paginateTable(selector, pageSize); });
    pager.appendChild(prev);

    // page buttons (limit if too many)
    const maxButtons = 7;
    let start = Math.max(1, current - Math.floor(maxButtons/2));
    let end = Math.min(pages, start + maxButtons - 1);
    if (end - start < maxButtons - 1) start = Math.max(1, end - maxButtons + 1);
    for (let p = start; p <= end; p++) {
      const btn = document.createElement('button'); btn.textContent = p; if (p === current) btn.className = 'active';
      btn.addEventListener('click', (function(pp){ return function(){ table.dataset.currentPage = pp; paginateTable(selector, pageSize); }; })(p));
      pager.appendChild(btn);
    }

    // next
    const next = document.createElement('button'); next.textContent = 'Next ›';
    next.disabled = (current === pages);
    next.addEventListener('click', function(){ table.dataset.currentPage = Math.min(pages, current + 1); paginateTable(selector, pageSize); });
    pager.appendChild(next);

    // show summary
    const summary = document.createElement('div'); summary.className = 'small muted'; summary.style.marginLeft='8px';
    const from = ((current - 1) * pageSize) + 1;
    const to = Math.min(total, current * pageSize);
    summary.textContent = total === 0 ? 'No items' : `Showing ${from}-${to} of ${total}`;
    pager.appendChild(summary);
  }

  // Inject CSRF tokens into delete forms lacking one (search for forms posting to delete endpoints)
  function injectCSRF() {
    const csrf = (function(){
      // get from global variable or meta tag or window._csrf
      const meta = document.querySelector('meta[name="csrf-token"]');
      if (meta) return meta.getAttribute('content');
      if (window._csrf) return window._csrf;
      // try reading from session rendered into window by server (if present)
      return null;
    })();
    if (!csrf) return;
    // targets: forms that post to delete_article.php or delete_breaking.php
    const forms = qsa('form[action*="delete_article.php"], form[action*="delete_breaking.php"]');
    forms.forEach(f => {
      if (!f.querySelector('input[name="csrf"]') && !f.querySelector('input[name="_csrf_token"]')) {
        const i = document.createElement('input'); i.type='hidden'; i.name='csrf'; i.value=csrf;
        f.appendChild(i);
      }
    });
  }

  // init
  document.addEventListener('DOMContentLoaded', function(){
    addToggle();
    initSearch();
    injectCSRF();
  });

})();
