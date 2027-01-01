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
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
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
    const cssResponse = await page.request.get(new URL(await css.getAttribute('href'), page.url()).toString());
    check(cssResponse.status() === 200, 'Dashboard CSS did not return HTTP 200 under the deployment prefix: ' + cssResponse.status());
    const links = await page.locator('.sidebar a[href]').evaluateAll(nodes => nodes.map(node => new URL(node.href).pathname));
    check(links.length > 0 && links.every(path => path.startsWith(prefix + '/')),
      'A sidebar link escaped the deployment prefix: ' + JSON.stringify(links));

    check(await page.locator('html').getAttribute('data-theme') === 'light', 'Light theme did not initialize.');
    check(await page.locator('#live-stats .dashboard-kpi').count() === 5, 'Dashboard must render all five KPI cards for the full-access CI administrator.');
    const dashboardOnline = Number((await page.locator('#liveOnline').innerText()).replace(/,/g, '').trim());
    check(Number.isInteger(dashboardOnline) && dashboardOnline >= 1, 'Dashboard Users Online KPI did not render a non-zero active visitor count: ' + dashboardOnline);
    check(await page.locator('.afzalaheer-chart-legend .tools').count() === 1, 'Dashboard tool-usage chart legend is missing.');
    check(await page.locator('.afzalaheer-area-svg [fill="url(#afzalaheerToolsGrad)"]').count() === 1, 'Dashboard tool-usage area series is missing.');
    await page.locator('#themeToggle').click();
    check(await page.locator('html').getAttribute('data-theme') === 'dark', 'Dark theme toggle failed.');
    await page.locator('#themeToggle').click();
    await page.locator('#rtlToggle').click();
    check(await page.locator('html').getAttribute('dir') === 'rtl', 'RTL direction toggle failed.');
    await page.locator('#rtlToggle').click();
    check(await page.locator('html').getAttribute('dir') === 'ltr', 'LTR direction restore failed.');
    await page.setViewportSize({ width: 390, height: 844 });
    const mobileKpiGeometry = await page.locator('#live-stats .dashboard-kpi').evaluateAll(cards => cards.map(card => {
      const icon = card.querySelector('svg');
      const rect = icon ? icon.getBoundingClientRect() : { width: 0, height: 0 };
      const style = getComputedStyle(card);
      const inner = card.querySelector('.inner');
      return { width: rect.width, height: rect.height, border: parseFloat(style.borderTopWidth),
        padding: inner ? parseFloat(getComputedStyle(inner).paddingTop) : 0 };
    }));
    check(mobileKpiGeometry.length === 5 && mobileKpiGeometry.every(item =>
      item.width > 0 && item.width <= 48 && item.height > 0 && item.height <= 48
      && item.border >= 1 && item.padding >= 10),
      'Subfolder mobile KPI geometry failed: ' + JSON.stringify(mobileKpiGeometry));
    await page.locator('#sidebarToggle').click();
    check(await page.locator('#sidebar').evaluate(node => node.classList.contains('mobile-open')), 'Mobile navigation drawer did not open.');
    // Click the exposed overlay area outside the 280px drawer; x=10 is covered by the sidebar itself.
    await page.locator('#mobileOverlay').click({ position: { x: 350, y: 10 } });
    check(!(await page.locator('#sidebar').evaluate(node => node.classList.contains('mobile-open'))), 'Mobile navigation drawer did not close.');
    await page.setViewportSize({ width: 1440, height: 900 });
    const desktopKpiGeometry = await page.locator('#live-stats .dashboard-kpi').evaluateAll(cards => cards.map(card => {
      const icon = card.querySelector('svg');
      const rect = icon ? icon.getBoundingClientRect() : { width: 0, height: 0 };
      const style = getComputedStyle(card);
      const inner = card.querySelector('.inner');
      return { width: rect.width, height: rect.height, border: parseFloat(style.borderTopWidth),
        padding: inner ? parseFloat(getComputedStyle(inner).paddingTop) : 0 };
    }));
    check(desktopKpiGeometry.length === 5 && desktopKpiGeometry.every(item =>
      item.width > 0 && item.width <= 48 && item.height > 0 && item.height <= 48
      && item.border >= 1 && item.padding >= 10),
      'Subfolder desktop KPI geometry failed: ' + JSON.stringify(desktopKpiGeometry));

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

    const endpointOnline = Number(analytics.body?.online);
    check(Number.isInteger(endpointOnline) && endpointOnline >= 1, 'Live analytics endpoint did not return a non-zero active visitor count: ' + JSON.stringify(analytics));
    check(dashboardOnline === endpointOnline, 'Dashboard initial Users Online KPI does not match the live analytics endpoint: dashboard=' + dashboardOnline + ', endpoint=' + endpointOnline);
    await page.route('**' + prefix + '/admin/analytics/live', route => route.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify({ online: 7, pageviews_today: 8, unique_visitors_today: 6 }) }));
    await page.locator('#analyticsRefresh').click();
    await page.waitForFunction(() => document.getElementById('liveOnline')?.textContent === '7');
    check((await page.locator('#liveOnline').innerText()).trim() === '7', 'Dashboard Users Online KPI did not update after live refresh.');
    check((await page.locator('#analyticsRefreshStatus').innerText()).startsWith('Updated '), 'Live refresh status did not confirm the successful update.');
    await page.unroute('**' + prefix + '/admin/analytics/live');

    await page.goto(baseURL + '/admin/tools', { waitUntil: 'networkidle' });
    const script = page.locator('script[src*="tools-management.js"]');
    check(await script.count() === 1
      && new URL(await script.getAttribute('src'), page.url()).pathname === prefix + '/assets/admin/tools-management.js',
      'Tools management JavaScript URL lost the deployment prefix.');

    const toggle = page.locator('[data-tool-toggle]').first();
    check(await toggle.count() === 1, 'Tool availability toggle is missing.');
    if (await toggle.count()) {
      // Exercise the subfolder-aware endpoint directly. The root browser smoke
      // covers the checkbox interaction; this test verifies the generated URL,
      // CSRF payload, response contract and restoration under a path prefix.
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
          const response = await fetch(endpoint, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
            body
          });
          return { status: response.status, body: await response.json().catch(() => ({})), path: new URL(response.url).pathname };
        };
        const changed = await send(!original);
        const restored = changed.status === 200 && changed.body.success === true
          ? await send(original)
          : null;
        return { endpointPath: new URL(endpoint, location.href).pathname, changed, restored };
      });
      check(toggleResult.endpointPath === prefix + '/admin/tools/toggle',
        'Tool toggle endpoint lost the deployment prefix: ' + JSON.stringify(toggleResult));
      check(toggleResult.changed?.status === 200 && toggleResult.changed.body.success === true
        && toggleResult.changed.path === prefix + '/admin/tools/toggle',
        'Tool availability AJAX failed under the subfolder: ' + JSON.stringify(toggleResult));
      check(toggleResult.restored?.status === 200 && toggleResult.restored.body.success === true,
        'Tool availability state could not be restored under the subfolder: ' + JSON.stringify(toggleResult));
    }

    const editLink = page.locator('a[href*="/admin/tools/edit"]').first();
    check(await editLink.count() === 1, 'Tool edit link is missing.');
    if (await editLink.count()) {
      const editHref = await editLink.getAttribute('href');
      check(!!editHref, 'Tool edit link has no destination.');
      if (editHref) await page.goto(new URL(editHref, page.url()).toString(), { waitUntil: 'networkidle' });
      check(new URL(page.url()).pathname.startsWith(prefix + '/admin/tools/edit'),
        'Tool edit destination did not resolve under the subfolder: ' + page.url());
      const form = page.locator('form[action*="/admin/tools/update"]');
      check(await form.count() === 1
        && new URL(await form.getAttribute('action'), page.url()).pathname === prefix + '/admin/tools/update',
        'Tool edit form action lost the deployment prefix.');
      await form.locator('input[name="meta_title"]').fill('Subfolder CI save verification');
      await form.locator('input[name="daily_limit"]').fill('35');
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
          body: payload
        });
        return {
          status: response.status,
          redirected: response.redirected,
          path: new URL(response.url).pathname,
          actionPath: new URL(action, location.href).pathname
        };
      }, await form.elementHandle());
      check(saveResult.status === 200 && saveResult.redirected
        && saveResult.actionPath === prefix + '/admin/tools/update'
        && saveResult.path === prefix + '/admin/tools',
        'Tool edit save failed under the subfolder: ' + JSON.stringify(saveResult));
      await page.goto(baseURL + '/admin/tools', { waitUntil: 'networkidle' });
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
