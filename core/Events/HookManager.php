<?php

declare(strict_types=1);

namespace AAF\Events;

/**
 * HookManager class implementation.
 */
final class HookManager
{
    /** @var array<string, array<int, array{callback: callable, priority: int}>> */
    private array $actions = [];
    /** @var array<string, array<int, array{callback: callable, priority: int}>> */
    private array $filters = [];

    /**
     * Execute the addAction operation.
     *
     * @return mixed
     */
    public function addAction(string $hook, callable $callback, int $priority = 10): void
    {
        $this->actions[$hook][] = ['callback' => $callback, 'priority' => $priority];
    }

    /**
     * Execute the doAction operation.
     *
     * @return mixed
     */
    public function doAction(string $hook, mixed ...$arguments): void
    {
        foreach ($this->sorted($this->actions[$hook] ?? []) as $listener) {
            ($listener['callback'])(...$arguments);
        }
    }

    /**
     * Execute the addFilter operation.
     *
     * @return mixed
     */
    public function addFilter(string $hook, callable $callback, int $priority = 10): void
    {
        $this->filters[$hook][] = ['callback' => $callback, 'priority' => $priority];
    }

    /**
     * Execute the applyFilters operation.
     *
     * @return mixed
     */
    public function applyFilters(string $hook, mixed $value, mixed ...$arguments): mixed
    {
        foreach ($this->sorted($this->filters[$hook] ?? []) as $listener) {
            $value = ($listener['callback'])($value, ...$arguments);
        }
        return $value;
    }

    /** @param array<int, array{callback: callable, priority: int}> $listeners */
    /**
     * Execute the sorted operation.
     *
     * @return mixed
     */
    private function sorted(array $listeners): array
    {
        usort($listeners, static fn(array $a, array $b): int => $a['priority'] <=> $b['priority']);
        return $listeners;
    }
}
