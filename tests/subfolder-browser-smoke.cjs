const { chromium } = require('playwright');

(async () => {
  const baseURL = (process.env.AAF_SUBFOLDER_BASE_URL || 'http://127.0.0.1:8081/MYOWNSCRIPT').replace(/\/+$/, '');
  const prefix = new URL(baseURL).pathname.replace(/\/+$/, '');
  const adminEmail = process.env.AAF_CI_ADMIN_EMAIL;
  const adminPassword = process.env.AAF_CI_ADMIN_PASSWORD;
  if (!adminEmail || !adminPassword) throw new Error('CI administrator credentials are required.');

  const browser = await chromium.launch({ headless: true });
  const failures = [];
  const errors = [];
  const failedResponses = [];
  const check = (ok, message) => { if (!ok) failures.push(message); };

  try {
    const context = await browser.newContext();
    const page = await context.newPage();
    await page.addInitScript(() => {
      window.__aafCspViolations = [];
      document.addEventListener('securitypolicyviolation', event => {
        window.__aafCspViolations.push(event.violatedDirective + ' ' + event.blockedURI);
      });
    });
    page.on('pageerror', error => errors.push(error.message));
    page.on('console', message => {
      if (message.type() === 'error' && !/Failed to load resource/i.test(message.text())) errors.push(message.text());
    });
    page.on('response', response => {
      if (response.status() >= 400) failedResponses.push(response.status() + ' ' + response.url());
    });

    const login = await page.goto(baseURL + '/admin/login', { waitUntil: 'networkidle' });
    check(!!login && login.status() === 200, 'Admin login page failed under /MYOWNSCRIPT.');
    const csrf = await page.locator('input[name="_csrf"]').first().inputValue();
    const auth = await page.request.post(baseURL + '/auth/admin-login', {
      form: { email: adminEmail, password: adminPassword, _csrf: csrf },
      maxRedirects: 0
    });
    check([302, 303].includes(auth.status()), 'Admin authentication failed: HTTP ' + auth.status());

    const dashboard = await page.goto(baseURL + '/admin', { waitUntil: 'networkidle' });
    check(!!dashboard && dashboard.status() === 200, 'Admin dashboard failed under /MYOWNSCRIPT.');
    const css = page.locator('link[rel="stylesheet"][href*="admin-dashboard.css"]');
    check(await css.count() === 1
      && new URL(await css.getAttribute('href'), page.url()).pathname === prefix + '/assets/admin/admin-dashboard.css',
      'Dashboard CSS URL lost the deployment prefix.');
    const links = await page.locator('.sidebar a[href]').evaluateAll(nodes => nodes.map(node => new URL(node.href).pathname));
    check(links.length > 0 && links.every(path => path.startsWith(prefix + '/')),
      'A sidebar link escaped the deployment prefix: ' + JSON.stringify(links));

    check(await page.locator('html').getAttribute('data-theme') === 'light', 'Light theme did not initialize.');
    await page.locator('#themeToggle').click();
    check(await page.locator('html').getAttribute('data-theme') === 'dark', 'Dark theme toggle failed.');
    await page.locator('#themeToggle').click();

    const analytics = await page.evaluate(async endpoint => {
      const response = await fetch(endpoint, {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' }
      });
      return { status: response.status, path: new URL(response.url).pathname, body: await response.json().catch(() => null) };
    }, prefix + '/admin/analytics/live');
    check(analytics.status === 200 && analytics.path === prefix + '/admin/analytics/live'
      && analytics.body && typeof analytics.body === 'object',
      'Live analytics AJAX endpoint failed under the subfolder: ' + JSON.stringify(analytics));

    await page.goto(baseURL + '/admin/tools', { waitUntil: 'networkidle' });
    const script = page.locator('script[src*="tools-management.js"]');
    check(await script.count() === 1
      && new URL(await script.getAttribute('src'), page.url()).pathname === prefix + '/assets/admin/tools-management.js',
      'Tools management JavaScript URL lost the deployment prefix.');

    const toggle = page.locator('[data-tool-toggle]').first();
    check(await toggle.count() === 1, 'Tool availability toggle is missing.');
    if (await toggle.count()) {
      const togglePromise = page.waitForResponse(response =>
        response.request().method() === 'POST'
        && new URL(response.url()).pathname === prefix + '/admin/tools/toggle', { timeout: 10000 });
      await toggle.click();
      const changed = await togglePromise;
      const changedBody = await changed.json().catch(() => ({}));
      check(changed.status() === 200 && changedBody.success === true, 'Tool availability AJAX failed: ' + JSON.stringify(changedBody));

      const restorePromise = page.waitForResponse(response =>
        response.request().method() === 'POST'
        && new URL(response.url()).pathname === prefix + '/admin/tools/toggle', { timeout: 10000 });
      await toggle.click();
      const restored = await restorePromise;
      check(restored.status() === 200, 'Tool availability state could not be restored.');
    }

    const editLink = page.locator('a[href*="/admin/tools/edit"]').first();
    check(await editLink.count() === 1, 'Tool edit link is missing.');
    if (await editLink.count()) {
      await editLink.click();
      await page.waitForURL(url => url.pathname === prefix + '/admin/tools/edit', { timeout: 12000 });
      const form = page.locator('form[action*="/admin/tools/update"]');
      check(await form.count() === 1
        && new URL(await form.getAttribute('action'), page.url()).pathname === prefix + '/admin/tools/update',
        'Tool edit form action lost the deployment prefix.');
      await form.locator('input[name="meta_title"]').fill('Subfolder CI save verification');
      await form.locator('input[name="daily_limit"]').fill('35');
      const savePromise = page.waitForResponse(response =>
        response.request().method() === 'POST'
        && new URL(response.url()).pathname === prefix + '/admin/tools/update', { timeout: 15000 });
      await form.getByRole('button', { name: 'Save tool settings' }).click();
      const saved = await savePromise;
      check(saved.status() === 303, 'Tool edit save failed: HTTP ' + saved.status());
      await page.waitForURL(url => url.pathname === prefix + '/admin/tools', { timeout: 12000 });
    }

    const violations = await page.evaluate(() => window.__aafCspViolations || []);
    check(violations.length === 0, 'CSP violations: ' + JSON.stringify(violations));
    check(failedResponses.length === 0, 'HTTP error responses: ' + JSON.stringify(failedResponses));
    check(errors.length === 0, 'Browser errors: ' + JSON.stringify(errors));
    await context.close();
  } finally {
    await browser.close();
  }

  if (failures.length) {
    failures.forEach(message => console.error('FAIL:', message));
    process.exit(1);
  }
  console.log('Subfolder Playwright passed: /MYOWNSCRIPT navigation, dashboard assets, themes, analytics AJAX, tool toggle, tool edit save, CSP and browser checks.');
})();
