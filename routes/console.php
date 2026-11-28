<?php

use App\Models\MaterialRequest;
use App\Models\MaterialRequestItem;
use App\Models\MaterialRequestStatusLog;
use App\Models\Site;
use App\Support\PhotoStorage;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// Remove draft material requests untouched for 7 days (MaterialRequest::prunable()).
Schedule::command('model:prune')->daily();

// Dev/testing: move an order to its next status and log it (the back office does this for real).
Artisan::command('kronos:advance {reference} {--note=} {--by=Escritório}', function (string $reference) {
    $request = MaterialRequest::submitted()->where('reference', $reference)->first();

    if (! $request) {
        $this->error("Order {$reference} not found.");

        return 1;
    }

    $next = $request->status->next();

    if (! $next) {
        $this->warn("{$reference} is already {$request->status->label()}.");

        return 1;
    }

    $from = $request->status->label();
    $request->advanceStatus($this->option('by'), $this->option('note'));
    $this->info("{$reference}: {$from} → {$next->label()}");

    return 0;
})->purpose('Advance a material request to its next status (for testing the status log)');

// Demo: replace all sites, orders and their photos with the demo set, dated from today.
Artisan::command('kronos:demo {--force : Do not ask for confirmation}', function () {
    if (! $this->option('force') && ! $this->confirm('This deletes every site, order (drafts included) and photo. Continue?')) {
        return 1;
    }

    PhotoStorage::disk()->deleteDirectory('material-requests');

    DB::transaction(function () {
        MaterialRequestStatusLog::query()->delete();
        MaterialRequestItem::query()->delete();
        MaterialRequest::query()->delete();
        Site::query()->delete();

        $this->callSilently('db:seed', ['--class' => DemoSeeder::class, '--force' => true]);
    });

    $this->info('Demo data reset: '.Site::count().' sites, '.MaterialRequest::count().' orders.');

    return 0;
})->purpose('Reset the demo sites and orders (deletes all current ones)');
