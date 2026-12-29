(function () {
  'use strict';

  const form = document.getElementById('bulkTools');
  const csrf = form?.querySelector('input[name="_csrf"]')?.value || '';
  const endpoint = form?.dataset.toolsToggleUrl || '';
  const rows = Array.from(document.querySelectorAll('[data-tool-row]'));
  const search = document.querySelector('[data-tool-search]');
  const statusFilter = document.querySelector('[data-tool-status-filter]');
  const categoryFilter = document.querySelector('[data-tool-category-filter]');
  const countLabel = document.getElementById('toolsLiveCount');
  const emptyRow = document.querySelector('[data-tools-empty]');
  const bulkAction = document.getElementById('bulkAction');
  const bulkCategory = document.getElementById('bulkCategory');

  function notify(message, isError) {
    const stack = document.getElementById('toastStack');
    if (stack) {
      const item = document.createElement('div');
      item.className = 'toast';
      item.setAttribute('role', isError ? 'alert' : 'status');
      item.textContent = message;
      stack.appendChild(item);
      window.setTimeout(() => item.remove(), 3600);
      return;
    }
    const item = document.createElement('div');
    item.className = 'tools-toast';
    item.setAttribute('role', isError ? 'alert' : 'status');
    item.textContent = message;
    document.body.appendChild(item);
    window.setTimeout(() => item.remove(), 3600);
  }

  function applyFilters() {
    const term = (search?.value || '').trim().toLocaleLowerCase();
    const status = statusFilter?.value || '';
    const category = categoryFilter?.value || '0';
    let visible = 0;
    rows.forEach(row => {
      const active = row.dataset.toolActive === '1';
      const featured = row.dataset.toolFeatured === '1';
      const matchesTerm = !term || (row.dataset.toolSearch || '').includes(term);
      const matchesCategory = category === '0' || row.dataset.toolCategory === category;
      const matchesStatus = !status
        || (status === 'active' && active)
        || (status === 'inactive' && !active)
        || (status === 'featured' && featured)
        || (status === 'pro-only' && row.dataset.toolAccess === 'premium');
      const show = matchesTerm && matchesCategory && matchesStatus;
      row.hidden = !show;
      if (show) visible++;
    });
    if (emptyRow) emptyRow.classList.toggle('visible', visible === 0 && rows.length > 0);
    if (countLabel) countLabel.textContent = visible + ' of ' + rows.length + ' shown';
    document.querySelectorAll('[data-tool-select]').forEach(box => {
      if (box.closest('tr')?.hidden) box.checked = false;
    });
    const master = document.querySelector('[data-tools-select-all]');
    if (master) master.checked = false;
  }

  search?.addEventListener('input', applyFilters);
  statusFilter?.addEventListener('change', applyFilters);
  categoryFilter?.addEventListener('change', applyFilters);
  applyFilters();

  document.querySelector('[data-tools-select-all]')?.addEventListener('change', event => {
    rows.filter(row => !row.hidden).forEach(row => {
      const item = row.querySelector('[data-tool-select]');
      if (item) item.checked = event.currentTarget.checked;
    });
  });

  bulkAction?.addEventListener('change', () => {
    if (bulkCategory) {
      bulkCategory.hidden = bulkAction.value !== 'category';
      bulkCategory.required = bulkAction.value === 'category';
    }
  });
  form?.addEventListener('submit', event => {
    const selected = Array.from(form.querySelectorAll('[data-tool-select]:checked'));
    if (!selected.length || selected.length > 100) {
      event.preventDefault();
      notify(selected.length ? 'Select no more than 100 tools.' : 'Select at least one tool first.', true);
      return;
    }
    if (bulkAction?.value === 'category' && !bulkCategory?.value) {
      event.preventDefault();
      notify('Choose a category before applying this action.', true);
    }
  });

  function refreshStatus(row) {
    const active = row.dataset.toolActive === '1';
    const featured = row.dataset.toolFeatured === '1';
    const access = row.dataset.toolAccess || 'public';
    const badge = row.querySelector('[data-tool-status]');
    if (!badge) return;
    const label = !active ? 'Disabled' : (access === 'premium' ? 'Pro-only' : (featured ? 'Featured' : 'Active'));
    badge.textContent = label;
    badge.classList.toggle('active', active);
    badge.classList.toggle('suspended', !active);
  }

  document.querySelectorAll('[data-tool-toggle]').forEach(toggle => {
    toggle.addEventListener('change', async () => {
      const row = toggle.closest('[data-tool-row]');
      const field = toggle.dataset.toolField || 'is_active';
      if (!endpoint || !csrf || !row) {
        toggle.checked = !toggle.checked;
        notify('Tool controls are not configured on this page.', true);
        return;
      }
      const enabled = toggle.checked;
      toggle.disabled = true;
      try {
        const body = new URLSearchParams({
          _csrf: csrf,
          id: toggle.dataset.toolId || '',
          field,
          enabled: enabled ? '1' : '0'
        });
        const response = await fetch(endpoint, {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Accept': 'application/json', 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
          body
        });
        const result = await response.json().catch(() => ({}));
        if (!response.ok || result.success !== true || result.enabled !== enabled || result.field !== field) {
          throw new Error(result.error || 'Tool setting could not be updated.');
        }
        if (field === 'is_active') row.dataset.toolActive = enabled ? '1' : '0';
        if (field === 'is_featured') row.dataset.toolFeatured = enabled ? '1' : '0';
        refreshStatus(row);
        applyFilters();
        notify((field === 'is_active' ? 'Availability' : field === 'is_featured' ? 'Homepage feature' : 'CAPTCHA') + (enabled ? ' enabled.' : ' disabled.'), false);
      } catch (error) {
        toggle.checked = !enabled;
        notify(error.message || 'Tool setting update failed.', true);
      } finally {
        toggle.disabled = false;
      }
    });
  });
})();