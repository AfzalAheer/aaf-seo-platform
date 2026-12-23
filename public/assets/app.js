(function () {
  const root = document.documentElement;
  const apply = (key, enabled) => {
    root.dataset[key === 'dark' ? 'theme' : key] = enabled ? (key === 'dark' ? 'dark' : 'true') : (key === 'dark' ? 'light' : 'false');
  };
  ['dark', 'contrast', 'large-text', 'reduced-motion', 'rtl'].forEach((key) => {
    const saved = localStorage.getItem('aaf:' + key) === 'true';
    if (saved) apply(key, true);
  });
  if (root.dataset.rtl === 'true') root.dir = 'rtl';
  document.querySelectorAll('[data-aaf-toggle]').forEach((button) => {
    const key = button.dataset.aafToggle;
    const enabled = key === 'dark' ? root.dataset.theme === 'dark' : root.dataset[key] === 'true';
    button.setAttribute('aria-pressed', String(enabled));
    button.addEventListener('click', () => {
      const active = button.getAttribute('aria-pressed') !== 'true';
      apply(key, active);
      button.setAttribute('aria-pressed', String(active));
      localStorage.setItem('aaf:' + key, String(active));
      if (key === 'rtl') root.dir = active ? 'rtl' : 'ltr';
    });
  });
  document.querySelectorAll('[data-aaf-modal-open]').forEach((button) => button.addEventListener('click', () => {
    const modal = document.querySelector(button.dataset.aafModalOpen);
    if (modal) { modal.classList.add('is-open'); modal.querySelector('button,[href],input')?.focus(); }
  }));
  document.querySelectorAll('[data-aaf-modal-close]').forEach((button) => button.addEventListener('click', () => button.closest('.aaf-modal')?.classList.remove('is-open')));
  document.querySelectorAll('[data-aaf-copy]').forEach((button) => button.addEventListener('click', async () => {
    const target = document.querySelector(button.dataset.aafCopy);
    if (!target) return;
    await navigator.clipboard.writeText(target.textContent || '');
  }));
  document.querySelectorAll('[data-aaf-tool-form]').forEach((form) => form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const result = form.querySelector('[data-aaf-tool-result]');
    if (result) result.textContent = 'Processing…';
    try {
      const response = await fetch('/api/tools/execute', { method: 'POST', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: new FormData(form) });
      const payload = await response.json();
      if (result) result.textContent = JSON.stringify(payload, null, 2);
    } catch (error) {
      if (result) result.textContent = 'Unable to execute tool. Please try again.';
    }
  }));
})();
