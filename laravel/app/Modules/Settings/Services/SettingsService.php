<?php

declare(strict_types=1);

namespace App\Modules\Settings\Services;

use App\Frame\Contracts\EventBus;
use App\Modules\Settings\Models\Setting;
use Illuminate\Support\Facades\Cache;

final class SettingsService
{
    private const CACHE_PREFIX = 'settings:';

    public function __construct(
        private readonly EventBus $events,
    ) {}

    public function get(string $group, string $key, mixed $default = null): mixed
    {
        $cached = Cache::get(self::CACHE_PREFIX."{$group}:{$key}");
        if ($cached !== null) {
            return $cached === '__null__' ? $default : $cached;
        }
        $row = Setting::query()->where('group', $group)->where('key', $key)->first();
        if (! $row) {
            Cache::put(self::CACHE_PREFIX."{$group}:{$key}", '__null__', 300);

            return $default;
        }
        Cache::put(self::CACHE_PREFIX."{$group}:{$key}", $row->value, 300);

        return $row->value;
    }

    public function set(string $group, string $key, mixed $value, string $type = 'string', bool $isSecret = false): Setting
    {
        $row = Setting::query()->updateOrCreate(
            ['group' => $group, 'key' => $key],
            ['value' => $value, 'type' => $type, 'is_secret' => $isSecret],
        );
        Cache::forget(self::CACHE_PREFIX."{$group}:{$key}");
        $this->events->emit('settings.changed', [
            'group' => $group,
            'key' => $key,
            'type' => $type,
        ], 'settings-shard');

        return $row;
    }

    public function delete(string $group, string $key): bool
    {
        $deleted = (bool) Setting::query()->where('group', $group)->where('key', $key)->delete();
        Cache::forget(self::CACHE_PREFIX."{$group}:{$key}");

        return $deleted;
    }

    /** @return array<string, mixed> */
    public function group(string $group): array
    {
        return Setting::query()->where('group', $group)
            ->get()
            ->reduce(function (array $acc, Setting $s): array {
                $acc[$s->key] = $s->is_secret ? '****' : $s->value;

                return $acc;
            }, []);
    }
}
