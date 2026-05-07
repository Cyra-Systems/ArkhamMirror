<?php

declare(strict_types=1);

use App\Frame\Contracts\Shard;
use App\Frame\Frame;
use App\Frame\Manifest\ShardManifest;

it('registers and retrieves shards', function () {
    /** @var Frame $frame */
    $frame = app(Frame::class);

    $manifest = new ShardManifest(name: 'demo', version: '0.1.0');

    $shard = new class($manifest) implements Shard
    {
        public function __construct(private ShardManifest $m) {}

        public function name(): string
        {
            return 'demo';
        }

        public function version(): string
        {
            return '0.1.0';
        }

        public function description(): string
        {
            return '';
        }

        public function manifest(): ShardManifest
        {
            return $this->m;
        }
    };

    $frame->register($shard);
    expect($frame->shard('demo'))->toBe($shard);
    expect($frame->shards())->toHaveKey('demo');
});

it('reports the frame version from config', function () {
    /** @var Frame $frame */
    $frame = app(Frame::class);
    expect($frame->version())->toBe(config('shattered.frame_version'));
});
