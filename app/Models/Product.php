<?php

namespace App\Models;

use App\Traits\Traits\HasScope;
use App\Traits\Traits\HasSlug;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Product extends Model
{
    use HasFactory, HasSlug, HasScope;

    protected $fillable = [
        'category_id',
        'supplier_id',
        'name', 'slug',
        'description',
        'image',
        'unit',
    ];

    /**
     *  accessor category image
     */
    protected function image(): Attribute
    {
        return Attribute::make(
            get: fn ($image) => asset('storage/products/'.$image)
        );
    }

    /**
     * relation categories
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * relation suppliers
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * elationship to stock movement history.
    */
    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class);
    }

    /**
     * Relationship used for stock aggregation.
     */
    public function stock(): HasOne
    {
        return $this->hasOne(Stock::class);
    }

}
