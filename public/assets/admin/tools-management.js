(function () {
  'use strict';
  document.querySelectorAll('[data-tools-select-all]').forEach(master => master.addEventListener('change', () => {
    document.querySelectorAll('[data-tool-select]').forEach(item => { item.checked = master.checked; });
  }));
  const form = document.getElementById('bulkTools');
  const csrf = form?.querySelector('input[name="_csrf"]')?.value || '';
  const endpoint = form?.dataset.toolsToggleUrl || '';
  document.querySelectorAll('[data-tool-toggle]').forEach(toggle => {
    toggle.addEventListener('change', async () => {
      if (!endpoint || !csrf) { toggle.checked = !toggle.checked; return; }
      const enabled = toggle.checked;
      toggle.disabled = true;
      try {
        const body = new URLSearchParams({ _csrf: csrf, id: toggle.dataset.toolId || '', enabled: enabled ? '1' : '0' });
        const response = await fetch(endpoint, {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Accept': 'application/json', 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
          body
        });
        const result = await response.json().catch(() => ({}));
        if (!response.ok || result.success !== true || result.enabled !== enabled) {
          throw new Error(result.error || 'Tool status could not be updated.');
        }
        const row = toggle.closest('tr');
        const status = row?.querySelector('[data-tool-status]');
        if (status) {
          status.textContent = enabled ? 'Enabled' : 'Disabled';
          status.classList.toggle('active', enabled);
          status.classList.toggle('suspended', !enabled);
        }
      } catch (error) {
        toggle.checked = !enabled;
        window.dispatchEvent(new CustomEvent('aaf:admin-notice', { detail: { message: error.message || 'Tool status update failed.' } }));
      } finally {
        toggle.disabled = false;
      }
    });
  });
})();