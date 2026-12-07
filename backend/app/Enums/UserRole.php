<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin       = 'admin';
    case WaliKelas   = 'wali_kelas';
    case PetugasScan = 'petugas_scan';

    public function label(): string
    {
        return match ($this) {
            self::Admin       => 'Admin',
            self::WaliKelas   => 'Wali Kelas',
            self::PetugasScan => 'Petugas Scan',
        };
    }
}
