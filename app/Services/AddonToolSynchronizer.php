<?php

declare(strict_types=1);

namespace App\Services;

use AAF\Addons\ManifestValidator;
use AAF\Addons\SignatureVerifier;
use PDO;
use Throwable;

/**
 * Synchronizes signed, activated add-on tool declarations into the central
 * tool catalogue. Existing administrator-controlled settings are preserved.
 */
final class AddonToolSynchronizer
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly string $addonsDirectory,
        private readonly mixed $trustedKeys
    ) {
    }

    /** @return array{registered:int,disabled:int,errors:array<string,string>} */
    public function synchronize(): array
    {
        $registered = 0;
        $disabled = 0;
        $errors = [];
        $activeSlugs = [];
        $validator = new ManifestValidator();
        $verifier = new SignatureVerifier();

        foreach (glob(rtrim($this->addonsDirectory, '/') . '/*', GLOB_ONLYDIR) ?: [] as $directory) {
            $addonSlug = basename($directory);
            if (!is_file($directory . '/.active')) {
                continue;
            }
            try {
                $manifestPath = $directory . '/addon.json';
                if (!is_file($manifestPath) || is_link($manifestPath)) {
                    throw new \RuntimeException('Activated add-on manifest is missing or unsafe.');
                }
                $manifest = json_decode((string) file_get_contents($manifestPath), true, 64, JSON_THROW_ON_ERROR);
                if (!is_array($manifest)) {
                    throw new \RuntimeException('Activated add-on manifest is invalid.');
                }
                $manifest = $validator->validate($manifest);
                if (($manifest['slug'] ?? '') !== $addonSlug
                    || !$verifier->verifyInstalledDirectory($directory, $this->trustedKeys)) {
                    throw new \RuntimeException('Add-on identity or signature verification failed.');
                }
                if (!in_array('tools', (array) ($manifest['permissions'] ?? []), true)) {
                    continue;
                }
                $activeSlugs[] = $addonSlug;
                $declaredToolSlugs = [];
                foreach (($manifest['tools'] ?? []) as $tool) {
                    if (!is_array($tool)) {
                        continue;
                    }
                    $class = (string) ($tool['class_name'] ?? '');
                    $instance = null;
                    foreach (\App\Tools\ToolRegistry::all() as $registeredTool) {
                        if (get_class($registeredTool) === $class) {
                            $instance = $registeredTool;
                            break;
                        }
                    }
                    if (!$instance instanceof \App\Tools\Contracts\AbstractTool) {
                        throw new \RuntimeException('Declared tool class was not registered by the active signed add-on provider: ' . $class);
                    }
                    if ($instance->slug() !== (string) $tool['slug']
                        || $instance->name() !== (string) $tool['name']) {
                        throw new \RuntimeException('Tool class identity does not match its signed manifest declaration.');
                    }

                    $categorySlug = (string) ($tool['category_slug'] ?? 'addon-tools');
                    $categoryName = (string) ($tool['category_name'] ?? 'Add-on Tools');
                    $categoryIcon = (string) ($tool['category_icon'] ?? 'puzzle');
                    $category = $this->pdo->prepare(
                        'INSERT INTO tool_categories (slug,name,icon,sort_order,is_active)
                         VALUES (?,?,?,900,1)
                         ON DUPLICATE KEY UPDATE name=VALUES(name), icon=VALUES(icon), is_active=1'
                    );
                    $category->execute([$categorySlug, $categoryName, $categoryIcon]);
                    $categoryQuery = $this->pdo->prepare('SELECT id FROM tool_categories WHERE slug=? LIMIT 1');
                    $categoryQuery->execute([$categorySlug]);
                    $categoryId = (int) $categoryQuery->fetchColumn();
                    if ($categoryId < 1) {
                        throw new \RuntimeException('Unable to resolve the declared add-on tool category.');
                    }

                    $existing = $this->pdo->prepare('SELECT addon_slug,addon_tool_key FROM tools WHERE slug=? LIMIT 1');
                    $existing->execute([(string) $tool['slug']]);
                    $existingSource = $existing->fetch(PDO::FETCH_ASSOC);
                    if (is_array($existingSource)
                        && ((string) ($existingSource['addon_slug'] ?? '') !== $addonSlug
                            || (string) ($existingSource['addon_tool_key'] ?? '') !== (string) $tool['slug'])) {
                        throw new \RuntimeException('Tool slug is already owned by another tool or add-on: ' . $tool['slug']);
                    }

                    $save = $this->pdo->prepare(
                        'INSERT INTO tools
                         (category_id,slug,name,class_name,addon_slug,addon_tool_key,sort_order,icon,is_active,access_level,meta_title,meta_description,meta_keywords)
                         VALUES (?,?,?,?,?,?,900,?,1,?,?,?,?)
                         ON DUPLICATE KEY UPDATE
                           category_id=VALUES(category_id),
                           name=VALUES(name),
                           class_name=VALUES(class_name),
                           icon=VALUES(icon),
                           addon_slug=VALUES(addon_slug),
                           addon_tool_key=VALUES(addon_tool_key)'
                    );
                    $save->execute([
                        $categoryId,
                        (string) $tool['slug'],
                        (string) $tool['name'],
                        $class,
                        $addonSlug,
                        (string) $tool['slug'],
                        (string) ($tool['icon'] ?? 'puzzle'),
                        (string) ($tool['access_level'] ?? 'public'),
                        (string) ($tool['meta_title'] ?? $tool['name']),
                        (string) ($tool['meta_description'] ?? ''),
                        (string) ($tool['meta_keywords'] ?? ''),
                    ]);
                    $registered++;
                    $declaredToolSlugs[] = (string) $tool['slug'];
                }
                if ($declaredToolSlugs === []) {
                    $disableStale = $this->pdo->prepare('UPDATE tools SET is_active=0 WHERE addon_slug=? AND is_active=1');
                    $disableStale->execute([$addonSlug]);
                    $disabled += $disableStale->rowCount();
                } else {
                    $toolPlaceholders = implode(',', array_fill(0, count($declaredToolSlugs), '?'));
                    $disableStale = $this->pdo->prepare(
                        'UPDATE tools SET is_active=0 WHERE addon_slug=? AND addon_tool_key NOT IN (' . $toolPlaceholders . ') AND is_active=1'
                    );
                    $disableStale->execute(array_merge([$addonSlug], $declaredToolSlugs));
                    $disabled += $disableStale->rowCount();
                }
            } catch (Throwable $exception) {
                $errors[$addonSlug] = $exception->getMessage();
                error_log('[AAF addon tool sync] ' . $addonSlug . ': ' . $exception->getMessage());
            }
        }

        $activeSlugs = array_values(array_unique($activeSlugs));
        if ($activeSlugs === []) {
            $statement = $this->pdo->prepare('UPDATE tools SET is_active=0 WHERE addon_slug IS NOT NULL AND is_active=1');
            $statement->execute();
            $disabled = $statement->rowCount();
        } else {
            $placeholders = implode(',', array_fill(0, count($activeSlugs), '?'));
            $statement = $this->pdo->prepare(
                'UPDATE tools SET is_active=0 WHERE addon_slug IS NOT NULL AND addon_slug NOT IN (' . $placeholders . ') AND is_active=1'
            );
            $statement->execute($activeSlugs);
            $disabled = $statement->rowCount();
        }

        return ['registered' => $registered, 'disabled' => $disabled, 'errors' => $errors];
    }
}
