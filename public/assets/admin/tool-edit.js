(function () {
  'use strict';
  const title = document.querySelector('[data-serp-title]');
  const description = document.querySelector('[data-serp-description]');
  const titleCount = document.querySelector('[data-title-count]');
  const descriptionCount = document.querySelector('[data-description-count]');
  const previewTitle = document.querySelector('[data-serp-preview-title]');
  const previewDescription = document.querySelector('[data-serp-preview-description]');
  const fallbackTitle = document.querySelector('.page-header h1')?.textContent?.trim() || 'Tool page';
  const fallbackDescription = 'Add a concise description to preview this search snippet.';

  function update() {
    const titleValue = title?.value.trim() || fallbackTitle;
    const descriptionValue = description?.value.trim() || fallbackDescription;
    if (titleCount) {
      titleCount.textContent = (title?.value.length || 0) + ' / 60';
      titleCount.setAttribute('aria-label', (title?.value.length || 0) + ' title characters; recommended 50 to 60');
    }
    if (descriptionCount) {
      descriptionCount.textContent = (description?.value.length || 0) + ' / 160';
      descriptionCount.setAttribute('aria-label', (description?.value.length || 0) + ' description characters; recommended 140 to 160');
    }
    if (previewTitle) previewTitle.textContent = titleValue;
    if (previewDescription) previewDescription.textContent = descriptionValue;
  }
  title?.addEventListener('input', update);
  description?.addEventListener('input', update);
  update();
})();