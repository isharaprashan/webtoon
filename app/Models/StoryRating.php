<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoryRating extends Model
{
    protected $fillable = ['user_id', 'story_id', 'rating'];

    protected function casts(): array
    {
        return ['rating' => 'integer'];
    }

    public function story(): BelongsTo
    {
        return $this->belongsTo(Story::class);
    }
}
