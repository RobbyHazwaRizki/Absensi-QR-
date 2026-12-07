<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AttendanceRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'start_time',
        'late_after',
        'class_id',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public static function resolveForClass(?int $classId = null): self
    {
        if ($classId) {
            $classRule = self::where('class_id', $classId)
                ->where('is_active', true)
                ->first();
            if ($classRule) {
                return $classRule;
            }
        }

        return self::whereNull('class_id')
            ->where('is_active', true)
            ->first()
            ?? new self([
                'name'       => 'Default',
                'start_time' => config('attendance.start_time', '07:00:00'),
                'late_after' => config('attendance.late_after', '07:30:00'),
            ]);
    }
}
