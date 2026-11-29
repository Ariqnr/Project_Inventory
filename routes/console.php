<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function (): void {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('inventory:check-burn-rate --days=30')
    ->dailyAt('07:00')
    ->withoutOverlapping()
    ->description('Pindai burn rate harian & terbitkan draf PO otomatis untuk stok kritis');
