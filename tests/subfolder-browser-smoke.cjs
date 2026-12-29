const { chromium } = require('playwright');

(async () => {
  const baseURL = process.env.AAF_SUBFOLDER_BASE_URL || 'http://127.0.0.1:8081/MYOWNSCRIPT';
  const prefix = new URL(baseURL).pathname.replace(new RegExp('/+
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

    const liveResponsePromise = page.waitForResponse(response =>
      response.request().method() === 'GET'
      && new URL(response.url()).pathname === prefix + '/admin/analytics/live', { timeout: 12000 });
    await page.locator('#analyticsRefresh').click();
    const liveResponse = await liveResponsePromise;
    record(liveResponse.status() === 200, 'Dashboard live analytics AJAX did not work under the subfolder; HTTP=' + liveResponse.status());

    await page.goto(baseURL + '/admin/tools', { waitUntil: 'networkidle' });
    const toolsScript = page.locator('script[src*="tools-management.js"]');
    record(await toolsScript.count() === 1
      && new URL(await toolsScript.getAttribute('src'), page.url()).pathname === prefix + '/assets/admin/tools-management.js',
      'Tool management JavaScript asset did not retain the deployment prefix.');
    const toggle = page.locator('[data-tool-toggle]').first();
    record(await toggle.count() === 1, 'Tool AJAX availability toggle is missing on subfolder catalogue.');
    if (await toggle.count() === 1) {
      const toggleResponsePromise = page.waitForResponse(response =>
        response.request().method() === 'POST'
        && new URL(response.url()).pathname === prefix + '/admin/tools/toggle', { timeout: 10000 });
      await toggle.click();
      const toggleResponse = await toggleResponsePromise;
      const result = await toggleResponse.json().catch(() => ({}));
      record(toggleResponse.status() === 200 && result.success === true,
        'Subfolder AJAX tool toggle failed: ' + JSON.stringify({ status: toggleResponse.status(), result }));
      const restorePromise = page.waitForResponse(response =>
        response.request().method() === 'POST'
        && new URL(response.url()).pathname === prefix + '/admin/tools/toggle', { timeout: 10000 });
      await toggle.click();
      const restoreResponse = await restorePromise;
      record(restoreResponse.status() === 200, 'Subfolder AJAX tool toggle could not restore the original state.');
    }

    await page.locator('#themeToggle').click();
    const featuredToggle = page.locator('[data-tool-field="is_featured"]').first();
    const originalFeatured = await featuredToggle.isChecked();
    const nextFeatured = !originalFeatured;
    const featuredResponsePromise = page.waitForResponse(response =>
      response.request().method() === 'POST'
      && new URL(response.url()).pathname === prefix + '/admin/tools/toggle', { timeout: 10000 });
    if (nextFeatured) await featuredToggle.check(); else await featuredToggle.uncheck();
    const featuredResponse = await featuredResponsePromise;
    const featuredBody = await featuredResponse.json().catch(() => ({}));
    record(featuredResponse.status() === 200 && featuredBody.field === 'is_featured' && featuredBody.enabled === nextFeatured,
      'Featured toggle did not work in Dark mode under the deployment prefix.');
    const unfeatureResponsePromise = page.waitForResponse(response =>
      response.request().method() === 'POST'
      && new URL(response.url()).pathname === prefix + '/admin/tools/toggle', { timeout: 10000 });
    if (originalFeatured) await featuredToggle.check(); else await featuredToggle.uncheck();
    const unfeatureResponse = await unfeatureResponsePromise;
    record(unfeatureResponse.status() === 200
      && (await unfeatureResponse.json().catch(() => ({}))).enabled === originalFeatured,
      'Featured toggle could not be restored under the deployment prefix.');
    await page.locator('#themeToggle').click();

    const firstEditLink = page.locator('a[href*="/admin/tools/edit"]').first();
    record(await firstEditLink.count() === 1, 'Tool edit link is missing on subfolder catalogue.');
    await firstEditLink.click();
    await page.waitForURL(url => url.pathname === prefix + '/admin/tools/edit', { timeout: 12000 });
    const editForm = page.locator('form[action*="/admin/tools/update"]');
    record(await editForm.count() === 1
      && new URL(await editForm.getAttribute('action'), page.url()).pathname === prefix + '/admin/tools/update',
      'Tool edit save action did not retain the deployment prefix.');
    await editForm.locator('input[name="meta_title"]').fill('Subfolder CI save verification');
    await editForm.locator('input[name="daily_limit"]').fill('35');
    const savePromise = page.waitForResponse(response =>
      response.request().method() === 'POST'
      && new URL(response.url()).pathname === prefix + '/admin/tools/update', { timeout: 15000 });
    await editForm.getByRole('button', { name: 'Save tool settings' }).click();
    const saveResponse = await savePromise;
    record(saveResponse.status() === 303, 'Tool edit save did not complete under the subfolder; HTTP=' + saveResponse.status());
    await page.waitForURL(url => url.pathname === prefix + '/admin/tools', { timeout: 12000 });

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
), '');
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

    const liveResponsePromise = page.waitForResponse(response =>
      response.request().method() === 'GET'
      && new URL(response.url()).pathname === prefix + '/admin/analytics/live', { timeout: 12000 });
    await page.locator('#analyticsRefresh').click();
    const liveResponse = await liveResponsePromise;
    record(liveResponse.status() === 200, 'Dashboard live analytics AJAX did not work under the subfolder; HTTP=' + liveResponse.status());

    await page.goto(baseURL + '/admin/tools', { waitUntil: 'networkidle' });
    const toolsScript = page.locator('script[src*="tools-management.js"]');
    record(await toolsScript.count() === 1
      && new URL(await toolsScript.getAttribute('src'), page.url()).pathname === prefix + '/assets/admin/tools-management.js',
      'Tool management JavaScript asset did not retain the deployment prefix.');
    const toggle = page.locator('[data-tool-toggle]').first();
    record(await toggle.count() === 1, 'Tool AJAX availability toggle is missing on subfolder catalogue.');
    if (await toggle.count() === 1) {
      const toggleResponsePromise = page.waitForResponse(response =>
        response.request().method() === 'POST'
        && new URL(response.url()).pathname === prefix + '/admin/tools/toggle', { timeout: 10000 });
      await toggle.click();
      const toggleResponse = await toggleResponsePromise;
      const result = await toggleResponse.json().catch(() => ({}));
      record(toggleResponse.status() === 200 && result.success === true,
        'Subfolder AJAX tool toggle failed: ' + JSON.stringify({ status: toggleResponse.status(), result }));
      const restorePromise = page.waitForResponse(response =>
        response.request().method() === 'POST'
        && new URL(response.url()).pathname === prefix + '/admin/tools/toggle', { timeout: 10000 });
      await toggle.click();
      const restoreResponse = await restorePromise;
      record(restoreResponse.status() === 200, 'Subfolder AJAX tool toggle could not restore the original state.');
    }

    await page.locator('#themeToggle').click();
    const featuredToggle = page.locator('[data-tool-field="is_featured"]').first();
    const featuredResponsePromise = page.waitForResponse(response =>
      response.request().method() === 'POST'
      && new URL(response.url()).pathname === prefix + '/admin/tools/toggle', { timeout: 10000 });
    await featuredToggle.check();
    const featuredResponse = await featuredResponsePromise;
    const featuredBody = await featuredResponse.json().catch(() => ({}));
    record(featuredResponse.status() === 200 && featuredBody.field === 'is_featured' && featuredBody.enabled === true,
      'Featured toggle did not work in Dark mode under the deployment prefix.');
    const unfeatureResponsePromise = page.waitForResponse(response =>
      response.request().method() === 'POST'
      && new URL(response.url()).pathname === prefix + '/admin/tools/toggle', { timeout: 10000 });
    await featuredToggle.uncheck();
    const unfeatureResponse = await unfeatureResponsePromise;
    record(unfeatureResponse.status() === 200, 'Featured toggle could not be restored under the deployment prefix.');
    await page.locator('#themeToggle').click();

    const firstEditLink = page.locator('a[href*="/admin/tools/edit"]').first();
    record(await firstEditLink.count() === 1, 'Tool edit link is missing on subfolder catalogue.');
    await firstEditLink.click();
    await page.waitForURL(url => url.pathname === prefix + '/admin/tools/edit', { timeout: 12000 });
    const editForm = page.locator('form[action*="/admin/tools/update"]');
    record(await editForm.count() === 1
      && new URL(await editForm.getAttribute('action'), page.url()).pathname === prefix + '/admin/tools/update',
      'Tool edit save action did not retain the deployment prefix.');
    await editForm.locator('input[name="meta_title"]').fill('Subfolder CI save verification');
    await editForm.locator('input[name="daily_limit"]').fill('35');
    const savePromise = page.waitForResponse(response =>
      response.request().method() === 'POST'
      && new URL(response.url()).pathname === prefix + '/admin/tools/update', { timeout: 15000 });
    await editForm.getByRole('button', { name: 'Save tool settings' }).click();
    const saveResponse = await savePromise;
    record(saveResponse.status() === 303, 'Tool edit save did not complete under the subfolder; HTTP=' + saveResponse.status());
    await page.waitForURL(url => url.pathname === prefix + '/admin/tools', { timeout: 12000 });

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
