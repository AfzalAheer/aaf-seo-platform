<?php
declare(strict_types=1);
namespace AAF\Queue;
/**
 * CronScheduler class implementation.
 */
final class CronScheduler {
    /** @param array<string, callable|array{expression:string,task:callable}> $tasks */
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct(private readonly array $tasks){}
    /**
     * Execute the run operation.
     *
     * @return mixed
     */
    public function run(?int $timestamp = null): array
    {
        $timestamp ??= time();
        $ran = [];
        foreach ($this->tasks as $name => $definition) {
            if (is_callable($definition)) {
                $task = $definition;
            } elseif (is_array($definition) && isset($definition['task']) && is_callable($definition['task'])) {
                if (!$this->due((string) ($definition['expression'] ?? '* * * * *'), $timestamp)) {
                    continue;
                }
                $task = $definition['task'];
            } else {
                continue;
            }
            $task();
            $ran[] = (string) $name;
        }
        return $ran;
    }

    /**
     * Execute the due operation.
     *
     * @return mixed
     */
    public function due(string $expression, int $timestamp): bool
    {
        $parts = preg_split('/\s+/', trim($expression));
        if (!is_array($parts) || count($parts) !== 5) {
            return false;
        }
        return $this->matches($parts[0], (int) gmdate('i', $timestamp), 0, 59)
            && $this->matches($parts[1], (int) gmdate('G', $timestamp), 0, 23)
            && $this->matches($parts[2], (int) gmdate('j', $timestamp), 1, 31)
            && $this->matches($parts[3], (int) gmdate('n', $timestamp), 1, 12)
            && $this->matches($parts[4], (int) gmdate('w', $timestamp), 0, 7);
    }

    /**
     * Execute the matches operation.
     *
     * @return mixed
     */
    private function matches(string $field, int $value, int $minimum, int $maximum): bool
    {
        if ($field === '*') {
            return true;
        }
        foreach (explode(',', $field) as $segment) {
            if (preg_match('/^(\d+)$/', $segment, $match) && (int) $match[1] === ($maximum === 7 && $value === 0 ? 7 : $value)) {
                return true;
            }
            if (preg_match('/^(\d+)-(\d+)$/', $segment, $match)) {
                $start = (int) $match[1];
                $end = (int) $match[2];
                if ($value >= $start && $value <= $end) {
                    return true;
                }
            }
            if (preg_match('#^\*/(\d+)$#', $segment, $match) && $value % (int) $match[1] === 0) {
                return true;
            }
        }
        return false;
    }
}
