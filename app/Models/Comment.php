<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Comment extends Model
{
    protected $fillable = ['user_id', 'story_id', 'body'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function story(): BelongsTo
    {
        return $this->belongsTo(Story::class);
    }

    /** JSON for the reviews section; $ratings maps user_id => that user's star rating for the story. */
    public function toPublicArray(?int $rating = null, ?User $viewer = null): array
    {
        return [
            'id' => $this->id,
            'body' => $this->body,
            'rating' => $rating,
            'created_at' => $this->created_at?->toIso8601String(),
            'user' => [
                'id' => $this->user_id,
                'name' => $this->user?->name ?? 'Former reader',
                'username' => $this->user?->username,
                'initial' => $this->user?->initial ?? '?',
                'avatar_url' => $this->user?->avatar_url,
                'is_verified' => (bool) $this->user?->is_verified,
                'url' => $this->user?->is_author ? route('authors.show', $this->user) : null,
            ],
            'can_delete' => $viewer && $viewer->id === $this->user_id,
        ];
    }
}
