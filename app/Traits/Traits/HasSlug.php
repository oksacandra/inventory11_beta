<?php

namespace App\Traits\Traits;

use Illuminate\Support\Str;

trait HasSlug
{
    public static function bootHasSlug(): void
    {
        static::creating(function ($model) {
            $base = Str::substr(Str::slug($model->name ?: $model->title), 0, 230) ?: 'item';
            $slug = $base;
            $suffix = 2;

            while ($model->newQuery()->where('slug', $slug)->exists()) {
                $slug = $base . '-' . $suffix++;
            }

            $model->slug = $slug;
        });
    }
}
