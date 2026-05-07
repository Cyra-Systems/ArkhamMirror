<?php

declare(strict_types=1);

/**
 * Generates skeleton module directories for every shard.
 * Overwrites generated files to keep them in sync with this template.
 *
 * Run: php scripts/generate_modules.php
 */

require __DIR__.'/../vendor/autoload.php';

$shardSpecs = [
    ['dashboard',       'Dashboard',       'System',    10, 'LayoutDashboard',    'Dashboard',        '/dashboard'],
    ['settings',        'Settings',        'System',    20, 'Settings',           'Settings',         '/settings'],
    ['projects',        'Projects',        'System',    30, 'FolderKanban',       'Projects',         '/projects'],

    ['documents',       'Documents',       'Data',      10, 'FileText',           'Documents',        '/documents'],
    ['ingest',          'Ingest',          'Data',      20, 'Upload',             'Ingest',           '/ingest'],
    ['parse',           'Parse',           'Data',      30, 'ScissorsLineDashed', 'Parse',            '/parse'],
    ['embed',           'Embed',           'Data',      40, 'Sparkles',           'Embed',            '/embed'],
    ['ocr',             'Ocr',             'Data',      50, 'ScanText',           'OCR',              '/ocr'],

    ['search',          'Search',          'Search',    10, 'Search',             'Search',           '/search'],

    ['entities',        'Entities',        'Analysis',  10, 'Users',              'Entities',         '/entities'],
    ['claims',          'Claims',          'Analysis',  20, 'Quote',              'Claims',           '/claims'],
    ['credibility',     'Credibility',     'Analysis',  30, 'BadgeCheck',         'Credibility',      '/credibility'],
    ['provenance',      'Provenance',      'Analysis',  40, 'GitBranch',          'Provenance',       '/provenance'],
    ['ach',             'Ach',             'Analysis',  50, 'TableProperties',    'ACH',              '/ach'],
    ['contradictions',  'Contradictions',  'Analysis',  60, 'AlertTriangle',      'Contradictions',   '/contradictions'],
    ['anomalies',       'Anomalies',       'Analysis',  70, 'Activity',           'Anomalies',        '/anomalies'],
    ['patterns',        'Patterns',        'Analysis',  80, 'Layers',             'Patterns',         '/patterns'],
    ['summary',         'Summary',         'Analysis',  90, 'BookOpen',           'Summary',          '/summary'],

    ['graph',           'Graph',           'Visualize', 10, 'Network',            'Graph',            '/graph'],
    ['timeline',        'Timeline',        'Visualize', 20, 'Clock',              'Timeline',         '/timeline'],

    ['media-forensics', 'MediaForensics',  'Analysis', 100, 'Camera',             'Media Forensics',  '/media-forensics'],

    ['templates',       'Templates',       'Export',    10, 'FileCode2',          'Templates',        '/templates'],
    ['export',          'Export',          'Export',    20, 'Download',           'Export',           '/export'],
    ['reports',         'Reports',         'Export',    30, 'FileSpreadsheet',    'Reports',          '/reports'],
    ['letters',         'Letters',         'Export',    40, 'Mail',               'Letters',          '/letters'],
    ['packets',         'Packets',         'Export',    50, 'Package',            'Packets',          '/packets'],
];

$base = realpath(__DIR__.'/..');
$modulesDir = $base.'/app/Modules';
@mkdir($modulesDir, 0755, true);

function writeFile(string $path, string $content): void
{
    @mkdir(dirname($path), 0755, true);
    file_put_contents($path, $content);
}

foreach ($shardSpecs as [$name, $studly, $category, $order, $icon, $label, $route]) {
    $dir = $modulesDir.'/'.$studly;
    foreach ([
        $dir,
        "$dir/routes",
        "$dir/database/migrations",
        "$dir/Livewire",
        "$dir/Models",
        "$dir/Services",
        "$dir/Http/Controllers",
        "$dir/Http/Requests",
        "$dir/Http/Resources",
        "$dir/resources/views",
        "$dir/Tests/Unit",
        "$dir/Tests/Feature",
    ] as $d) {
        @mkdir($d, 0755, true);
    }

    $schema = 'arkham_'.str_replace('-', '_', $name);

    // ShardServiceProvider
    writeFile("{$dir}/{$studly}ServiceProvider.php", <<<PHP
<?php

declare(strict_types=1);

namespace App\\Modules\\{$studly};

use App\\Frame\\Support\\ShardServiceProvider;

final class {$studly}ServiceProvider extends ShardServiceProvider
{
    protected function moduleDir(): string
    {
        return __DIR__;
    }

    protected function shardName(): string
    {
        return '{$name}';
    }

    protected function shardClass(): string
    {
        return {$studly}Shard::class;
    }
}
PHP);

    // Shard class — minimal
    writeFile("{$dir}/{$studly}Shard.php", <<<PHP
<?php

declare(strict_types=1);

namespace App\\Modules\\{$studly};

use App\\Frame\\Contracts\\Shard;
use App\\Frame\\Manifest\\ShardManifest;

final class {$studly}Shard implements Shard
{
    public function __construct(
        private readonly ShardManifest \$manifest,
    ) {}

    public function name(): string
    {
        return '{$name}';
    }

    public function version(): string
    {
        return \$this->manifest->version();
    }

    public function description(): string
    {
        return \$this->manifest->description();
    }

    public function manifest(): ShardManifest
    {
        return \$this->manifest;
    }
}
PHP);

    // Manifest
    writeFile("{$dir}/manifest.yaml", <<<YAML
name: {$name}
version: 0.1.0
description: "{$label} shard (Laravel port of arkham-shard-{$name})"
api_prefix: /api/{$name}
requires_frame: ">=0.1.0"

navigation:
  category: {$category}
  order: {$order}
  icon: {$icon}
  label: {$label}
  route: {$route}

dependencies:
  services:
    - database
    - events
  optional: []
  shards: []

capabilities: []

events:
  publishes: []
  subscribes: []

state:
  strategy: url
  url_params: []

ui:
  has_custom_ui: false
  id_field: id
  selectable: true
YAML);

    // routes/api.php
    writeFile("{$dir}/routes/api.php", <<<PHP
<?php

declare(strict_types=1);

use Illuminate\\Support\\Facades\\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'shard' => '{$name}']));
Route::get('/count', fn () => response()->json(['count' => 0]));
PHP);

    // Schema migration — first migration creates the schema
    $schemaMigration = "{$dir}/database/migrations/2026_01_01_000000_create_{$schema}_schema.php";
    writeFile($schemaMigration, <<<PHP
<?php

declare(strict_types=1);

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Support\\Facades\\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE SCHEMA IF NOT EXISTS {$schema}');
    }

    public function down(): void
    {
        DB::statement('DROP SCHEMA IF EXISTS {$schema} CASCADE');
    }
};
PHP);

    // Smoke test
    writeFile("{$dir}/Tests/Feature/{$studly}HealthTest.php", <<<PHP
<?php

declare(strict_types=1);

namespace App\\Modules\\{$studly}\\Tests\\Feature;

use Tests\\TestCase;

final class {$studly}HealthTest extends TestCase
{
    public function test_health_endpoint(): void
    {
        \$this->get('/api/{$name}/health')
            ->assertOk()
            ->assertJson(['status' => 'ok', 'shard' => '{$name}']);
    }
}
PHP);
}

echo 'Generated '.count($shardSpecs)." module skeletons.\n";
