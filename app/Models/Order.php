<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Traits\Traits\HasScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Order extends Model
{
    use HasFactory, HasScope;

    protected $attributes = ['status' => 'Menunggu Konfirmasi'];

    protected $fillable = ['user_id', 'product_id', 'quantity', 'status'];

    /**
     * casts
     */
    protected $casts = [
        'status' => OrderStatus::class,
    ];

    /**
     * relation users
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * relation products
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
