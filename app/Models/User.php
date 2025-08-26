<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;
use Illuminate\Support\Str;

class User extends Authenticatable implements JWTSubject
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'phone',
        'email',
        'password',
        'firstName',
        'lastName',
        'profilePicture',
        'dateOfBirth',
        'gender',
        'role',
        'referralCode',
        'referredBy',
        'isVerified',
        'isActive',
        'lastLoginAt',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'dateOfBirth' => 'datetime',
        'isVerified' => 'boolean',
        'isActive' => 'boolean',
        'lastLoginAt' => 'datetime',
        'email_verified_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($user) {
            if (empty($user->referralCode)) {
                $user->referralCode = strtoupper(Str::random(8));
            }
        });
    }

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims()
    {
        return [];
    }

    public function otps()
    {
        return $this->hasMany(Otp::class, 'userId');
    }

    public function serviceProvider()
    {
        return $this->hasOne(ServiceProvider::class, 'userId');
    }

    public function referrer()
    {
        return $this->belongsTo(User::class, 'referredBy');
    }

    public function referrals()
    {
        return $this->hasMany(User::class, 'referredBy');
    }
}
