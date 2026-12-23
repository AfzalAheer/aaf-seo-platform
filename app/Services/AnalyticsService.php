<?php

declare(strict_types=1);

namespace App\Services;

final class AnalyticsService
{
    public function __construct(private readonly string $file)
    {
    }

    public function record(string $path): void
    {
        $rows = $this->rows();
        $rows[] = ['date' => gmdate('Y-m-d'), 'path' => $path, 'created_at' => gmdate(DATE_ATOM)];
        file_put_contents($this->file, json_encode(array_slice($rows, -10000), JSON_UNESCAPED_SLASHES));
    }

    public function rows(): array
    {
        $rows = is_file($this->file) ? json_decode((string) file_get_contents($this->file), true) : [];
        return is_array($rows) ? $rows : [];
    }

    public function exportJson(): string
    {
        return json_encode($this->rows(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    public function exportCsv(): string
    {
        $rows = $this->rows();
        $output = fopen('php://temp', 'r+');
        fputcsv($output, ['date', 'path', 'created_at']);
        foreach ($rows as $row) {
            fputcsv($output, [(string) ($row['date'] ?? ''), (string) ($row['path'] ?? ''), (string) ($row['created_at'] ?? '')]);
        }
        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);
        return (string) $csv;
    }
}
