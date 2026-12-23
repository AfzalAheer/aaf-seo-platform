<?php

declare(strict_types=1);

namespace App\Tools\Contracts;

abstract class AbstractTool implements ToolInterface
{
    public function __construct(private readonly string $slug, private readonly string $name)
    {
    }

    public function slug(): string
    {
        return $this->slug;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function execute(array $input): ToolResult
    {
        $errors = $this->validate($input);
        return $errors === [] ? $this->run($input) : new ToolResult(false, [], $errors);
    }

    protected function validate(array $input): array
    {
        $requiredBySlug = [
            'meta-tag-generator' => ['title', 'description'],
            'keyword-density' => ['text'],
            'robots-txt-generator' => ['agent'],
            'sitemap-builder' => ['urls'],
            'slug-generator' => ['text'],
            'serp-preview' => ['title', 'description', 'url'],
            'redirect-generator' => ['source', 'target'],
            'canonical-url-generator' => ['url'],
            'word-counter' => ['text'],
            'case-converter' => ['text'],
            'text-reverser' => ['text'],
            'remove-duplicates' => ['text'],
            'whitespace-cleaner' => ['text'],
            'markdown-preview' => ['text'],
            'image-resizer' => ['path'],
            'image-cropper' => ['path'],
            'image-compressor' => ['path'],
            'format-converter' => ['path'],
            'watermark-tool' => ['path'],
            'base64-image' => ['text'],
            'json-formatter' => ['text'],
            'regex-tester' => ['pattern', 'text'],
            'hash-generator' => ['text'],
            'timestamp-converter' => ['text'],
            'url-encoder' => ['text'],
            'percentage-calculator' => ['value', 'total'],
            'loan-calculator' => ['principal', 'annual_rate', 'months'],
            'bmi-calculator' => ['height_cm', 'weight_kg'],
            'age-calculator' => ['birth_date'],
            'unit-converter' => ['value', 'from', 'to'],
        ];
        $keys = $requiredBySlug[$this->slug()] ?? [];
        $errors = $this->required($input, $keys);
        if ($this->slug() === 'json-formatter' && isset($input['text'])) {
            json_decode((string) $input['text']);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $errors[] = 'Invalid JSON.';
            }
        }
        return array_values(array_unique($errors));
    }

    abstract protected function run(array $input): ToolResult;

    protected function required(array $input, array $keys, int $maxLength = 100000): array
    {
        $errors = [];
        foreach ($keys as $key) {
            if (!array_key_exists($key, $input)) {
                $errors[] = "The {$key} field is required.";
                continue;
            }
            $value = $input[$key];
            $text = is_array($value) ? json_encode($value, JSON_UNESCAPED_SLASHES) : (string) $value;
            if ($text === false || trim($text) === '') {
                $errors[] = "The {$key} field is required.";
            } elseif (strlen($text) > $maxLength) {
                $errors[] = "The {$key} field exceeds the allowed length.";
            }
        }
        return $errors;
    }
}
