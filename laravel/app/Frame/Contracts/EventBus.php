<?php

declare(strict_types=1);

namespace App\Frame\Contracts;

interface EventBus
{
    /**
     * Publish an event.
     *
     * @param  array<string,mixed>  $payload
     */
    public function emit(string $type, array $payload = [], ?string $source = null): void;

    /**
     * Subscribe to events. Pattern supports wildcards (e.g. "document.*").
     *
     * @param  callable(string $type, array<string,mixed> $payload, string $source, int $sequence): void  $listener
     */
    public function subscribe(string $pattern, callable $listener): string;

    public function unsubscribe(string $subscriptionId): void;

    /**
     * Recent events, optionally filtered by type and/or source.
     *
     * @return list<array<string,mixed>>
     */
    public function history(?string $typePattern = null, ?string $source = null, int $limit = 100): array;

    /** @return list<string> */
    public function eventTypes(): array;

    /** @return list<string> */
    public function sources(): array;
}
