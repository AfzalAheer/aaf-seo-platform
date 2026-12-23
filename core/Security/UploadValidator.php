<?php

/**
 * core/Security/UploadValidator.php component for the AAF platform.
 */

declare(strict_types=1);

namespace AAF\Security;

use RuntimeException;

/**
 * UploadValidator class implementation.
 */
final class UploadValidator
{
    private const SIGNATURES = [
        'image/jpeg' => ["\xff\xd8\xff"],
        'image/png' => ["\x89PNG\r\n\x1a\n"],
        'image/gif' => ["GIF87a", "GIF89a"],
        'application/pdf' => ["%PDF-"],
    ];

    /**
     * Execute the validate operation.
     *
     * @return mixed
     */
    public function validate(array $file, array $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf'], int $maxBytes = 5_242_880): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Upload failed');
        }
        $path = (string) ($file['tmp_name'] ?? '');
        $size = (int) ($file['size'] ?? 0);
        if ($path === '' || !is_uploaded_file($path)) {
            throw new RuntimeException('Invalid upload');
        }
        if ($size <= 0 || $size > $maxBytes) {
            throw new RuntimeException('Upload size is invalid');
        }
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new RuntimeException('Upload cannot be read');
        }
        $header = fread($handle, 512);
        fclose($handle);
        if (!is_string($header)) {
            throw new RuntimeException('Upload cannot be read');
        }
        $mime = null;
        foreach (self::SIGNATURES as $candidate => $signatures) {
            foreach ($signatures as $signature) {
                if (str_starts_with($header, $signature)) {
                    $mime = $candidate;
                    break 2;
                }
            }
        }
        if ($mime === null || !in_array($mime, $allowedMimeTypes, true)) {
            throw new RuntimeException('Upload type is not allowed');
        }
        return ['mime' => $mime, 'size' => $size];
    }
}
