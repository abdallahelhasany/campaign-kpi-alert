<?php

use App\Http\Controllers\AlertController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CampaignController;
use App\Http\Controllers\EvaluationController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\RuleController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::redirect('/', '/campaigns');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::resource('campaigns', CampaignController::class);
    Route::post('campaigns/{campaign}/evaluate', [EvaluationController::class, 'store'])->name('campaigns.evaluate');

    Route::get('campaigns/{campaign}/rules', [RuleController::class, 'index'])->name('campaigns.rules.index');
    Route::post('campaigns/{campaign}/rules', [RuleController::class, 'store'])->name('campaigns.rules.store');
    Route::get('campaigns/{campaign}/rules/{rule}/edit', [RuleController::class, 'edit'])->name('campaigns.rules.edit')->scopeBindings();
    Route::put('campaigns/{campaign}/rules/{rule}', [RuleController::class, 'update'])->name('campaigns.rules.update')->scopeBindings();
    Route::delete('campaigns/{campaign}/rules/{rule}', [RuleController::class, 'destroy'])->name('campaigns.rules.destroy')->scopeBindings();

    Route::get('alerts', [AlertController::class, 'index'])->name('alerts.index');

    Route::get('import', [ImportController::class, 'create'])->name('import.create');
    Route::post('import', [ImportController::class, 'store'])->name('import.store');
});
