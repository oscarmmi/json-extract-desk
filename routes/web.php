<?php

use App\Http\Controllers\ExtractController;
use App\Models\ExtractJob;
use App\Models\SourceSample;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return inertia('Welcome', [
        'samples' => SourceSample::query()->orderBy('id')->get([
            'id', 'title', 'source_text', 'schema_name', 'category',
        ]),
        'recentJobs' => ExtractJob::query()->with('result')->latest()->limit(8)->get(),
        'schemas' => config('extract.schemas'),
        'provider' => filled(config('services.gemini.key')) ? 'Gemini' : 'Local demo',
    ]);
})->name('home');

Route::post('/extract', ExtractController::class)->middleware('throttle:30,1')->name('extract');
