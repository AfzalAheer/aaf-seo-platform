const { chromium } = require('playwright');

(async () => {
  const baseURL = process.env.AAF_SUBFOLDER_BASE_URL || 'http://127.0.0.1:8081/MYOWNSCRIPT';
  const prefix = new URL(baseURL).pathname.replace(/\/+$/, '');
  const adminEmail = process.env.AAF_CI_ADMIN_EMAIL;
  const adminPassword = process.env.AAF_CI_ADMIN_PASSWORD;
  if (!adminEmail || !adminPassword) throw new Error('CI administrator credentials are required.');

  const browser = await chromium.launch({ headless: true });
  const failures = [];
  const errors = [];
  const failedResponses = [];
  const record = (condition, message) => { if (!condition) failures.push(message); };

  try {
    const context = await browser.newContext();
    const page = await context.newPage();
    await page.addInitScript(() => {
      window.__aafCspViolations = [];
      document.addEventListener('securitypolicyviolation', event => {
        window.__aafCspViolations.push({
          directive: event.violatedDirective,
          blockedURI: event.blockedURI,
          sourceFile: event.sourceFile
        });
      });
    });
    page.on('pageerror', error => errors.push(error.message));
    page.on('console', message => { if (message.type() === 'error') errors.push(message.text()); });
    page.on('response', response => {
      if (response.status() >= 400) failedResponses.push({
        status: response.status(),
        url: response.url(),
        method: response.request().method()
      });
    });

    const login = await page.goto(baseURL + '/admin/login', { waitUntil: 'networkidle' });
    record(!!login && login.status() === 200, 'Subfolder admin login page did not load.');
    const csrf = await page.locator('input[name="_csrf"]').first().inputValue();
    const loginResponse = await page.request.post(baseURL + '/auth/admin-login', {
      form: { email: adminEmail, password: adminPassword, _csrf: csrf },
      maxRedirects: 0
    });
    record([302, 303].includes(loginResponse.status()),
      'Subfolder administrator authentication did not complete; HTTP=' + loginResponse.status());

    const dashboard = await page.goto(baseURL + '/admin', { waitUntil: 'networkidle' });
    record(!!dashboard && dashboard.status() === 200, 'Admin dashboard did not boot under /MYOWNSCRIPT.');
    const stylesheet = page.locator('link[rel="stylesheet"][href*="admin-dashboard.css"]');
    record(await stylesheet.count() === 1
      && new URL(await stylesheet.getAttribute('href'), page.url()).pathname === prefix + '/assets/admin/admin-dashboard.css',
      'Dashboard stylesheet URL did not retain the /MYOWNSCRIPT deployment prefix.');
    const sidebarPaths = await page.locator('.sidebar a[href]').evaluateAll(links => links.map(link => new URL(link.href).pathname));
    record(sidebarPaths.length > 0 && sidebarPaths.every(path => path.startsWith(prefix + '/')),
      'One or more admin sidebar links escaped the deployment prefix: ' + JSON.stringify(sidebarPaths));

    record(await page.locator('html').getAttribute('data-theme') === 'light', 'Subfolder dashboard did not start in Light mode.');
    await page.locator('#themeToggle').click();
    record(await page.locator('html').getAttribute('data-theme') === 'dark', 'Subfolder dashboard failed to activate Dark mode.');
    await page.locator('#themeToggle').click();
    record(await page.locator('html').getAttribute('data-theme') === 'light', 'Subfolder dashboard failed to restore Light mode.');

    const liveAnalytics = await page.evaluate(async endpoint => {
      const response = await fetch(endpoint, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
      return { status: response.status, path: new URL(response.url).pathname, body: await response.json().catch(() => null) };
    }, prefix + '/admin/analytics/live');
    record(liveAnalytics.status === 200 && liveAnalytics.path === prefix + '/admin/analytics/live'
      && liveAnalytics.body && typeof liveAnalytics.body === 'object',
      'Dashboard live analytics AJAX did not work under the subfolder: ' + JSON.stringify(liveAnalytics));

    await page.goto(baseURL + '/admin/tools', { waitUntil: 'networkidle' });
    const toolsScript = page.locator('script[src*="tools-management.js"]');
    record(await toolsScript.count() === 1
      && new URL(await toolsScript.getAttribute('src'), page.url()).pathname === prefix + '/assets/admin/tools-management.js',
      'Tool management JavaScript asset did not retain the deployment prefix.');
    const toggle = page.locator('[data-tool-toggle]').first();
    record(await toggle.count() === 1, 'Tool AJAX availability toggle is missing on subfolder catalogue.');
    if (await toggle.count() === 1) {
      const toggleResult = await page.evaluate(async () => {
        const form = document.getElementById('bulkTools');
        const control = document.querySelector('[data-tool-toggle][data-tool-field="is_active"]');
        if (!form || !control) return { error: 'Tool toggle form/control is missing.' };
        const endpoint = form.dataset.toolsToggleUrl || '';
        const csrf = form.querySelector('input[name="_csrf"]')?.value || '';
        const id = control.dataset.toolId || '';
        if (!endpoint || !csrf || !id) return { error: 'Tool toggle endpoint, CSRF token or tool ID is missing.' };
        const original = control.checked;
        const send = async enabled => {
          const body = new URLSearchParams({ _csrf: csrf, id, field: 'is_active', enabled: enabled ? '1' : '0' });
          const response = await fetch(endpoint, { method: 'POST', credentials: 'same-origin',
            headers: { Accept: 'application/json', 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' }, body });
          return { status: response.status, body: await response.json().catch(() => ({})), path: new URL(response.url).pathname };
        };
        const changed = await send(!original);
        let restored = null;
        if (changed.status === 200 && changed.body.success === true) restored = await send(original);
        return { endpointPath: new URL(endpoint, location.href).pathname, changed, restored };
      });
      record(toggleResult.endpointPath === prefix + '/admin/tools/toggle'
        && toggleResult.changed?.status === 200 && toggleResult.changed.body.success === true
        && toggleResult.changed.path === prefix + '/admin/tools/toggle',
        'Subfolder AJAX tool toggle failed: ' + JSON.stringify(toggleResult));
      record(toggleResult.restored?.status === 200 && toggleResult.restored.body.success === true,
        'Subfolder AJAX tool toggle could not restore the original state: ' + JSON.stringify(toggleResult));
    }

    const firstEditLink = page.locator('a[href*="/admin/tools/edit"]').first();
    record(await firstEditLink.count() === 1, 'Tool edit link is missing on subfolder catalogue.');
    const editHref = await firstEditLink.getAttribute('href');
    record(!!editHref, 'Tool edit link has no destination.');
    if (editHref) await page.goto(new URL(editHref, page.url()).toString(), { waitUntil: 'networkidle' });
    record(new URL(page.url()).pathname.startsWith(prefix + '/admin/tools/edit'),
      'Tool edit destination did not resolve under the subfolder: ' + page.url());
    const editForm = page.locator('form[action*="/admin/tools/update"]');
    record(await editForm.count() === 1
      && new URL(await editForm.getAttribute('action'), page.url()).pathname === prefix + '/admin/tools/update',
      'Tool edit save action did not retain the deployment prefix.');
    await editForm.locator('input[name="meta_title"]').fill('Subfolder CI save verification');
const saveResult = await page.evaluate(async form => {
      const action = form.getAttribute('action') || '';
      const payload = new URLSearchParams();
      for (const [key, value] of new FormData(form).entries()) {
        if (typeof value === 'string') payload.append(key, value);
      }
      const response = await fetch(action, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { Accept: 'text/html', 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
        body: payload,
        redirect: 'follow'
      });
      return {
        status: response.status,
        path: new URL(response.url).pathname,
        redirected: response.redirected,
        actionPath: new URL(action, location.href).pathname
      };
    }, await editForm.elementHandle());
    record(saveResult.status === 200 && saveResult.redirected
      && saveResult.path === prefix + '/admin/tools'
      && saveResult.actionPath === prefix + '/admin/tools/update',
      'Tool edit save failed under the subfolder: ' + JSON.stringify(saveResult));
    await page.goto(baseURL + '/admin/tools', { waitUntil: 'networkidle' });

    const csp = await page.evaluate(() => window.__aafCspViolations || []);
    record(csp.length === 0, 'Subfolder workflow produced CSP violations: ' + JSON.stringify(csp));
    record(failedResponses.length === 0, 'Subfolder workflow returned HTTP errors: ' + JSON.stringify(failedResponses));
    record(errors.length === 0, 'Subfolder workflow produced browser console/runtime errors: ' + JSON.stringify(errors));
    await context.close();
  } finally {
    await browser.close();
  }

  if (failures.length) {
    for (const failure of failures) console.error('FAIL:', failure);
    process.exit(1);
  }
  console.log('Subfolder Playwright passed: /MYOWNSCRIPT admin navigation, dashboard assets, Light/Dark mode, analytics AJAX, tool toggle, tool edit save, CSP and console checks.');
})();
