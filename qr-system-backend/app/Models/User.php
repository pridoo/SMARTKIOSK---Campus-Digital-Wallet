<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens; // Kailangan para maka-connect ang Vue

class User extends Authenticatable {
    use HasApiTokens, HasFactory;

    protected $fillable = [
        'name', 'username', 'password', 'qr_id', 'role', 'balance',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    // Isang User ay maraming Transactions (History)
    public function transactions() {
        return $this->hasMany(Transaction::class)->latest();
    }
}