<?php

namespace App\Models;

use App\Traits\Traits\HasScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaction extends Model
{
    use HasFactory, HasScope;

    protected $fillable = [
        'user_id',
        'invoice'
    ];

    /**
     * relation users
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * relation transaction details
     */
    public function details(): HasMany
    {
        return $this->hasMany(TransactionDetail::class);
    }
}
