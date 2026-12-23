(function () {
  const root = document.documentElement;
  const actions = ['contrast', 'font', 'motion', 'dark', 'rtl'];
  actions.forEach((action) => {
    const saved = localStorage.getItem('aaf:' + action) === 'true';
    if (saved) root.dataset[action] = 'true';
  });
  if (root.dataset.rtl === 'true') root.dir = 'rtl';

  document.querySelectorAll('[data-theme-action]').forEach((button) => {
    const action = button.dataset.themeAction;
    button.setAttribute('aria-pressed', root.dataset[action] === 'true' ? 'true' : 'false');
    button.addEventListener('click', () => {
      const enabled = root.dataset[action] !== 'true';
      root.dataset[action] = String(enabled);
      button.setAttribute('aria-pressed', String(enabled));
      localStorage.setItem('aaf:' + action, String(enabled));
      if (action === 'rtl') root.dir = enabled ? 'rtl' : 'ltr';
    });
  });

  const menu = document.querySelector('.menu-toggle');
  const nav = document.querySelector('.primary-nav');
  if (menu && nav) menu.addEventListener('click', () => {
    const open = menu.getAttribute('aria-expanded') !== 'true';
    menu.setAttribute('aria-expanded', String(open));
    nav.classList.toggle('open', open);
  });
})();
