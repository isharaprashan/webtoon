<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteVisit extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['visitor_hash', 'user_id', 'path', 'visited_on'];

    protected function casts(): array
    {
        return ['visited_on' => 'date'];
    }
}
