<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceFlag extends Model
{
    protected $fillable = [
        'attendance_id',
        'device_id',
        'type',
        'detail',
        'review_status',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    public function attendance()
    {
        return $this->belongsTo(Attendance::class);
    }

    public function device()
    {
        return $this->belongsTo(ScanDevice::class, 'device_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
