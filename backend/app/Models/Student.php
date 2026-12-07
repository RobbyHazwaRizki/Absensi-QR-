<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Student extends Model
{
    use HasFactory;

    protected $fillable = [
        'nis',
        'name',
        'class_id',
        'photo_path',
        'parent_email',
        'qr_token',
        'is_active',
    ];

    protected $appends = ['photo_url'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Student $student) {
            if (empty($student->qr_token)) {
                $student->qr_token = self::generateUniqueQrToken();
            }
        });
    }

    public static function generateUniqueQrToken(): string
    {
        do {
            $token = 'AQR-'.Str::upper(Str::random(24));
        } while (self::where('qr_token', $token)->exists());

        return $token;
    }

    public function regenerateQrToken(): string
    {
        $this->qr_token = self::generateUniqueQrToken();
        $this->save();

        return $this->qr_token;
    }

    public function getPhotoUrlAttribute(): string
    {
        if (! $this->photo_path) {
            return '';
        }

        return route('students.photo', $this->id);
    }

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
