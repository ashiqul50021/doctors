{{-- Shared lesson form fields. Expects $lesson (may be a new Lesson). --}}
<div class="row">
    <div class="col-md-8">
        <div class="form-group">
            <label>Lesson Title <span class="text-danger">*</span></label>
            <input type="text" name="title" class="form-control @error('title') is-invalid @enderror"
                value="{{ old('title', $lesson->title) }}" required maxlength="255">
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="form-group">
            <label>Duration (min)</label>
            <input type="number" name="duration_minutes" min="0" max="1440" class="form-control @error('duration_minutes') is-invalid @enderror"
                value="{{ old('duration_minutes', $lesson->duration_minutes ?? 0) }}">
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="form-group">
            <label>Order</label>
            <input type="number" name="order" min="0" class="form-control @error('order') is-invalid @enderror"
                value="{{ old('order', $lesson->order) }}" placeholder="Auto">
        </div>
    </div>
    <div class="col-md-12">
        <div class="form-group">
            <label>Video URL <small class="text-muted">(YouTube links are embedded automatically)</small></label>
            <input type="url" name="video_url" class="form-control @error('video_url') is-invalid @enderror"
                value="{{ old('video_url', $lesson->video_url) }}" placeholder="https://www.youtube.com/watch?v=...">
        </div>
    </div>
    <div class="col-md-12">
        <div class="form-group">
            <label>Lesson Notes / Description</label>
            <textarea style="height: auto;" name="description" rows="4" class="form-control @error('description') is-invalid @enderror">{{ old('description', $lesson->description) }}</textarea>
        </div>
    </div>
    <div class="col-md-12">
        <div class="form-group">
            <input type="hidden" name="is_free" value="0">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="is_free" id="is_free_{{ $lesson->id ?? 'new' }}" value="1"
                    {{ old('is_free', $lesson->is_free) ? 'checked' : '' }}>
                <label class="form-check-label" for="is_free_{{ $lesson->id ?? 'new' }}">
                    Free preview <small class="text-muted">(anyone can watch without enrolling)</small>
                </label>
            </div>
        </div>
    </div>
</div>
