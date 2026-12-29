(function () {
  'use strict';

  const FORMATS = ['p', 'h2', 'h3', 'h4', 'blockquote', 'pre'];
  const BUTTONS = [
    ['undo', 'redo'],
    ['formatBlock'],
    ['bold', 'underline', 'italic', 'strike'],
    ['list'],
    ['align'],
    ['table'],
    ['link', 'image'],
    ['codeView', 'fullScreen', 'removeFormat']
  ];

  function uploadImage(root, files, info, core, uploadHandler) {
    const file = files && files[0];
    if (!file) {
      uploadHandler({ errorMessage: 'Please choose an image.' });
      return;
    }

    // SunEditor exposes the Alt Text field in its image dialog. Read its value
    // before the dialog closes; the prompt is a safe fallback for theme variants.
    const altField = document.querySelector(
      '.se-dialog input[name="alt"], .se-dialog input[placeholder*="alt" i], .se-dialog input[aria-label*="alt" i]'
    );
    const alt = (altField && altField.value ? altField.value : '').trim()
      || window.prompt('Enter descriptive image alt text:', file.name)
      || '';
    if (!alt.trim()) {
      uploadHandler({ errorMessage: 'Alternative text is required for uploaded images.' });
      return;
    }

    const data = new FormData();
    data.append('image', file, file.name);
    data.append('_csrf', root.dataset.csrf || '');
    data.append('alt', alt.trim());

    fetch(root.dataset.uploadUrl || '', {
      method: 'POST',
      body: data,
      credentials: 'same-origin',
      headers: { Accept: 'application/json' }
    }).then(async (response) => {
      const result = await response.json().catch(() => ({}));
      if (!response.ok || !result.location) {
        throw new Error(result.error || 'Image upload failed.');
      }
      uploadHandler({
        result: [{
          url: result.location,
          name: file.name,
          size: file.size,
          alt: alt.trim()
        }]
      });
    }).catch((error) => {
      uploadHandler({ errorMessage: error.message || 'Image upload failed.' });
    });
  }

  function boot(root) {
    if (root.dataset.editorReady === '1' || root.dataset.editorLoading === '1') return;
    const textarea = root.querySelector('[data-editor-content]');
    const form = root.closest('form');
    if (!textarea || !form) return;

    if (!window.SUNEDITOR || typeof window.SUNEDITOR.create !== 'function') {
      root.dataset.editorError = 'The self-hosted SunEditor runtime could not be loaded.';
      return;
    }

    root.dataset.editorLoading = '1';
    const dark = document.documentElement.dataset.theme === 'dark';
    try {
      const editor = window.SUNEDITOR.create(textarea, {
        width: '100%',
        height: '320px',
        minHeight: '260px',
        maxHeight: '65vh',
        resizingBar: true,
        showPathLabel: true,
        charCounter: false,
        formats: FORMATS,
        buttonList: BUTTONS,
        defaultTag: 'p',
        allowedClassNames: '.*',
        attributesWhitelist: {
          all: 'style|class|id|href|target|rel|src|alt|width|height|colspan|rowspan|scope'
        },
        link: {
          openNewWindow: true,
          noAutoPrefix: true,
          relList: ['nofollow', 'sponsored', 'noopener', 'noreferrer'],
          defaultRel: 'noopener noreferrer'
        },
        image: {
          // Keep SunEditor's built-in alternative-text input enabled.
          url: false,
          uploadHeader: { 'X-Requested-With': 'XMLHttpRequest' }
        },
        onImageUploadBefore: (files, info, core, uploadHandler) => {
          uploadImage(root, files, info, core, uploadHandler);
          return undefined;
        },
        callBackSave: (contents) => {
          textarea.value = contents;
        },
        defaultStyle: dark
          ? 'font-family:system-ui,sans-serif;font-size:15px;line-height:1.7;color:#e5e7eb;background-color:#111827;'
          : 'font-family:system-ui,sans-serif;font-size:15px;line-height:1.7;color:#1f2937;background-color:#ffffff;'
      });

      root.dataset.editorReady = '1';
      root.dataset.editorLoading = '0';
      root.dataset.editorError = '';
      root.dataset.editorMode = dark ? 'dark' : 'light';

      form.addEventListener('submit', () => {
        if (editor && typeof editor.save === 'function') editor.save();
        textarea.value = editor.getContents();
      });

      const observer = new MutationObserver(() => {
        const nextDark = document.documentElement.dataset.theme === 'dark';
        const mode = nextDark ? 'dark' : 'light';
        root.dataset.theme = mode;
        root.dataset.editorMode = mode;
        const editable = root.querySelector('.sun-editor-editable');
        if (editable) {
          editable.style.color = nextDark ? '#e5e7eb' : '#1f2937';
          editable.style.backgroundColor = nextDark ? '#111827' : '#ffffff';
        }
      });
      observer.observe(document.documentElement, {
        attributes: true,
        attributeFilter: ['data-theme']
      });
      root._aafSunEditor = editor;
    } catch (error) {
      root.dataset.editorLoading = '0';
      root.dataset.editorError = error && error.message ? error.message : String(error);
      console.error('SunEditor initialization failed:', error);
    }
  }

  function init() {
    document.querySelectorAll('[data-rich-editor]').forEach(boot);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init, { once: true });
  } else {
    init();
  }
  window.addEventListener('load', init, { once: true });
})();