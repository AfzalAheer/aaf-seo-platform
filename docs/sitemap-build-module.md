# Dynamic Sitemap Builder

- The SEO admin action builds a public XML sitemap from routable, active application content.
- Static entries include the homepage, tool catalog, and blog index.
- Dynamic entries include enabled tools whose category is enabled, known category routes, and published blog posts.
- Disabled tools, maintenance-mode tools, inactive categories, and draft posts are excluded.
- Blog post URLs follow the current route format and use the published post slug.
- Production requires an HTTPS APP_URL; malformed origins are rejected.
- The generated XML is written with a temporary file and atomic rename. A symlink target is rejected.
- The admin page reports the last generation time and URL count.
