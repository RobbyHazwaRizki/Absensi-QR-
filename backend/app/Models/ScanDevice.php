<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ScanDevice extends Model
{
    protected $fillable = [
        'name',
        'device_token',
        'registered_by',
        'is_active',
        'last_used_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active'    => 'boolean',
            'last_used_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (ScanDevice $device) {
            if (empty($device->device_token)) {
                $device->device_token = 'DEV-'.Str::upper(Str::random(24));
            }
        });
    }

    public function registrar()
    {
        return $this->belongsTo(User::class, 'registered_by');
    }
}
