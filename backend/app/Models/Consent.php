<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Consent extends Model
{
    protected $fillable = [
        'student_id',
        'type',
        'granted_by',
        'granted_at',
        'revoked_at',
        'document_ref',
    ];

    protected function casts(): array
    {
        return [
            'granted_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function isActive(): bool
    {
        return $this->revoked_at === null;
    }
}
