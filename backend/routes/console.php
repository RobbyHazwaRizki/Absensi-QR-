<?php

use App\Jobs\MarkAbsentStudentsJob;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::job(new MarkAbsentStudentsJob)->dailyAt('16:00');

Artisan::command('attendance:mark-absent {--date= : Tanggal target YYYY-MM-DD} {--no-email : Jangan kirim email}', function (AttendanceService $service) {
    $date = $this->option('date') ? Carbon::parse($this->option('date')) : Carbon::today();
    $sendEmail = ! $this->option('no-email');

    $count = $service->markAbsentForDate($date, $sendEmail);
    $this->info("Berhasil menandai {$count} siswa alpa pada tanggal {$date->toDateString()}.");
})->purpose('Tandai siswa yang tidak melakukan scan sebagai Alpa');
