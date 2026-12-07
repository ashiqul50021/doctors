<?php

namespace Modules\Courses\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Lesson extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'is_free' => 'boolean',
        'duration_minutes' => 'integer',
        'order' => 'integer',
    ];

    protected static function booted(): void
    {
        // Adding or removing a lesson changes every student's progress (and may reopen or
        // complete the course), so recalculate it for everyone who has access.
        $resync = function (Lesson $lesson) {
            Enrollment::where('course_id', $lesson->course_id)
                ->whereIn('status', Enrollment::ACCESS_STATUSES)
                ->get()
                ->each(fn (Enrollment $enrollment) => $enrollment->syncProgress());
        };

        static::created($resync);
        static::deleted($resync);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    /** Lesson notes as safe HTML: plain text keeps its line breaks, HTML is sanitised. */
    public function notesHtml(): string
    {
        $notes = (string) $this->description;
        if ($notes === strip_tags($notes)) {
            return nl2br(e($notes));
        }

        return \Modules\Courses\Support\HtmlSanitizer::clean($notes);
    }

    /**
     * An iframe-embeddable URL for the lesson video, or null when the link can't be embedded
     * (the lesson page then shows a plain "open video" link instead).
     */
    public function embedUrl(): ?string
    {
        $url = trim((string) $this->video_url);
        if ($url === '') {
            return null;
        }

        // YouTube: watch?v=ID, youtu.be/ID, /shorts/ID, /embed/ID, /live/ID
        if (preg_match('~(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $m)) {
            return 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?rel=0';
        }

        // Vimeo: vimeo.com/ID or player.vimeo.com/video/ID
        if (preg_match('~vimeo\.com/(?:video/)?(\d+)~', $url, $m)) {
            return 'https://player.vimeo.com/video/' . $m[1];
        }

        return null;
    }
}
