<?php

declare(strict_types=1);

namespace App\Modules\Settings\Livewire;

use App\Modules\Settings\Models\Setting;
use App\Modules\Settings\Services\SettingsService;
use Livewire\Component;

class SettingsPage extends Component
{
    public string $group = 'general';

    public string $key = '';

    public string $value = '';

    public function save(SettingsService $service): void
    {
        if (trim($this->key) === '') {
            return;
        }
        $service->set($this->group, $this->key, $this->value);
        $this->key = '';
        $this->value = '';
    }

    public function delete(string $group, string $key, SettingsService $service): void
    {
        $service->delete($group, $key);
    }

    public function render()
    {
        return view('settings::page', [
            'settings' => Setting::query()->orderBy('group')->orderBy('key')->get()->groupBy('group'),
        ])->layout('layouts.app', ['title' => 'Settings']);
    }
}
