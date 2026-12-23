<?php

/**
 * core/Theme/AccessibilityManager.php component for the AAF platform.
 */

declare(strict_types=1);

namespace AAF\Theme;

/**
 * AccessibilityManager class implementation.
 */
final class AccessibilityManager
{
    /**
     * Execute the toolbar operation.
     *
     * @return mixed
     */
    public function toolbar(): string
    {
        return <<<'HTML'
<div class="aaf-a11y-toolbar" role="region" aria-label="Accessibility settings">
  <button type="button" data-aaf-action="contrast" aria-pressed="false">High contrast</button>
  <button type="button" data-aaf-action="font" aria-pressed="false">Font 115%</button>
  <button type="button" data-aaf-action="motion" aria-pressed="false">Reduce motion</button>
</div>
HTML;
    }

    /**
     * Execute the script operation.
     *
     * @return mixed
     */
    public function script(): string
    {
        return <<<'JS'
(() => {
  const root=document.documentElement;
  document.querySelectorAll('[data-aaf-action]').forEach(button=>{
    button.addEventListener('click',()=>{
      const action=button.dataset.aafAction;
      const key='aaf:'+action;
      const active=root.dataset[action] !== 'true';
      root.dataset[action]=String(active);
      button.setAttribute('aria-pressed',String(active));
      localStorage.setItem(key,String(active));
    });
  });
})();
JS;
    }
}
