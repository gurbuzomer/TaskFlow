<?php

use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

use App\Http\Controllers\PresentationController;
use App\Livewire\ActivityReport;
use App\Livewire\CategoryHistory;
use App\Livewire\Flow;
use App\Livewire\Meeting;
use App\Livewire\PersonHistory;
use App\Livewire\ProjectHistory;
use App\Livewire\Stats;
use App\Livewire\TaskPage;
use App\Livewire\TaxonomyManager;
use App\Livewire\TopicHistory;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('flow')
        : redirect()->route('login');
})->name('home');

Route::get('/presentation/{token}', PresentationController::class)->name('presentation.show');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/flow', Flow::class)->name('flow');
    Route::get('/tasks/{task}', TaskPage::class)->name('tasks.show');
    Route::get('/dashboard', fn () => redirect()->route('flow'))->name('dashboard');
    Route::get('/activities', ActivityReport::class)->name('activities');
    Route::get('/stats', Stats::class)->name('stats');
    Route::get('/meeting', Meeting::class)->name('meeting');
    Route::get('/manage', TaxonomyManager::class)->name('taxonomy');
    Route::get('/people', fn () => redirect()->route('taxonomy', ['tab' => 'people']))->name('people');
    Route::get('/people/{person}', PersonHistory::class)->name('people.show');
    Route::get('/categories/{category}', CategoryHistory::class)->name('categories.history');
    Route::get('/projects/{project}', ProjectHistory::class)->name('projects.history');
    Route::get('/topics/{topic}', TopicHistory::class)->name('topics.history');
});

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Volt::route('settings/profile', 'settings.profile')->name('settings.profile');
    Volt::route('settings/password', 'settings.password')->name('settings.password');
    Volt::route('settings/appearance', 'settings.appearance')->name('settings.appearance');
});

require __DIR__.'/auth.php';
