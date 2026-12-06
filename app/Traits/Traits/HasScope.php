<?php

namespace App\Traits\Traits;

use Illuminate\Database\Eloquent\Builder;

trait HasScope
{
    public function scopeSearch(Builder $query, string $column): Builder
    {
        $search = request()->input('search');

        if (is_string($search) && trim($search) !== '') {
            $query->where($column, 'like', '%' . trim($search) . '%');
        }

        return $query;
    }
}
