<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = ['name', 'name_si', 'slug', 'sort_order'];

    public function stories(): HasMany
    {
        return $this->hasMany(Story::class);
    }

    /** All categories in display order (cached per request). */
    public static function ordered(): Collection
    {
        return once(fn () => static::orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'name_si', 'slug']));
    }

    /** Category names in display order, used by genre filters and pills. */
    public static function names(): array
    {
        return static::ordered()->pluck('name')->all();
    }
}
