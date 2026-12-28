<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use AAF\Http\Request;
use AAF\Http\Response;

final class ToolContentUploadController extends AdminControllerBase
{
    private const MAX_BYTES = 5242880;

    public function upload(Request $request): Response
    {
        if (!$this->security || !$this->verifyCsrf($this->security, $request->input('_csrf', ''))) {
            return $this->forbidden();
        }
        $alt = trim((string) $request->input('alt', ''));
        if ($alt === '' || mb_strlen($alt) > 250) {
            return (new Response())->status(422)->json(['error' => 'Alternative text is required and must be 250 characters or fewer.']);
        }
        $file = $request->file('image');
        if (!is_array($file) || (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return (new Response())->status(422)->json(['error' => 'Choose a valid image to upload.']);
        }
        $tmp = (string)($file['tmp_name'] ?? '');
        $size = (int)($file['size'] ?? 0);
        if ($tmp === '' || !is_uploaded_file($tmp) || $size < 1 || $size > self::MAX_BYTES) {
            return (new Response())->status(422)->json(['error' => 'Image must be smaller than 5 MB.']);
        }
        $mime = class_exists(\finfo::class)
            ? (new \finfo(FILEINFO_MIME_TYPE))->file($tmp)
            : (function_exists('mime_content_type') ? mime_content_type($tmp) : false);
        $webpType = defined('IMAGETYPE_WEBP') ? IMAGETYPE_WEBP : 18;
        $types = ['image/jpeg'=>IMAGETYPE_JPEG,'image/png'=>IMAGETYPE_PNG,'image/gif'=>IMAGETYPE_GIF,'image/webp'=>$webpType];
        if (!is_string($mime) || !isset($types[$mime]) || !function_exists('imagewebp')) {
            return (new Response())->status(415)->json(['error' => 'Only JPEG, PNG, GIF and WebP images are supported; GD WebP support is required.']);
        }
        $info = @getimagesize($tmp);
        if (!is_array($info) || (int)$info[0] < 1 || (int)$info[1] < 1 || (int)$info[0] > 4096 || (int)$info[1] > 4096 || ((int)$info[0] * (int)$info[1]) > 16777216 || (int)($info[2] ?? 0) !== $types[$mime]) {
            return (new Response())->status(422)->json(['error' => 'Image dimensions or file signature are invalid.']);
        }
        $loader = [IMAGETYPE_JPEG=>'imagecreatefromjpeg',IMAGETYPE_PNG=>'imagecreatefrompng',IMAGETYPE_GIF=>'imagecreatefromgif',IMAGETYPE_WEBP=>'imagecreatefromwebp'][$types[$mime]] ?? null;
        if (!is_string($loader) || !function_exists($loader)) {
            return (new Response())->status(415)->json(['error' => 'This image format is not supported by the server GD build.']);
        }
        $image = @$loader($tmp);
        if (!$image instanceof \GdImage) {
            return (new Response())->status(422)->json(['error' => 'The uploaded image could not be decoded.']);
        }
        // Bound stored article images to a practical display size so large
        // phone photos do not inflate public tool-page bandwidth.
        $sourceWidth = imagesx($image);
        $sourceHeight = imagesy($image);
        $scale = min(1, 1600 / max($sourceWidth, $sourceHeight));
        if ($scale < 1) {
            $targetWidth = max(1, (int) round($sourceWidth * $scale));
            $targetHeight = max(1, (int) round($sourceHeight * $scale));
            $resized = imagecreatetruecolor($targetWidth, $targetHeight);
            if (!$resized instanceof \GdImage) {
                imagedestroy($image);
                return (new Response())->status(500)->json(['error' => 'Unable to resize the uploaded image.']);
            }
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            $transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
            imagefilledrectangle($resized, 0, 0, $targetWidth, $targetHeight, $transparent);
            imagecopyresampled($resized, $image, 0, 0, 0, 0, $targetWidth, $targetHeight, $sourceWidth, $sourceHeight);
            imagedestroy($image);
            $image = $resized;
        }
        $root = dirname(__DIR__, 3);
        $directory = $root . '/public/uploads/tool-content';
        if (is_link($root . '/public') || is_link($root . '/public/uploads') || is_link($directory)
            || (is_dir($directory) && !is_writable($directory))) {
            imagedestroy($image);
            return (new Response())->status(503)->json(['error' => 'Image storage is not safely writable.']);
        }
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            imagedestroy($image);
            return (new Response())->status(503)->json(['error' => 'Unable to prepare image storage.']);
        }
        $filename = bin2hex(random_bytes(20)) . '.webp';
        $destination = $directory . DIRECTORY_SEPARATOR . $filename;
        $written = imagewebp($image, $destination, 82);
        imagedestroy($image);
        if (!$written || !is_file($destination) || filesize($destination) < 1) {
            @unlink($destination);
            return (new Response())->status(500)->json(['error' => 'WebP conversion failed.']);
        }
        @chmod($destination, 0644);
        $basePath = rtrim((string)(parse_url((string)(getenv('APP_URL') ?: ''), PHP_URL_PATH) ?: ''), '/');
        if ($basePath === '' && basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')) === 'index.php') {
            $scriptDirectory = str_replace(chr(92), '/', dirname((string) $_SERVER['SCRIPT_NAME']));
            $basePath = $scriptDirectory === '.' ? '' : rtrim($scriptDirectory, '/');
        }
        $location = $basePath . '/uploads/tool-content/' . $filename;
        $this->audit('upload', 'tool_article_image');
        return (new Response())->header('Cache-Control', 'no-store')->json(['location'=>$location], 201);
    }
}
