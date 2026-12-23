<?php

/**
 * app/Tools/ToolProcessor.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Tools;

use App\Tools\Contracts\ToolResult;

/**
 * ToolProcessor class implementation.
 */
final class ToolProcessor
{
    /**
     * Execute the process operation.
     *
     * @return mixed
     */
    public static function process(string $slug, array $input): ToolResult
    {
        $text = trim((string) ($input['text'] ?? $input['url'] ?? $input['value'] ?? $input['input'] ?? ''));
        $data = match ($slug) {
            'meta-tag-generator' => self::metaTags($input),
            'keyword-density' => self::keywordDensityText($input),
            'robots-txt-generator' => self::robotsTxt($input),
            'sitemap-builder' => self::sitemapBuilder($input),
            'slug-generator' => ['slug' => self::slug($text)],
            'serp-preview' => self::serpPreview($input),
            'redirect-generator' => self::redirectGenerator($input),
            'canonical-url-generator' => self::canonicalUrl($input),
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

    /**
     * Execute the keywordDensity operation.
     *
     * @return mixed
     */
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

    /**
     * Execute the metaTags operation.
     *
     * @return mixed
     */
    private static function metaTags(array $input): array
    {
        $title = trim((string) ($input['title'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));
        $html = '<title>' . htmlspecialchars($title) . '</title>' . PHP_EOL . '<meta name="description" content="' . htmlspecialchars($description) . '">';
        $url = trim((string) ($input['url'] ?? ''));
        $inspection = $url !== '' ? self::inspectUrl($url) : null;
        return ['html' => $html, 'inspection' => $inspection];
    }

    /**
     * Execute the keywordDensityText operation.
     *
     * @return mixed
     */
    private static function keywordDensityText(array $input): array
    {
        $text = trim((string) ($input['text'] ?? $input['url_text'] ?? ''));
        $url = trim((string) ($input['url'] ?? ''));
        $inspection = null;
        if ($url !== '') {
            $inspection = self::inspectUrl($url);
            $text = (string) ($inspection['text'] ?? $text);
        }
        return ['keywords' => self::keywordDensity($text)['keywords'] ?? [], 'inspection' => $inspection];
    }

    /**
     * Execute the robotsTxt operation.
     *
     * @return mixed
     */
    private static function robotsTxt(array $input): array
    {
        $generated = "User-agent: " . trim((string) ($input['agent'] ?? '*')) . "\nAllow: /\nSitemap: " . trim((string) ($input['sitemap'] ?? ''));
        $url = trim((string) ($input['url'] ?? ''));
        $inspection = null;
        if ($url !== '') {
            $parts = parse_url($url);
            $origin = ($parts['scheme'] ?? 'https') . '://' . ($parts['host'] ?? '');
            $inspection = self::fetchDocument(rtrim($origin, '/') . '/robots.txt', true);
        }
        return ['robots_txt' => $generated, 'inspection' => $inspection];
    }

    /**
     * Execute the sitemapBuilder operation.
     *
     * @return mixed
     */
    private static function sitemapBuilder(array $input): array
    {
        $urls = (array) ($input['urls'] ?? []);
        $source = trim((string) ($input['url'] ?? $input['source'] ?? ''));
        if ($source !== '') {
            $inspection = self::fetchDocument($source, true);
            if (preg_match_all('#<loc[^>]*>(.*?)</loc>#is', (string) ($inspection['body'] ?? ''), $matches)) {
                $urls = array_values(array_unique(array_merge($urls, array_map('trim', $matches[1]))));
            }
        }
        return array_merge(['urls' => $urls], self::sitemapXml($urls));
    }

    /**
     * Execute the serpPreview operation.
     *
     * @return mixed
     */
    private static function serpPreview(array $input): array
    {
        $url = trim((string) ($input['url'] ?? ''));
        $inspection = $url !== '' ? self::inspectUrl($url) : null;
        $title = trim((string) ($input['title'] ?? ($inspection['title'] ?? '')));
        $description = trim((string) ($input['description'] ?? ($inspection['description'] ?? '')));
        return ['title' => $title, 'description' => $description, 'url' => $url, 'inspection' => $inspection];
    }

    /**
     * Execute the redirectGenerator operation.
     *
     * @return mixed
     */
    private static function redirectGenerator(array $input): array
    {
        $source = trim((string) ($input['source'] ?? ''));
        $target = trim((string) ($input['target'] ?? ''));
        $status = (int) ($input['status'] ?? 301);
        $inspection = null;
        if (preg_match('#^https?://#i', $source)) $inspection = self::fetchDocument($source, true);
        return ['rule' => 'Redirect ' . ($status === 302 ? 302 : 301) . ' ' . $source . ' ' . $target, 'inspection' => $inspection];
    }

    /**
     * Execute the canonicalUrl operation.
     *
     * @return mixed
     */
    private static function canonicalUrl(array $input): array
    {
        $url = trim((string) ($input['url'] ?? ''));
        $inspection = $url !== '' ? self::inspectUrl($url) : null;
        $canonical = (string) ($inspection['canonical'] ?? $url);
        return ['canonical' => '<link rel="canonical" href="' . htmlspecialchars($canonical) . '">', 'inspection' => $inspection];
    }

    /**
     * Execute the inspectUrl operation.
     *
     * @return mixed
     */
    private static function inspectUrl(string $url): array
    {
        $document = self::fetchDocument($url, true);
        $html = (string) ($document['body'] ?? '');
        $title = '';
        $description = '';
        $canonical = '';
        if (preg_match('#<title[^>]*>(.*?)</title>#is', $html, $match)) $title = html_entity_decode(trim(strip_tags($match[1])), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (preg_match_all('#<meta[^>]+(?:name|property)=["\']([^"\']+)["\'][^>]+content=["\']([^"\']*)["\'][^>]*>#i', $html, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $attribute = strtolower($match[1]);
                if ($attribute === 'description') $description = html_entity_decode(trim($match[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
        }
        if (preg_match('#<link[^>]+rel=["\'][^"\']*canonical[^"\']*["\'][^>]+href=["\']([^"\']+)["\'][^>]*>#i', $html, $match)
            || preg_match('#<link[^>]+href=["\']([^"\']+)["\'][^>]+rel=["\'][^"\']*canonical[^"\']*["\'][^>]*>#i', $html, $match)) {
            $canonical = html_entity_decode(trim($match[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        $document['title'] = $title;
        $document['description'] = $description;
        $document['canonical'] = $canonical;
        $document['text'] = trim(preg_replace('/\s+/', ' ', strip_tags(preg_replace('#<(script|style)[^>]*>.*?</\\1>#is', ' ', $html) ?? $html)) ?? '');
        return $document;
    }

    /**
     * Execute the fetchDocument operation.
     *
     * @return mixed
     */
    private static function fetchDocument(string $url, bool $includeBody = false): array
    {
        if (!preg_match('#^https?://#i', $url)) return ['error' => 'URL must use HTTP or HTTPS.', 'status' => 0];
        $headers = [];
        $body = '';
        $status = 0;
        $effectiveUrl = $url;
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 5, CURLOPT_TIMEOUT => 12, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_USERAGENT => 'AAF SEO Tool/1.0', CURLOPT_HEADER => true]);
            $response = curl_exec($ch);
            if (is_string($response)) {
                $parts = preg_split("/\r?\n\r?\n/", $response, 2);
                $head = $parts[0] ?? '';
                $body = $parts[1] ?? '';
                if (preg_match('#HTTP/\S+\s+(\d{3})#', $head, $match)) $status = (int) $match[1];
                foreach (preg_split('/\r?\n/', $head) ?: [] as $line) {
                    if (str_contains($line, ':')) [$name, $value] = array_map('trim', explode(':', $line, 2));
                    if (isset($name)) $headers[strtolower($name)] = $value;
                }
            }
            $effectiveUrl = (string) (curl_getinfo($ch, CURLINFO_EFFECTIVE_URL) ?: $url);
            curl_close($ch);
        } else {
            $context = stream_context_create(['http' => ['timeout' => 12, 'user_agent' => 'AAF SEO Tool/1.0', 'follow_location' => 1]]);
            $body = @file_get_contents($url, false, $context);
            $status = 0;
            foreach ($http_response_header ?? [] as $line) {
                if (preg_match('#HTTP/\S+\s+(\d{3})#', $line, $match)) $status = (int) $match[1];
                if (str_contains($line, ':')) [$name, $value] = array_map('trim', explode(':', $line, 2));
                if (isset($name)) $headers[strtolower($name)] = $value;
            }
            if ($body === false) $body = '';
        }
        return ['url' => $url, 'effective_url' => $effectiveUrl, 'status' => $status, 'headers' => $headers, 'body' => $includeBody ? $body : '', 'error' => $status === 0 ? 'Unable to retrieve URL.' : null];
    }

    /**
     * Execute the sitemapXml operation.
     *
     * @return mixed
     */
    private static function sitemapXml(array $urls): array
    {
        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">";
        foreach ($urls as $url) {
            $xml .= "\n  <url><loc>" . htmlspecialchars((string) $url) . "</loc></url>";
        }
        return ['xml' => $xml . "\n</urlset>"];
    }

    /**
     * Execute the slug operation.
     *
     * @return mixed
     */
    private static function slug(string $text): string
    {
        $text = strtolower(trim($text));
        $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
        return trim($text, '-');
    }

    /**
     * Execute the imageOperation operation.
     *
     * @return mixed
     */
    private static function imageOperation(array $input, string $operation): array
    {
        $source = (string) ($input['path'] ?? $input['filename'] ?? '');
        $root = dirname(__DIR__, 2);
        $candidate = str_starts_with($source, '/') ? $source : $root . '/' . ltrim($source, '/');
        $safeSource = realpath($candidate);
        if ($safeSource === false || !is_file($safeSource) || str_contains($safeSource, "\0")) {
            return ['operation' => $operation, 'error' => 'A valid uploaded image path is required.', 'filename' => (string) $source];
        }
        $external = self::imageMagickOperation($safeSource, $operation, $input);
        if ($external !== null) {
            return $external;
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

    /**
     * Execute the imageMagickOperation operation.
     *
     * @return mixed
     */
    private static function imageMagickOperation(string $source, string $operation, array $input): ?array
    {
        $binary = trim((string) shell_exec('command -v magick 2>/dev/null'));
        if ($binary === '') $binary = trim((string) shell_exec('command -v convert 2>/dev/null'));
        if ($binary === '') {
            if (class_exists('Imagick')) {
                try {
                    $image = new \Imagick($source);
                    $width = max(1, (int) ($input['width'] ?? $image->getImageWidth()));
                    $height = max(1, (int) ($input['height'] ?? $image->getImageHeight()));
                    $directory = dirname(__DIR__, 2) . '/public/uploads';
                    if (!is_dir($directory)) mkdir($directory, 0700, true);
                    $target = $directory . '/' . pathinfo($source, PATHINFO_FILENAME) . '-' . $operation . '-' . bin2hex(random_bytes(4));
                    if ($operation === 'resize') { $image->resizeImage($width, $height, \Imagick::FILTER_LANCZOS, 1); $target .= '.png'; }
                    elseif ($operation === 'crop') { $image->cropImage($width, $height, 0, 0); $target .= '.png'; }
                    elseif ($operation === 'compress') { $image->setImageCompressionQuality(max(10, min(100, (int) ($input['quality'] ?? 85)))); $target .= '.jpg'; }
                    elseif ($operation === 'format') { $target .= '.jpg'; }
                    elseif ($operation === 'convert') { $target .= '.jpg'; }
                    elseif ($operation === 'watermark') { $draw = new \ImagickDraw(); $draw->setFillColor('#ffffff'); $draw->setFontSize(max(12, intdiv($image->getImageHeight(), 12))); $image->annotateImage($draw, 12, 30, 0, (string) ($input['text'] ?? 'AAF')); $target .= '.png'; }
                    $image->writeImage($target);
                    $image->clear();
                    return ['operation' => $operation, 'output' => '/uploads/' . basename($target)];
                } catch (\Throwable $e) {
                    return ['operation' => $operation, 'error' => 'Imagick processing failed: ' . $e->getMessage()];
                }
            }
            return null;
        }
        $directory = dirname(__DIR__, 2) . '/public/uploads';
        if (!is_dir($directory)) mkdir($directory, 0700, true);
        $base = $directory . '/' . pathinfo($source, PATHINFO_FILENAME) . '-' . $operation . '-' . bin2hex(random_bytes(4));
        $width = max(1, (int) ($input['width'] ?? 0));
        $height = max(1, (int) ($input['height'] ?? 0));
        $quality = max(10, min(100, (int) ($input['quality'] ?? 85)));
        $target = $base . ($operation === 'compress' || $operation === 'convert' || $operation === 'format-converter' ? '.jpg' : '.png');
        $args = match ($operation) {
            'resize' => '-resize ' . escapeshellarg(($width ?: 800) . 'x' . ($height ?: 800)),
            'crop' => '-crop ' . escapeshellarg(($width ?: 800) . 'x' . ($height ?: 800) . '+0+0') . ' +repage',
            'compress' => '-quality ' . escapeshellarg((string) $quality),
            'convert', 'format', 'format-converter' => '-quality ' . escapeshellarg((string) $quality),
            'watermark' => '-fill white -undercolor "#00000080" -gravity SouthEast -pointsize 24 -annotate +12+12 ' . escapeshellarg((string) ($input['text'] ?? 'AAF')),
            default => '',
        };
        $command = escapeshellarg($binary) . ' ' . escapeshellarg($source) . ' ' . $args . ' ' . escapeshellarg($target) . ' 2>&1';
        exec($command, $output, $status);
        if ($status !== 0 || !is_file($target)) return ['operation' => $operation, 'error' => 'ImageMagick processing failed.', 'detail' => implode("\n", $output)];
        return ['operation' => $operation, 'output' => '/uploads/' . basename($target)];
    }

    /**
     * Execute the pngOperation operation.
     *
     * @return mixed
     */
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

    /**
     * Execute the decodePng operation.
     *
     * @return mixed
     */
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

    /**
     * Execute the paeth operation.
     *
     * @return mixed
     */
    private static function paeth(int $a, int $b, int $c): int
    {
        $p = $a + $b - $c; $pa = abs($p - $a); $pb = abs($p - $b); $pc = abs($p - $c);
        return $pa <= $pb && $pa <= $pc ? $a : ($pb <= $pc ? $b : $c);
    }

    /**
     * Execute the resizePixels operation.
     *
     * @return mixed
     */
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

    /**
     * Execute the encodePng operation.
     *
     * @return mixed
     */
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

    /**
     * Execute the jsonFormatter operation.
     *
     * @return mixed
     */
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

    /**
     * Execute the regexMatches operation.
     *
     * @return mixed
     */
    private static function regexMatches(string $pattern, string $text): array
    {
        $matches = [];
        if ($pattern !== '' && @preg_match($pattern, $text, $matches) !== false) {
            preg_match_all($pattern, $text, $all);
            return $all[0] ?? [];
        }
        return [];
    }

    /**
     * Execute the percentage operation.
     *
     * @return mixed
     */
    private static function percentage(array $input): array
    {
        $value = (float) ($input['value'] ?? 0);
        $total = (float) ($input['total'] ?? 0);
        return ['result' => $total == 0.0 ? null : $value * 100 / $total];
    }

    /**
     * Execute the loan operation.
     *
     * @return mixed
     */
    private static function loan(array $input): array
    {
        $principal = (float) ($input['principal'] ?? 0);
        $annual = (float) ($input['annual_rate'] ?? 0) / 100 / 12;
        $months = (int) ($input['months'] ?? 0);
        $payment = $months > 0 && $annual > 0 ? $principal * $annual / (1 - pow(1 + $annual, -$months)) : ($months > 0 ? $principal / $months : 0);
        return ['monthly_payment' => round($payment, 2)];
    }

    /**
     * Execute the bmi operation.
     *
     * @return mixed
     */
    private static function bmi(array $input): array
    {
        $height = (float) ($input['height_cm'] ?? 0) / 100;
        return ['bmi' => $height > 0 ? round((float) ($input['weight_kg'] ?? 0) / ($height * $height), 2) : null];
    }

    /**
     * Execute the age operation.
     *
     * @return mixed
     */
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

    /**
     * Execute the units operation.
     *
     * @return mixed
     */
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
