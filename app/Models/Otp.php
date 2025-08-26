<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Otp extends Model
{
    use HasFactory;

    protected $fillable = [
        'userId',
        'code',
        'type',
        'expiresAt',
        'isUsed',
    ];

    protected $casts = [
        'expiresAt' => 'datetime',
        'isUsed' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'userId');
    }

    public function isExpired()
    {
        return Carbon::now()->isAfter($this->expiresAt);
    }

    public function isValid()
    {
        return !$this->isUsed && !$this->isExpired();
    }
}
