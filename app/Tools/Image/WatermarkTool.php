<?php

/**
 * app/Tools/Image/WatermarkTool.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Tools\Image;

use App\Tools\Contracts\AbstractTool;
use App\Tools\Contracts\ToolResult;

/**
 * WatermarkTool class implementation.
 */
final class WatermarkTool extends AbstractTool
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct()
    {
        parent::__construct('watermark-tool', 'Text Watermark');
    }

    /**
     * Execute the inputSchema operation.
     *
     * @return mixed
     */
    public function inputSchema(): array
    {
        return [
            ['name' => 'path', 'label' => 'Source image', 'type' => 'file'],
            ['name' => 'text', 'label' => 'Watermark text', 'type' => 'text'],
            ['name' => 'size', 'label' => 'Text size', 'type' => 'number'],
            ['name' => 'opacity', 'label' => 'Opacity', 'type' => 'range'],
            ['name' => 'position', 'label' => 'Position', 'type' => 'select'],
        ];
    }

    /**
     * Execute the execute operation.
     *
     * @return mixed
     */
    public function execute(array $input): ToolResult
    {
        [$image, $error] = ImageToolSupport::source($input);
        if ($error !== null) return new ToolResult(false, [], [$error]);
        $text = trim((string) ($input['text'] ?? 'AAF'));
        $size = max(8, min(120, (int) ($input['size'] ?? 24)));
        $font = ImageToolSupport::font();
        $box = $font !== '' ? imagettfbbox($size, 0, $font, $text) : false;
        $textWidth = $box ? abs($box[4] - $box[0]) : strlen($text) * $size * .6;
        $textHeight = $box ? abs($box[5] - $box[1]) : $size;
        $position = (string) ($input['position'] ?? 'bottom-right');
        $margin = 16;
        $x = in_array($position, ['bottom-left', 'top-left'], true) ? $margin : imagesx($image) - $textWidth - $margin;
        $y = in_array($position, ['top-left', 'top-right'], true) ? $textHeight + $margin : imagesy($image) - $margin;
        $opacity = max(0, min(100, (int) ($input['opacity'] ?? 70)));
        $color = imagecolorallocatealpha($image, 255, 255, 255, (int) (127 * (1 - $opacity / 100)));
        if ($font !== '') imagettftext($image, $size, 0, (int) $x, (int) $y, $color, $font, $text);
        else imagestring($image, 5, (int) $x, (int) $y, $text, $color);
        [$url, $saveError] = ImageToolSupport::save($image, 'png', 90, 'watermarked');
        if ($saveError !== null) return new ToolResult(false, [], [$saveError]);
        return new ToolResult(true, ['output' => $url, 'download' => $url, 'metrics' => [['Text', $text], ['Size', $size], ['Position', $position]], 'table' => [['Property', 'Value'], ['Text', $text], ['Size', $size], ['Position', $position]], 'snippet' => $url], []);
    }
}
