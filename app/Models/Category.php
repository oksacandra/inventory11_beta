<?php

namespace App\Models;

use App\Traits\Traits\HasScope;
use App\Traits\Traits\HasSlug;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory, HasSlug, HasScope;

    protected $fillable = ['name', 'slug', 'image'];

    /**
     * accessor category image
     */
    protected function image(): Attribute
    {
        return Attribute::make(
            get: fn ($image) => asset('storage/categories/'. $image)
        );
    }

    /**
	*	relation products
	*/
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
