<?php

/**
 * app/Tools/ToolRegistry.php component for the AAF platform.
 */

declare(strict_types=1);

namespace App\Tools;

/**
 * ToolRegistry class implementation.
 */
final class ToolRegistry
{
    /** @var array<string, \\App\\Tools\\Contracts\\AbstractTool> */
    private static array $addonTools = [];

    /**
     * Register an add-on tool after its signed provider has been loaded.
     */
    public static function register(\\App\\Tools\\Contracts\\AbstractTool $tool): void
    {
        $slug = $tool->slug();
        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
            throw new \\InvalidArgumentException('Add-on tool slug is invalid.');
        }
        self::$addonTools[$slug] = $tool;
    }

    public static function unregister(string $slug): void
    {
        unset(self::$addonTools[$slug]);
    }

    /**
     * Execute the all operation.
     *
     * @return mixed
     */
    public static function all(): array
    {
        $classes = [
            Seo\MetaTagGenerator::class, Seo\KeywordDensity::class, Seo\RobotsTxtGenerator::class,
            Seo\SitemapBuilder::class, Seo\SlugGenerator::class, Seo\SerpPreview::class,
            Seo\RedirectGenerator::class, Seo\CanonicalUrlGenerator::class,
            Text\WordCounter::class, Text\CaseConverter::class, Text\LoremIpsum::class,
            Text\TextReverser::class, Text\RemoveDuplicates::class, Text\WhitespaceCleaner::class,
            Text\MarkdownPreview::class,
            Image\ImageResizer::class, Image\ImageCropper::class, Image\ImageCompressor::class,
            Image\FormatConverter::class, Image\WatermarkTool::class, Image\Base64Image::class,
            Developer\JsonFormatter::class, Developer\RegexTester::class, Developer\HashGenerator::class,
            Developer\UuidGenerator::class, Developer\TimestampConverter::class, Developer\UrlEncoder::class,
            Calculator\PercentageCalculator::class, Calculator\LoanCalculator::class, Calculator\BmiCalculator::class,
            Calculator\AgeCalculator::class, Calculator\UnitConverter::class,
        ];
        $coreTools = array_map(static fn(string $class): object => new $class(), $classes);
        $registered = [];
        foreach (self::$addonTools as $tool) {
            $registered[] = $tool;
        }
        return array_merge($coreTools, $registered);
    }
}
