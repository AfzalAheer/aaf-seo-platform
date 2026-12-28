<?php
$richTextId = (string) ($editorId ?? 'toolAboutEditor');
$richTextName = (string) ($editorName ?? 'long_article_html');
$richTextValue = (string) ($editorValue ?? '');
$richTextCsrf = (string) ($csrf ?? '');
$appUrlPath = (string) (parse_url((string) (getenv('APP_URL') ?: ''), PHP_URL_PATH) ?: '');
$appUrlPath = rtrim($appUrlPath, '/');
if ($appUrlPath === '' && basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')) === 'index.php') {
    $scriptDirectory = str_replace(chr(92), '/', dirname((string) $_SERVER['SCRIPT_NAME']));
    $appUrlPath = $scriptDirectory === '.' ? '' : rtrim($scriptDirectory, '/');
}
$richTextUploadUrl = $appUrlPath . '/admin/tools/upload-image';
?>
<link rel="stylesheet" href="<?= htmlspecialchars($appUrlPath, ENT_QUOTES, 'UTF-8') ?>/assets/admin/tool-rich-editor.css">
<section class="aaf-rich-editor" data-rich-editor data-upload-url="<?= htmlspecialchars($richTextUploadUrl, ENT_QUOTES, 'UTF-8') ?>" data-csrf="<?= htmlspecialchars($richTextCsrf, ENT_QUOTES, 'UTF-8') ?>">
 <div class="aaf-editor-toolbar" role="toolbar" aria-label="About this tool formatting">
  <label class="aaf-editor-select"><span class="sr-only">Text style</span><select data-editor-block aria-label="Text style"><option value="p">Paragraph</option><option value="h2">Heading 2</option><option value="h3">Heading 3</option><option value="h4">Heading 4</option></select></label>
  <span class="aaf-editor-separator" aria-hidden="true"></span>
  <button type="button" data-command="bold" title="Bold" aria-label="Bold"><strong>B</strong></button>
  <button type="button" data-command="italic" title="Italic" aria-label="Italic"><em>I</em></button>
  <button type="button" data-command="underline" title="Underline" aria-label="Underline"><u>U</u></button>
  <button type="button" data-command="strikeThrough" title="Strikethrough" aria-label="Strikethrough"><s>S</s></button>
  <button type="button" data-command="formatBlock" data-value="blockquote" title="Blockquote" aria-label="Blockquote">❝</button>
  <span class="aaf-editor-separator" aria-hidden="true"></span>
  <button type="button" data-command="insertUnorderedList" title="Bullet list" aria-label="Bullet list">• List</button>
  <button type="button" data-command="insertOrderedList" title="Numbered list" aria-label="Numbered list">1. List</button>
  <button type="button" data-command="justifyLeft" title="Align left" aria-label="Align left">⇤</button>
  <button type="button" data-command="justifyCenter" title="Align center" aria-label="Align center">≡</button>
  <button type="button" data-command="justifyRight" title="Align right" aria-label="Align right">⇥</button>
  <button type="button" data-command="indent" title="Indent" aria-label="Indent">→</button>
  <button type="button" data-command="outdent" title="Outdent" aria-label="Outdent">←</button>
  <span class="aaf-editor-separator" aria-hidden="true"></span>
  <button type="button" data-editor-dialog="link">Insert link</button>
  <button type="button" data-editor-dialog="image">Upload image</button>
  <button type="button" data-editor-dialog="table">Table</button>
  <button type="button" data-editor-code="inline">Inline code</button>
  <button type="button" data-editor-code="block">Code block</button>
  <span class="aaf-editor-separator" aria-hidden="true"></span>
  <button type="button" data-command="undo" title="Undo" aria-label="Undo">↶</button>
  <button type="button" data-command="redo" title="Redo" aria-label="Redo">↷</button>
  <button type="button" data-editor-source>HTML source</button>
  <button type="button" data-editor-fullscreen>Fullscreen</button>
  <button type="button" data-command="removeFormat">Clear formatting</button>
 </div>
 <div class="aaf-editor-canvas" data-editor-canvas>
  <div class="aaf-editor-content" data-editor-content contenteditable="true" role="textbox" aria-multiline="true" aria-label="About this SEO tool"><?= $richTextValue ?></div>
  <textarea class="aaf-editor-source" data-editor-source-input aria-label="HTML source code" hidden><?= htmlspecialchars($richTextValue, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></textarea>
 </div>
 <footer class="aaf-editor-footer"><span data-editor-count>0 words · 0 characters</span><span data-editor-reading>0 min read</span><span>Headings H2–H4 only</span></footer>
 <input type="hidden" name="<?= htmlspecialchars($richTextName, ENT_QUOTES, 'UTF-8') ?>" data-editor-output value="">
 <div class="aaf-editor-dialog" data-editor-dialog-panel="link" hidden>
  <div class="aaf-editor-dialog-card" role="dialog" aria-modal="true" aria-label="Insert link"><h3>Insert link</h3>
   <label>URL<input type="url" data-link-url placeholder="https://example.com" required></label>
   <label>Title<input type="text" data-link-title maxlength="180"></label>
   <label class="aaf-editor-check"><input type="checkbox" data-link-newtab> Open in new tab</label>
   <label class="aaf-editor-check"><input type="checkbox" data-link-sponsored> Add rel="nofollow sponsored"</label>
   <div class="aaf-editor-dialog-actions"><button type="button" data-dialog-cancel>Cancel</button><button type="button" data-link-insert>Insert link</button></div>
  </div>
 </div>
 <div class="aaf-editor-dialog" data-editor-dialog-panel="image" hidden>
  <div class="aaf-editor-dialog-card" role="dialog" aria-modal="true" aria-label="Upload image"><h3>Upload image</h3>
   <label>Image file<input type="file" data-image-file accept="image/jpeg,image/png,image/webp,image/gif"></label>
   <label>Alternative text (required)<input type="text" data-image-alt maxlength="250" required></label>
   <label>Caption (optional)<input type="text" data-image-caption maxlength="250"></label>
   <p class="aaf-editor-dialog-help">Images are validated and converted to WebP before storage.</p>
   <div class="aaf-editor-dialog-actions"><button type="button" data-dialog-cancel>Cancel</button><button type="button" data-image-upload>Upload & insert</button></div>
  </div>
 </div>
 <div class="aaf-editor-dialog" data-editor-dialog-panel="table" hidden>
  <div class="aaf-editor-dialog-card" role="dialog" aria-modal="true" aria-label="Insert table"><h3>Insert responsive table</h3>
   <label>Rows<input type="number" min="1" max="20" value="3" data-table-rows></label>
   <label>Columns<input type="number" min="1" max="8" value="3" data-table-cols></label>
   <div class="aaf-editor-dialog-actions"><button type="button" data-dialog-cancel>Cancel</button><button type="button" data-table-insert>Insert table</button></div>
  </div>
 </div>
</section>
<script defer nonce="<?= htmlspecialchars((string) ($_SERVER['AAF_CSP_NONCE'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" src="<?= htmlspecialchars($appUrlPath, ENT_QUOTES, 'UTF-8') ?>/assets/admin/tool-rich-editor.js"></script>
