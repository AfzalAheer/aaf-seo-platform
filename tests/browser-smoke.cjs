const { chromium } = require('playwright');

(async () => {
  const baseURL = process.env.AAF_BASE_URL || 'http://127.0.0.1:8080';
  const browser = await chromium.launch({ headless: true });
  const failures = [];

  try {
    for (const width of [360, 390, 768, 1280]) {
      const page = await browser.newPage({ viewport: { width, height: 900 } });
      const pageErrors = [];
      const assetStatuses = [];
      page.on('pageerror', error => pageErrors.push(error.message));
      page.on('response', response => {
        if (response.url().includes('/themes/aaf-default/assets/theme.js')) {
          assetStatuses.push(response.status());
        }
      });

      for (const route of ['/login', '/register']) {
        const response = await page.goto(baseURL + route, { waitUntil: 'networkidle' });
        if (!response || response.status() !== 200) {
          failures.push(route + ' did not return HTTP 200 at ' + width + 'px.');
          continue;
        }

        const heading = await page.locator('main h1').first().textContent();
        if (!heading || heading.trim() === '') {
          failures.push(route + ' has no main heading at ' + width + 'px.');
        }

        const overflow = await page.evaluate(() => (
          document.documentElement.scrollWidth > document.documentElement.clientWidth
        ));
        if (overflow) {
          failures.push(route + ' has horizontal page overflow at ' + width + 'px.');
        }
      }

      if (!assetStatuses.includes(200)) {
        failures.push('Theme JavaScript did not load successfully at ' + width + 'px; statuses=' + JSON.stringify(assetStatuses));
      }
      if (pageErrors.length) {
        failures.push('Browser JavaScript error at ' + width + 'px: ' + pageErrors.join(' | '));
      }

      if (width <= 800) {
        await page.goto(baseURL + '/login', { waitUntil: 'networkidle' });
        const toggle = page.locator('.menu-toggle');
        if (!(await toggle.isVisible())) {
          failures.push('Mobile menu toggle is not visible at ' + width + 'px.');
        } else {
          await toggle.click();
          if (await toggle.getAttribute('aria-expanded') !== 'true') {
            failures.push('Mobile menu did not report expanded state at ' + width + 'px; page errors=' + pageErrors.join(' | '));
          }
          if (!(await page.locator('#primary-nav a').first().isVisible())) {
            failures.push('Mobile navigation links are not visible after opening at ' + width + 'px.');
          }
          await page.keyboard.press('Escape');
          if (await toggle.getAttribute('aria-expanded') !== 'false') {
            failures.push('Escape did not close the mobile navigation at ' + width + 'px.');
          }
        }
      } else {
        await page.goto(baseURL + '/login', { waitUntil: 'networkidle' });
        if (!(await page.locator('#primary-nav').isVisible())) {
          failures.push('Desktop primary navigation is not visible at 1280px.');
        }
        const darkToggle = page.locator('[data-theme-action="dark"]');
        if (await darkToggle.isVisible()) {
          await darkToggle.click();
          const theme = await page.locator('html').getAttribute('data-theme');
          if (theme !== 'dark') failures.push('Desktop dark-mode toggle did not activate; page errors=' + pageErrors.join(' | '));
          await page.reload({ waitUntil: 'networkidle' });
          const persisted = await page.locator('html').getAttribute('data-theme');
          if (persisted !== 'dark') failures.push('Dark-mode preference did not persist after reload.');
        }

        const accessibilityChecks = [
          ['contrast', 'data-contrast'],
          ['font', 'data-large-text'],
          ['motion', 'data-reduced-motion'],
          ['rtl', 'data-rtl']
        ];
        for (const check of accessibilityChecks) {
          await page.locator('[data-theme-action="' + check[0] + '"]').click();
          const enabled = await page.locator('html').getAttribute(check[1]);
          if (enabled !== 'true') {
            failures.push('Accessibility setting ' + check[0] + ' did not activate at desktop width.');
          }
        }
        if (await page.locator('html').evaluate(element => element.dir) !== 'rtl') {
          failures.push('RTL setting did not update document direction.');
        }
      }

      await page.close();
    }
  } finally {
    await browser.close();
  }

  if (failures.length) {
    for (const failure of failures) console.error('FAIL:', failure);
    process.exit(1);
  }

  console.log('Browser smoke tests passed: login/register at 360, 390, 768 and 1280px; mobile navigation; desktop navigation; dark-mode persistence; no horizontal overflow.');
})();
