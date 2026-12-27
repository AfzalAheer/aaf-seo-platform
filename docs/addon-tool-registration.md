# Add-on tool registration contract

An installed add-on may publish tools by declaring a `tools` array in its signed `addon.json` manifest and including the `tools` capability in `permissions`.

Each tool declaration supports:

```json
{
  "slug": "example-tool",
  "name": "Example Tool",
  "class_name": "Vendor\\ExampleAddon\\Tools\\ExampleTool",
  "category_slug": "example-tools",
  "category_name": "Example Tools",
  "category_icon": "puzzle",
  "icon": "wand-sparkles",
  "access_level": "public",
  "meta_title": "Example Tool",
  "meta_description": "A concise and accurate description of the tool.",
  "meta_keywords": "example, utility"
}
```

The add-on's signed service provider registers the implementation during its `boot()` method:

```php
use AAF\\Container\\Container;
use AAF\\Container\\ServiceProvider;
use App\\Tools\\ToolRegistry;
use Vendor\\ExampleAddon\\Tools\\ExampleTool;

final class ExampleAddonProvider extends ServiceProvider
{
    public function register(Container $container): void
    {
        // Bind add-on services here.
    }

    public function boot(Container $container): void
    {
        ToolRegistry::register(new ExampleTool());
    }
}
```

The declared class must extend `App\\Tools\\Contracts\\AbstractTool`, and its `slug()` and `name()` must exactly match the signed manifest declaration. The add-on must also have the `hooks` capability so its signed provider is loaded, and the `tools` capability so its tool declarations are synchronized.

## Synchronization and ownership

- Only activated add-ons with a valid installed signature are considered.
- The administrator's Tools Management page discovers and synchronizes declared tools automatically.
- New tool rows receive a category automatically when the declared category does not exist.
- Manifest values provide initial defaults. Existing administrator overrides—including name, category, icon, availability, order, access, CAPTCHA and SEO fields—are preserved when the add-on is refreshed.
- Tool slugs are globally unique. An add-on cannot claim a slug already owned by a core tool or another add-on.
- Add-on implementation classes remain provider-owned; the admin editor manages public metadata and access settings, not executable code.
- Deactivated add-ons have their registered tools disabled during the next catalogue synchronization. Re-enable those tools from Tools Management after reactivating the add-on if they should be public again.
- The runtime public tool route resolves the implementation from the trusted tool registry; a metadata declaration alone does not create executable functionality.

Add-on providers are executable PHP code. Install only publisher-signed packages from a trusted source. A manifest entry is metadata, not a substitute for a working tool implementation and its provider registration.
