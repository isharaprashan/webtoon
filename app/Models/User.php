<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Support\Uploads;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'bio',
        'primary_language',
        'social_link',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'email_verified_at',
        'google_id',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_author' => 'boolean',
            'is_admin' => 'boolean',
            'is_verified' => 'boolean',
            'author_since' => 'datetime',
        ];
    }

    public const LANGUAGE_LABELS = ['si' => 'සිංහල (Sinhala)', 'en' => 'English', 'both' => 'Sinhala & English'];

    public function isBanned(): bool
    {
        return $this->status === 'banned';
    }

    /** Upgrade a reader to Author Mode. */
    public function becomeAuthor(array $profile): void
    {
        $this->forceFill([
            'name' => $profile['name'],
            'bio' => $profile['bio'] ?? null,
            'primary_language' => $profile['primary_language'],
            'social_link' => $profile['social_link'] ?? null,
            'is_author' => true,
            'author_since' => $this->author_since ?? now(),
        ])->save();
    }

    /** Profile picture: an upload (uploads/avatars/...), an older avatars/... file, or a Google https URL. */
    public function getAvatarUrlAttribute(): ?string
    {
        $avatar = (string) $this->avatar;
        if (str_starts_with($avatar, 'http://')) {
            return null; // only https pictures from other sites
        }

        return Uploads::url($avatar);
    }

    /** The signed-in user's own details for Account Settings and the navbar. */
    public function toAccountArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'username' => $this->username,
            'email' => $this->email,
            'email_verified' => $this->email_verified_at !== null,
            'google_linked' => filled($this->google_id),
            'bio' => $this->bio,
            'avatar_url' => $this->avatar_url,
            'avatar' => $this->avatar,
            'avatar_is_upload' => ! str_starts_with((string) $this->avatar, 'http'),
            'initial' => $this->initial,
            'has_password' => $this->hasPassword(),
            'is_author' => (bool) $this->is_author,
            'is_admin' => (bool) $this->is_admin,
            'profile_url' => $this->is_author ? route('authors.show', $this) : route('profile'),
        ];
    }

    public function hasPassword(): bool
    {
        return filled($this->getAuthPassword());
    }

    public function getInitialAttribute(): string
    {
        return mb_strtoupper(mb_substr($this->name ?: $this->username, 0, 1));
    }

    /** Public fields for author bylines in React (name, verified badge, profile link). */
    public function toAuthorArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'username' => $this->username,
            'bio' => $this->bio,
            'is_verified' => (bool) $this->is_verified,
            'avatar_url' => $this->avatar_url,
            'initial' => $this->initial,
            'url' => route('authors.show', $this),
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'username';
    }

    /** Stories saved to this reader's library. */
    public function favorites(): BelongsToMany
    {
        return $this->belongsToMany(Story::class, 'favorites')->withTimestamps();
    }

    /** Authors this user follows. */
    public function following(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'follows', 'follower_id', 'author_id')->withTimestamps();
    }

    /** Readers following this author. */
    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'follows', 'author_id', 'follower_id')->withTimestamps();
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(StoryRating::class);
    }

    public function stories(): HasMany
    {
        return $this->hasMany(Story::class);
    }
}
