<?php

declare(strict_types=1);

namespace App\Tools;

use App\Tools\Contracts\ToolResult;

final class ToolProcessor
{
    public static function process(string $slug, array $input): ToolResult
    {
        $text = trim((string) ($input['text'] ?? $input['url'] ?? $input['value'] ?? $input['input'] ?? ''));
        $data = match ($slug) {
            'meta-tag-generator' => ['html' => '<title>' . htmlspecialchars(trim((string) ($input['title'] ?? ''))) . '</title>' . PHP_EOL . '<meta name="description" content="' . htmlspecialchars(trim((string) ($input['description'] ?? ''))) . '">'],
            'keyword-density' => self::keywordDensity($text),
            'robots-txt-generator' => ['robots_txt' => "User-agent: " . trim((string) ($input['agent'] ?? '*')) . "\nAllow: /\nSitemap: " . trim((string) ($input['sitemap'] ?? ''))],
            'sitemap-builder' => ['xml' => self::sitemapXml((array) ($input['urls'] ?? []))],
            'slug-generator' => ['slug' => self::slug($text)],
            'serp-preview' => ['title' => trim((string) ($input['title'] ?? '')), 'description' => trim((string) ($input['description'] ?? '')), 'url' => trim((string) ($input['url'] ?? ''))],
            'redirect-generator' => ['rule' => 'Redirect 301 ' . trim((string) ($input['source'] ?? '')) . ' ' . trim((string) ($input['target'] ?? ''))],
            'canonical-url-generator' => ['canonical' => '<link rel="canonical" href="' . htmlspecialchars(trim((string) ($input['url'] ?? ''))) . '">'],
            'word-counter' => ['words' => str_word_count($text), 'characters' => strlen($text), 'lines' => substr_count($text, "\n") + ($text === '' ? 0 : 1)],
            'case-converter' => ['output' => match ((string) ($input['case'] ?? 'upper')) { 'lower' => strtolower($text), 'title' => ucwords(strtolower($text)), default => strtoupper($text) }],
            'lorem-ipsum' => ['output' => implode(' ', array_fill(0, max(1, min(100, (int) ($input['paragraphs'] ?? 1))), 'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.'))],
            'text-reverser' => ['output' => strrev($text)],
            'remove-duplicates' => ['output' => implode("\n", array_unique(preg_split('/\R/', $text) ?: []))],
            'whitespace-cleaner' => ['output' => preg_replace('/[ \t]+/', ' ', preg_replace('/\s*\n\s*/', "\n", $text)) ?? $text],
            'markdown-preview' => ['html' => nl2br(htmlspecialchars($text))],
            'image-resizer' => self::imageOperation($input, 'resize'),
            'image-cropper' => self::imageOperation($input, 'crop'),
            'image-compressor' => self::imageOperation($input, 'compress'),
            'format-converter' => self::imageOperation($input, 'convert'),
            'watermark-tool' => self::imageOperation($input, 'watermark'),
            'base64-image' => ['base64' => 'data:' . (string) ($input['mime'] ?? 'application/octet-stream') . ';base64,' . base64_encode($text)],
            'json-formatter' => self::jsonFormatter($text),
            'regex-tester' => ['matches' => self::regexMatches((string) ($input['pattern'] ?? ''), $text)],
            'hash-generator' => ['md5' => md5($text), 'sha1' => sha1($text), 'sha256' => hash('sha256', $text)],
            'uuid-generator' => ['uuid' => sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x', mt_rand(0, 65535), mt_rand(0, 65535), mt_rand(0, 65535), mt_rand(16384, 20479), mt_rand(32768, 49151), mt_rand(0, 65535), mt_rand(0, 65535), mt_rand(0, 65535))],
            'timestamp-converter' => ['unix' => is_numeric($text) ? (int) $text : strtotime($text), 'iso8601' => is_numeric($text) ? gmdate(DATE_ATOM, (int) $text) : gmdate(DATE_ATOM, strtotime($text) ?: time())],
            'url-encoder' => ['encoded' => rawurlencode($text), 'decoded' => rawurldecode($text)],
            'percentage-calculator' => self::percentage((array) $input),
            'loan-calculator' => self::loan((array) $input),
            'bmi-calculator' => self::bmi((array) $input),
            'age-calculator' => self::age((array) $input),
            'unit-converter' => self::units((array) $input),
            default => ['output' => $text],
        };
        return new ToolResult(true, $data);
    }

    private static function keywordDensity(string $text): array
    {
        preg_match_all('/[\pL\pN]+/u', strtolower($text), $matches);
        $counts = array_count_values($matches[0] ?? []);
        arsort($counts);
        $total = array_sum($counts);
        $output = [];
        foreach (array_slice($counts, 0, 20, true) as $word => $count) {
            $output[] = ['word' => $word, 'count' => $count, 'density' => $total ? round($count * 100 / $total, 2) : 0];
        }
        return ['keywords' => $output];
    }

    private static function sitemapXml(array $urls): array
    {
        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">";
        foreach ($urls as $url) {
            $xml .= "\n  <url><loc>" . htmlspecialchars((string) $url) . "</loc></url>";
        }
        return ['xml' => $xml . "\n</urlset>"];
    }

    private static function slug(string $text): string
    {
        $text = strtolower(trim($text));
        $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
        return trim($text, '-');
    }

    private static function imageOperation(array $input, string $operation): array
    {
        $source = (string) ($input['path'] ?? $input['filename'] ?? '');
        $root = dirname(__DIR__, 2);
        $candidate = str_starts_with($source, '/') ? $source : $root . '/' . ltrim($source, '/');
        $safeSource = realpath($candidate);
        if ($safeSource === false || !is_file($safeSource) || str_contains($safeSource, "\0")) {
            return ['operation' => $operation, 'error' => 'A valid uploaded image path is required.', 'filename' => (string) $source];
        }
        if (!extension_loaded('gd')) {
            $png = self::pngOperation($safeSource, $operation, $input);
            return $png ?? ['operation' => $operation, 'error' => 'Pure-PHP image fallback supports PNG images only.', 'filename' => basename($safeSource)];
        }
        $image = @imagecreatefromstring((string) file_get_contents($safeSource));
        if ($image === false) {
            return ['operation' => $operation, 'error' => 'Unsupported or invalid image.', 'filename' => basename($safeSource)];
        }
        $width = imagesx($image);
        $height = imagesy($image);
        $targetWidth = max(1, min($width, (int) ($input['width'] ?? $width)));
        $targetHeight = max(1, min($height, (int) ($input['height'] ?? $height)));
        if ($operation === 'resize') {
            $output = imagecreatetruecolor($targetWidth, $targetHeight);
            imagecopyresampled($output, $image, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);
        } elseif ($operation === 'crop') {
            $output = imagecrop($image, ['x' => 0, 'y' => 0, 'width' => $targetWidth, 'height' => $targetHeight]);
        } else {
            $output = $image;
        }
        if ($output === false) {
            imagedestroy($image);
            return ['operation' => $operation, 'error' => 'Image operation failed.'];
        }
        $directory = $root . '/public/uploads';
        if (!is_dir($directory)) {
            mkdir($directory, 0700, true);
        }
        $target = $directory . '/' . pathinfo($safeSource, PATHINFO_FILENAME) . '-' . $operation . '-' . bin2hex(random_bytes(4)) . '.jpg';
        imagejpeg($output, $target, max(10, min(100, (int) ($input['quality'] ?? 85))));
        if ($output !== $image) {
            imagedestroy($output);
        }
        imagedestroy($image);
        return ['operation' => $operation, 'output' => '/uploads/' . basename($target)];
    }

    private static function pngOperation(string $source, string $operation, array $input): ?array
    {
        $decoded = self::decodePng((string) file_get_contents($source));
        if ($decoded === null) {
            return null;
        }
        [$width, $height, $pixels] = $decoded;
        $targetWidth = max(1, min($width, (int) ($input['width'] ?? $width)));
        $targetHeight = max(1, min($height, (int) ($input['height'] ?? $height)));
        if ($operation === 'resize') {
            $output = self::resizePixels($pixels, $width, $height, $targetWidth, $targetHeight);
            $width = $targetWidth;
            $height = $targetHeight;
        } elseif ($operation === 'crop') {
            $output = [];
            for ($y = 0; $y < $targetHeight; $y++) {
                for ($x = 0; $x < $targetWidth; $x++) {
                    $output[] = $pixels[$y * $width + $x] ?? [0, 0, 0, 0];
                }
            }
            $width = $targetWidth;
            $height = $targetHeight;
        } else {
            $output = $pixels;
            if ($operation === 'watermark') {
                $step = max(1, intdiv($height, 5));
                for ($y = 0; $y < min($height, $step * 2); $y++) {
                    for ($x = 0; $x < min($width, 40); $x++) {
                        $output[$y * $width + $x] = [255, 255, 255, 255];
                    }
                }
            }
        }
        $directory = dirname(__DIR__, 2) . '/public/uploads';
        if (!is_dir($directory)) mkdir($directory, 0700, true);
        $target = $directory . '/' . pathinfo($source, PATHINFO_FILENAME) . '-' . $operation . '-' . bin2hex(random_bytes(4)) . '.png';
        if (!file_put_contents($target, self::encodePng($width, $height, $output))) {
            return ['operation' => $operation, 'error' => 'Unable to write output image.'];
        }
        return ['operation' => $operation, 'output' => '/uploads/' . basename($target)];
    }

    private static function decodePng(string $data): ?array
    {
        if (substr($data, 0, 8) !== "\x89PNG\r\n\x1a\n") return null;
        $offset = 8;
        $idat = '';
        $header = null;
        while ($offset < strlen($data)) {
            $length = unpack('N', substr($data, $offset, 4))[1];
            $type = substr($data, $offset + 4, 4);
            $chunk = substr($data, $offset + 8, $length);
            $offset += 12 + $length;
            if ($type === 'IHDR') $header = unpack('Nwidth/Nheight/Cbit_depth/Ccolor_type/Ccompression/Cfilter/Cinterlace', $chunk);
            if ($type === 'IDAT') $idat .= $chunk;
            if ($type === 'IEND') break;
        }
        if ($header === null || ($header['bit_depth'] ?? 0) !== 8 || ($header['interlace'] ?? 1) !== 0) return null;
        $colorType = (int) $header['color_type'];
        $channels = $colorType === 6 ? 4 : ($colorType === 2 ? 3 : ($colorType === 4 ? 2 : ($colorType === 0 ? 1 : 0)));
        if ($channels === 0) return null;
        $raw = @gzuncompress($idat);
        if (!is_string($raw)) return null;
        $width = (int) $header['width'];
        $height = (int) $header['height'];
        $stride = $width * $channels;
        $rows = [];
        $pos = 0;
        $previous = array_fill(0, $stride, 0);
        for ($y = 0; $y < $height; $y++) {
            $filter = ord($raw[$pos++]);
            $row = [];
            for ($x = 0; $x < $stride; $x++) {
                $value = ord($raw[$pos++]);
                $left = $x >= $channels ? $row[$x - $channels] : 0;
                $up = $previous[$x];
                $upperLeft = $x >= $channels ? $previous[$x - $channels] : 0;
                $row[] = match ($filter) {
                    1 => ($value + $left) & 255,
                    2 => ($value + $up) & 255,
                    3 => ($value + intdiv($left + $up, 2)) & 255,
                    4 => ($value + self::paeth($left, $up, $upperLeft)) & 255,
                    default => $value,
                };
            }
            $rows[] = $row;
            $previous = $row;
        }
        $pixels = [];
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $i = $x * $channels;
                $pixels[] = $channels === 1 ? [$rows[$y][$i], $rows[$y][$i], $rows[$y][$i], 255]
                    : ($channels === 2 ? [$rows[$y][$i], $rows[$y][$i], $rows[$y][$i], $rows[$y][$i + 1]]
                        : ($channels === 3 ? [$rows[$y][$i], $rows[$y][$i + 1], $rows[$y][$i + 2], 255]
                            : [$rows[$y][$i], $rows[$y][$i + 1], $rows[$y][$i + 2], $rows[$y][$i + 3]]));
            }
        }
        return [$width, $height, $pixels];
    }

    private static function paeth(int $a, int $b, int $c): int
    {
        $p = $a + $b - $c; $pa = abs($p - $a); $pb = abs($p - $b); $pc = abs($p - $c);
        return $pa <= $pb && $pa <= $pc ? $a : ($pb <= $pc ? $b : $c);
    }

    private static function resizePixels(array $pixels, int $width, int $height, int $newWidth, int $newHeight): array
    {
        $output = [];
        for ($y = 0; $y < $newHeight; $y++) {
            $sourceY = min($height - 1, intdiv($y * $height, $newHeight));
            for ($x = 0; $x < $newWidth; $x++) {
                $sourceX = min($width - 1, intdiv($x * $width, $newWidth));
                $output[] = $pixels[$sourceY * $width + $sourceX];
            }
        }
        return $output;
    }

    private static function encodePng(int $width, int $height, array $pixels): string
    {
        $raw = '';
        for ($y = 0; $y < $height; $y++) {
            $raw .= "\0";
            for ($x = 0; $x < $width; $x++) {
                $pixel = $pixels[$y * $width + $x];
                $raw .= chr((int)$pixel[0]) . chr((int)$pixel[1]) . chr((int)$pixel[2]) . chr((int)$pixel[3]);
            }
        }
        $chunk = static function(string $type, string $data): string {
            return pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
        };
        $header = pack('NNCCCCC', $width, $height, 8, 6, 0, 0, 0);
        return "\x89PNG\r\n\x1a\n" . $chunk('IHDR', $header) . $chunk('IDAT', gzcompress($raw, 9)) . $chunk('IEND', '');
    }

    private static function jsonFormatter(string $text): array
    {
        $decoded = json_decode($text, true);
        if (!is_array($decoded) && $decoded !== null) {
            $decoded = json_decode($text);
        }
        if (json_last_error() !== JSON_ERROR_NONE) {
            return ['error' => json_last_error_msg()];
        }
        return ['formatted' => json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)];
    }

    private static function regexMatches(string $pattern, string $text): array
    {
        $matches = [];
        if ($pattern !== '' && @preg_match($pattern, $text, $matches) !== false) {
            preg_match_all($pattern, $text, $all);
            return $all[0] ?? [];
        }
        return [];
    }

    private static function percentage(array $input): array
    {
        $value = (float) ($input['value'] ?? 0);
        $total = (float) ($input['total'] ?? 0);
        return ['result' => $total == 0.0 ? null : $value * 100 / $total];
    }

    private static function loan(array $input): array
    {
        $principal = (float) ($input['principal'] ?? 0);
        $annual = (float) ($input['annual_rate'] ?? 0) / 100 / 12;
        $months = (int) ($input['months'] ?? 0);
        $payment = $months > 0 && $annual > 0 ? $principal * $annual / (1 - pow(1 + $annual, -$months)) : ($months > 0 ? $principal / $months : 0);
        return ['monthly_payment' => round($payment, 2)];
    }

    private static function bmi(array $input): array
    {
        $height = (float) ($input['height_cm'] ?? 0) / 100;
        return ['bmi' => $height > 0 ? round((float) ($input['weight_kg'] ?? 0) / ($height * $height), 2) : null];
    }

    private static function age(array $input): array
    {
        $birth = strtotime((string) ($input['birth_date'] ?? ''));
        if ($birth === false) {
            return ['error' => 'Invalid birth date'];
        }
        $age = (int) date('Y') - (int) date('Y', $birth);
        if ((date('md') < date('md', $birth))) {
            $age--;
        }
        return ['years' => $age];
    }

    private static function units(array $input): array
    {
        $value = (float) ($input['value'] ?? 0);
        $from = (string) ($input['from'] ?? 'm');
        $to = (string) ($input['to'] ?? 'cm');
        $meters = ['mm' => 0.001, 'cm' => 0.01, 'm' => 1, 'km' => 1000];
        $result = isset($meters[$from], $meters[$to]) ? $value * $meters[$from] / $meters[$to] : null;
        return ['result' => $result];
    }
}
