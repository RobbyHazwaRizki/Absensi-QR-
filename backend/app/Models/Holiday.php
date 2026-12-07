<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Holiday extends Model
{
    use HasFactory;

    protected $fillable = [
        'date',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    public static function isHoliday(CarbonInterface|string $date): bool
    {
        $dateStr = $date instanceof CarbonInterface ? $date->toDateString() : $date;

        return self::whereDate('date', $dateStr)->exists();
    }
}
