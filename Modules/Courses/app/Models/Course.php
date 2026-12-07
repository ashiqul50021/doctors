<?php

namespace Modules\Courses\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
    ];

    /** Public URL of the cover image, or a neutral placeholder when the course has none. */
    public function imageUrl(): string
    {
        $image = trim((string) $this->image);
        if ($image === '') {
            return asset('assets/img/course-placeholder.svg');
        }

        return preg_match('~^https?://~i', $image) ? $image : asset($image);
    }

    /** Description as safe HTML (admin-written HTML is sanitised; falls back to the short description). */
    public function descriptionHtml(): string
    {
        $html = \Modules\Courses\Support\HtmlSanitizer::clean($this->description);

        return $html !== '' ? $html : e((string) $this->short_description);
    }

    /** Taka amount for display: whole numbers stay short (৳500), paisa are kept (৳99.50). */
    public static function formatPrice($amount): string
    {
        $amount = round((float) $amount, 2);

        return number_format($amount, floor($amount) == $amount ? 0 : 2);
    }

    /**
     * Whether new students can enroll: the course is live and has at least one lesson.
     * A course with no lessons yet shows as "coming soon" instead of selling empty content.
     */
    public function isPurchasable(): bool
    {
        if (!$this->is_active) {
            return false;
        }

        return $this->relationLoaded('lessons') ? $this->lessons->isNotEmpty() : $this->lessons()->exists();
    }

    /** The price actually charged: a valid sale price wins over the list price. */
    public function effectivePrice(): float
    {
        $price = (float) $this->price;

        if ($this->sale_price !== null && (float) $this->sale_price >= 0 && (float) $this->sale_price < $price) {
            return (float) $this->sale_price;
        }

        return $price;
    }

    public function lessons()
    {
        // id breaks ties so two lessons with the same order number keep a stable sequence.
        return $this->hasMany(Lesson::class)->orderBy('order')->orderBy('id');
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    public function category()
    {
        return $this->belongsTo(CourseCategory::class, 'course_category_id');
    }

    public function instructor()
    {
        return $this->belongsTo(\App\Models\User::class, 'instructor_id');
    }
}
