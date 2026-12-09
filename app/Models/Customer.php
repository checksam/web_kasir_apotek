<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'phone',
        'address',
        'member_code',
        'reward_points',
        'membership_tier',
    ];

    protected function casts(): array
    {
        return [
            'reward_points' => 'integer',
        ];
    }

    public function getMemberCodeAttribute(?string $value): string
    {
        return $value ?? 'CUS-'.str_pad((string) $this->getKey(), 6, '0', STR_PAD_LEFT);
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Penjualan::class);
    }
}
