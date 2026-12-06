<?php

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('db:sync-sequences', function () {
    DatabaseSeeder::syncPostgresSequences();
    $this->info('PostgreSQL sequences synchronized.');
})->purpose('Sync PostgreSQL primary key sequences with current table MAX(id)');
