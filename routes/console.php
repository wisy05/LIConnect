<?php

use App\Enums\PositionStatus;
use App\Models\InternshipPosition;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('positions:close-expired', function () {
    $closed = InternshipPosition::query()->expired()->update(['position_status' => PositionStatus::Closed->value]);

    $this->info("Closed {$closed} position(s) past their application deadline.");
})->purpose('Close open internship positions whose application deadline has passed');

Schedule::command('positions:close-expired')->dailyAt('00:05');
