<?php

declare(strict_types=1);

namespace App\Frame\Manifest;

final class StateConfig
{
    public const STRATEGIES = ['url', 'local', 'session', 'none'];

    /**
     * @param  list<string>  $urlParams
     * @param  list<string>  $localKeys
     */
    public function __construct(
        public readonly string $strategy = 'none',
        public readonly array $urlParams = [],
        public readonly array $localKeys = [],
    ) {
        if (! in_array($strategy, self::STRATEGIES, true)) {
            throw new \InvalidArgumentException("Invalid state strategy: {$strategy}");
        }
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'strategy' => $this->strategy,
            'url_params' => $this->urlParams,
            'local_keys' => $this->localKeys,
        ];
    }
}
