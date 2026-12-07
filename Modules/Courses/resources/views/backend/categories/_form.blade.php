{{-- Course category fields. Expects $category (a new CourseCategory when adding). --}}
@php $fid = $category->id ?? 'new'; @endphp
<div class="form-group">
    <label for="cat_name_{{ $fid }}">Name <span class="text-danger">*</span></label>
    <input type="text" name="name" id="cat_name_{{ $fid }}" maxlength="100" required
        class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $category->name) }}">
    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="form-group">
    <label for="cat_desc_{{ $fid }}">Description <small class="text-muted">(optional)</small></label>
    <textarea style="height: auto;" name="description" id="cat_desc_{{ $fid }}" rows="3" maxlength="500"
        class="form-control @error('description') is-invalid @enderror">{{ old('description', $category->description) }}</textarea>
    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="form-group">
    <input type="hidden" name="is_active" value="0">
    <div class="form-check">
        <input class="form-check-input" type="checkbox" name="is_active" id="cat_active_{{ $fid }}" value="1"
            {{ old('is_active', $category->exists ? $category->is_active : true) ? 'checked' : '' }}>
        <label class="form-check-label" for="cat_active_{{ $fid }}">
            Active <small class="text-muted">(shown in the course filter on the website)</small>
        </label>
    </div>
</div>
