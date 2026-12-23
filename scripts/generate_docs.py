#!/usr/bin/env python3
from pathlib import Path
from html import escape

ROOT = Path(__file__).resolve().parents[1] / "docs"

PAGES = {
    "index.html": ("Documentation Home", "Offline product, operations, extension, and API documentation."),
    "installation.html": ("Installation", "Deploy AAF securely and reproducibly."),
    "admin-guide.html": ("Administrator Guide", "Operate users, content, tools, themes, addons, and platform settings."),
    "developer-api.html": ("Developer API", "Architecture, tool contracts, routing, database, and extension points."),
    "addons-development.html": ("Addons Development", "Build, package, install, activate, and roll back addons."),
    "theme-development.html": ("Theme Development", "Build templates, assets, manifests, and overrideable themes."),
    "rest-api.html": ("REST API", "HTTP endpoints, request shapes, responses, and authentication."),
    "changelog.html": ("Changelog", "Release history and upgrade notes."),
    "security-audit-report.html": ("Security Audit Report", "Controls, findings, validation, and operational recommendations."),
}

PAGE_SECTIONS = {
    "index.html": [
        ("overview", "Overview", "AAF combines a tool engine, administrative control panel, theme system, addon framework, SEO utilities, advertising, and a blog CMS."),
        ("audience", "Documentation map", "Choose a guide based on whether you operate, extend, integrate, or deploy the platform."),
        ("quick-start", "Quick start", "Configure the environment, migrate the database, serve public/, and complete installation."),
    ],
    "installation.html": [
        ("prerequisites", "Prerequisites", "Verify PHP, database, web-server, filesystem, and optional media/archive capabilities before deployment."),
        ("prepare", "Prepare the release", "Place application files outside the public document root and expose only public/."),
        ("configure", "Configure environment", "Copy .env.example to .env and set application URL, database, and secret values."),
        ("migrate", "Run migrations", "Run migrations using a deployment identity with the required database privileges."),
        ("install", "Complete installer", "Open /install on a fresh installation and verify storage/install.lock."),
        ("web-server", "Web server", "Configure Apache or Nginx to route front-controller requests to public/index.php."),
        ("upgrade", "Upgrade procedure", "Back up SQL and writable application state, deploy, migrate, and smoke-test."),
    ],
    "admin-guide.html": [
        ("dashboard", "Dashboard", "Begin each administrative session by checking system health and recent operational activity."),
        ("users", "Users and roles", "Create accounts, assign roles, and review privileged access."),
        ("tools", "Tools", "Enable or maintain tools and review tool configuration."),
        ("content", "Blog and categories", "Create, review, schedule, and publish content using the CMS."),
        ("seo", "SEO settings", "Configure metadata, canonical URL defaults, sitemap behavior, and robots policy."),
        ("themes", "Themes", "Preview and activate themes; preserve customizations outside upstream replacements."),
        ("addons", "Addons", "Upload, inspect, install, activate, snapshot, and roll back trusted addon packages."),
        ("backups", "Backups", "Create and verify backups before upgrades or bulk changes."),
    ],
    "developer-api.html": [
        ("architecture", "Architecture", "The application uses front controllers, routes, application services, core modules, and theme templates."),
        ("routing", "Routing", "Route declarations dispatch HTTP methods and paths to controller actions."),
        ("tools", "Tool contract", "Tools implement metadata, an input schema, and standalone execute() processing."),
        ("results", "Tool results", "Return structured success, data, and errors through ToolResult."),
        ("database", "Database access", "Use the PDO abstraction and migrations rather than ad-hoc production schema changes."),
        ("events", "Extension points", "Use addon providers and theme hooks where supported; isolate side effects."),
        ("testing", "Testing", "Run syntax and focused application tests before release."),
    ],
    "addons-development.html": [
        ("structure", "Package structure", "A package includes an addon manifest, provider, routes, migrations, and optional settings."),
        ("manifest", "Manifest", "Declare identity, version, entry point, and supported capabilities."),
        ("provider", "Service provider", "Register routes, services, and lifecycle behavior from the addon provider."),
        ("database", "Database migrations", "Namespace addon tables and make migrations deterministic and reversible."),
        ("security", "Security", "Validate archive contents, paths, configuration, and privileged operations."),
        ("lifecycle", "Lifecycle", "Inspect, snapshot, install, activate, update, and rollback in controlled stages."),
        ("publishing", "Publishing", "Package trusted files, test a clean install, and document upgrade requirements."),
    ],
    "theme-development.html": [
        ("structure", "Theme structure", "Themes provide manifests, templates, assets, and optional configuration."),
        ("manifest", "Manifest", "Declare name, identifier, version, and supported template entry points."),
        ("templates", "Templates", "Render semantic, escaped, and accessible HTML from application data."),
        ("assets", "Assets", "Keep CSS and JavaScript cache-safe and avoid theme-specific dependencies."),
        ("overrides", "Overrides", "Copy only intentional templates and retain upstream-compatible paths."),
        ("responsive", "Responsive behavior", "Test layouts at narrow and wide widths with keyboard navigation."),
        ("packaging", "Packaging", "Exclude editor files and secrets; test activation and fallback behavior."),
    ],
    "rest-api.html": [
        ("auth", "Authentication", "Protect administrative and mutating API routes with established session or token controls."),
        ("conventions", "Conventions", "Use JSON where declared and preserve consistent status codes and error envelopes."),
        ("tools-api", "Tools API", "Discover tool schemas and execute registered tools."),
        ("admin-api", "Administrative API", "Administrative operations require authorization and CSRF/session protection."),
        ("errors", "Errors", "Return actionable, non-sensitive errors and log diagnostic identifiers."),
        ("versioning", "Versioning", "Document compatibility and avoid breaking response keys in a stable release."),
    ],
    "changelog.html": [
        ("release", "Current release", "Summarize platform, documentation, security, and operations changes."),
        ("added", "Added", "New features and extension points."),
        ("changed", "Changed", "Behavior and configuration changes that operators should review."),
        ("fixed", "Fixed", "Resolved defects and regressions."),
        ("security", "Security", "Security fixes and hardening changes."),
        ("upgrade", "Upgrade notes", "Call out migrations, deprecations, and required configuration updates."),
    ],
    "security-audit-report.html": [
        ("scope", "Audit scope", "Review application routes, authentication, authorization, input handling, data storage, and deployment."),
        ("method", "Method", "Combine automated syntax/application tests with targeted code and configuration review."),
        ("findings", "Findings", "Track severity, affected component, evidence, remediation, and owner."),
        ("controls", "Security controls", "Document CSRF, escaping, parameterized SQL, RBAC, sessions, and transport protections."),
        ("operations", "Operational hardening", "Restrict filesystems, rotate secrets, patch dependencies, and monitor logs."),
        ("residual", "Residual risk", "Record accepted risks and review dates."),
    ],
}

SUITE = [
    ("index.html", "Documentation home"),
    ("installation.html", "Installation"),
    ("admin-guide.html", "Administrator Guide"),
    ("developer-api.html", "Developer API"),
    ("addons-development.html", "Addons Development"),
    ("theme-development.html", "Theme Development"),
    ("rest-api.html", "REST API"),
    ("changelog.html", "Changelog"),
    ("security-audit-report.html", "Security Audit Report"),
]


def code(text):
    return f"""      <div class=\"code-block\">
        <button class=\"copy-code\" type=\"button\">Copy</button>
        <pre><code>{escape(text)}</code></pre>
      </div>
"""


def server_table():
    return """      <table>
        <thead><tr><th>Component</th><th>Requirement</th><th>Production guidance</th></tr></thead>
        <tbody>
          <tr><td>PHP</td><td>8.2 or newer</td><td>Enable required modules; keep patched and monitor memory limits.</td></tr>
          <tr><td>Database</td><td>MySQL 8+ or compatible MariaDB</td><td>Use a least-privilege application account and scheduled backups.</td></tr>
          <tr><td>Web server</td><td>Apache, Nginx, Litespeed, or PHP dev server</td><td>Document root public/; terminate TLS and restrict directory listing.</td></tr>
          <tr><td>PHP extensions</td><td>PDO_Mysql, JSON, OpenSSL, MBString, Filter</td><td>ZIP/GD/Imagick are optional for archive or image features.</td></tr>
          <tr><td>Filesystem</td><td>Writable storage/ and public/uploads/</td><td>Use service-account ownership and avoid world-writable paths.</td></tr>
        </tbody>
      </table>
"""


def er_overview():
    return """      <div class=\"diagram\" role=\"img\" aria-label=\"Database entity relationship overview\">
        <div class=\"diagram-row\">
          <span class=\"entity\">users</span>
          <span class=\"relation\">1:N</span>
          <span class=\"entity\">sessions / audit logs</span>
        </div>
        <div class=\"diagram-row\">
          <span class=\"entity\">roles</span>
          <span class=\"relation\">N:M</span>
          <span class=\"entity\">users</span>
        </div>
        <div class=\"diagram-row\">
          <span class=\"entity\">tools</span>
          <span class=\"relation\">1:N</span>
          <span class=\"entity\">tool configuration / usage</span>
        </div>
        <div class=\"diagram-row\">
          <span class=\"entity\">addons / themes</span>
          <span class=\"relation\">1:N</span>
          <span class=\"entity\">settings / snapshots</span>
        </div>
      </div>
      <p class=\"caption\">Diagram placeholder: replace with the migration-derived production ER diagram.</p>
"""


def render_page(filename, title, lead):
    sections = PAGE_SECTIONS[filename]
    sidebar = "\n".join(f'          <a href="#{sid}">{name}</a>' for sid, name, _ in sections)
    suite = "\n".join(f'          <a href="{href}">{label}</a>' for href, label in SUITE)
    out = ["""<!doctype html>
<html lang=\"en\">
<head>
  <meta charset=\"utf-8\">
  <meta name=\"viewport\" content=\"width=device-width,initial-scale=1\">
  <title>""" + escape(title) + """ - AAF Documentation</title>
  <link rel=\"stylesheet\" href=\"docs.css\">
</head>
<body>
  <header class=\"topbar\">
    <div class=\"topbar-inner\">
      <a class=\"brand\" href=\"index.html\">AAF Documentation</a>
      <label class=\"topbar-search\">
        <span class=\"sr-only\">Search documentation</span>
        <input data-doc-search type=\"search\" placeholder=\"Search this page…\" aria-label=\"Search documentation\">
      </label>
    </div>
  </header>
  <div class=\"layout\">
    <aside class=\"sidebar\">
      <h2>On this page</h2>
      <nav>
""" + sidebar + """
      </nav>
      <nav class=\"suite\">
""" + suite + """
      </nav>
    </aside>
    <main>
      <header>
        <div class=\"breadcrumb\"><a href=\"index.html\">Documentation</a> / """ + escape(title) + """</div>
        <h1>""" + escape(title) + """</h1>
        <p class=\"lead\">""" + escape(lead) + """</p>
      </header>
      <div class=\"search-empty\" data-search-empty>No matching section on this page.</div>
      <nav class=\"toc\" aria-label=\"Table of contents\">
        <strong>Contents</strong>
        <ol>
"""]
    for sid, name, _ in sections:
        out.append(f'          <li><a href="#{sid}">{escape(name)}</a></li>')
    out.append("""        </ol>
      </nav>
""")
    for index, (sid, name, summary) in enumerate(sections):
        out.extend([
            f'      <section data-searchable id="{sid}">',
            f'        <h2>{escape(name)}</h2>',
            f'        <p>{escape(summary)}</p>',
            f'        <p class=\"section-note\">This section provides an implementation and operations checklist for {escape(name.lower())}. Validate environment-specific details before applying them.</p>',
        ])
        if index % 2 == 0:
            out.extend([
                '        <h3>Step-by-step procedure</h3>',
                '        <ol>',
                '          <li>Review the current configuration and record assumptions.</li>',
                '          <li>Apply the smallest reversible change.</li>',
                '          <li>Verify the result using a normal and failure-path test.</li>',
                '          <li>Document the outcome and rollback action.</li>',
                '        </ol>',
            ])
        else:
            out.extend([
                '        <h3>Operational checklist</h3>',
                '        <ul>',
                '          <li>Confirm permissions and least-privilege access.</li>',
                '          <li>Confirm logs and diagnostic identifiers are available.</li>',
                '          <li>Confirm the change is covered by backup or rollback.</li>',
                '          <li>Confirm no secrets appear in output or source control.</li>',
                '        </ul>',
            ])
        out.extend([
            '        <h3>Screenshot placeholder</h3>',
            '        <figure class="screenshot-placeholder">',
            f'          <div>SCREENSHOT: {escape(name)} workflow</div>',
            f'          <figcaption>Placeholder for a numbered, annotated {escape(name.lower())} walkthrough.</figcaption>',
            '        </figure>',
            '        <h3>Reference example</h3>',
        ])
        out.append(code(f"# {name}\n# Replace with environment-specific values\n"))
        out.extend([
            '        <div class="callout"><strong>Review point:</strong> compare this step against the installed release and local policy.</div>',
            '      </section>',
            '',
        ])
    out.extend([
        '      <section data-searchable id="requirements">',
        '        <h2>Server requirements</h2>',
        '        <p>Minimum platform requirements and production recommendations.</p>',
        server_table(),
        '      </section>',
        '',
        '      <section data-searchable id="database-er">',
        '        <h2>Database ER overview</h2>',
        '        <p>This logical overview shows major application relationships; consult migrations for exact columns and constraints.</p>',
        er_overview(),
        '      </section>',
        '',
        '      <section data-searchable id="diagram">',
        '        <h2>Deployment diagram placeholder</h2>',
        '        <div class="diagram">',
        '          <div class="diagram-row"><span class="entity">Client</span><span class="relation">HTTPS</span><span class="entity">Reverse proxy / web server</span></div>',
        '          <div class="diagram-row"><span class="entity">Web server</span><span class="relation">PHP-FPM / CGI</span><span class="entity">AAF application</span></div>',
        '          <div class="diagram-row"><span class="entity">AAF application</span><span class="relation">PDO</span><span class="entity">MySQL / MariaDB</span></div>',
        '          <div class="diagram-row"><span class="entity">AAF application</span><span class="relation">filesystem</span><span class="entity">storage / uploads</span></div>',
        '        </div>',
        '        <p class="caption">Screenshot/diagram placeholder: replace with a deployment-specific topology.</p>',
        '      </section>',
        '',
        '      <section data-searchable id="troubleshooting">',
        '        <h2>Troubleshooting</h2>',
        '        <h3>Collect evidence</h3>',
        '        <ol>',
        '          <li>Capture the exact route, action, timestamp, and application version.</li>',
        '          <li>Collect sanitized application and web-server logs.</li>',
        '          <li>Reproduce in a non-production environment if possible.</li>',
        '          <li>Restore only after documenting the recovery result.</li>',
        '        </ol>',
        '        <div class="callout warning"><strong>Safety:</strong> never paste secrets, session identifiers, or unrestricted personal data into tickets or documentation.</div>',
        code("php -v\nphp aaf help\nphp tests/run.php"),
        '      </section>',
        '',
        '      <nav class="footer-nav">',
        '        <a href="index.html">← Documentation home</a>',
        '        <a href="index.html">Documentation suite ↑</a>',
        '      </nav>',
        '    </main>',
        '  </div>',
        '  <script src="docs.js"></script>',
        '</body>',
        '</html>',
        '',
    ])
    (ROOT / filename).write_text("\n".join(out), encoding="utf-8")


if __name__ == "__main__":
    for page, (title, lead) in PAGES.items():
        render_page(page, title, lead)
