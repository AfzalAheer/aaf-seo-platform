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
$richTextUploadPath = (string) ($editorUploadPath ?? '/admin/tools/upload-image');
if ($richTextUploadPath === '' || $richTextUploadPath[0] !== '/' || str_starts_with($richTextUploadPath, '//')) {
    $richTextUploadPath = '/admin/tools/upload-image';
}
$richTextUploadUrl = $appUrlPath . $richTextUploadPath;
$richTextVendorUrl = $appUrlPath . '/assets/vendor/suneditor';
$richTextNonce = function_exists('csp_nonce') ? (string) csp_nonce() : (string) ($_SERVER['AAF_CSP_NONCE'] ?? '');
?>
<link rel="stylesheet" href="<?= htmlspecialchars($richTextVendorUrl, ENT_QUOTES, 'UTF-8') ?>/suneditor.min.css">
<link rel="stylesheet" href="<?= htmlspecialchars($appUrlPath, ENT_QUOTES, 'UTF-8') ?>/assets/admin/tool-rich-editor.css?v=suneditor-dark-dialog-contrast-1">
<section class="aaf-rich-editor" data-rich-editor
 data-editor-id="<?= htmlspecialchars($richTextId, ENT_QUOTES, 'UTF-8') ?>"
 data-upload-url="<?= htmlspecialchars($richTextUploadUrl, ENT_QUOTES, 'UTF-8') ?>"
 data-csrf="<?= htmlspecialchars($richTextCsrf, ENT_QUOTES, 'UTF-8') ?>">
 <textarea id="<?= htmlspecialchars($richTextId, ENT_QUOTES, 'UTF-8') ?>"
   name="<?= htmlspecialchars($richTextName, ENT_QUOTES, 'UTF-8') ?>"
   data-editor-content><?= htmlspecialchars($richTextValue, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></textarea>
</section>
<script nonce="<?= htmlspecialchars($richTextNonce, ENT_QUOTES, 'UTF-8') ?>" src="<?= htmlspecialchars($richTextVendorUrl, ENT_QUOTES, 'UTF-8') ?>/suneditor.min.js"></script>
<script nonce="<?= htmlspecialchars($richTextNonce, ENT_QUOTES, 'UTF-8') ?>" src="<?= htmlspecialchars($appUrlPath, ENT_QUOTES, 'UTF-8') ?>/assets/admin/tool-rich-editor.js"></script>
