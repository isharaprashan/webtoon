<?php

namespace App\Notifications;

use App\Models\Chapter;
use App\Models\Story;
use Illuminate\Notifications\Notification;

/** In-app notice to followers when an author publishes a new story or chapter. */
class NewContentPublished extends Notification
{
    public function __construct(public Story $story, public ?Chapter $chapter = null)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $author = $this->story->author;

        return [
            'kind' => $this->chapter ? 'chapter' : 'story',
            'author_name' => $author?->name,
            'author_username' => $author?->username,
            'story_title' => $this->story->title_si ?: $this->story->title,
            'chapter_number' => $this->chapter?->chapter_number,
            'chapter_title' => $this->chapter ? ($this->chapter->title_si ?: $this->chapter->title) : null,
            'url' => $this->chapter
                ? route('chapters.show', [$this->story, $this->chapter], false)
                : route('stories.show', $this->story, false),
        ];
    }
}
