<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentBiometric extends Model
{
    protected $fillable = [
        'student_id',
        'type',
        'encrypted_template',
        'consent_id',
        'revoked_at',
    ];

    protected $hidden = [
        'encrypted_template',
    ];

    protected function casts(): array
    {
        return [
            'encrypted_template' => 'encrypted',
            'revoked_at'         => 'datetime',
        ];
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function consent()
    {
        return $this->belongsTo(Consent::class);
    }
}
