<?php

declare(strict_types=1);

namespace App;

final class EventHub
{
    /** @var array<class-string, list<callable>> */
    private array $listeners = [];

    /**
     * @template T of object
     * @param class-string<T> $eventType
     * @param callable(T): void $listener
     */
    public function subscribe(string $eventType, callable $listener): void
    {
        $this->listeners[$eventType][] = $listener;
    }

    public function publish(object $event): void
    {
        foreach ($this->listeners[$event::class] ?? [] as $listener) {
            $listener($event);
        }
    }
}
