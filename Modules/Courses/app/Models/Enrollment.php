<?php

namespace Modules\Courses\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Enrollment extends Model
{
    use HasFactory;

    /** Statuses that grant access to locked lessons. 'pending' = awaiting payment. */
    public const ACCESS_STATUSES = ['active', 'completed'];

    protected $guarded = [];

    protected $casts = [
        'completed_at' => 'datetime',
        'paid_at' => 'datetime',
        'amount' => 'decimal:2',
        'payment_attempts' => 'array',
    ];

    /** Students who can study the course (paid, free or finished): not pending/cancelled. */
    public function scopeWithAccess($query)
    {
        return $query->whereIn('status', self::ACCESS_STATUSES);
    }

    /** Paid sales only: what agents earn commission on and what counts as a sale. */
    public function scopeSold($query)
    {
        return $query->whereIn('status', self::ACCESS_STATUSES)->where('payment_status', 'paid');
    }

    /**
     * A student's enrollments with progress figures for "My Courses" lists:
     * lesson_total, lesson_done, percent and resume_lesson (first unfinished lesson).
     */
    public static function listForStudent(int $userId)
    {
        return static::with(['course.lessons', 'course.category', 'completedLessons:lessons.id'])
            ->where('user_id', $userId)
            ->whereHas('course')
            ->latest()
            ->get()
            ->each(function (Enrollment $enrollment) {
                $lessons = $enrollment->course->lessons;
                $doneIds = $enrollment->completedLessons->pluck('id');

                $enrollment->lesson_total = $lessons->count();
                $enrollment->lesson_done = $lessons->whereIn('id', $doneIds)->count();
                $enrollment->percent = $enrollment->lesson_total > 0
                    ? (int) round($enrollment->lesson_done / $enrollment->lesson_total * 100) : 0;
                $enrollment->resume_lesson = $lessons->first(fn ($l) => !$doneIds->contains($l->id)) ?? $lessons->first();
            });
    }

    public function hasAccess(): bool
    {
        return in_array($this->status, self::ACCESS_STATUSES, true);
    }

    public function completedLessons()
    {
        return $this->belongsToMany(Lesson::class, 'lesson_completions')->withPivot('completed_at');
    }

    /**
     * Recalculate progress from completed lessons and update status:
     * every lesson done => 'completed'; a lesson un-marked afterwards => back to 'active'.
     */
    public function syncProgress(): void
    {
        $total = $this->course()->first()?->lessons()->count() ?? 0;
        $done = $this->completedLessons()->count();
        $progress = $total > 0 ? (int) round($done / $total * 100) : 0;

        $data = ['progress' => min(100, $progress)];

        if ($total > 0 && $done >= $total && $this->status === 'active') {
            $data += ['status' => 'completed', 'completed_at' => now()];
        } elseif ($done < $total && $this->status === 'completed') {
            $data += ['status' => 'active', 'completed_at' => null];
        }

        $this->update($data);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    public function agent()
    {
        return $this->belongsTo(\Modules\Agents\Models\Agent::class);
    }
}
