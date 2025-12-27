<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model {
    use HasFactory;

    protected $fillable = [
        'user_id', 'type', 'category', 'amount', 'terminal', 'reference_no',
    ];

    // Ang isang Transaction ay pagmamay-ari ng isang User
    public function user() {
        return $this->belongsTo(User::class);
    }
}