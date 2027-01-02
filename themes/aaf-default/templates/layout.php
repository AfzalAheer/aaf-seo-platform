<?php

/**
 * themes/aaf-default/templates/layout.php component for the AAF platform.
 */

declare(strict_types=1);

/**
 * Resolve full SEO-friendly URL using APP_URL from .env.
 */
if (!function_exists('aaf_base_url')) {
    function aaf_base_url(string $path = ''): string
    {
        $appUrl = rtrim((string) (getenv('APP_URL') ?: ($_ENV['APP_URL'] ?? '')), '/');
        if ($appUrl === '') {
            $scheme = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') ? 'https' : 'http';
            $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
            $scriptDir = str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '')));
            $basePath = ($scriptDir === '/' || $scriptDir === '.') ? '' : $scriptDir;
            $appUrl = $scheme . '://' . $host . $basePath;
        }
        $cleanPath = '/' . ltrim($path, '/');
        return $path === '' ? $appUrl . '/' : $appUrl . $cleanPath;
    }
}

/**
 * Execute the aaf_default_layout operation.
 *
 * @return string
 */
function aaf_default_layout(string $title, string $content, string $description = '', array $schema = [], array $meta = []): string
{
    $globalSettings = is_array($GLOBALS['AAF_SITE_SETTINGS'] ?? null) ? $GLOBALS['AAF_SITE_SETTINGS'] : [];
    $globalMeta = [
        'site_name' => (string) ($globalSettings['site_name'] ?? ''),
        'email' => (string) ($globalSettings['email'] ?? ''),
        'copyright' => (string) ($globalSettings['copyright'] ?? ''),
        'keywords' => (string) ($globalSettings['keywords'] ?? ''),
        'google_analytics_id' => (string) ($globalSettings['google_analytics_id'] ?? ''),
        'force_https' => (string) ($globalSettings['force_https'] ?? '0'),
        'force_www' => (string) ($globalSettings['force_www'] ?? '0'),
        'social_links' => \App\Services\SiteSettingsRepository::socialLinks($globalSettings),
    ];
    $meta = array_merge($globalMeta, $meta);
    $siteName = trim((string) ($meta['site_name'] ?? '')) ?: 'AAF Platform';
    $titleText = htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $siteNameText = htmlspecialchars($siteName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $descriptionText = htmlspecialchars($description, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $csrfToken = htmlspecialchars((string) ($_SESSION['_aaf_csrf'] ?? ''), ENT_QUOTES, 'UTF-8');
    $year = date('Y');
    $baseUrl = \App\Services\SiteUrlPolicy::canonicalBaseUrl(
        aaf_base_url(),
        $globalSettings,
        (string) (getenv('APP_ENV') ?: ($_ENV['APP_ENV'] ?? 'local'))
    );
    $analyticsPingUrl = isset($GLOBALS['AAF_THEME_PREVIEW_SLUG']) ? '' : rtrim($baseUrl, '/') . '/analytics/ping';
    $themeProjectRoot = dirname(__DIR__, 3);
    $themeRoot = realpath($themeProjectRoot . '/themes');
    $activeThemeFile = $themeProjectRoot . '/storage/active-theme';
    $themeSlug = isset($GLOBALS['AAF_THEME_PREVIEW_SLUG']) ? (string) $GLOBALS['AAF_THEME_PREVIEW_SLUG'] : (is_file($activeThemeFile) ? trim((string) file_get_contents($activeThemeFile)) : 'aaf-default');
    $themeDirectory = preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $themeSlug) ? realpath($themeProjectRoot . '/themes/' . $themeSlug) : false;
    if ($themeRoot === false || $themeDirectory === false
        || !str_starts_with($themeDirectory, rtrim($themeRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) {
        $themeSlug = 'aaf-default';
        $themeDirectory = realpath($themeProjectRoot . '/themes/aaf-default');
    }
    $themeManifestPath = $themeDirectory !== false ? $themeDirectory . '/theme.json' : '';
    $themeManifest = $themeManifestPath !== '' && is_file($themeManifestPath) ? json_decode((string) file_get_contents($themeManifestPath), true) : [];
    $themeManifest = is_array($themeManifest) ? $themeManifest : [];
    $themeCopyright = trim((string) ($themeManifest['copyright'] ?? ''));
    $themeSettingsPath = ($themeDirectory ?: $themeProjectRoot . '/themes/aaf-default') . '/theme-settings.json';
    $themeSettings = is_file($themeSettingsPath) ? json_decode((string) file_get_contents($themeSettingsPath), true) : [];
    $themeSettings = is_array($themeSettings) ? (new \AAF\Theme\ThemeManager($themeProjectRoot . '/themes', $themeProjectRoot . '/storage/theme-backups'))->sanitizeSettings($themeSettings) : [];
    $themeNonce = htmlspecialchars((string) ($_SERVER['AAF_CSP_NONCE'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    $themePreviewListenerScript = <<<'JS'
(function () {
    'use strict';
    function safeAsset(value) {
        const url = String(value || '').trim();
        return /^\/(?!\/)/.test(url) || /^https:\/\//i.test(url) || /^data:image\/(png|jpeg|webp|gif);base64,/i.test(url);
    }
    function safeLogoFragment(markup) {
        const parsed = new DOMParser().parseFromString(String(markup || ''), 'text/html');
        const allowed = new Set(['STRONG', 'EM', 'B', 'I', 'SPAN', 'BR']);
        function copy(node, parent) {
            if (node.nodeType === Node.TEXT_NODE) {
                parent.appendChild(document.createTextNode(node.nodeValue || ''));
                return;
            }
            if (node.nodeType !== Node.ELEMENT_NODE || ['SCRIPT', 'STYLE', 'IFRAME', 'SVG', 'OBJECT'].includes(node.tagName)) return;
            if (allowed.has(node.tagName)) {
                const element = document.createElement(node.tagName.toLowerCase());
                node.childNodes.forEach(function (child) { copy(child, element); });
                parent.appendChild(element);
                return;
            }
            node.childNodes.forEach(function (child) { copy(child, parent); });
        }
        const fragment = document.createDocumentFragment();
        parsed.body.childNodes.forEach(function (node) { copy(node, fragment); });
        return fragment;
    }
    const previewStyleNonce = document.currentScript ? document.currentScript.nonce : '';
    const previewDraftStyle = document.createElement('style');
    previewDraftStyle.id = 'aaf-theme-preview-draft-styles';
    if (previewStyleNonce) previewDraftStyle.setAttribute('nonce', previewStyleNonce);
    document.head.appendChild(previewDraftStyle);
    const previewSettingKeys = [
        'brand_color', 'secondary_color', 'widget_title_color', 'footer_color_start', 'footer_color_end',
        'logo_mode', 'logo', 'logo_text', 'logo_html', 'favicon', 'sidebar_position', 'direction', 'mode',
        'show_language_switcher', 'show_home_search', 'show_sidebar_search', 'show_browse_more',
        'about_us', 'custom_css', 'popular_tools', 'footer_tools'
    ];
    function boundedString(value, maxLength) {
        return typeof value === 'string' && value.length <= maxLength;
    }
    function validTool(item, footer) {
        if (!item || typeof item !== 'object' || Array.isArray(item)) return false;
        const keys = Object.keys(item).sort().join(',');
        const expected = footer ? 'name,slug,unavailable' : 'description,icon,name,slug,unavailable';
        return keys === expected
            && boundedString(item.slug, 80) && /^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(item.slug)
            && boundedString(item.name, 120)
            && typeof item.unavailable === 'boolean'
            && (footer || (boundedString(item.icon, 40) && boundedString(item.description, 500)));
    }
    function validPreviewSettings(settings) {
        if (!settings || typeof settings !== 'object' || Array.isArray(settings)) return false;
        if (Object.keys(settings).sort().join(',') !== previewSettingKeys.slice().sort().join(',')) return false;
        const stringLimits = {
            logo: 3000000, logo_text: 80, logo_html: 500, favicon: 3000000,
            about_us: 3000, custom_css: 20000,
            brand_color: 7, secondary_color: 7, widget_title_color: 7,
            footer_color_start: 7, footer_color_end: 7
        };
        for (const key of Object.keys(stringLimits)) if (!boundedString(settings[key], stringLimits[key])) return false;
        for (const key of ['brand_color', 'secondary_color', 'widget_title_color', 'footer_color_start', 'footer_color_end']) {
            if (!/^#[0-9a-f]{6}$/i.test(settings[key])) return false;
        }
        if (!['image', 'text', 'html'].includes(settings.logo_mode)
            || !['left', 'right'].includes(settings.sidebar_position)
            || !['ltr', 'rtl'].includes(settings.direction)
            || !['light', 'dark'].includes(settings.mode)) return false;
        for (const key of ['show_language_switcher', 'show_home_search', 'show_sidebar_search', 'show_browse_more']) {
            if (typeof settings[key] !== 'boolean') return false;
        }
        if (/<\\/?style|@import|expression\\s*\\(|javascript\\s*:|behavior\\s*:|url\\s*\\(/i.test(settings.custom_css)) return false;
        return Array.isArray(settings.popular_tools) && settings.popular_tools.length <= 20
            && settings.popular_tools.every(function (item) { return validTool(item, false); })
            && Array.isArray(settings.footer_tools) && settings.footer_tools.length <= 5
            && settings.footer_tools.every(function (item) { return validTool(item, true); });
    }
    window.addEventListener('message', function (event) {
        // The iframe is intentionally sandboxed without allow-same-origin. Its
        // origin is opaque, so authenticate the sender by its WindowProxy identity.
        if (event.source !== window.parent || !event.data || typeof event.data !== 'object'
            || event.data.type !== 'AAF_THEME_PREVIEW_DRAFT' || event.data.version !== 1
            || !Number.isSafeInteger(event.data.requestId) || !validPreviewSettings(event.data.settings)) {
            if (event.source === window.parent && event.data && event.data.type === 'AAF_THEME_PREVIEW_DRAFT'
                && Number.isSafeInteger(event.data.requestId)) {
                window.parent.postMessage({type: 'AAF_THEME_PREVIEW_ACK', version: 1, requestId: event.data.requestId, accepted: false}, '*');
            }
            return;
        }
        const settings = event.data.settings;
        const root = document.documentElement;
        const colors = {
            brand_color: ['--brand', '--brand-strong', '--color-primary', '--color-primary-hover'],
            secondary_color: ['--color-accent'],
            widget_title_color: ['--widget-title'],
            footer_color_start: ['--footer-start'],
            footer_color_end: ['--footer-end']
        };
        const draftDeclarations = [];
        Object.keys(colors).forEach(function (key) {
            const value = String(settings[key] || '');
            if (/^#[0-9a-f]{6}$/i.test(value)) colors[key].forEach(function (token) { draftDeclarations.push(token + ':' + value); });
        });
        previewDraftStyle.textContent = draftDeclarations.length ? ':root{' + draftDeclarations.join(';') + '}' : '';
        if (['light', 'dark'].includes(settings.mode)) root.dataset.theme = settings.mode;
        if (['ltr', 'rtl'].includes(settings.direction)) root.dir = settings.direction;
        const shell = document.querySelector('.site-layout-shell');
        if (shell && ['left', 'right'].includes(settings.sidebar_position)) {
            shell.classList.remove('sidebar-left', 'sidebar-right');
            shell.classList.add('sidebar-' + settings.sidebar_position);
        }
        const visibility = [
            ['.site-sidebar-search', settings.show_sidebar_search],
            ['.aaf-language-switcher', settings.show_language_switcher],
            ['.hero-search-wrap', settings.show_home_search]
        ];
        visibility.forEach(function (entry) {
            document.querySelectorAll(entry[0]).forEach(function (element) { element.hidden = !entry[1]; });
        });
        if (typeof settings.show_browse_more === 'boolean') {
            document.querySelectorAll('a').forEach(function (link) {
                const label = (link.textContent || '').trim();
                if (label.includes('Browse the full catalog') || label.includes('View all tools')) link.hidden = !settings.show_browse_more;
            });
        }
        const brand = document.querySelector('.brand');
        if (brand) {
            brand.replaceChildren();
            if (settings.logo_mode === 'image' && safeAsset(settings.logo)) {
                const image = document.createElement('img');
                image.src = settings.logo;
                image.alt = 'Site logo';
                image.className = 'theme-preview-logo';
                brand.appendChild(image);
            } else if (settings.logo_mode === 'html') {
                brand.appendChild(safeLogoFragment(settings.logo_html));
            } else {
                const text = document.createElement('span');
                text.textContent = String(settings.logo_text || 'AAF');
                brand.appendChild(text);
            }
        }
        const faviconUrl = String(settings.favicon || '');
        if (safeAsset(faviconUrl)) {
            let icon = document.querySelector('link[rel~="icon"]');
            if (!icon) {
                icon = document.createElement('link');
                icon.rel = 'icon';
                document.head.appendChild(icon);
            }
            icon.href = faviconUrl;
        }
        const about = document.querySelector('[data-theme-about]');
        if (about) about.textContent = String(settings.about_us || 'Fast, private, accessible online utilities for modern teams.');

        // Mirror the server-side custom CSS rejection rules before applying draft CSS.
        // The preview remains sandboxed; CSS cannot introduce imports, scripts or remote URLs.
        const customCss = String(settings.custom_css || '');
        const safeCustomCss = customCss.length <= 20000
            && !/<\/?style|@import|expression\s*\(|javascript\s*:|behavior\s*:|url\s*\(/i.test(customCss)
            ? customCss : '';
        previewDraftStyle.textContent = (draftDeclarations.length ? ':root{' + draftDeclarations.join(';') + '}' : '')
            + safeCustomCss;

        const allToolsLink = document.querySelector('a[href$="/tools"]');
        const toolsBase = allToolsLink ? allToolsLink.href.replace(/\/tools\/?$/, '') : '';
        const safeSlug = function (item) {
            const slug = String(item && item.slug || '').toLowerCase();
            return /^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(slug) ? slug : '';
        };
        const productNav = document.querySelector('footer nav[aria-label="Product navigation"]');
        if (productNav) {
            productNav.querySelectorAll('[data-theme-preview-footer-tool]').forEach(function (node) { node.remove(); });
            (Array.isArray(settings.footer_tools) ? settings.footer_tools : []).slice(0, 5).forEach(function (item) {
                const slug = safeSlug(item);
                if (!slug || item.unavailable || !toolsBase) return;
                const paragraph = document.createElement('p');
                paragraph.setAttribute('data-theme-preview-footer-tool', '');
                const link = document.createElement('a');
                link.href = toolsBase + '/tools/' + encodeURIComponent(slug);
                link.textContent = String(item.name || slug);
                paragraph.appendChild(link);
                productNav.appendChild(paragraph);
            });
        }
        const toolGrid = document.querySelector('.tool-grid');
        if (toolGrid && Array.isArray(settings.popular_tools)) {
            toolGrid.replaceChildren();
            settings.popular_tools.slice(0, 20).forEach(function (item) {
                const slug = safeSlug(item);
                if (!slug || item.unavailable || !toolsBase) return;
                const name = String(item.name || slug);
                const article = document.createElement('article');
                article.className = 'tool-card';
                const icon = document.createElement('div');
                icon.className = 'tool-icon';
                icon.setAttribute('aria-hidden', 'true');
                icon.textContent = String(item.icon || 'TOOL');
                const heading = document.createElement('h3');
                const headingLink = document.createElement('a');
                headingLink.href = toolsBase + '/tools/' + encodeURIComponent(slug);
                headingLink.textContent = name;
                heading.appendChild(headingLink);
                const description = document.createElement('p');
                description.textContent = String(item.description || ('Open ' + name + ' and start working.'));
                const openLink = document.createElement('a');
                openLink.className = 'text-link';
                openLink.href = toolsBase + '/tools/' + encodeURIComponent(slug);
                openLink.textContent = 'Open tool →';
                article.append(icon, heading, description, openLink);
                toolGrid.appendChild(article);
            });
            if (!toolGrid.children.length) {
                const empty = document.createElement('p');
                empty.className = 'empty-state';
                empty.textContent = 'Your selected popular tools are not currently available.';
                toolGrid.appendChild(empty);
            }
        }
        window.parent.postMessage({type: 'AAF_THEME_PREVIEW_ACK', version: 1, requestId: event.data.requestId, accepted: true}, '*');
    });
})();
JS;
    $themePreviewListenerMarkup = '<script nonce="' . $themeNonce . '">' . $themePreviewListenerScript . '</script>';

    $themeStyleMarkup = '<style nonce="' . $themeNonce . '">:root{--brand:' . $themeSettings['brand_color'] . ';--brand-strong:' . $themeSettings['secondary_color'] . ';--color-primary:' . $themeSettings['brand_color'] . ';--color-primary-hover:' . $themeSettings['secondary_color'] . ';--color-accent:' . $themeSettings['secondary_color'] . ';--widget-title:' . $themeSettings['widget_title_color'] . '} .site-footer{background:linear-gradient(120deg,' . $themeSettings['footer_color_start'] . ',' . $themeSettings['footer_color_end'] . ')}</style>';
    if ($themeSettings['custom_css'] !== '') $themeStyleMarkup .= '<style nonce="' . $themeNonce . '">' . $themeSettings['custom_css'] . '</style>';
    $themeFaviconMarkup = $themeSettings['favicon'] ? '<link rel="icon" href="' . htmlspecialchars($themeSettings['favicon'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">' : '';
    $themeLogoText = htmlspecialchars(($themeSettings['logo_text'] ?: $siteName), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $themeLogoMarkup = ($themeSettings['logo_mode'] === 'image' && $themeSettings['logo'])
        ? '<img src="' . htmlspecialchars($themeSettings['logo'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" alt="' . $themeLogoText . '" style="max-height:42px;max-width:190px">'
        : (($themeSettings['logo_mode'] === 'html' && $themeSettings['logo_html'] !== '') ? $themeSettings['logo_html'] : $themeLogoText);
    $themeAboutText = trim($themeSettings['about_us']);
    $themeAboutMarkup = '<div data-theme-about>' . ($themeAboutText !== '' ? '<p>' . nl2br(htmlspecialchars($themeAboutText, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) . '</p>' : '<p>Fast, private, accessible online utilities for modern teams.</p>') . '</div>';
    $themeHtmlAttributes = 'lang="en" dir="' . $themeSettings['direction'] . '" data-theme="' . $themeSettings['mode'] . '"';
    $themeFooterToolsMarkup = '';
    foreach ($themeSettings['footer_tools'] as $footerTool) {
        $footerLabel = htmlspecialchars(ucwords(str_replace('-', ' ', $footerTool)), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $themeFooterToolsMarkup .= '<p><a href="' . $baseUrl . '/tools/' . rawurlencode($footerTool) . '">' . $footerLabel . '</a></p>';
    }

    $themeSidebarClass = $themeSettings['sidebar_position'] === 'right' ? 'sidebar-right' : 'sidebar-left';
    $themeSidebarSearchMarkup = $themeSettings['show_sidebar_search']
        ? '<form class="site-sidebar-search" action="' . $baseUrl . '/search" method="get" role="search"><label class="sr-only" for="sidebar-tool-search">Search tools</label><input id="sidebar-tool-search" data-live-tool-search type="search" name="q" placeholder="Search tools…" autocomplete="off"><button type="submit" aria-label="Search tools">⌕</button></form>'
        : '';
    $themeStyleMarkup .= '<style nonce="' . $themeNonce . '">'
        . '.site-layout-shell{display:grid;grid-template-columns:250px minmax(0,1fr);gap:24px;max-width:1480px;margin:0 auto;padding:0 22px;align-items:start}.site-layout-shell.sidebar-right{grid-template-columns:minmax(0,1fr) 250px}.site-layout-shell.sidebar-right .site-sidebar{grid-column:2;grid-row:1}.site-layout-shell.sidebar-right #main{grid-column:1;grid-row:1}.site-layout-shell #main{min-width:0}.site-sidebar{position:sticky;top:18px;min-width:0}.site-sidebar-card{padding:18px;border:1px solid var(--border,#dbe5e1);border-radius:18px;background:var(--surface,#fff);box-shadow:0 12px 28px rgba(15,23,42,.06)}.site-sidebar-card h2{margin:0 0 14px;font-size:16px;color:var(--widget-title,var(--text,#173b35))}.site-sidebar-links{display:grid;gap:7px;margin-top:14px}.site-sidebar-links a{display:flex;align-items:center;min-height:40px;padding:8px 10px;border:1px solid transparent;border-radius:11px;color:var(--text,#173b35);text-decoration:none;font-weight:600;font-size:13px}.site-sidebar-links a:hover{border-color:var(--border,#dbe5e1);background:var(--surface-alt,#f4f8f6)}.site-sidebar-search{display:flex;gap:6px}.site-sidebar-search input{min-width:0;width:100%;height:42px;padding:0 11px;border:1px solid var(--border,#dbe5e1);border-radius:11px;background:var(--surface,#fff);color:var(--text,#173b35)}.site-sidebar-search button{width:42px;flex:0 0 42px;border:0;border-radius:11px;background:var(--brand,#10b981);color:#fff;font-size:21px;cursor:pointer}.site-layout-shell #main .container{max-width:100%}@media(max-width:980px){.site-layout-shell,.site-layout-shell.sidebar-right{display:flex;flex-direction:column;gap:16px;padding:0 16px}.site-sidebar{position:static;width:100%;order:0}.site-layout-shell #main{order:1;width:100%}.site-sidebar-card{padding:14px}.site-layout-shell #main .container{padding-left:0;padding-right:0}}'
        . '</style>';


    $themeLanguageMarkup = '';
    if ($themeSettings['show_language_switcher']) {
        $localeListUrl = json_encode($baseUrl . '/api/locales', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        $localeMessagesUrl = json_encode($baseUrl . '/api/locale', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        $themeLanguageScript = '(function(){var select=document.getElementById("aaf-language-switcher");if(!select)return;var listUrl=' . $localeListUrl . ',messageUrl=' . $localeMessagesUrl . ';var saved="en";try{saved=localStorage.getItem("aaf-locale")||"en";}catch(e){}function apply(locale){fetch(messageUrl+"?locale="+encodeURIComponent(locale),{headers:{"Accept":"application/json"}}).then(function(response){if(!response.ok)throw new Error("Locale request failed");return response.json();}).then(function(payload){var messages=payload.messages||{};document.documentElement.lang=locale;document.querySelectorAll("[data-i18n]").forEach(function(node){var key=node.getAttribute("data-i18n"),value=messages[key];if(typeof value!=="string")return;if(node.hasAttribute("data-i18n-attr"))node.setAttribute(node.getAttribute("data-i18n-attr"),value);else node.textContent=value;});try{localStorage.setItem("aaf-locale",locale);}catch(e){}}).catch(function(){});}fetch(listUrl,{headers:{"Accept":"application/json"}}).then(function(response){if(!response.ok)throw new Error("Locale list unavailable");return response.json();}).then(function(payload){var locales=Array.isArray(payload.locales)?payload.locales:[];if(!locales.length)locales=["en"];select.innerHTML="";locales.forEach(function(locale){var option=document.createElement("option");option.value=locale;option.textContent=locale.toUpperCase();select.appendChild(option);});if(!locales.includes(saved))saved=locales[0];select.value=saved;apply(saved);select.addEventListener("change",function(){apply(select.value);});}).catch(function(){select.innerHTML="<option value=\\"en\\">EN</option>";});})();';
        $themeLanguageMarkup = '<label class="aaf-language-switcher"><span class="sr-only">Language</span><select id="aaf-language-switcher" aria-label="Language"><option value="en">EN</option></select></label>'
            . '<script nonce="' . $themeNonce . '">' . $themeLanguageScript . '</script>';
        $themeStyleMarkup .= '<style nonce="' . $themeNonce . '">.aaf-language-switcher select{min-height:38px;max-width:105px;padding:0 .65rem;border:1px solid var(--border,#dbe5e1);border-radius:11px;background:var(--surface,#fff);color:var(--text,#173b35);font:600 12px/1.2 system-ui,sans-serif}</style>';
    }

    $copyright = trim((string) ($meta['copyright'] ?? '')) ?: $themeCopyright;
    $copyrightText = htmlspecialchars($copyright !== '' ? $copyright : '© ' . $year . ' ' . $siteName . '. Built for accessible productivity.', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $contactEmail = trim((string) ($meta['email'] ?? ''));
    $contactEmailHtml = filter_var($contactEmail, FILTER_VALIDATE_EMAIL) !== false
        ? '<p><a href="mailto:' . htmlspecialchars($contactEmail, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">' . htmlspecialchars($contactEmail, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</a></p>'
        : '';
    $socialLinks = is_array($meta['social_links'] ?? null) ? $meta['social_links'] : [];
    $socialLabels = ['facebook' => 'Facebook', 'x' => 'X', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'linkedin' => 'LinkedIn', 'github' => 'GitHub'];
    $socialLinksHtml = '';
    $socialSchema = [];
    foreach ($socialLabels as $network => $label) {
        $url = trim((string) ($socialLinks[$network] ?? ''));
        if ($url !== '' && filter_var($url, FILTER_VALIDATE_URL) !== false
            && strtolower((string) parse_url($url, PHP_URL_SCHEME)) === 'https') {
            $safeUrl = htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $socialLinksHtml .= '<a href="' . $safeUrl . '" rel="me noopener noreferrer" target="_blank">' . $label . '</a>';
            $socialSchema[] = $url;
        }
    }
    $analyticsId = trim((string) ($meta['google_analytics_id'] ?? ''));
    $analyticsNonce = htmlspecialchars((string) ($_SERVER['AAF_CSP_NONCE'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $analyticsMarkup = preg_match('/^(G-[A-Z0-9]{4,20}|GT-[A-Z0-9]{4,20}|UA-[0-9]{4,}-[0-9]+)$/i', $analyticsId) === 1
        ? '<script async src="https://www.googletagmanager.com/gtag/js?id=' . rawurlencode($analyticsId) . '"></script><script nonce="' . $analyticsNonce . '">window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag("js",new Date());gtag("config",' . json_encode($analyticsId, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ');</script>'
        : '';

    $maintenanceNoticeMarkup = '';
    if (($GLOBALS['AAF_MAINTENANCE_MODE_ADMIN_NOTICE'] ?? false) === true) {
        $maintenanceNonce = htmlspecialchars((string) ($_SERVER['AAF_CSP_NONCE'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $maintenanceHref = htmlspecialchars($baseUrl . '/admin/maintenance-mode', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $maintenanceNoticeMarkup = '<style nonce="' . $maintenanceNonce . '">.aaf-maintenance-admin-notice{display:flex;align-items:center;justify-content:center;gap:.55rem;padding:.7rem 1rem;background:#fff7d6;color:#633f08;border-bottom:1px solid #f0d58a;font:600 13px/1.5 system-ui,sans-serif;text-align:center}.aaf-maintenance-admin-notice a{color:inherit;font-weight:800;text-decoration:underline;text-underline-offset:2px}@media(max-width:520px){.aaf-maintenance-admin-notice{align-items:flex-start;flex-direction:column;gap:.2rem}}</style>'
            . '<div class="aaf-maintenance-admin-notice" role="status" aria-live="polite"><span>⚠️ Maintenance Mode is active — Visitors see the maintenance page, while you are viewing the live site as Admin.</span><a href="' . $maintenanceHref . '">Manage Maintenance</a></div>';
    }

    // Public ad-block notice: the probe is evaluated locally and never sends a request.
    $adblockSettings = \App\Services\AdblockNoticeSettings::read(dirname(__DIR__, 3));
    $adblockNoticeMarkup = '';
    if ($adblockSettings['enabled']) {
        $noticeHtml = htmlspecialchars($adblockSettings['notice'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $noticeNonce = htmlspecialchars((string) ($_SERVER['AAF_CSP_NONCE'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $adblockNoticeMarkup = '<style nonce="' . $noticeNonce . '">.aaf-adblock-probe{position:absolute;left:-10000px;top:0;width:10px;height:10px;overflow:hidden;opacity:0;pointer-events:none}.adblock-notice{margin:1rem auto;max-width:1200px;padding:1rem 1.25rem;border:1px solid #d6a64b;border-radius:14px;background:#fff8e7;color:#513b12;display:flex;gap:1rem;align-items:center;justify-content:space-between}.adblock-notice p{margin:0;line-height:1.55}.adblock-notice button{flex:0 0 auto;border:1px solid currentColor;border-radius:9px;padding:.55rem .85rem;background:transparent;color:inherit;font:inherit;cursor:pointer}.adblock-notice[hidden]{display:none!important}@media(max-width:600px){.adblock-notice{margin:.75rem 1rem;align-items:flex-start;flex-direction:column}}</style>'
            . '<div id="aaf-adblock-notice" class="adblock-notice" role="status" aria-live="polite" hidden><p>' . $noticeHtml . '</p><button type="button" id="aaf-adblock-dismiss">Dismiss</button></div>'
            . '<div id="aaf-adblock-probe" class="aaf-adblock-probe adsbox ad-banner ad-unit ad-placement" data-ad-slot="local-check" aria-hidden="true">Advertisement</div>'
            . '<script nonce="' . $noticeNonce . '">(function(){'
            . 'var notice=document.getElementById("aaf-adblock-notice"),probe=document.getElementById("aaf-adblock-probe"),dismiss=document.getElementById("aaf-adblock-dismiss"),key="aaf-adblock-dismissed-v1";'
            . 'if(!notice||!dismiss)return;var dismissed=false;try{dismissed=window.sessionStorage.getItem(key)==="1";}catch(e){}'
            . 'dismiss.addEventListener("click",function(){notice.hidden=true;try{window.sessionStorage.setItem(key,"1");}catch(e){}});'
            . 'if(dismissed)return;window.requestAnimationFrame(function(){window.requestAnimationFrame(function(){'
            . 'if(!probe){notice.hidden=false;return;}var style=window.getComputedStyle(probe);'
            . 'var blocked=probe.offsetWidth===0||probe.offsetHeight===0||style.display==="none"||style.visibility==="hidden"||style.contentVisibility==="hidden";'
            . 'if(blocked){notice.hidden=false;}'
            . '});});})();</script>';
    }

    // Build clean canonical URL for current page
    $reqPath = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    $basePath = (string) parse_url($baseUrl, PHP_URL_PATH);
    if ($basePath !== '' && $basePath !== '/' && str_starts_with($reqPath, $basePath)) {
        $reqPath = substr($reqPath, strlen($basePath));
    }
    $canonicalPath = trim((string) ($meta['canonical_url'] ?? ''));
    if ($canonicalPath !== '' && str_starts_with($canonicalPath, '/') && !str_starts_with($canonicalPath, '//')) {
        $canonicalRaw = $baseUrl . $canonicalPath;
    } else {
        $canonicalRaw = $baseUrl . '/' . ltrim($reqPath, '/');
    }
    $canonicalUrl = htmlspecialchars($canonicalRaw, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $keywords = trim((string) ($meta['keywords'] ?? ''));
    $keywordsTag = $keywords !== ''
        ? '<meta name="keywords" content="' . htmlspecialchars($keywords, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">'
        : '';
    $ogTitle = htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $ogDescription = $descriptionText;

    $schemaJson = $schema === [] ? '' : '<script type="application/ld+json">' . json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . '</script>';
    $organization = [
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        'name' => $siteName,
        'url' => $baseUrl . '/',
        'logo' => $baseUrl . '/themes/' . $themeSlug . '/assets/logo.svg',
    ];
    if ($socialSchema !== []) {
        $organization['sameAs'] = $socialSchema;
    }
    $orgSchema = json_encode($organization, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

    // Automatically prefix all root-relative href="/..." and action="/..." inside $content with $baseUrl
    $content = preg_replace_callback(
        '/\b(href|action|src)="\/([^"]*)"/i',
        static fn(array $m): string => $m[1] . '="' . $baseUrl . '/' . $m[2] . '"',
        $content
    ) ?? $content;

    return <<<HTML
<!doctype html>
<html $themeHtmlAttributes>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="$csrfToken">
  <meta name="aaf-analytics-ping" content="$analyticsPingUrl">
  <meta name="description" content="$descriptionText">\n  $keywordsTag\n  <meta property="og:title" content="$ogTitle">\n  <meta property="og:description" content="$ogDescription">\n  <meta property="og:url" content="$canonicalUrl">
  <meta property="og:site_name" content="$siteNameText">
  <meta property="og:type" content="website">
  <meta name="twitter:card" content="summary">
  <meta name="twitter:title" content="$ogTitle">
  <meta name="twitter:description" content="$ogDescription">
  <meta name="theme-color" content="#166534">
  <title>$titleText · $siteNameText</title>
  <link rel="canonical" href="$canonicalUrl">\n  $themeFaviconMarkup\n  $themeStyleMarkup
  <link rel="stylesheet" href="$baseUrl/themes/$themeSlug/assets/theme.css">
  <script type="application/ld+json">$orgSchema</script>
  $schemaJson
  $analyticsMarkup
  <script src="$baseUrl/themes/$themeSlug/assets/theme.js" defer></script>
</head>
<body>
  $maintenanceNoticeMarkup
  <a class="skip-link" href="#main">Skip to main content</a>
  <header class="site-header">
    <div class="container header-inner">
      <a class="brand" href="$baseUrl/" aria-label="$siteNameText home">$themeLogoMarkup</a>
      <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="primary-nav" aria-label="Open navigation">☰</button>
      <div class="header-actions">
        $themeLanguageMarkup
        <button class="icon-button hide-mobile" type="button" data-theme-action="dark" aria-pressed="false" aria-label="Toggle dark mode">◐</button>
        <a class="button hide-mobile" href="$baseUrl/register" data-i18n="nav.create_account">Create account</a>
      </div>
    </div>
  </header>

  <div class="mobile-navigation-layer">
    <div class="drawer-overlay" aria-hidden="true"></div>
    <nav id="primary-nav" class="primary-nav" aria-label="Primary navigation" aria-hidden="true">
      <a href="$baseUrl/tools" data-i18n="nav.tools">Tools</a>
      <a href="$baseUrl/search" data-i18n="nav.search">Search</a>
      <a href="$baseUrl/category/seo" data-i18n="nav.categories">Categories</a>
      <a href="$baseUrl/blog" data-i18n="nav.blog">Blog</a>
      <a href="$baseUrl/dashboard" data-i18n="nav.dashboard">Dashboard</a>
      <a href="$baseUrl/login" data-i18n="nav.sign_in">Sign in</a>
    </nav>
  </div>

  <aside class="utility-bar" aria-label="Accessibility settings">
    <div class="container utility-inner">
      <button type="button" data-theme-action="contrast" aria-pressed="false">High contrast</button>
      <button type="button" data-theme-action="font" aria-pressed="false">Large text</button>
      <button type="button" data-theme-action="motion" aria-pressed="false">Reduce motion</button>
      <button type="button" data-theme-action="rtl" aria-pressed="false">RTL layout</button>
    </div>
  </aside>

  $adblockNoticeMarkup

  <div class="site-layout-shell $themeSidebarClass">
    <aside class="site-sidebar" aria-label="Tool navigation">
      <section class="site-sidebar-card">
        <h2 data-i18n="sidebar.explore_tools">Explore tools</h2>
        $themeSidebarSearchMarkup
        <nav class="site-sidebar-links" aria-label="Tool categories">
          <a href="$baseUrl/tools" data-i18n="sidebar.all_tools">All tools</a>
          <a href="$baseUrl/category/seo" data-i18n="sidebar.seo_tools">SEO tools</a>
          <a href="$baseUrl/category/text" data-i18n="sidebar.text_tools">Text tools</a>
          <a href="$baseUrl/category/image" data-i18n="sidebar.image_tools">Image tools</a>
          <a href="$baseUrl/category/developer" data-i18n="sidebar.developer_tools">Developer tools</a>
          <a href="$baseUrl/category/calculator" data-i18n="sidebar.calculator_tools">Calculators</a>
        </nav>
      </section>
    </aside>
    <main id="main" tabindex="-1">
      $content
    </main>
  </div>

  <aside class="ad-zone container" aria-label="Advertisement">
    <span>Advertisement · Zone 1</span>
  </aside>

  <footer class="site-footer">
    <div class="container">
      <div class="footer-grid">
        <section>
          <strong>$siteNameText</strong>
          $themeAboutMarkup
          $contactEmailHtml
        </section>
        <nav aria-label="Product navigation">
          <strong>Product</strong>
          <p><a href="$baseUrl/tools">All tools</a></p>
          <p><a href="$baseUrl/search">Site search</a></p>
          <p><a href="$baseUrl/category/seo">SEO tools</a></p>
          <p><a href="$baseUrl/blog">Journal</a></p>
          $themeFooterToolsMarkup
        </nav>
        <nav aria-label="Company navigation">
          <strong>Company</strong>
          <p><a href="$baseUrl/privacy">Privacy</a></p>
          <p><a href="$baseUrl/terms">Terms</a></p>
          <p><a href="$baseUrl/contact">Contact</a></p>
        </nav>
      </div>
      <nav class="footer-social-links" aria-label="Social media">$socialLinksHtml</nav>
      <div class="footer-bottom">$copyrightText</div>
    </div>
  </footer>
  <div class="toast-stack" aria-live="polite"></div>
$themePreviewListenerMarkup
</body>
</html>
HTML;
}
