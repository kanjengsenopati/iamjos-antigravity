<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Jobs\SyncAdsCountersJob;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Crossref scheduled commands (crossref:deposit-pending & crossref:check-status)
// are registered centrally in bootstrap/app.php to avoid duplicate scheduling.
