<?php

declare(strict_types=1);

namespace AAF\Events;

/** Lightweight in-process event dispatcher with deterministic priority order. */
final class EventDispatcher
{
    /** @var array<string, array<int, array{listener:callable,priority:int,sequence:int}>> */
    private array $listeners = [];
    private int $sequence = 0;

    public function listen(string $event, callable $listener, int $priority = 10): void
    {
        $this->listeners[$event][] = ['listener'=>$listener,'priority'=>$priority,'sequence'=>$this->sequence++];
    }

    public function dispatch(string $event, mixed $payload = null): mixed
    {
        $listeners = $this->listeners[$event] ?? [];
        usort($listeners, static fn(array $a,array $b): int => ($a['priority'] <=> $b['priority']) ?: ($a['sequence'] <=> $b['sequence']));
        foreach ($listeners as $entry) $payload = ($entry['listener'])($payload);
        return $payload;
    }

    public function clear(string $event): void
    {
        unset($this->listeners[$event]);
    }

    public function listenerCount(string $event): int
    {
        return count($this->listeners[$event] ?? []);
    }
}
