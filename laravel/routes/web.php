<?php

use App\Frame\Http\Controllers\SessionAuthController;
use Illuminate\Support\Facades\Route;

// Public auth
Route::get('/login', [SessionAuthController::class, 'showLogin'])->name('login');
Route::post('/login', [SessionAuthController::class, 'login'])
    ->middleware('throttle:login')
    ->name('login.attempt');
Route::post('/logout', [SessionAuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Authenticated app shell + per-shard pages
Route::middleware(['auth'])->group(function () {
    Route::get('/', \App\Modules\Dashboard\Livewire\HomePage::class)->name('home');

    // Dashboard tabs
    Route::get('/dashboard/{tab?}', \App\Modules\Dashboard\Livewire\DashboardPage::class)
        ->where('tab', 'health|llm|database|workers|events')
        ->name('dashboard');

    // ACH
    Route::get('/ach', \App\Modules\Ach\Livewire\MatrixListPage::class)->name('ach.index');
    Route::get('/ach/{matrix}', \App\Modules\Ach\Livewire\MatrixDetailPage::class)->name('ach.show');

    // Documents
    Route::get('/documents', \App\Modules\Documents\Livewire\DocumentListPage::class)->name('documents.index');

    // Settings
    Route::get('/settings', \App\Modules\Settings\Livewire\SettingsPage::class)->name('settings');

    // Search
    Route::get('/search', \App\Modules\Search\Livewire\SearchPage::class)->name('search');

    // Visualizations
    Route::get('/graph', \App\Modules\Graph\Livewire\GraphPage::class)->name('graph');
    Route::get('/timeline', \App\Modules\Timeline\Livewire\TimelinePage::class)->name('timeline');

    // Generic fallback for any other shard route
    Route::get('/{shard}', \App\Modules\Dashboard\Livewire\GenericShardPage::class)
        ->where('shard', 'projects|ingest|parse|embed|ocr|entities|claims|credibility|provenance|contradictions|anomalies|patterns|summary|media-forensics|templates|export|reports|letters|packets')
        ->name('shard.show');
});
