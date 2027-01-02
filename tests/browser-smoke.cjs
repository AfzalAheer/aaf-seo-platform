const { chromium } = require('playwright');

(async () => {
  const baseURL = process.env.AAF_BASE_URL || 'http://127.0.0.1:8080';
  const adminEmail = process.env.AAF_CI_ADMIN_EMAIL;
  const adminPassword = process.env.AAF_CI_ADMIN_PASSWORD;
  const userEmail = process.env.AAF_CI_USER_EMAIL;
  const userPassword = process.env.AAF_CI_USER_PASSWORD;
  if (!adminEmail || !adminPassword || !userEmail || !userPassword) {
    throw new Error('CI-only browser account credentials are missing.');
  }

  const browser = await chromium.launch({ headless: true });
  const failures = [];
  const record = (condition, message) => { if (!condition) failures.push(message); };

  try {
    const anonymousContext = await browser.newContext();
    for (const exportPath of ['/analytics/export.json', '/analytics/export.csv']) {
      const exportResponse = await anonymousContext.request.get(baseURL + exportPath);
      record(exportResponse.status() === 401, 'Anonymous access to ' + exportPath + ' was not rejected.');
    }
    await anonymousContext.close();

    // Existing public responsive smoke coverage.
    for (const width of [320, 360, 390, 600, 768, 800, 801, 1024, 1280]) {
      const page = await browser.newPage({ viewport: { width, height: 900 } });
      const pageErrors = [];
      const assetStatuses = { css: [], js: [] };
      page.on('pageerror', error => pageErrors.push(error.message));
      page.on('response', response => {
        if (response.url().includes('/themes/aaf-default/assets/theme.css')) assetStatuses.css.push(response.status());
        if (response.url().includes('/themes/aaf-default/assets/theme.js')) assetStatuses.js.push(response.status());
      });

      for (const route of ['/tools', '/category/seo', '/login', '/register', '/password/reset', '/email/verify?token=' + 'a'.repeat(64)]) {
        const heartbeatPromise = route === '/tools'
          ? page.waitForResponse(response =>
              response.url().includes('/analytics/ping') && response.request().method() === 'POST',
            { timeout: 10000 }).catch(() => null)
          : null;
        const response = await page.goto(baseURL + route, { waitUntil: 'domcontentloaded' });
        if (heartbeatPromise) {
          const heartbeat = await heartbeatPromise;
          record(!!heartbeat && heartbeat.status() === 204,
            'Public storefront did not send a successful live analytics heartbeat.');
        }
        record(!!response && response.status() === 200, route + ' did not return HTTP 200 at ' + width + 'px.');
        const heading = await page.locator('main h1').first().textContent().catch(() => '');
        record(!!heading && heading.trim() !== '', route + ' has no main heading at ' + width + 'px.');
        const overflow = await page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth);
        record(!overflow, route + ' has horizontal page overflow at ' + width + 'px.');
        if (route === '/login' || route === '/register' || route === '/password/reset' || route.startsWith('/email/verify')) {
          const card = page.locator('.auth-card').first();
          const cardCount = await card.count();
          if (cardCount === 0) {
            const diagnostic = (await page.locator('body').innerText().catch(() => '(body unavailable)')).slice(0, 700);
            record(false, route + ' returned without .auth-card at ' + width + 'px; HTTP='
              + (response ? response.status() : 'none') + '; heading=' + heading + '; body=' + diagnostic);
          } else {
            record(await card.isVisible(), route + ' has no visible authentication card at ' + width + 'px.');
            const fits = await card.evaluate((el, viewportWidth) => {
              const rect = el.getBoundingClientRect();
              return rect.left >= -1 && rect.right <= viewportWidth + 1;
            }, width);
            record(fits, route + ' authentication card does not fit the viewport at ' + width + 'px.');
            const primaryAction = page.locator('.auth-form button').first();
            record(await primaryAction.count() > 0 && await primaryAction.isVisible(), route + ' primary action is not visible at ' + width + 'px.');
          }
        }
      }

      record(assetStatuses.css.includes(200), 'Theme CSS did not load successfully at ' + width + 'px.');
      record(assetStatuses.js.includes(200), 'Theme JavaScript did not load successfully at ' + width + 'px.');
      record(pageErrors.length === 0, 'Browser JavaScript error at ' + width + 'px: ' + pageErrors.join(' | '));

      await page.goto(baseURL + '/login', { waitUntil: 'domcontentloaded' });
      if (width <= 800) {
        const toggle = page.locator('.menu-toggle');
        const drawerStructure = await page.evaluate(() => {
          const header = document.querySelector('.site-header');
          const layer = document.querySelector('.mobile-navigation-layer');
          const overlay = document.querySelector('.drawer-overlay');
          const drawer = document.querySelector('#primary-nav');
          return {
            overlayOutsideHeader: !!header && !!overlay && !header.contains(overlay),
            drawerOutsideHeader: !!header && !!drawer && !header.contains(drawer),
            headerZ: getComputedStyle(header).zIndex,
            layerZ: getComputedStyle(layer).zIndex,
            overlayZ: getComputedStyle(overlay).zIndex,
            drawerZ: getComputedStyle(drawer).zIndex
          };
        });
        record(drawerStructure.overlayOutsideHeader && drawerStructure.drawerOutsideHeader,
          'Mobile overlay and drawer must be outside the sticky header: ' + JSON.stringify(drawerStructure));
        record(drawerStructure.headerZ === '50' && drawerStructure.overlayZ === '60'
          && drawerStructure.layerZ === '70' && drawerStructure.drawerZ === '70'
          && Number(drawerStructure.layerZ) > Number(drawerStructure.overlayZ),
          'Mobile navigation stacking contexts must keep the drawer layer above its overlay: ' + JSON.stringify(drawerStructure));
        record(await toggle.isVisible(), 'Mobile menu toggle is not visible at ' + width + 'px.');
        if (await toggle.isVisible()) {
          await toggle.click();
          record(await toggle.getAttribute('aria-expanded') === 'true', 'Mobile navigation did not open at ' + width + 'px.');
          record(await toggle.getAttribute('aria-label') === 'Close navigation', 'Mobile menu button label did not update when opened.');
          const firstNavLink = page.locator('#primary-nav a').first();
          record(await firstNavLink.isVisible(), 'Mobile navigation links are not visible at ' + width + 'px.');
          record(await firstNavLink.evaluate(el => document.activeElement === el), 'Opening the mobile navigation did not move keyboard focus into the drawer.');
          record(await page.locator('#primary-nav').evaluate(el => !el.inert && el.getAttribute('aria-hidden') === 'false'), 'Open mobile navigation is still inert or hidden from assistive technology.');
          record(await page.locator('.drawer-overlay').evaluate(el => getComputedStyle(el).visibility === 'visible' && getComputedStyle(el).pointerEvents === 'auto' && el.getAttribute('aria-hidden') === 'false'), 'Open drawer overlay is not visible and interactive.');
          const lastNavLink = page.locator('#primary-nav a').last();
          await page.keyboard.press('Shift+Tab');
          record(await lastNavLink.evaluate(el => document.activeElement === el), 'Shift+Tab did not wrap focus to the last mobile navigation link.');
          await page.keyboard.press('Tab');
          record(await firstNavLink.evaluate(el => document.activeElement === el), 'Tab did not wrap focus to the first mobile navigation link.');
          record(await page.locator('body').evaluate(el => getComputedStyle(el).overflow === 'hidden'), 'Background page remains scrollable while the mobile drawer is open.');
          await page.keyboard.press('Escape');
          record(await toggle.getAttribute('aria-expanded') === 'false', 'Escape did not close mobile navigation at ' + width + 'px.');
          record(await toggle.getAttribute('aria-label') === 'Open navigation', 'Mobile menu button label did not reset when closed.');
          record(await page.locator('#primary-nav').evaluate(el => el.inert && el.getAttribute('aria-hidden') === 'true'), 'Closed mobile navigation remains keyboard-focusable.');
          record(await page.locator('.drawer-overlay').evaluate(el => getComputedStyle(el).visibility === 'hidden' && getComputedStyle(el).pointerEvents === 'none' && el.getAttribute('aria-hidden') === 'true'), 'Closed drawer overlay still blocks pointer input or accessibility.');
          record(await toggle.evaluate(el => document.activeElement === el), 'Closing the drawer with Escape did not restore focus to the menu button.');
          record(await page.locator('body').evaluate(el => getComputedStyle(el).overflow !== 'hidden'), 'Background scrolling was not restored after closing the drawer.');

          // Overlay dismissal must close the drawer and restore focus.
          await page.goto(baseURL + '/tools', { waitUntil: 'domcontentloaded' });
          await toggle.click();
          await page.locator('.drawer-overlay').click({ position: { x: width - 10, y: 10 } });
          record(await toggle.getAttribute('aria-expanded') === 'false', 'Tapping the drawer overlay did not close mobile navigation.');
          record(await toggle.evaluate(el => document.activeElement === el), 'Overlay dismissal did not restore focus to the menu button.');

          // Verify RTL mode anchors the drawer to the physical right edge and
          // selecting a navigation link closes it.
          await page.locator('.utility-bar [data-theme-action="rtl"]').click();
          await toggle.click();

          // The drawer intentionally animates its transform. Wait until the
          // open-state transition reaches its final physical position before
          // measuring the viewport edge; otherwise this samples an in-flight
          // transform and reports a false RTL anchoring failure.
          await page.waitForFunction(() => {
            const drawer = document.querySelector('#primary-nav');
            if (!drawer || !drawer.classList.contains('open')) return false;
            const matrix = new DOMMatrix(getComputedStyle(drawer).transform);
            return Math.abs(matrix.m41) <= 0.5;
          }, { timeout: 2000 });

          const rtlDrawer = await page.locator('#primary-nav').evaluate(el => {
            const rect = el.getBoundingClientRect();
            const style = getComputedStyle(el);
            const matrix = new DOMMatrix(style.transform);
            return {
              left: rect.left,
              right: rect.right,
              width: rect.width,
              cssLeft: style.left,
              cssRight: style.right,
              translateX: matrix.m41,
              open: el.classList.contains('open'),
              dir: document.documentElement.dir,
              rtlPreference: document.documentElement.dataset.rtl
            };
          });
          record(rtlDrawer.open && rtlDrawer.dir === 'rtl' && rtlDrawer.rtlPreference === 'true',
            'RTL drawer test did not reach the expected open RTL state at ' + width + 'px: ' + JSON.stringify(rtlDrawer));
          record(rtlDrawer.cssRight === '0px' && Math.abs(rtlDrawer.translateX) <= 0.5,
            'RTL drawer computed physical offsets are incorrect at ' + width + 'px: ' + JSON.stringify(rtlDrawer));
          record(Math.abs(rtlDrawer.right - width) <= 1 && Math.abs(rtlDrawer.left - (width - rtlDrawer.width)) <= 1,
            'RTL mobile navigation drawer is not anchored to the physical right edge at ' + width + 'px: ' + JSON.stringify(rtlDrawer));
          await page.locator('#primary-nav a').first().click();
          record(await toggle.getAttribute('aria-expanded') === 'false', 'Selecting a mobile navigation link did not close the drawer.');
        }
      } else {
        record(await page.locator('#primary-nav').isVisible(), 'Desktop primary navigation is not visible.');
        const darkToggle = page.locator('[data-theme-action="dark"]');
        const navActionOverlap = await page.evaluate(() => {
          const nav = document.querySelector('#primary-nav');
          const action = document.querySelector('[data-theme-action="dark"]');
          if (!nav || !action || getComputedStyle(action).display === 'none') return false;
          const links = [...nav.querySelectorAll('a')];
          if (!links.length) return false;
          const button = action.getBoundingClientRect();
          return links.some(link => {
            const rect = link.getBoundingClientRect();
            return rect.right > button.left - 8 && rect.left < button.right
              && rect.bottom > button.top && rect.top < button.bottom;
          });
        });
        record(!navActionOverlap, 'Desktop navigation overlaps the header action controls at ' + width + 'px.');
        if (await darkToggle.isVisible()) {
          await darkToggle.click();
          record(await page.locator('html').getAttribute('data-theme') === 'dark', 'Dark mode did not activate.');
        }
        // Accessibility preferences are part of the public site shell.
        // The root route is a JSON health endpoint; /tools is the rendered public homepage.
        await page.goto(baseURL + '/tools', { waitUntil: 'domcontentloaded' });
        record((await page.locator('main h1').first().textContent().catch(() => '')).trim() !== '', 'Public tools homepage has no main heading.');
        record(await page.locator('.utility-bar').isVisible(), 'Public tools homepage is missing the accessibility toolbar.');
        for (const [action, attribute] of [['contrast','data-contrast'],['font','data-large-text'],['motion','data-reduced-motion'],['rtl','data-rtl']]) {
          const control = page.locator('.utility-bar [data-theme-action="' + action + '"]');
          const controlCount = await control.count();
          if (controlCount === 0) {
            const diagnostic = (await page.locator('body').innerText().catch(() => '(body unavailable)')).slice(0, 700);
            record(false, 'Accessibility control ' + action + ' is missing from /tools; body=' + diagnostic);
          } else {
            record(await control.isVisible(), 'Accessibility control ' + action + ' is hidden on /tools.');
            if (await control.isVisible()) {
              await control.click();
              record(await page.locator('html').getAttribute(attribute) === 'true', 'Accessibility control ' + action + ' did not activate.');
            }
          }
        }
        record(await page.locator('html').evaluate(el => el.dir) === 'rtl', 'RTL setting did not update document direction.');
        const homepageDarkToggle = page.locator('[data-theme-action="dark"]');
        if (await homepageDarkToggle.isVisible()) {
          // The login-page check above may already have enabled and persisted
          // dark mode. Only click when the homepage is not dark yet.
          if (await page.locator('html').getAttribute('data-theme') !== 'dark') {
            await homepageDarkToggle.click();
          }
          record(await page.locator('html').getAttribute('data-theme') === 'dark', 'Dark mode did not activate on the homepage.');
          await page.reload({ waitUntil: 'domcontentloaded' });
          record(await page.locator('html').getAttribute('data-theme') === 'dark', 'Dark mode did not persist.');
        }
      }
      await page.close();
    }

    // Actual Cloudflare widget in the isolated CI-only server route.
    {
      const page = await browser.newPage({ viewport: { width: 390, height: 844 } });
      await page.goto(baseURL + '/__ci/turnstile', { waitUntil: 'domcontentloaded' });
      await page.waitForFunction(() => {
        const field = document.querySelector('[name="cf-turnstile-response"]');
        return field && field.value === 'XXXX.DUMMY.TOKEN.XXXX';
      }, { timeout: 25000 });
      const token = await page.locator('[name="cf-turnstile-response"]').inputValue();
      record(token === 'XXXX.DUMMY.TOKEN.XXXX', 'Cloudflare test widget did not generate its documented dummy token.');
      await page.close();
    }

    // Authenticated Super Admin workflow against the real MySQL-backed app.
    {
      const page = await browser.newPage({ viewport: { width: 1280, height: 900 } });
      const adminBrowserErrors = [];
      const adminHttpFailures = [];
      const editorResourceFailures = [];
      const expectedFailClosed422Urls = new Set();
      let editorDocumentCsp = '';
      page.on('response', response => {
        const url = response.url();
        if (response.status() === 422 && new URL(url).pathname === '/admin/tools/toggle') {
          // The CAPTCHA toggle intentionally returns 422 when Turnstile keys
          // are not configured. Chromium also emits a generic console
          // "Failed to load resource" message for that expected fetch response.
          expectedFailClosed422Urls.add(url);
        }
        if (/suneditor|tool-rich-editor/i.test(url) && response.status() >= 400) {
          editorResourceFailures.push(url + ' returned HTTP ' + response.status());
        }
        if (response.request().resourceType() === 'document' && url.includes('/admin/tools/edit')) {
          const headers = response.headers();
          editorDocumentCsp = headers['content-security-policy'] || '';
        }
      });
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
      page.on('response', async response => {
        if (response.status() < 400) return;
        if (response.status() === 422 && new URL(response.url()).pathname === '/admin/tools/toggle') return; // Expected fail-closed CAPTCHA configuration test.
        const request = response.request();
        const failure = {
          status: response.status(),
          method: request.method(),
          url: response.url(),
          resourceType: request.resourceType(),
          contentType: response.headers()['content-type'] || ''
        };
        try {
          failure.body = (await response.text()).slice(0, 1200);
        } catch (error) {
          failure.body = 'Response body unavailable: ' + error.message;
        }
        adminHttpFailures.push(failure);
      });
      page.on('pageerror', error => adminBrowserErrors.push(error.message));
      page.on('console', message => {
        if (message.type() !== 'error') return;
        const locationUrl = message.location()?.url || '';
        const expected422Resource = message.text().includes('Failed to load resource')
          && [...expectedFailClosed422Urls].some(url => {
            try {
              return new URL(url).pathname === new URL(locationUrl).pathname
                && new URL(url).pathname === '/admin/tools/toggle';
            } catch (error) {
              return false;
            }
          });
        if (!expected422Resource) adminBrowserErrors.push(message.text());
      });
      page.on('requestfailed', request => {
        if (/suneditor|tool-rich-editor/i.test(request.url())) {
          adminBrowserErrors.push(request.url() + ': ' + (request.failure()?.errorText || 'request failed'));
        }
      });
      const adminLoginResponse = await page.goto(baseURL + '/admin/login', { waitUntil: 'domcontentloaded' });
      const adminLoginHtml = await page.locator('body').innerText().catch(() => '(no response body)');
      record(!!adminLoginResponse && adminLoginResponse.status() === 200,
        'Admin login page returned HTTP ' + (adminLoginResponse ? adminLoginResponse.status() : 'no response')
          + ' at ' + page.url() + '; body=' + adminLoginHtml.slice(0, 500));
      record(await page.locator('form[action="/auth/admin-login"]').count() === 1,
        'Dedicated administrator login form is missing at ' + page.url() + '; body=' + adminLoginHtml.slice(0, 500));
      record(await page.locator('.login-frame .story-panel').count() === 1
        && await page.locator('.form-panel #login-title').innerText() === 'Welcome back',
        'Premium administrator sign-in layout is missing its split panel or heading.');
      record(await page.locator('label[for="email"]').count() === 1
        && await page.locator('label[for="password"]').count() === 1
        && await page.locator('input[name="_csrf"]').count() === 1,
        'Administrator login form is missing accessible labels or its CSRF field.');
      const passwordToggle = page.locator('#toggle-password');
      await passwordToggle.click();
      record(await page.locator('#password').getAttribute('type') === 'text'
        && await passwordToggle.getAttribute('aria-pressed') === 'true',
        'Administrator password visibility control did not reveal the password accessibly.');
      await passwordToggle.click();
      record(await page.locator('#password').getAttribute('type') === 'password',
        'Administrator password visibility control did not conceal the password again.');
      const adminEmailField = page.locator('#email');
      if (await adminEmailField.count() !== 1 || !(await adminEmailField.isVisible().catch(() => false))) {
        const html = await page.locator('body').innerText().catch(() => '(body unavailable)');
        throw new Error('Admin login form did not render: HTTP='
          + (adminLoginResponse ? adminLoginResponse.status() : 'none')
          + '; URL=' + page.url()
          + '; formCount=' + await page.locator('form[action="/auth/admin-login"]').count()
          + '; body=' + html.slice(0, 2500));
      }
      await adminEmailField.fill(adminEmail);
      await page.locator('#password').fill(adminPassword);
      await page.getByRole('button', { name: 'Sign in to dashboard' }).click();
      await page.waitForURL('**/admin', { timeout: 15000 });

      // Enable the public notice, simulate a browser-local content blocker,
      // verify the visitor can dismiss it for this tab, and verify no banner
      // reappears on another public page during the same session.
      const adblockAdminResponse = await page.goto(baseURL + '/admin/adblock-diagnostics', { waitUntil: 'domcontentloaded' });
      record(!!adblockAdminResponse && adblockAdminResponse.status() === 200,
        'Super Admin could not open Adblock Detection settings.');
      const adblockForm = page.locator('form[action="/admin/adblock-detection/save"]');
      record(await adblockForm.count() === 1, 'Adblock Detection settings form is missing.');
      await adblockForm.locator('input[name="enabled"]').check();
      await adblockForm.locator('textarea[name="notice"]').fill('CI visitor ad-block notice');
      await adblockForm.getByRole('button', { name: 'Save Adblock Settings' }).click();
      await page.waitForURL('**/admin/adblock-diagnostics', { timeout: 10000 });
      await page.addInitScript(() => {
        const nativeGetComputedStyle = window.getComputedStyle.bind(window);
        window.getComputedStyle = function (element, pseudo) {
          const style = nativeGetComputedStyle(element, pseudo);
          if (element && element.classList && element.classList.contains('aaf-adblock-probe')) {
            return new Proxy(style, { get(target, property) {
              if (property === 'display') return 'none';
              return Reflect.get(target, property, target);
            } });
          }
          return style;
        };
      });
      await page.goto(baseURL + '/tools', { waitUntil: 'domcontentloaded' });
      const publicAdblockNotice = page.locator('#aaf-adblock-notice');
      await publicAdblockNotice.waitFor({ state: 'visible', timeout: 3000 }).catch(() => {});
      record(await publicAdblockNotice.isVisible(), 'Public ad-block notice did not appear when the probe was hidden.');
      record((await publicAdblockNotice.innerText()).includes('CI visitor ad-block notice'),
        'Public ad-block notice did not use the administrator-saved message.');
      await page.locator('#aaf-adblock-dismiss').click();
      record(await publicAdblockNotice.isHidden(), 'Visitor could not dismiss the ad-block notice.');
      await page.goto(baseURL + '/tools/word-counter', { waitUntil: 'domcontentloaded' });
      record(await page.locator('#aaf-adblock-notice').isHidden(),
        'Dismissed ad-block notice reappeared on another page in the same browser session.');

      // Turning the feature off must remove the public notice on a fresh page load.
      await page.goto(baseURL + '/admin/adblock-diagnostics', { waitUntil: 'domcontentloaded' });
      const disableAdblockForm = page.locator('form[action="/admin/adblock-detection/save"]');
      await disableAdblockForm.locator('input[name="enabled"]').uncheck();
      await disableAdblockForm.getByRole('button', { name: 'Save Adblock Settings' }).click();
      await page.waitForURL('**/admin/adblock-diagnostics', { timeout: 10000 });
      await page.evaluate(() => window.sessionStorage.clear());
      await page.goto(baseURL + '/tools', { waitUntil: 'domcontentloaded' });
      record(await page.locator('#aaf-adblock-notice').count() === 0,
        'Public ad-block notice markup remained after the administrator disabled the feature.');

      // The dashboard must show the real sign-in event written by AuthController.
      const dashboardResponse = await page.goto(baseURL + '/admin', { waitUntil: 'domcontentloaded' });
      record(!!dashboardResponse && dashboardResponse.status() === 200, 'Super Admin could not open the Admin Dashboard.');
      record(await page.locator('.dashboard-welcome').isVisible()
        && await page.getByRole('heading', { name: 'Welcome Back, Admin' }).isVisible()
        && await page.locator('.dashboard-welcome-actions a').count() >= 2,
        'Premium dashboard welcome strip or quick actions are missing.');
      record(await page.locator('.dashboard-kpi-grid .dashboard-kpi').count() === 5
        && await page.locator('.dashboard-kpi-grid').innerText().then(text =>
          ['Users Online', 'Today Pageviews', 'Today Unique Visitors', 'Today New Users', 'Active Tools']
            .every(label => text.includes(label))),
        'Dashboard does not render all five primary KPI cards.');
      record(await page.locator('.dashboard-page-header').isVisible()
        && await page.locator('.dashboard-subtitle').innerText().then(text => text.includes('website performance')),
        'Premium dashboard workspace header is missing or incomplete.');
      // The grouped navigation and theme switch must work without CSP or runtime errors.
      for (const groupName of ['Manage Site', 'Analytics', 'SEO Tools', 'Blog & Pages', 'Google Search & AI', 'Email Setup', 'Users & Admins', 'Interface', 'SEO & Localization', 'System & Addons']) {
        record(await page.locator('.nav-accordion').filter({ hasText: groupName }).count() === 1,
          'Expected grouped sidebar navigation section is missing: ' + groupName);
      }
      record(await page.locator('.sidebar a[href="/admin/tools"]').count() === 1,
        'Permission-visible Manage Tools navigation link is missing.');

      // Activate each installed theme and verify the actual rendered storefront, not a CSS mockup.
      const activateTheme = async (slug) => {
        await page.goto(baseURL + '/admin/themes', { waitUntil: 'domcontentloaded' });
        const themeForm = page.locator('form[action="/admin/themes/activate"]:has(input[name="slug"][value="' + slug + '"])');
        record(await themeForm.count() === 1, 'Theme activation form is missing for ' + slug + '.');
        const activateButton = themeForm.locator('button[type="submit"]');
        if (await activateButton.isDisabled()) return;
        await activateButton.click();
        await page.waitForURL(url => url.pathname.endsWith('/admin/themes') && url.searchParams.has('edit'));
      };
      try {
        await activateTheme('aaf-pro-grid');
        for (const viewport of [{ width: 1440, height: 900 }, { width: 1024, height: 800 }, { width: 390, height: 844 }]) {
          await page.setViewportSize(viewport);
          const storefront = await page.goto(baseURL + '/', { waitUntil: 'domcontentloaded' });
          record(!!storefront && storefront.status() === 200, 'Active Pro Grid storefront did not render at ' + viewport.width + 'px.');
          record(await page.locator('.site-layout-shell').count() === 1
            && await page.locator('.site-sidebar').isVisible()
            && await page.locator('main h1').count() > 0,
            'Active theme did not render its live sidebar and homepage content at ' + viewport.width + 'px.');
          const overflow = await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth + 1);
          record(!overflow, 'Active Pro Grid storefront overflows the viewport at ' + viewport.width + 'px.');
          await page.evaluate(() => {
            try { localStorage.setItem('aaf:dark', 'false'); } catch (error) {}
            document.documentElement.dataset.theme = 'light';
          });
          const publicThemeToggle = page.locator('[data-theme-action="dark"]:visible').first();
          if (await publicThemeToggle.isVisible()) {
            await publicThemeToggle.click();
            record(await page.locator('html').getAttribute('data-theme') === 'dark',
              'Public theme dark mode did not activate at ' + viewport.width + 'px.');
            const darkSidebar = await page.locator('.site-sidebar-card').evaluate(element => {
              const style = getComputedStyle(element);
              return { background: style.backgroundColor, color: style.color };
            });
            record(darkSidebar.background !== 'rgba(0, 0, 0, 0)' && darkSidebar.color !== darkSidebar.background,
              'Public sidebar text/background are not distinguishable in dark mode at ' + viewport.width + 'px.');
            await publicThemeToggle.click();
            record(await page.locator('html').getAttribute('data-theme') === 'light',
              'Public theme did not return to light mode at ' + viewport.width + 'px.');
          }
        }
        const previewResponse = await page.goto(baseURL + '/theme-preview?slug=aaf-default', { waitUntil: 'domcontentloaded' });
        record(!!previewResponse && previewResponse.status() === 200
          && await page.locator('.site-layout-shell').count() === 1,
          'Real rendered preview did not load the selected inactive theme.');
      } finally {
        await activateTheme('aaf-default');
        await page.setViewportSize({ width: 1280, height: 900 });
      }
      // Full Theme Studio lifecycle: clone -> independent edit -> saved preview -> activate/apply.
      // Use a deterministic CI-only slug; each workflow run starts from a clean checkout.
      const cloneSlug = 'aaf-ci-theme-e2e';
      let defaultBrandBeforeClone = '';
      try {
        await page.goto(baseURL + '/admin/themes?edit=aaf-default#theme-edit', { waitUntil: 'domcontentloaded' });
        defaultBrandBeforeClone = await page.locator('#theme-customize-form [name="brand_color"]').inputValue();
        const cloneForm = page.locator('form.theme-clone-form').filter({ has: page.locator('input[name="source_slug"][value="aaf-default"]') });
        record(await cloneForm.count() === 1, 'Theme Studio clone form for aaf-default is missing or ambiguous.');
        // Clone controls are intentionally collapsed until the user opens the details panel.
        await cloneForm.locator('xpath=..').locator('summary').click();
        await cloneForm.locator('input[name="name"]').fill('AAF CI Independent Theme');
        await cloneForm.locator('input[name="slug"]').fill(cloneSlug);
        await cloneForm.locator('input[name="description"]').fill('End-to-end Theme Studio browser verification.');
        await cloneForm.locator('input[name="author"]').fill('AAF CI');
        const cloneResponsePromise = page.waitForResponse(response =>
          response.request().method() === 'POST'
          && new URL(response.url()).pathname === '/admin/themes/clone', { timeout: 15000 });
        await cloneForm.locator('button[type="submit"]').click();
        const cloneResponse = await cloneResponsePromise;
        record(cloneResponse.status() === 302, 'Theme clone request did not complete with HTTP 302; status=' + cloneResponse.status());
        await page.waitForURL(url => url.pathname === '/admin/themes' && url.searchParams.get('edit') === cloneSlug, { timeout: 15000 });
        const cloneEditSlug = await page.locator('#theme-customize-form [name="theme_slug"]').inputValue();
        console.log('THEME_CLONE_E2E_AFTER_CLONE', JSON.stringify({url: page.url(), expectedSlug: cloneSlug, editSlug: cloneEditSlug, heading: (await page.locator('.theme-edit-panel').innerText().catch(() => '')).slice(0, 500)}));
        record(cloneEditSlug === cloneSlug,
          'Cloned theme did not open as the independent edit target.');
        record(await page.locator('.theme-studio').innerText().then(text => text.includes('AAF CI Independent Theme')),
          'Cloned theme metadata was not rendered in Theme Studio.');

        // Save distinct settings on the clone and verify the original remains unchanged.
        await page.locator('#theme-customize-form [name="brand_color"]').fill('#123456');
        await page.locator('#theme-customize-form [name="direction"]').selectOption('rtl');
        await page.locator('#theme-customize-form [name="mode"]').selectOption('dark');
        await page.locator('#theme-customize-form [name="custom_css"]').fill('body { outline: 5px solid rgb(9, 8, 7) !important; }');
        const customizeResponsePromise = page.waitForResponse(response =>
          response.request().method() === 'POST'
          && new URL(response.url()).pathname === '/admin/themes/customize', { timeout: 15000 });
        await page.locator('#theme-customize-form button[type="submit"]').click();
        const customizeResponse = await customizeResponsePromise;
        record(customizeResponse.status() === 302, 'Saving cloned theme settings did not complete with HTTP 302; status=' + customizeResponse.status());

        await page.goto(baseURL + '/admin/themes?edit=aaf-default#theme-edit', { waitUntil: 'domcontentloaded' });
        const sourceBrandAfterCloneEdit = await page.locator('#theme-customize-form [name="brand_color"]').inputValue();
        console.log('THEME_CLONE_E2E_SOURCE', JSON.stringify({before: defaultBrandBeforeClone, after: sourceBrandAfterCloneEdit, url: page.url()}));
        record(sourceBrandAfterCloneEdit === defaultBrandBeforeClone,
          'Editing the clone changed the source theme brand color.');
        await page.goto(baseURL + '/admin/themes?edit=' + cloneSlug + '#theme-edit', { waitUntil: 'domcontentloaded' });
        const savedCloneFormState = await page.locator('#theme-customize-form').evaluate(form => Object.fromEntries(['theme_slug','brand_color','direction','mode','custom_css'].map(name => [name, form.querySelector('[name="' + name + '"]')?.value ?? null])));
        console.log('THEME_CLONE_E2E_SAVED_FORM', JSON.stringify({url: page.url(), state: savedCloneFormState}));
        record(savedCloneFormState.theme_slug === cloneSlug && savedCloneFormState.brand_color === '#123456'
          && savedCloneFormState.direction === 'rtl' && savedCloneFormState.mode === 'dark',
          'Saved cloned theme settings did not persist independently.');

        // Clear accessibility preferences left by earlier smoke cases so the saved theme defaults are tested, not a prior visitor override.
        await page.evaluate(() => { localStorage.clear(); sessionStorage.clear(); });
        const savedPreview = await page.goto(baseURL + '/theme-preview?slug=' + cloneSlug, { waitUntil: 'domcontentloaded' });
        record(!!savedPreview && savedPreview.status() === 200,
          'Saved cloned theme preview did not return HTTP 200.');
        record(await page.locator('html').evaluate(element => element.dir) === 'rtl'
          && await page.locator('html').getAttribute('data-theme') === 'dark',
          'Saved cloned theme preview did not render its persisted RTL/dark settings.');
        record(await page.locator('html').evaluate(element => getComputedStyle(element).getPropertyValue('--brand').trim()) === '#123456'
          && await page.locator('body').evaluate(element => getComputedStyle(element).outlineWidth) === '5px',
          'Saved cloned theme preview did not render its persisted brand color and custom CSS.');

        await page.goto(baseURL + '/admin/themes?edit=' + cloneSlug + '#theme-edit', { waitUntil: 'domcontentloaded' });
        const cloneActivateForm = page.locator('form[action="/admin/themes/activate"]')
          .filter({ has: page.locator('input[name="slug"][value="' + cloneSlug + '"]') });
        record(await cloneActivateForm.count() === 1, 'Cloned theme activation form is missing.');
        const applyResponsePromise = page.waitForResponse(response =>
          response.request().method() === 'POST'
          && new URL(response.url()).pathname === '/admin/themes/activate', { timeout: 15000 });
        await cloneActivateForm.locator('button[type="submit"]').click();
        const applyResponse = await applyResponsePromise;
        record(applyResponse.status() === 302, 'Applying cloned theme did not complete with HTTP 302; status=' + applyResponse.status());
        await page.waitForURL(url => url.pathname === '/admin/themes' && url.searchParams.get('edit') === cloneSlug, { timeout: 15000 });
        const appliedStorefront = await page.goto(baseURL + '/', { waitUntil: 'domcontentloaded' });
        record(!!appliedStorefront && appliedStorefront.status() === 200
          && await page.locator('html').evaluate(element => getComputedStyle(element).getPropertyValue('--brand').trim()) === '#123456',
          'Applying the cloned theme did not change the actual public storefront to the clone settings.');
      } finally {
        // Restore the CI site's original active theme even when an assertion fails.
        await page.goto(baseURL + '/admin/themes', { waitUntil: 'domcontentloaded' });
        const restoreDefaultForm = page.locator('form[action="/admin/themes/activate"]')
          .filter({ has: page.locator('input[name="slug"][value="aaf-default"]') });
        if (await restoreDefaultForm.count() === 1 && !(await restoreDefaultForm.locator('button[type="submit"]').isDisabled())) {
          await restoreDefaultForm.locator('button[type="submit"]').click();
          await page.waitForURL(url => url.pathname === '/admin/themes' && url.searchParams.get('edit') === 'aaf-default', { timeout: 15000 });
        }
      }

      const visualBuilderResponse = await page.goto(baseURL + '/admin/themes/builder?theme_slug=aaf-default', { waitUntil: 'domcontentloaded' });
      const builderSectionVisible = await page.locator('#theme-builder-section-list').isVisible().catch(() => false);
      const builderPreviewVisible = await page.locator('#theme-builder-live-preview').isVisible().catch(() => false);
      if (!visualBuilderResponse || visualBuilderResponse.status() !== 200 || !builderSectionVisible || !builderPreviewVisible) {
        const builderBody = await page.locator('body').innerText().catch(() => '');
        console.log('THEME_BUILDER_DIAGNOSTICS ' + JSON.stringify({
          status: visualBuilderResponse ? visualBuilderResponse.status() : null,
          url: page.url(),
          sectionVisible: builderSectionVisible,
          previewVisible: builderPreviewVisible,
          body: builderBody.slice(0, 1200)
        }));
      }
      record(!!visualBuilderResponse && visualBuilderResponse.status() === 200
        && builderSectionVisible && builderPreviewVisible,
        'Visual Theme Builder editor or live preview did not load.');
      if (await page.locator('.theme-builder-section-card').count() === 0) {
        await page.locator('#add-theme-section').click();
      }
      const lastBuilderSection = page.locator('.theme-builder-section-card').last();
      await lastBuilderSection.locator('input').first().fill('CI Live Preview Section');
      record(await page.locator('#theme-builder-live-preview h3').last().textContent() === 'CI Live Preview Section',
        'Visual Theme Builder did not update its live section preview.');
      await lastBuilderSection.locator('input').first().fill('<img src=x onerror=alert(1)>');
      record(await page.locator('#theme-builder-live-preview img').count() === 0
        && await page.locator('#theme-builder-live-preview').innerText().then(text => text.includes('<img src=x onerror=alert(1)>')),
        'Visual Theme Builder preview did not render user text safely.');
      await page.goto(baseURL + '/admin/themes?edit=aaf-default#theme-edit', { waitUntil: 'domcontentloaded' });
      await page.locator('#theme-logo-mode').selectOption('html');
      await page.locator('[name="logo_html"]').fill('<strong>Safe logo</strong><img src=x onerror=alert(1)><script>alert(1)</script>');
      record(await page.locator('#theme-logo-html-preview').isVisible()
        && await page.locator('#theme-logo-html-preview-content').innerText() === 'Safe logo'
        && await page.locator('#theme-logo-html-preview img').count() === 0,
        'Safe HTML logo preview rendered untrusted markup.');
      const storefrontFrame = page.locator('#theme-live-preview-frame');
      await storefrontFrame.scrollIntoViewIfNeeded();
      const storefrontPreview = page.frameLocator('#theme-live-preview-frame');
      try {
        await storefrontPreview.locator('.site-layout-shell').waitFor({ timeout: 8000 });
      } catch (error) {
        const frameInfo = await storefrontFrame.evaluate(element => ({ src: element.getAttribute('src'), sandbox: element.getAttribute('sandbox') })).catch(() => null);
        const frameUrls = page.frames().map(frame => frame.url());
        const frameBody = await storefrontPreview.locator('body').innerText().catch(() => '');
        console.log('THEME_IFRAME_DIAGNOSTICS ' + JSON.stringify({ frameInfo, frameUrls, body: frameBody.slice(0, 1200) }));
        throw error;
      }
      await page.locator('[name="brand_color"]').evaluate(element => {
        element.value = '#ff0000';
        element.dispatchEvent(new Event('input', { bubbles: true }));
      });
      await page.waitForTimeout(200);
      record(await storefrontFrame.getAttribute('data-preview-ack') === 'accepted',
        'Sandboxed preview did not acknowledge a valid parent draft message with its opaque-origin handshake.');
      record(await storefrontFrame.getAttribute('sandbox') === 'allow-scripts',
        'Theme preview sandbox was relaxed; allow-same-origin must remain absent.');
            record(await storefrontPreview.locator('html').evaluate(element => getComputedStyle(element).getPropertyValue('--brand').trim()) === '#ff0000',
        'Unsaved brand color did not update the isolated live storefront preview.');
      await page.locator('[name="sidebar_position"]').selectOption('right');
      await page.waitForTimeout(100);
      record(await storefrontPreview.locator('.site-layout-shell').evaluate(element => element.classList.contains('sidebar-right')),
        'Unsaved sidebar position did not update the live storefront preview.');
      await page.locator('[name="direction"]').selectOption('rtl');
      await page.waitForTimeout(100);
      record(await storefrontPreview.locator('html').evaluate(element => element.dir) === 'rtl',
        'Unsaved RTL direction did not update the actual storefront preview iframe.');
      await page.locator('[name="mode"]').selectOption('dark');
      await page.waitForTimeout(100);
      record(await storefrontPreview.locator('html').getAttribute('data-theme') === 'dark',
        'Unsaved dark mode did not update the actual storefront preview iframe.');
      await page.locator('[name="custom_css"]').fill('body { outline: 7px solid rgb(1, 2, 3) !important; }');
      await page.waitForTimeout(100);
      record(await storefrontPreview.locator('body').evaluate(element => getComputedStyle(element).outlineWidth) === '7px',
        'Unsaved custom CSS did not update the actual storefront preview iframe.');
      await page.locator('[name="custom_css"]').fill('body { background-image: url(https://invalid.example/tracker); }');
      await page.waitForTimeout(100);
      record(await storefrontPreview.locator('#aaf-theme-preview-draft-styles').textContent().then(text => !text.includes('invalid.example')),
        'Unsafe custom CSS was applied to the isolated storefront preview.');
      const priorAckId = await storefrontFrame.getAttribute('data-preview-ack-id');
      await storefrontPreview.locator('html').evaluate(frameRoot => {
        window.dispatchEvent(new MessageEvent('message', {
          source: window,
          data: {type: 'AAF_THEME_PREVIEW_DRAFT', version: 1, requestId: 99001, settings: {}}
        }));
      });
      record(await storefrontFrame.getAttribute('data-preview-ack-id') === priorAckId,
        'Preview accepted a draft message whose source was not the parent WindowProxy.');
      await page.evaluate(() => {
        const frame = document.getElementById('theme-live-preview-frame');
        frame.contentWindow.postMessage({
          type: 'AAF_THEME_PREVIEW_DRAFT', version: 1, requestId: 99002,
          settings: {mode: 'light'}
        }, '*');
      });
      await page.waitForFunction(() => {
        const frame = document.getElementById('theme-live-preview-frame');
        return frame.dataset.previewAckId === '99002';
      }, {timeout: 3000});
      record(await storefrontFrame.getAttribute('data-preview-ack') === 'rejected'
        && await storefrontPreview.locator('html').getAttribute('data-theme') === 'dark',
        'Preview accepted an unexpected or incomplete settings payload instead of rejecting it.');
      await page.locator('[name="custom_css"]').fill('');
      const popularPicker = page.locator('[data-tool-picker][data-max="20"]');
      const footerPicker = page.locator('[data-tool-picker][data-max="5"]');
      record(await popularPicker.count() === 1 && await footerPicker.count() === 1
        && await popularPicker.locator('input[type="checkbox"]').count() > 0,
        'Database-backed popular/footer tool pickers did not load.');
      const firstFooterTool = footerPicker.locator('input[type="checkbox"]').first();
      if (await firstFooterTool.count()) {
        await firstFooterTool.check();
        const footerSlug = await firstFooterTool.getAttribute('value');
        await storefrontPreview.locator('[data-theme-preview-footer-tool] a').first().waitFor({ state: 'attached', timeout: 3000 });
        record(await storefrontPreview.locator('[data-theme-preview-footer-tool] a').first().getAttribute('href')
          .then(href => href.endsWith('/tools/' + footerSlug)),
          'Unsaved footer tool selection did not update the actual storefront preview iframe.');
      }
      const popularBoxes = popularPicker.locator('input[type="checkbox"]');
      if (await popularBoxes.count() > 0) {
        await popularBoxes.first().check();
        const selectedPopularSlug = await popularBoxes.first().getAttribute('value');
        await storefrontPreview.locator('.tool-grid a').first().waitFor({ state: 'attached', timeout: 3000 });
        record(await storefrontPreview.locator('.tool-grid a').first().getAttribute('href')
          .then(href => href.endsWith('/tools/' + selectedPopularSlug)),
          'Unsaved popular tool selection did not update the actual storefront preview iframe.');
      }
      let popularSelected = await popularPicker.locator('input[type="checkbox"]:checked').count();
      for (let i = 0; i < await popularBoxes.count() && popularSelected < 20; i++) {
        const box = popularBoxes.nth(i);
        if (!(await box.isChecked())) {
          await box.check();
          popularSelected++;
        }
      }
      if (await popularBoxes.count() > 20) {
        record(await popularPicker.locator('input[type="checkbox"]:not(:checked)').first().isDisabled(),
          'Popular tools picker did not enforce its 20-item limit.');
      }
      await page.goto(baseURL + '/admin', { waitUntil: 'domcontentloaded' });

      record(await page.locator('#live-stats .dashboard-kpi').count() === 5,
        'Admin dashboard must render five permission-gated KPI cards for the Super Admin.');
      record(await page.locator('.afzalaheer-chart-legend .tools').count() === 1,
        'Dashboard tool-page-visit chart legend is missing.');
      record(await page.locator('.afzalaheer-area-svg [fill="url(#afzalaheerToolsGrad)"]').count() === 1,
        'Dashboard tool-page-visit SVG series is missing.');
      record(await page.locator('html').getAttribute('data-theme') === 'light',
        'Admin dashboard did not start in Light mode for the smoke test.');
      await page.locator('#themeToggle').click();
      record(await page.locator('html').getAttribute('data-theme') === 'dark',
        'Admin dashboard theme toggle did not activate Dark mode.');
      await page.locator('#themeToggle').click();
      record(await page.locator('html').getAttribute('data-theme') === 'light',
        'Admin dashboard theme toggle did not restore Light mode.');
      // Dashboard stylesheet must load and preserve KPI geometry at mobile and desktop widths.
      const dashboardStylesheetHref = await page.locator('link[rel="stylesheet"][href*="admin-dashboard.css"]').getAttribute('href');
      const dashboardStylesheetResponse = await page.request.get(new URL(dashboardStylesheetHref, baseURL).toString());
      record(dashboardStylesheetResponse.status() === 200,
        'Admin dashboard stylesheet did not load successfully: HTTP=' + dashboardStylesheetResponse.status());
      const checkDashboardVisuals = async (width, height, mode) => {
        await page.setViewportSize({ width, height });
        const visualState = await page.evaluate(() => {
          const grid = document.querySelector('.dashboard-kpi-grid');
          const cards = [...document.querySelectorAll('.dashboard-kpi-grid .dashboard-kpi')];
          return {
            gridDisplay: grid ? getComputedStyle(grid).display : '',
            cards: cards.map(card => {
              const style = getComputedStyle(card);
              const inner = card.querySelector('.inner');
              const innerStyle = inner ? getComputedStyle(inner) : null;
              const icon = card.querySelector('svg');
              const iconRect = icon ? icon.getBoundingClientRect() : { width: 0, height: 0 };
              return {
                borderWidth: parseFloat(style.borderTopWidth),
                borderStyle: style.borderTopStyle,
                borderRadius: parseFloat(style.borderTopLeftRadius),
                innerPadding: innerStyle ? parseFloat(innerStyle.paddingTop) : 0,
                iconWidth: iconRect.width,
                iconHeight: iconRect.height
              };
            })
          };
        });
        record(visualState.gridDisplay === 'grid' && visualState.cards.length === 5,
          'Dashboard KPI grid/card count failed at ' + width + 'px (' + mode + '): ' + JSON.stringify(visualState));
        record(visualState.cards.every(card => card.borderWidth >= 1
          && card.borderStyle !== 'none'
          && card.borderRadius >= 10
          && card.innerPadding >= 10),
          'Dashboard KPI cards are missing visible border/radius/padding at ' + width + 'px (' + mode + '): ' + JSON.stringify(visualState));
        record(visualState.cards.every(card => card.iconWidth > 0 && card.iconWidth <= 48
          && card.iconHeight > 0 && card.iconHeight <= 48),
          'Dashboard KPI SVG icon exceeded 48px or failed to render at ' + width + 'px (' + mode + '): ' + JSON.stringify(visualState));
      };
      await checkDashboardVisuals(1280, 800, 'light');
      await checkDashboardVisuals(390, 844, 'light');
      await page.locator('#themeToggle').click();
      await checkDashboardVisuals(1280, 800, 'dark');
      await checkDashboardVisuals(390, 844, 'dark');
      await page.locator('#themeToggle').click();
      record((await page.evaluate(() => window.__aafCspViolations || [])).length === 0,
        'Admin dashboard generated CSP violations: ' + JSON.stringify(await page.evaluate(() => window.__aafCspViolations || [])));
      record(await page.getByRole('heading', { name: 'Administrator login history' }).isVisible(), 'Permission-gated administrator login history panel is missing.');
      record((await page.locator('body').innerText()).includes('Successful sign-in'), 'Successful admin login was not recorded in the dashboard auth event stream.');
      // The topbar search is intentionally hidden at tablet/mobile widths.
      // Restore the desktop viewport after the responsive KPI checks before using it.
      await page.setViewportSize({ width: 1280, height: 800 });
      const adminSearch = page.locator('#adminSearch');
      await adminSearch.waitFor({ state: 'visible', timeout: 10000 });
      await adminSearch.fill('Overview');
      await adminSearch.press('Enter');
      await page.waitForFunction(() => window.location.hash === '#analytics', undefined, { timeout: 10000 });
      const analyticsNav = page.locator('.sidebar a[href="/admin/analytics#analytics"]');
      record(await analyticsNav.isVisible(), 'Analytics sidebar link is missing for the Super Admin.');
      await analyticsNav.click();
      record(new URL(page.url()).hash === '#analytics', 'Analytics sidebar link did not navigate to the dashboard analytics section.');
      record(await page.locator('#analytics').isVisible(), 'Dashboard analytics anchor is not visible.');
      const liveRefresh = page.locator('#analyticsRefresh');
      const livePause = page.locator('#analyticsPause');
      const analyticsExport = page.locator('#analyticsExportCsv');
      record(await liveRefresh.isVisible() && await livePause.isVisible() && await analyticsExport.isVisible(),
        'Premium analytics refresh, pause and CSV export controls are missing.');
      await livePause.click();
      record(await livePause.getAttribute('aria-pressed') === 'true' && (await livePause.innerText()).includes('Resume'),
        'Live analytics pause control did not enter the paused state.');
      await livePause.click();
      record(await livePause.getAttribute('aria-pressed') === 'false' && (await livePause.innerText()).includes('Pause'),
        'Live analytics resume control did not restore automatic refresh.');
      await liveRefresh.click();
      await page.waitForFunction(() => {
        const status = document.querySelector('#analyticsRefreshStatus');
        return !!status && !status.textContent.includes('Refreshing live metrics');
      }, undefined, { timeout: 10000 });
      if (await page.locator('.afzalaheer-chart-dot').count() > 0) {
        const [analyticsDownload] = await Promise.all([
          page.waitForEvent('download', { timeout: 10000 }),
          analyticsExport.click()
        ]);
        record(analyticsDownload.suggestedFilename() === 'aaf-pageviews-history.csv',
          'Analytics chart CSV export filename is incorrect.');
      }
      record(await page.getByRole('heading', { name: 'Runtime environment' }).isVisible(), 'Server health panel is missing.');
      record(await page.getByRole('heading', { name: 'Latest release announcements' }).isVisible(), 'Signed release announcement panel is missing.');
      record(await page.locator('.admin-footer').innerText().then(text => text.includes('Version')), 'Admin layout version footer is missing.');

      const adminSidebarToggle = page.locator('#sidebarToggle');
      record(await adminSidebarToggle.getAttribute('aria-expanded') === 'true', 'Desktop admin sidebar does not report its initially expanded state.');
      await adminSidebarToggle.click();
      // The shell animates its grid track; wait for the transition to reach the
      // collapsed width before asserting the computed layout.
      await page.waitForFunction(() => {
        const shell = document.querySelector('.app-shell');
        return !!shell
          && shell.classList.contains('sidebar-collapsed')
          && getComputedStyle(shell).gridTemplateColumns.startsWith('76px');
      });
      const collapsedGrid = await page.locator('.app-shell').evaluate(el => getComputedStyle(el).gridTemplateColumns);
      record(
        await adminSidebarToggle.getAttribute('aria-expanded') === 'false'
          && await page.locator('.app-shell').evaluate(el => el.classList.contains('sidebar-collapsed'))
          && collapsedGrid.startsWith('76px'),
        'Desktop admin sidebar collapse did not resize the content grid or update its expanded state.'
      );
      await adminSidebarToggle.click();
      record(await adminSidebarToggle.getAttribute('aria-expanded') === 'true', 'Desktop admin sidebar did not restore its expanded state.');

      await page.setViewportSize({ width: 360, height: 820 });
      await page.goto(baseURL + '/admin', { waitUntil: 'domcontentloaded' });
      record(await adminSidebarToggle.getAttribute('aria-expanded') === 'false', 'Mobile admin sidebar should start closed.');
      await adminSidebarToggle.click();
      record(
        await adminSidebarToggle.getAttribute('aria-expanded') === 'true'
          && await page.locator('#sidebar').evaluate(el => el.classList.contains('mobile-open')),
        'Mobile admin sidebar drawer did not open or expose its expanded state.'
      );
      await page.keyboard.press('Escape');
      record(
        await adminSidebarToggle.getAttribute('aria-expanded') === 'false'
          && !(await page.locator('#sidebar').evaluate(el => el.classList.contains('mobile-open'))),
        'Escape did not close the mobile admin sidebar drawer.'
      );
      const dashboardOverflow = await page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth);
      record(!dashboardOverflow, 'Admin Dashboard has horizontal viewport overflow at 360px.');
      await page.setViewportSize({ width: 1280, height: 900 });

      const unauthenticatedContext = await browser.newContext();
      const unauthenticated = await unauthenticatedContext.request.get(baseURL + '/admin/tools', { maxRedirects: 0 });
      record(unauthenticated.status() === 302
        && unauthenticated.headers()['location'] === '/admin/login',
        'Unauthenticated browser request to Admin Tools did not redirect to the dedicated admin login page.');
      await unauthenticatedContext.close();

      let response = await page.goto(baseURL + '/admin/tools', { waitUntil: 'domcontentloaded' });
      record(!!response && response.status() === 200, 'Super Admin could not open /admin/tools.');
      record(await page.locator('h1').filter({ hasText: 'Tools Management' }).isVisible(), 'Tools Management heading is missing.');
      const pagination = await page.locator('.tool-pagination').textContent();
      record((pagination || '').includes('Page 1 of 2'), 'Seeded tools did not exercise two-page pagination: ' + pagination);

      // Search and category/status filters.
      await page.locator('#toolQuery').fill('Word Counter');
      await page.locator('#toolStatus').selectOption('active');
      await page.locator('#toolCategory').selectOption({ label: 'Text' });
      await page.getByRole('button', { name: 'Apply on server' }).click();
      await page.waitForLoadState('domcontentloaded');
      let row = page.locator('.tools-table tbody tr').filter({ hasText: 'Word Counter' }).first();
      const initialRowCount = await page.locator('.tools-table tbody tr').count();
      const filteredText = await page.locator('.tools-table').innerText().catch(() => '(table unavailable)');
      const ajaxToolToggle = row.locator('[data-tool-toggle]').first();
      record(await ajaxToolToggle.count() === 1, 'AJAX tool availability toggle is missing from the catalogue row.');
      if (await ajaxToolToggle.count() === 1) {
        const toggleOffResponsePromise = page.waitForResponse(response =>
          response.request().method() === 'POST'
          && new URL(response.url()).pathname === '/admin/tools/toggle', { timeout: 10000 });
        await ajaxToolToggle.uncheck();
        const toggleOffResponse = await toggleOffResponsePromise;
        const toggleOffBody = await toggleOffResponse.json().catch(() => ({}));
        record(toggleOffResponse.status() === 200 && toggleOffBody.success === true && toggleOffBody.enabled === false,
          'AJAX tool disable did not return a successful JSON result: ' + JSON.stringify(toggleOffBody));
        await page.locator('#toolStatus').selectOption('inactive');
        record(await row.isVisible(), 'Disabled tool row was not visible under the inactive live filter.');
        record((await row.locator('[data-tool-status]').innerText()).trim() === 'Disabled',
          'AJAX tool disable did not update the row status label.');
        const toggleOnResponsePromise = page.waitForResponse(response =>
          response.request().method() === 'POST'
          && new URL(response.url()).pathname === '/admin/tools/toggle', { timeout: 10000 });
        await ajaxToolToggle.check();
        const toggleOnResponse = await toggleOnResponsePromise;
        const toggleOnBody = await toggleOnResponse.json().catch(() => ({}));
        record(toggleOnResponse.status() === 200 && toggleOnBody.success === true && toggleOnBody.enabled === true && toggleOnBody.field === 'is_active',
          'AJAX tool enable did not return a successful JSON result: ' + JSON.stringify(toggleOnBody));
        await page.locator('#toolStatus').selectOption('active');
        record((await row.locator('[data-tool-status]').innerText()).trim() === 'Active',
          'AJAX tool enable did not update the row status label.');
      }
      // Client-side search/status/category filters should update rows without a navigation.
      await page.locator('#toolQuery').fill('definitely-no-matching-tool');
      record(await page.locator('[data-tools-empty]').isVisible(),
        'Live tool search did not show its empty state for a non-matching query.');
      await page.locator('#toolQuery').fill('Word Counter');
      record(await row.isVisible(), 'Live tool search did not restore the matching tool row.');
      // Featured AJAX control must work in Dark mode, then restore the initial state.
      await page.locator('#themeToggle').click();
      await page.waitForFunction(() => document.documentElement.dataset.theme === 'dark');
      const featuredToggle = row.locator('[data-tool-field="is_featured"]');
      const originalFeatured = await featuredToggle.isChecked();
      const nextFeatured = !originalFeatured;
      const featuredResponsePromise = page.waitForResponse(response =>
        response.request().method() === 'POST'
        && new URL(response.url()).pathname === '/admin/tools/toggle', { timeout: 10000 });
      if (nextFeatured) await featuredToggle.check(); else await featuredToggle.uncheck();
      const featuredResponse = await featuredResponsePromise;
      const featuredBody = await featuredResponse.json().catch(() => ({}));
      record(featuredResponse.status() === 200 && featuredBody.success === true
        && featuredBody.field === 'is_featured' && featuredBody.enabled === nextFeatured,
        'Featured AJAX toggle failed in Dark mode: ' + JSON.stringify(featuredBody));
      const unfeatureResponsePromise = page.waitForResponse(response =>
        response.request().method() === 'POST'
        && new URL(response.url()).pathname === '/admin/tools/toggle', { timeout: 10000 });
      if (originalFeatured) await featuredToggle.check(); else await featuredToggle.uncheck();
      const unfeatureResponse = await unfeatureResponsePromise;
      record(unfeatureResponse.status() === 200
        && (await unfeatureResponse.json().catch(() => ({}))).enabled === originalFeatured,
        'Featured AJAX toggle could not restore the original state in Dark mode.');
      await page.locator('#themeToggle').click();
      await page.waitForFunction(() => document.documentElement.dataset.theme === 'light');
      // CAPTCHA toggle must either activate with configured CI test keys or fail closed with a clear message.
      const captchaToggle = row.locator('[data-tool-field="captcha_enabled"]');
      const captchaWasEnabled = await captchaToggle.isChecked();
      if (captchaWasEnabled) {
        const captchaOffPromise = page.waitForResponse(response =>
          response.request().method() === 'POST'
          && new URL(response.url()).pathname === '/admin/tools/toggle', { timeout: 10000 });
        await captchaToggle.uncheck();
        const captchaOff = await captchaOffPromise;
        record(captchaOff.status() === 200
          && (await captchaOff.json().catch(() => ({}))).enabled === false,
          'CAPTCHA AJAX disable did not complete successfully.');
      } else {
        const captchaResponsePromise = page.waitForResponse(response =>
          response.request().method() === 'POST'
          && new URL(response.url()).pathname === '/admin/tools/toggle', { timeout: 10000 });
        await captchaToggle.check();
        const captchaResponse = await captchaResponsePromise;
        const captchaBody = await captchaResponse.json().catch(() => ({}));
        if (captchaResponse.status() === 200 && captchaBody.success === true && captchaBody.enabled === true) {
          const captchaOffPromise = page.waitForResponse(response =>
            response.request().method() === 'POST'
            && new URL(response.url()).pathname === '/admin/tools/toggle', { timeout: 10000 });
          await captchaToggle.uncheck();
          const captchaOff = await captchaOffPromise;
          record(captchaOff.status() === 200
            && (await captchaOff.json().catch(() => ({}))).enabled === false,
            'CAPTCHA AJAX toggle could not restore the original disabled state.');
        } else {
          record(captchaResponse.status() === 422 && typeof captchaBody.error === 'string',
            'CAPTCHA AJAX toggle did not activate or fail closed with a configuration message. HTTP '
              + captchaResponse.status() + ' response: ' + JSON.stringify(captchaBody));
          record(!(await captchaToggle.isChecked()), 'Rejected CAPTCHA toggle was not restored to disabled state.');
        }
      }
      const rowHasEdit = await row.locator('a[href*="/admin/tools/edit"]').count();
      if (rowHasEdit !== 1) {
        throw new Error('Admin Tools filter diagnostic: URL=' + page.url()
          + '; HTTP=' + (response ? response.status() : 'none')
          + '; tableRows=' + initialRowCount
          + '; matchingEditLinks=' + rowHasEdit
          + '; body=' + (await page.locator('body').innerText().catch(() => '(body unavailable)')).slice(0, 3500)
          + '; table=' + filteredText.slice(0, 2500));
      }

      // Bulk category assignment uses the CSRF-protected bulk endpoint.
      await row.locator('[data-tool-select]').check();
      await page.locator('#bulkAction').selectOption('category');
      await page.locator('#bulkCategory').selectOption({ label: 'Text' });
      const bulkCategoryState = await page.evaluate(() => {
        const form = document.getElementById('bulkTools');
        const category = document.getElementById('bulkCategory');
        return {
          selected: form?.querySelectorAll('[data-tool-select]:checked').length || 0,
          action: document.getElementById('bulkAction')?.value || '',
          category: category?.value || '',
          categoryHidden: !!category?.hidden,
          categoryRequired: !!category?.required
        };
      });
      if (bulkCategoryState.selected !== 1 || bulkCategoryState.action !== 'category'
        || !bulkCategoryState.category || bulkCategoryState.categoryHidden) {
        throw new Error('Bulk category form was not ready to submit: ' + JSON.stringify(bulkCategoryState));
      }
      const bulkCategoryResponsePromise = page.waitForResponse(response =>
        response.request().method() === 'POST'
        && new URL(response.url()).pathname === '/admin/tools/bulk', { timeout: 15000 });
      await page.locator('#bulkTools button[type="submit"]').click();
      const bulkCategoryResponse = await bulkCategoryResponsePromise;
      record(bulkCategoryResponse.status() === 303, 'Bulk category assignment did not complete with HTTP 303.');
      await page.waitForLoadState('domcontentloaded');
      row = page.locator('.tools-table tbody tr').filter({ hasText: 'Word Counter' }).first();
      record(await row.count() === 1, 'Tool row disappeared after bulk category assignment.');
      // Open and save the dedicated full-page editor, changing a slug and SEO fields.
      const editLink = row.locator('a[href*="/admin/tools/edit"]');
      await editLink.click();
      await page.waitForURL('**/admin/tools/edit?id=*', { timeout: 15000 });
      await page.waitForLoadState('domcontentloaded');
      const editForm = page.locator('form[action="/admin/tools/update"]');
      await editForm.locator('input[name="name"]').fill('Word Counter CI QA');
      await editForm.locator('input[name="slug"]').fill('word-counter-ci-check');
      await editForm.locator('input[name="meta_title"]').fill('Word Counter CI QA | AAF');
      await editForm.locator('input[name="meta_keywords"]').fill('word counter, CI test');
      await editForm.locator('input[name="daily_limit"]').fill('75');
      record(await editForm.locator('[data-title-count]').innerText().then(text => text.includes('24')),
        'Meta title character counter did not update from the current value.');
      record(await editForm.locator('[data-serp-preview-title]').innerText() === 'Word Counter CI QA | AAF',
        'SERP preview title did not reflect the editor input.');
      await page.waitForFunction(() => {
        const editor = document.querySelector('[data-rich-editor]');
        return !!(editor && (editor.dataset.editorReady === '1' || editor.dataset.editorError));
      }, { timeout: 20000 }).catch(() => null);
      const editorDiagnostics = await page.evaluate(() => {
        const editor = document.querySelector('[data-rich-editor]');
        return {
          pageUrl: location.href,
          runtimePresent: !!window.SUNEDITOR,
          editorReady: editor?.dataset.editorReady || null,
          editorLoading: editor?.dataset.editorLoading || null,
          editorError: editor?.dataset.editorError || null,
          editorMarkup: !!document.querySelector('.sun-editor'),
          runtimeScripts: Array.from(document.scripts).filter(script => /suneditor|tool-rich-editor/.test(script.src))
            .map(script => ({ src: script.src, loaded: performance.getEntriesByName(script.src).length > 0 })),
          cspViolations: window.__aafCspViolations || []
        };
      });
      const editorReady = editorDiagnostics.editorReady === '1' && editorDiagnostics.editorMarkup;
      if (!editorReady) {
        throw new Error('SunEditor failed to initialize: ' + JSON.stringify({
          ...editorDiagnostics,
          cspPolicy: editorDocumentCsp,
          resourceFailures: editorResourceFailures,
          browserErrors: adminBrowserErrors
        }));
      }
      record(await page.locator('.sun-editor').isVisible().catch(() => false),
        'SunEditor 2.47.12 container is not visible on /admin/tools/edit: ' + JSON.stringify(editorDiagnostics));
      record(await page.locator('.sun-editor .se-toolbar button').count() > 0, 'suneditor toolbar icons/buttons did not render.');
      // Keep the original tool editor URL: the Blog CMS workflow navigates
      // away from this form, and subsequent upload/link assertions exercise the
      // About This Tool editor rather than a stale locator on the Blog page.
      const toolEditUrl = page.url();

      // Blog CMS must use the same self-hosted SunEditor and persist its HTML.
      const blogResponse = await page.goto(baseURL + '/admin/blog', { waitUntil: 'domcontentloaded' });
      record(!!blogResponse && blogResponse.status() === 200, 'Super Admin could not open /admin/blog.');
      record(await page.locator('[data-rich-editor]').count() === 1, 'Blog CMS shared rich-editor partial is missing.');
      await page.waitForFunction(() => {
        const root = document.querySelector('[data-rich-editor]');
        return !!root && root.dataset.editorReady === '1'
          && !!root.querySelector('.sun-editor .se-toolbar');
      }, { timeout: 10000 }).catch(() => {});
      record(await page.locator('.sun-editor .se-toolbar button').count() > 0,
        'SunEditor toolbar did not initialize in Blog CMS.');
      const blogSlug = 'suneditor-ci-' + Date.now();
      await page.locator('input[name="title"]').fill('SunEditor CMS integration check');
      await page.locator('form[action="/admin/blog/post/save"] input[name="slug"]').fill(blogSlug);
      await page.locator('.sun-editor-editable').fill('SunEditor saves formatted blog content.');
      await page.getByRole('button', { name: 'Save post' }).click();
      await page.waitForURL('**/admin/blog', { timeout: 10000 }).catch(() => {});
      record(page.url().includes('/admin/blog'), 'Blog CMS save did not return to the post list.');
      record(await page.getByText('SunEditor CMS integration check', { exact: true }).count() > 0,
        'Blog CMS did not persist the SunEditor post title.');

      // Return to the tool-edit form before testing its image upload, link
      // dialog, textarea synchronization and theme behavior. The editForm
      // locator is intentionally reused only after this navigation completes.
      const toolEditResponse = await page.goto(toolEditUrl, { waitUntil: 'domcontentloaded' });
      record(!!toolEditResponse && toolEditResponse.status() === 200,
        'Could not return to /admin/tools/edit after the Blog CMS editor test.');
      await page.waitForFunction(() => {
        const root = document.querySelector('[data-rich-editor]');
        return !!root && root.dataset.editorReady === '1'
          && !!root.querySelector('.sun-editor .se-toolbar');
      }, { timeout: 20000 });

      // Returning from the Blog CMS loads a fresh tool-edit form. Re-apply the
      // tool metadata edits here so the later save persists them rather than
      // submitting the original values from the discarded form instance.
      await editForm.locator('input[name="name"]').fill('Word Counter CI QA');
      await editForm.locator('input[name="slug"]').fill('word-counter-ci-check');
      await editForm.locator('input[name="meta_title"]').fill('Word Counter CI QA | AAF');
      await editForm.locator('input[name="meta_keywords"]').fill('word counter, CI test');
      await editForm.locator('input[name="daily_limit"]').fill('75');

      const tinyPng = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAYAAABytg0kAAAAEklEQVR4nGP4z8DwHwyBNBgAAEnICff5q7YNAAAAAElFTkSuQmCC', 'base64');
      const csrfRejectedUpload = await page.request.post(baseURL + '/admin/tools/upload-image', {
        multipart: {
          image: { name: 'csrf-check.png', mimeType: 'image/png', buffer: tinyPng },
          alt: 'CSRF rejection check'
        }
      });
      record(csrfRejectedUpload.status() === 419,
        'CSRF middleware did not reject an image upload without a CSRF token with HTTP 419; HTTP=' + csrfRejectedUpload.status());

      const uploadResult = await page.evaluate(async (bytes) => {
        const root = document.querySelector('[data-rich-editor]');
        const formData = new FormData();
        formData.append('image', new Blob([new Uint8Array(bytes)], { type: 'image/png' }), 'suneditor-ci.png');
        formData.append('_csrf', root?.dataset.csrf || '');
        formData.append('alt', 'SunEditor uploaded image alt text');
        const response = await fetch(root?.dataset.uploadUrl || '', {
          method: 'POST',
          body: formData,
          credentials: 'same-origin',
          headers: { Accept: 'application/json' }
        });
        return { status: response.status, body: await response.json().catch(() => ({})) };
      }, Array.from(tinyPng));
      record(uploadResult.status === 201 && typeof uploadResult.body.location === 'string',
        'ToolContentUploadController did not accept a valid CSRF-protected image upload: ' + JSON.stringify(uploadResult));

      await page.evaluate((imageLocation) => {
        const root = document.querySelector('[data-rich-editor]');
        const editor = root && root._aafSunEditor;
        if (!editor) throw new Error('SunEditor editor instance #aboutTool is unavailable.');
        const safeImageUrl = String(imageLocation).replace(/&/g, '&amp;').replace(/"/g, '&quot;');
        editor.setContents(
          '<p>CI browser QA content.</p>'
          + '<p><img src="' + safeImageUrl + '" alt="SunEditor uploaded image alt text"></p>'
        );
        const editable = root.querySelector('.sun-editor-editable');
        const text = editable?.querySelector('p')?.firstChild;
        if (text) {
          const range = document.createRange();
          range.selectNodeContents(text);
          const selection = window.getSelection();
          selection?.removeAllRanges();
          selection?.addRange(range);
        }
      }, uploadResult.body.location);

      // Create a link through SunEditor's actual link dialog, including its
      // default new-window checkbox and selectable nofollow rel option.
      const linkToolbarButton = page.locator('.sun-editor .se-btn[data-command="link"]').first();
      record(await linkToolbarButton.count() === 1, 'SunEditor link toolbar button is missing.');
      await linkToolbarButton.click();
      const linkUrlInput = page.locator('.se-dialog .se-input-url').first();
      await linkUrlInput.waitFor({ state: 'visible', timeout: 10000 });
      await linkUrlInput.fill('https://example.com/suneditor-ci');
      const newWindowCheckbox = page.locator('.se-dialog ._se_anchor_check').first();
      record(await newWindowCheckbox.isChecked(),
        'SunEditor new-tab checkbox is not enabled by default.');
      const relButton = page.locator('.se-dialog .se-anchor-rel-btn').first();
      await relButton.click();
      const nofollowOption = page.locator('.se-dialog .se-anchor-rel .se-list-layer button[data-command="nofollow"]').first();
      record(await nofollowOption.count() >= 1, 'SunEditor nofollow rel option is missing.');
      await nofollowOption.click();
      const linkSaveButton = page.locator('.se-dialog:visible .se-dialog-footer .se-btn-primary:visible');
      record(await linkSaveButton.count() === 1,
        'SunEditor link dialog must expose exactly one visible primary Save button.');
      await linkSaveButton.click();
      await page.evaluate(() => {
        const editor = document.querySelector('[data-rich-editor]')?._aafSunEditor;
        if (!editor) throw new Error('SunEditor editor instance is unavailable after link creation.');
        editor.save();
      });
      const editorTextareaAfterSave = await editForm.locator('[data-editor-content]').inputValue();
      record(editorTextareaAfterSave.includes('CI browser QA content.')
        && editorTextareaAfterSave.includes('SunEditor uploaded image alt text')
        && editorTextareaAfterSave.includes('target="_blank"'),
        'SunEditor did not synchronize the uploaded image alt text and safe link markup to the form textarea.');

      // Exercise the actual admin theme toggle while the editor is mounted.
      await page.locator('#themeToggle').click();
      await page.waitForFunction(() => document.querySelector('[data-rich-editor]')?.dataset.editorMode === 'dark');
      const darkEditorStyle = await page.locator('.sun-editor-editable').evaluate(element => ({
        color: getComputedStyle(element).color,
        background: getComputedStyle(element).backgroundColor,
        mode: document.querySelector('[data-rich-editor]')?.dataset.editorMode
      }));
      record(darkEditorStyle.mode === 'dark'
        && darkEditorStyle.color === 'rgb(231, 240, 235)'
        && darkEditorStyle.background === 'rgb(17, 27, 23)',
        'SunEditor did not switch to the expected dark styling: ' + JSON.stringify(darkEditorStyle));
      // Image dialog must remain readable in Dark mode, including upstream labels,
      // helper copy, tabs and native file input text (not just the modal shell).
      const imageToolbarButton = page.locator('.sun-editor .se-btn[data-command="image"]').first();
      record(await imageToolbarButton.count() === 1, 'SunEditor image toolbar button is missing.');
      await imageToolbarButton.click();
      const imageDialog = page.locator('.se-dialog:visible').first();
      await imageDialog.waitFor({ state: 'visible', timeout: 10000 });
      const darkImageDialogStyle = await imageDialog.evaluate(dialog => {
        const label = dialog.querySelector('label');
        const formText = dialog.querySelector('.se-dialog-form');
        const fileInput = dialog.querySelector('input[type="file"]');
        const tab = dialog.querySelector('.se-dialog-tabs button');
        return {
          labelColor: label ? getComputedStyle(label).color : '',
          formColor: formText ? getComputedStyle(formText).color : '',
          fileInputColor: fileInput ? getComputedStyle(fileInput).color : '',
          dialogBackground: getComputedStyle(dialog.querySelector('.se-dialog-content')).backgroundColor,
          tabColor: tab ? getComputedStyle(tab).color : '',
          fileInputPresent: !!fileInput
        };
      });
      record(darkImageDialogStyle.labelColor === 'rgb(231, 240, 235)'
        && darkImageDialogStyle.formColor === 'rgb(231, 240, 235)'
        && darkImageDialogStyle.fileInputColor === 'rgb(231, 240, 235)'
        && darkImageDialogStyle.dialogBackground === 'rgb(17, 27, 23)'
        && ['rgb(231, 240, 235)', 'rgb(255, 255, 255)'].includes(darkImageDialogStyle.tabColor)
        && darkImageDialogStyle.fileInputPresent,
        'SunEditor Image dialog text is not fully readable in Dark mode: ' + JSON.stringify(darkImageDialogStyle));
      await page.locator('.se-dialog:visible .se-dialog-close:visible').first().click();

      // Keep the editor in Dark mode for the first complete save round-trip.
      const cspStylePolicyIsTight = /style-src\s+'self'\s+'nonce-[^']+'/.test(editorDocumentCsp)
        && !/style-src\s+[^;]*'unsafe-inline'/.test(editorDocumentCsp)
        && /style-src-attr\s+'unsafe-inline'/.test(editorDocumentCsp);
      record(cspStylePolicyIsTight,
        'Editor CSP must keep style elements nonce-protected and allow style attributes only through style-src-attr: ' + editorDocumentCsp);
      const editorCspViolations = await page.evaluate(() => window.__aafCspViolations || []);
      record(editorCspViolations.length === 0,
        'suneditor editor generated Content Security Policy violations: ' + JSON.stringify(editorCspViolations));
      record(adminHttpFailures.length === 0,
        'HTTP error responses occurred in the administrator workflow: ' + JSON.stringify(adminHttpFailures));
      record(adminBrowserErrors.length === 0,
        'Browser console/runtime errors occurred in the administrator workflow: ' + JSON.stringify({
          errors: adminBrowserErrors,
          httpFailures: adminHttpFailures
        }));
      // Match the actual POST response and final catalogue URL. A broad
      // '**/admin/tools**' pattern also matches the current /edit URL and can
      // let the test navigate away before the save request finishes.
      const toolSaveResponsePromise = page.waitForResponse(response => {
        const request = response.request();
        return request.method() === 'POST'
          && new URL(response.url()).pathname === '/admin/tools/update';
      }, { timeout: 15000 });
      await editForm.getByRole('button', { name: 'Save tool settings' }).click();
      const toolSaveResponse = await toolSaveResponsePromise;
      record(toolSaveResponse.status() === 303,
        'Tool update did not complete with the expected redirect; HTTP=' + toolSaveResponse.status());
      await page.waitForURL(url => url.pathname === '/admin/tools'
        && url.searchParams.get('q') === 'Word Counter', { timeout: 15000 });
      await page.waitForLoadState('domcontentloaded');
      record(new URL(page.url()).searchParams.get('q') === 'Word Counter', 'Editing a tool did not preserve the original Admin Tools search filter.');
      row = page.locator('.tools-table tbody tr').filter({ hasText: 'Word Counter CI QA' }).first();
      record(await row.locator('a[href*="/admin/tools/edit"]').count() === 1, 'Tool edit/save did not persist updated name and slug.');
      record((await row.textContent().catch(() => '')).includes('/tools/word-counter-ci-check'), 'Updated public slug is not shown.');

      // Re-open the same database record through its previously verified edit
      // URL. This avoids depending on a table action link after a server-side
      // filter redirect, while still performing a fresh GET from the database.
      const persistedEditResponse = await page.goto(toolEditUrl, { waitUntil: 'domcontentloaded' });
      record(!!persistedEditResponse && persistedEditResponse.status() === 200,
        'Could not reopen the saved tool record from its edit URL.');
      await page.waitForFunction(() => {
        const editor = document.querySelector('[data-rich-editor]');
        return !!(editor && editor.dataset.editorReady === '1');
      }, { timeout: 20000 });
      record(await page.locator('input[name="daily_limit"]').inputValue() === '75',
        'Saved daily usage limit did not persist when reopening the tool editor.');
      const persistedArticle = await page.locator('[data-editor-content]').evaluate(textarea => {
        const documentFragment = new DOMParser().parseFromString(textarea.value, 'text/html');
        const image = documentFragment.querySelector('img');
        const link = documentFragment.querySelector('a[href="https://example.com/suneditor-ci"]');
        return {
          imageAlt: image?.getAttribute('alt') || '',
          imageSrc: image?.getAttribute('src') || '',
          linkTarget: link?.getAttribute('target') || '',
          linkRel: (link?.getAttribute('rel') || '').split(/\s+/).filter(Boolean)
        };
      });
      record(persistedArticle.imageAlt === 'SunEditor uploaded image alt text'
        && persistedArticle.imageSrc.startsWith('/uploads/tool-content/')
        && persistedArticle.linkTarget === '_blank'
        && persistedArticle.linkRel.includes('nofollow')
        && persistedArticle.linkRel.includes('noopener')
        && persistedArticle.linkRel.includes('noreferrer')
        && !persistedArticle.linkRel.includes('sponsored'),
        'Saved tool article did not preserve sanitized image alt text and selected safe-link rel values: '
          + JSON.stringify(persistedArticle));
      const persistedCspViolations = await page.evaluate(() => window.__aafCspViolations || []);
      record(persistedCspViolations.length === 0,
        'CSP violations occurred after reopening the saved SunEditor article: ' + JSON.stringify(persistedCspViolations));

      // Re-save the same tool in Light mode to cover both theme states end-to-end.
      await page.locator('#themeToggle').click();
      await page.waitForFunction(() => document.documentElement.dataset.theme === 'light');
      await page.goto(baseURL + '/admin/tools?q=Word%20Counter', { waitUntil: 'domcontentloaded' });
      await page.locator('a[href*="/admin/tools/edit"]').filter({ hasText: 'Edit' }).first().click();
      await page.waitForURL('**/admin/tools/edit?id=*', { timeout: 15000 });
      await page.waitForLoadState('domcontentloaded');
      const lightModeEditForm = page.locator('form[action="/admin/tools/update"]');
      await lightModeEditForm.locator('input[name="meta_title"]').fill('Word Counter CI QA Light Mode | AAF');
      const lightSaveResponsePromise = page.waitForResponse(response =>
        response.request().method() === 'POST'
        && new URL(response.url()).pathname === '/admin/tools/update', { timeout: 15000 });
      await lightModeEditForm.getByRole('button', { name: 'Save tool settings' }).click();
      const lightSaveResponse = await lightSaveResponsePromise;
      record(lightSaveResponse.status() === 303, 'Tool editor save did not pass in Light mode.');
      await page.waitForURL(url => url.pathname === '/admin/tools', { timeout: 15000 });
      await page.waitForLoadState('domcontentloaded');

      const oldSlug = await page.request.get(baseURL + '/tools/word-counter', { maxRedirects: 0 });
      record(oldSlug.status() === 301, 'Old public slug did not return a 301 redirect; status=' + oldSlug.status());
      record((oldSlug.headers()['location'] || '').includes('/tools/word-counter-ci-check'), '301 redirect target is incorrect.');

      // Exercise bulk disable and re-enable with CSRF and authenticated session.
      // Use the broad server-side search term already verified immediately
      // after the tool rename. The exact full-name query can be affected by
      // database collation/normalization differences across CI engines.
      await page.goto(baseURL + '/admin/tools?q=Word%20Counter', { waitUntil: 'domcontentloaded' });
      const selectableTool = page.locator('.tools-table tbody tr')
        .filter({ hasText: 'Word Counter CI QA' })
        .locator('[data-tool-select]').first();
      if (await selectableTool.count() !== 1) {
        throw new Error('Updated tool is not present in the server-side search results; URL=' + page.url()
          + '; rows=' + (await page.locator('.tools-table').innerText().catch(() => '(table unavailable)')).slice(0, 2500));
      }
      await selectableTool.check();
      await page.locator('#bulkAction').selectOption('disable');
      const bulkDisableResponsePromise = page.waitForResponse(response =>
        response.request().method() === 'POST'
        && new URL(response.url()).pathname === '/admin/tools/bulk', { timeout: 15000 });
      await page.locator('#bulkTools button[type="submit"]').click();
      const bulkDisableResponse = await bulkDisableResponsePromise;
      record(bulkDisableResponse.status() === 303, 'Bulk disable did not complete with HTTP 303.');
      await page.waitForURL(url => url.pathname === '/admin/tools' && !url.searchParams.has('status'), { timeout: 15000 });
      await page.waitForLoadState('domcontentloaded');
      // Change to the inactive view before asserting and selecting it for re-enablement.
      await page.locator('#toolStatus').selectOption('inactive');
      await page.getByRole('button', { name: 'Apply on server' }).click();
      await page.waitForLoadState('domcontentloaded');
      record(new URL(page.url()).searchParams.get('status') === 'inactive', 'Inactive status filter was not applied after bulk disable.');
      row = page.locator('.tools-table tbody tr').filter({ hasText: 'Word Counter CI QA' }).first();
      record((await row.locator('.status').textContent().catch(() => '')).trim() === 'Disabled', 'Bulk disable did not update tool status.');
      record(await row.locator('[data-tool-select]').count() === 1, 'Disabled tool is not visible under the inactive filter.');
      await row.locator('[data-tool-select]').check();
      await page.locator('#bulkAction').selectOption('enable');
      // Do not use a broad URL wait here: it can match the current inactive
      // catalogue URL before the bulk POST has completed.
      const bulkEnableResponsePromise = page.waitForResponse(response => {
        const request = response.request();
        return request.method() === 'POST'
          && new URL(response.url()).pathname === '/admin/tools/bulk';
      }, { timeout: 15000 });
      await page.locator('#bulkTools button[type="submit"]').click();
      const bulkEnableResponse = await bulkEnableResponsePromise;
      record(bulkEnableResponse.status() === 303,
        'Bulk enable request did not complete with the expected redirect; HTTP=' + bulkEnableResponse.status());
      await page.waitForURL(url => url.pathname === '/admin/tools'
        && url.searchParams.get('status') === 'inactive', { timeout: 15000 });
      await page.waitForLoadState('domcontentloaded');
      // The preserved inactive-only filter now correctly hides the re-enabled row.
      await page.locator('#toolStatus').selectOption('active');
      await page.getByRole('button', { name: 'Apply on server' }).click();
      await page.waitForURL(url => url.pathname === '/admin/tools'
        && url.searchParams.get('status') === 'active', { timeout: 15000 });
      await page.waitForLoadState('domcontentloaded');
      // Enabled tools can span multiple catalogue pages; locate the updated
      // row instead of assuming it remains on page one after the status filter.
      row = page.locator('.tools-table tbody tr').filter({ hasText: 'Word Counter CI QA' }).first();
      for (let pageIndex = 0; pageIndex < 10 && await row.count() === 0; pageIndex += 1) {
        const nextActivePage = page.locator('.tool-pagination a').filter({ hasText: 'Next' });
        if (await nextActivePage.count() === 0) break;
        await nextActivePage.click();
        await page.waitForLoadState('domcontentloaded');
        row = page.locator('.tools-table tbody tr').filter({ hasText: 'Word Counter CI QA' }).first();
      }
      record(await row.count() === 1, 'Re-enabled tool is not visible in the active catalogue pages.');
      record((await row.locator('.status').textContent().catch(() => '')).trim() === 'Active', 'Bulk enable did not restore tool status.');

      // Maintenance mode: guests receive a 503 while an active administrator can
      // browse the frontend and sees the CSP-safe maintenance notice.
      // Reuse the authenticated administrator page so maintenance settings and
      // frontend bypass are tested with the same live admin session/cookies.
      const maintenancePage = page;
      try {
        await maintenancePage.goto(baseURL + '/admin/maintenance-mode', { waitUntil: 'domcontentloaded' });
        if (!(await maintenancePage.locator('#maintenance_enabled').isChecked())) {
          await maintenancePage.locator('#maintenance_enabled').check();
          await maintenancePage.getByRole('button', { name: 'Save Settings' }).click();
          await maintenancePage.waitForURL('**/admin/maintenance-mode', { timeout: 15000 });
        }

        const guestMaintenanceContext = await browser.newContext();
        try {
          const guestMaintenanceResponse = await guestMaintenanceContext.request.get(baseURL + '/tools');
          record(guestMaintenanceResponse.status() === 503,
            'Guest visitor did not receive HTTP 503 while maintenance mode was enabled.');
          record(guestMaintenanceResponse.headers()['retry-after'] === '3600',
            'Guest maintenance response did not include Retry-After: 3600.');
          record((await guestMaintenanceResponse.text()).includes('We’ll Be Back Shortly'),
            'Guest visitor did not receive the maintenance screen.');
          const guestThemeAsset = await guestMaintenanceContext.request.get(baseURL + '/themes/aaf-default/assets/theme.css');
          record(guestThemeAsset.status() === 200, 'Theme assets were blocked during maintenance mode.');
          const guestAdminLogin = await guestMaintenanceContext.request.get(baseURL + '/admin/login');
          record(guestAdminLogin.status() === 200, 'Admin login route was blocked during maintenance mode.');
        } finally {
          await guestMaintenanceContext.close();
        }

        const adminFrontendResponse = await page.goto(baseURL + '/tools', { waitUntil: 'domcontentloaded' });
        record(!!adminFrontendResponse && adminFrontendResponse.status() === 200,
          'Authenticated administrator could not browse the frontend during maintenance mode.');
        const maintenanceNoticeText = await page.locator('.aaf-maintenance-admin-notice').innerText().catch(() => '');
        record(await page.locator('.aaf-maintenance-admin-notice').count() === 1
          && maintenanceNoticeText.includes('Maintenance Mode is active')
          && maintenanceNoticeText.includes('viewing the live site as Admin'),
          'Authenticated administrator did not see the maintenance status notice: ' + maintenanceNoticeText);
        const maintenanceSettingsLink = page.locator('.aaf-maintenance-admin-notice a');
        const maintenanceSettingsPath = await maintenanceSettingsLink.evaluate(link => new URL(link.href).pathname).catch(() => '');
        record(await maintenanceSettingsLink.count() === 1 && maintenanceSettingsPath === '/admin/maintenance-mode',
          'Maintenance notice is missing its admin maintenance settings link.');
        const noticeStyleNonce = await page.locator('.aaf-maintenance-admin-notice').evaluate(el => {
          const style = el.previousElementSibling;
          // Browsers intentionally hide nonce content attributes; read the DOM nonce property.
          return style && style.tagName === 'STYLE' ? style.nonce : '';
        });
        record(typeof noticeStyleNonce === 'string' && noticeStyleNonce.length > 0,
          'Admin maintenance notice styles are missing their CSP nonce.');
      } finally {
        // Always disable maintenance, even if a browser assertion or navigation throws.
        try {
          await maintenancePage.goto(baseURL + '/admin/maintenance-mode', { waitUntil: 'domcontentloaded' });
          if (await maintenancePage.locator('#maintenance_enabled').isChecked()) {
            await maintenancePage.locator('#maintenance_enabled').uncheck();
            await maintenancePage.getByRole('button', { name: 'Save Settings' }).click();
            await maintenancePage.waitForURL('**/admin/maintenance-mode', { timeout: 15000 });
          }
        } catch (cleanupError) {
          console.error('Maintenance-mode cleanup failed:', cleanupError);
        }
      }

      // Mobile Admin Tools page must fit viewport; table may scroll inside its own wrapper.
      await page.setViewportSize({ width: 360, height: 820 });
      await page.goto(baseURL + '/admin/tools', { waitUntil: 'domcontentloaded' });
      const adminOverflow = await page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth);
      record(!adminOverflow, 'Admin Tools page has horizontal viewport overflow at 360px.');
      const tableWrapper = page.locator('.tools-table-wrap');
      record(await tableWrapper.evaluate(el => el.scrollWidth >= el.clientWidth), 'Admin tools table wrapper is missing its responsive scroll container.');
      await row.locator('[data-modal-open]').click().catch(() => {});
      await page.close();
    }

    // Standard account authenticates successfully but cannot access admin routes.
    {
      const page = await browser.newPage();
      await page.goto(baseURL + '/login', { waitUntil: 'domcontentloaded' });
      await page.locator('#email').fill(userEmail);
      await page.locator('#password').fill(userPassword);
      await page.getByRole('button', { name: 'Sign in' }).first().click();
      await page.waitForURL('**/dashboard', { timeout: 15000 });
      const denied = await page.goto(baseURL + '/admin/tools', { waitUntil: 'domcontentloaded' });
      record(!!denied && denied.status() === 403, 'Standard user was not denied access to Admin Tools.');
      await page.close();
    }
  } finally {
    await browser.close();
  }

  if (failures.length) {
    for (const failure of failures) console.error('FAIL:', failure);
    process.exit(1);
  }

  console.log('Playwright passed: public /tools and category pages, responsive login/register, mobile/desktop navigation, accessibility preferences, Cloudflare widget token, Super Admin dashboard and Admin Tools workflows, mobile layout, anonymous 401, standard-user RBAC 403.');
})();
