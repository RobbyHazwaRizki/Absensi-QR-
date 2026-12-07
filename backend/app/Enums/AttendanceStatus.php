<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case Hadir    = 'hadir';
    case Terlambat = 'terlambat';
    case Izin     = 'izin';
    case Sakit    = 'sakit';
    case Alpa     = 'alpa';

    public function label(): string
    {
        return match ($this) {
            self::Hadir     => 'Hadir',
            self::Terlambat => 'Terlambat',
            self::Izin      => 'Izin',
            self::Sakit     => 'Sakit',
            self::Alpa      => 'Alpa',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Hadir     => 'badge-green',
            self::Terlambat => 'badge-yellow',
            self::Izin      => 'badge-blue',
            self::Sakit     => 'badge-blue',
            self::Alpa      => 'badge-red',
        };
    }
}
