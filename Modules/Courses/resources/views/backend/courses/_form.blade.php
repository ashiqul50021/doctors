{{-- Shared course form. Expects $course (new or existing) and $categories. --}}
@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="row">
    <div class="col-md-8">
        <div class="form-group">
            <label>Course Title <span class="text-danger">*</span></label>
            <input type="text" name="title" class="form-control @error('title') is-invalid @enderror"
                value="{{ old('title', $course->title) }}" required maxlength="255">
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group">
            <label>Category</label>
            <select name="course_category_id" class="form-control @error('course_category_id') is-invalid @enderror">
                <option value="">Select Category</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" {{ (string) old('course_category_id', $course->course_category_id) === (string) $category->id ? 'selected' : '' }}>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="col-md-12">
        <div class="form-group">
            <label>Short Description <small class="text-muted">(shown on course cards, max 500 characters)</small></label>
            <textarea style="height: auto;" name="short_description" class="form-control @error('short_description') is-invalid @enderror"
                rows="2" maxlength="500">{{ old('short_description', $course->short_description) }}</textarea>
        </div>
    </div>

    <div class="col-md-12">
        <div class="form-group">
            <label>Full Description</label>
            <textarea style="height: auto;" name="description" class="form-control @error('description') is-invalid @enderror"
                rows="6">{{ old('description', $course->description) }}</textarea>
        </div>
    </div>

    <div class="col-md-3">
        <div class="form-group">
            <label>Price (৳) <span class="text-danger">*</span></label>
            <input type="number" name="price" min="0" step="0.01" class="form-control @error('price') is-invalid @enderror"
                value="{{ old('price', $course->price ?? 0) }}" required>
            <small class="text-muted">0 = free course</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="form-group">
            <label>Sale Price (৳)</label>
            <input type="number" name="sale_price" min="0" step="0.01" class="form-control @error('sale_price') is-invalid @enderror"
                value="{{ old('sale_price', $course->sale_price) }}">
            <small class="text-muted">Leave empty for no discount</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="form-group">
            <label>Level <span class="text-danger">*</span></label>
            <select name="level" class="form-control @error('level') is-invalid @enderror" required>
                @foreach(['beginner' => 'Beginner', 'intermediate' => 'Intermediate', 'advanced' => 'Advanced'] as $value => $label)
                    <option value="{{ $value }}" {{ old('level', $course->level ?? 'beginner') === $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="col-md-3">
        <div class="form-group">
            <label>Duration (hours)</label>
            <input type="number" name="duration_hours" min="0" max="1000" class="form-control @error('duration_hours') is-invalid @enderror"
                value="{{ old('duration_hours', $course->duration_hours ?? 0) }}">
        </div>
    </div>

    <div class="col-md-6">
        <div class="form-group">
            <label>Preview Video URL <small class="text-muted">(YouTube or other link)</small></label>
            <input type="url" name="video_url" class="form-control @error('video_url') is-invalid @enderror"
                value="{{ old('video_url', $course->video_url) }}" placeholder="https://www.youtube.com/watch?v=...">
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label>Course Image <small class="text-muted">(jpg, png, webp, max 2MB)</small></label>
            <input type="file" name="image" accept="image/*" class="form-control @error('image') is-invalid @enderror">
            @if($course->image)
                <div class="mt-2">
                    <img src="{{ asset($course->image) }}" alt="Course Image" class="img-thumbnail" style="max-height: 100px;">
                </div>
            @endif
        </div>
    </div>

    <div class="col-md-12">
        <div class="form-group">
            {{-- Hidden zeros so unchecked boxes are submitted as false. --}}
            <input type="hidden" name="is_active" value="0">
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1"
                    {{ old('is_active', $course->is_active ?? true) ? 'checked' : '' }}>
                <label class="form-check-label" for="is_active">Active (visible on the website)</label>
            </div>
            <input type="hidden" name="is_featured" value="0">
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="checkbox" name="is_featured" id="is_featured" value="1"
                    {{ old('is_featured', $course->is_featured) ? 'checked' : '' }}>
                <label class="form-check-label" for="is_featured">Featured Course</label>
            </div>
        </div>
    </div>
</div>
