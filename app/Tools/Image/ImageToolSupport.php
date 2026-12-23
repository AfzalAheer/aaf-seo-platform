<?php

/**
 * app/Tools/Image/ImageToolSupport.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Tools\Image;

/**
 * ImageToolSupport class implementation.
 */
final class ImageToolSupport
{
    /**
     * Execute the source operation.
     *
     * @return mixed
     */
    public static function source(array $input): array
    {
        $source = (string) ($input['path'] ?? $input['file'] ?? '');
        if ($source === '') {
            return [null, 'Choose an image file or provide an uploaded image path.'];
        }
        $candidate = str_starts_with($source, '/') ? $source : dirname(__DIR__, 3) . '/' . ltrim($source, '/');
        $real = realpath($candidate);
        if ($real === false || !is_file($real)) {
            return [null, 'The supplied image path does not exist or is not accessible.'];
        }
        if (!extension_loaded('gd')) {
            return [null, 'The PHP GD extension is required for image processing.'];
        }
        $image = @imagecreatefromstring((string) file_get_contents($real));
        if ($image === false) {
            return [null, 'The selected file is not a supported readable image.'];
        }
        return [$image, null, $real];
    }

    /**
     * Execute the outputDirectory operation.
     *
     * @return mixed
     */
    public static function outputDirectory(): string
    {
        $directory = dirname(__DIR__, 3) . '/public/uploads';
        if (!is_dir($directory)) {
            mkdir($directory, 0700, true);
        }
        return $directory;
    }

    /**
     * Execute the save operation.
     *
     * @return mixed
     */
    public static function save(\GdImage $image, string $format, int $quality, string $operation): array
    {
        $directory = self::outputDirectory();
        $extension = $format === 'jpeg' ? 'jpg' : $format;
        $target = $directory . '/' . $operation . '-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(5)) . '.' . $extension;
        $saved = false;
        if ($format === 'png') {
            $saved = imagepng($image, $target, max(0, min(9, intdiv(100 - $quality, 11))));
        } elseif ($format === 'webp' && function_exists('imagewebp')) {
            $saved = imagewebp($image, $target, $quality);
        } else {
            $saved = imagejpeg($image, $target, $quality);
        }
        imagedestroy($image);
        if (!$saved) {
            return [null, 'The processed image could not be written to disk.'];
        }
        return ['/uploads/' . basename($target), null];
    }

    /**
     * Execute the font operation.
     *
     * @return mixed
     */
    public static function font(): string
    {
        $candidates = [
            '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
            '/usr/share/fonts/truetype/liberation2/LiberationSans-Regular.ttf',
        ];
        foreach ($candidates as $font) {
            if (is_file($font)) {
                return $font;
            }
        }
        return '';
    }
}
