<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServiceProvider extends Model
{
    use HasFactory;

    protected $fillable = [
        'userId',
        'businessName',
        'profile',
        'bio',
        'location',
        'latitude',
        'longitude',
        'address',
        'city',
        'state',
        'country',
        'postalCode',
        'status',
        'verificationDocuments',
        'rating',
        'totalReviews',
        'totalEarnings',
        'isAvailable',
    ];

    protected $casts = [
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'verificationDocuments' => 'array',
        'rating' => 'decimal:2',
        'totalEarnings' => 'decimal:2',
        'isAvailable' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'userId');
    }
}
