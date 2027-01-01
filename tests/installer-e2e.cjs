const { chromium } = require('playwright');
const fs = require('node:fs');

(async () => {
  const baseURL = process.env.AAF_BASE_URL || 'http://127.0.0.1:8080';
  const database = process.env.AAF_INSTALLER_CI_DB;
  const dbHost = process.env.AAF_INSTALLER_CI_DB_HOST || '127.0.0.1';
  const dbPort = process.env.AAF_INSTALLER_CI_DB_PORT || '3306';
  const dbUser = process.env.AAF_INSTALLER_CI_DB_USER || 'root';
  const dbPassword = process.env.AAF_INSTALLER_CI_DB_PASSWORD || '';
  const adminEmail = process.env.AAF_INSTALLER_CI_ADMIN_EMAIL;
  const adminPassword = process.env.AAF_INSTALLER_CI_ADMIN_PASSWORD;

  if (!database || !adminEmail || !adminPassword) {
    throw new Error('Isolated installer database and administrator test credentials are required.');
  }

  const browser = await chromium.launch({ headless: true });
  const page = await browser.newPage({ viewport: { width: 1280, height: 900 } });
  const browserErrors = [];
  page.on('pageerror', error => browserErrors.push(String(error)));
  page.on('console', message => {
    if (message.type() === 'error') browserErrors.push(message.text());
  });
  page.on('requestfailed', request => {
    browserErrors.push('request failed: ' + request.method() + ' ' + request.url() + ' (' + (request.failure()?.errorText || 'unknown') + ')');
  });

  try {
    const installResponse = await page.goto(baseURL + '/install', { waitUntil: 'domcontentloaded' });
    if (!installResponse || installResponse.status() !== 200) {
      throw new Error('Installer did not open: HTTP ' + (installResponse ? installResponse.status() : 'no response'));
    }

    const requirementsText = await page.locator('body').innerText();
    if (!requirementsText.includes('PHP Requirements') || !requirementsText.includes('PDO MySQL')) {
      throw new Error('Installer requirements screen did not render correctly.');
    }
    const continueButton = page.getByRole('button', { name: 'Continue' });
    const continueButtonCount = await continueButton.count();
    if (continueButtonCount !== 1) {
      const renderedButtons = await page.locator('button').evaluateAll(buttons =>
        buttons.map(button => ({
          text: (button.innerText || '').trim(),
          disabled: button.disabled,
          html: button.outerHTML
        }))
      );
      throw new Error(
        'Installer requirements page is missing its single Continue button. '
        + 'Found=' + continueButtonCount
        + '; buttons=' + JSON.stringify(renderedButtons)
        + '; browserErrors=' + JSON.stringify(browserErrors)
        + '; body=' + requirementsText.slice(0, 2400)
      );
    }
    if (await continueButton.isDisabled()) {
      throw new Error('Fresh-install server requirements or writable-directory checks failed: ' + requirementsText.slice(0, 1800));
    }
    await continueButton.click();
    await page.waitForLoadState('domcontentloaded');

    if (await page.locator('input[name="db_database"]').count() !== 1) {
      throw new Error('Installer did not advance to database and license setup.');
    }
    await page.locator('input[name="db_host"]').fill(dbHost);
    await page.locator('input[name="db_port"]').fill(dbPort);
    await page.locator('input[name="db_database"]').fill(database);
    await page.locator('input[name="db_username"]').fill(dbUser);
    await page.locator('input[name="db_password"]').fill(dbPassword);
    await page.locator('input[name="app_url"]').fill(baseURL);
    await page.getByRole('button', { name: 'Verify & test database connection' }).click();
    await page.waitForLoadState('domcontentloaded');

    if (await page.locator('input[name="admin_name"]').count() !== 1) {
      const body = await page.locator('body').innerText();
      throw new Error('Installer database/authorization step failed: ' + body.slice(0, 1800));
    }

    await page.locator('input[name="admin_name"]').fill('AAF Fresh Install CI');
    await page.locator('input[name="admin_email"]').fill(adminEmail);
    await page.locator('input[name="admin_password"]').fill(adminPassword);
    await page.getByRole('button', { name: 'Continue' }).click();
    await page.waitForLoadState('domcontentloaded');

    if (await page.locator('input[name="step"][value="4"]').count() !== 1) {
      throw new Error('Installer did not reach finalization step.');
    }
    await page.getByRole('button', { name: 'Install Now' }).click();
    await page.waitForLoadState('domcontentloaded');

    const completionBody = await page.locator('body').innerText();
    if (!completionBody.includes('Installation Complete!') || !completionBody.includes('Installation completed.')) {
      throw new Error('Installer did not complete successfully: ' + completionBody.slice(0, 2400));
    }
    if (await page.locator('.actions a[href="/"]').count() !== 1
      || await page.locator('.actions a[href="/admin/login"]').count() !== 1
      || !(await page.locator('.actions').innerText()).includes('Index Page')
      || !(await page.locator('.actions').innerText()).includes('Admin Panel')) {
      throw new Error('Installer completion screen is missing working Index Page or Admin Panel links.');
    }

    const marker = fs.readFileSync('.installation_status', 'utf8').trim();
    if (marker !== 'complete') {
      throw new Error('Installation completion marker was not written after successful verification.');
    }
    const env = fs.readFileSync('.env', 'utf8');
    if (!env.includes('DB_DATABASE="' + database + '"')) {
      throw new Error('Installed environment does not point to the isolated fresh-install database.');
    }

    const homepageResponse = await page.request.get(baseURL + '/');
    const homepageHtml = await homepageResponse.text();
    if (homepageResponse.status() !== 200
      || !/<!doctype\s+html/i.test(homepageHtml)
      || !/<main\b[^>]*id=["']main["']/i.test(homepageHtml)
      || !/<h1\b/i.test(homepageHtml)
      || !homepageHtml.includes('Find the right online tool in seconds.')) {
      throw new Error('Installed public homepage did not return the expected rendered HTML document.');
    }

    const loginResponse = await page.goto(baseURL + '/admin/login', { waitUntil: 'domcontentloaded' });
    if (!loginResponse || loginResponse.status() !== 200
      || await page.locator('form[action="/auth/admin-login"]').count() !== 1) {
      throw new Error('Dedicated administrator login route did not render after installation.');
    }
    await page.locator('#email').fill(adminEmail);
    await page.locator('#password').fill(adminPassword);
    const adminSubmit = page.locator('form[action="/auth/admin-login"] button[type="submit"]');
    if (await adminSubmit.count() !== 1 || !(await adminSubmit.isVisible())) {
      throw new Error('Administrator sign-in submit button is missing from the rendered form.');
    }
    await adminSubmit.click();
    await page.waitForURL('**/admin', { timeout: 15000 });

    const dashboardResponse = await page.goto(baseURL + '/admin', { waitUntil: 'networkidle' });
    if (!dashboardResponse || dashboardResponse.status() !== 200
      || !(await page.locator('body').innerText()).includes('Dashboard')) {
      throw new Error('Administrator credentials created by the installer did not open the dashboard.');
    }

    console.log('PASS installer requirements and writable-directory checks');
    console.log('PASS database connection and fresh schema creation on isolated database');
    console.log('PASS installer-created administrator credentials authenticate successfully');
    console.log('PASS post-install verification marks installation complete only after real routes boot');
    console.log('PASS completion screen Index Page and Admin Panel links are present');
    console.log('PASS public homepage returns rendered HTML with main content');
    console.log('PASS administrator login opens the protected dashboard');
  } finally {
    await browser.close();
  }
})();
