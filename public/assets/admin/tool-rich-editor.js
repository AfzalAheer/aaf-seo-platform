(function () {
  'use strict';

  const PLUGINS = 'accordion advlist autolink autoresize charmap code codesample fullscreen image link lists media preview quickbars searchreplace table wordcount';
  const TOOLBAR = 'undo redo | blocks | bold italic underline strikethrough | bullist numlist | alignleft aligncenter alignright | link image table accordion | blockquote codesample code | searchreplace removeformat fullscreen';
  const BLOCK_FORMATS = 'Paragraph=p; Heading 2=h2; Heading 3=h3; Heading 4=h4';

  function editorConfig(root, textarea) {
    const vendorUrl = root.dataset.vendorUrl.replace(/\/$/, '');
    const dark = document.documentElement.dataset.theme === 'dark';
    const csrf = root.dataset.csrf || '';
    const uploadUrl = root.dataset.uploadUrl || '';
    return {
      target: textarea,
      license_key: 'gpl',
      base_url: vendorUrl,
      suffix: '.min',
      menubar: false,
      branding: false,
      promotion: false,
      statusbar: true,
      plugins: PLUGINS,
      toolbar: TOOLBAR,
      block_formats: BLOCK_FORMATS,
      link_title: true,
      link_target_list: [{ title: 'Same window', value: '' }, { title: 'New tab', value: '_blank' }],
      rel_list: [
        { title: 'None', value: '' },
        { title: 'nofollow', value: 'nofollow' },
        { title: 'sponsored', value: 'sponsored' },
        { title: 'nofollow sponsored', value: 'nofollow sponsored' }
      ],
      a11y_advanced_options: true,
      image_caption: true,
      automatic_uploads: true,
      skin: dark ? 'oxide-dark' : 'oxide',
      content_css: dark ? 'dark' : 'default',
      content_style: 'body{font-family:system-ui,-apple-system,sans-serif;font-size:15px;line-height:1.7} img{max-width:100%;height:auto}',
      images_upload_handler: async (blobInfo, progress) => {
        const data = new FormData();
        data.append('image', blobInfo.blob(), blobInfo.filename());
        data.append('_csrf', csrf);
        data.append('alt', blobInfo.blob().alt || blobInfo.filename());
        const response = await fetch(uploadUrl, {
          method: 'POST', body: data, credentials: 'same-origin',
          headers: { Accept: 'application/json' }
        });
        const result = await response.json().catch(() => ({}));
        if (!response.ok || !result.location) {
          throw new Error(result.error || 'Image upload failed');
        }
        progress(100);
        return result.location;
      },
      setup: (editor) => {
        editor.on('init', () => {
          root.dataset.editorReady = '1';
          root.dataset.editorMode = dark ? 'dark' : 'light';
        });
      }
    };
  }

  function boot(root) {
    if (root.dataset.editorLoading === '1' || root.dataset.editorReady === '1') return;
    const textarea = root.querySelector('[data-editor-content]');
    const form = root.closest('form');
    if (!textarea || !form) return;
    if (!window.tinymce) {
      const vendorScript = Array.from(document.scripts).find((script) => script.src.endsWith('/tinymce.min.js'));
      if (vendorScript && vendorScript.dataset.aafWait !== '1') {
        vendorScript.dataset.aafWait = '1';
        vendorScript.addEventListener('load', () => boot(root), { once: true });
        vendorScript.addEventListener('error', () => {
          root.dataset.editorError = 'The self-hosted TinyMCE runtime could not be loaded.';
        }, { once: true });
      } else if (!vendorScript) {
        root.dataset.editorError = 'The self-hosted TinyMCE runtime script tag is missing.';
      }
      return;
    }
    root.dataset.editorLoading = '1';
    root.dataset.editorError = '';

    const create = () => {
      try {
        return window.tinymce.init(editorConfig(root, textarea)).catch((error) => {
          root.dataset.editorLoading = '0';
          root.dataset.editorError = error && error.message ? error.message : String(error);
          console.error('TinyMCE initialization failed:', error);
        });
      } catch (error) {
        root.dataset.editorLoading = '0';
        root.dataset.editorError = error && error.message ? error.message : String(error);
        console.error('TinyMCE initialization failed:', error);
      }
    };
    create();

    form.addEventListener('submit', () => {
      if (window.tinymce) window.tinymce.triggerSave();
    });

    let themeTimer = null;
    const observer = new MutationObserver(() => {
      const nextTheme = document.documentElement.dataset.theme === 'dark' ? 'dark' : 'light';
      if (nextTheme === root.dataset.editorMode) return;
      clearTimeout(themeTimer);
      themeTimer = setTimeout(async () => {
        const instance = window.tinymce.get(textarea.id);
        const content = instance ? instance.getContent() : textarea.value;
        if (instance) await instance.remove();
        textarea.value = content;
        root.dataset.editorReady = '0';
        root.dataset.editorLoading = '0';
        await create();
      }, 80);
    });
    observer.observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });
  }

  function init() {
    document.querySelectorAll('[data-rich-editor]').forEach(boot);
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init, { once: true });
  } else {
    init();
  }
  // The editor partial is rendered inside the form body. Retry once all deferred
  // page assets have completed so a delayed self-hosted runtime cannot be missed.
  window.addEventListener('load', init, { once: true });
})();
