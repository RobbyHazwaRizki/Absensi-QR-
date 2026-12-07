<?php

return [
    'start_time' => env('ATTENDANCE_START_TIME', '07:00:00'),
    'late_after' => env('ATTENDANCE_LATE_AFTER', '07:30:00'),

    /*
    |--------------------------------------------------------------------------
    | Verification Pipeline Drivers (Pluggable)
    |--------------------------------------------------------------------------
    | Urutan driver verifikasi yang dijalankan saat scan.
    | v1: [QrPhotoDriver]
    | v1.5: tambah DeviceDriver
    | v2: tambah FaceDriver / WebAuthnDriver
    */
    'verification_drivers' => [
        \App\Services\Verification\QrPhotoDriver::class,
    ],
];
