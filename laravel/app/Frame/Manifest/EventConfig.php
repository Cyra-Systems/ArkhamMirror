<?php

declare(strict_types=1);

namespace App\Frame\Manifest;

final class EventConfig
{
    /**
     * @param  list<string>  $publishes
     * @param  list<string>  $subscribes
     */
    public function __construct(
        public readonly array $publishes = [],
        public readonly array $subscribes = [],
    ) {}

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'publishes' => $this->publishes,
            'subscribes' => $this->subscribes,
        ];
    }
}
