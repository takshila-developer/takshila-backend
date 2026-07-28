<div class="mb-3">
    <label class="form-label">Title <span class="text-danger">*</span></label>
    <input type="text" name="title" class="form-control" value="{{ old('title', optional($job)->title) }}" required>
    @error('title')<div class="text-danger">{{ $message }}</div>@enderror
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label">Department <span class="text-danger">*</span></label>
        <select name="department" class="form-control" required>
            <option value="">Select department</option>
            @foreach($departments as $department)
                <option value="{{ $department }}" @selected(old('department', optional($job)->department) === $department)>{{ $department }}</option>
            @endforeach
        </select>
        @error('department')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">Employment Type <span class="text-danger">*</span></label>
        <select name="employment_type" class="form-control" required>
            @foreach($employmentTypes as $value => $label)
                <option value="{{ $value }}" @selected(old('employment_type', optional($job)->employment_type ?? 'full_time') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('employment_type')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label">Location <span class="text-danger">*</span></label>
        <input type="text" name="location" class="form-control" value="{{ old('location', optional($job)->location) }}" required>
        @error('location')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">Country Filter <span class="text-danger">*</span></label>
        <select name="country" class="form-control" required>
            @foreach($countries as $value => $label)
                <option value="{{ $value }}" @selected(old('country', optional($job)->country ?? 'remote') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('country')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
</div>

<div class="mb-3">
    <label class="form-label">Job Description <span class="text-danger">*</span></label>
    <textarea id="editor" name="description" class="form-control" rows="10" required>{{ old('description', optional($job)->description) }}</textarea>
    @error('description')<div class="text-danger">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
    <label class="form-label">Hero Image</label>
    @if(!empty($heroImageUrl))
        <div class="mb-2">
            <img src="{{ $heroImageUrl }}" alt="Hero" class="img-thumbnail" style="max-width: 240px;">
        </div>
    @endif
    <input type="file" name="hero_image" class="form-control" accept="image/*">
    <small class="text-muted">Optional. Max 2MB.</small>
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label">Sort Order</label>
        <input type="number" name="sort_order" class="form-control" min="0" value="{{ old('sort_order', optional($job)->sort_order ?? 0) }}">
    </div>
    <div class="col-md-6 mb-3">
        <div class="form-check mt-4">
            <input type="checkbox" name="is_published" value="1" class="form-check-input" id="is_published" @checked(old('is_published', optional($job)->is_published ?? false))>
            <label class="form-check-label" for="is_published">Publish Job</label>
        </div>
    </div>
</div>

<div class="mb-3" id="published_at_container" style="display: none;">
    <label class="form-label">Published At</label>
    <input type="datetime-local" name="published_at" class="form-control"
        value="{{ old('published_at', isset($job) && $job->published_at ? $job->published_at->format('Y-m-d\TH:i') : '') }}">
</div>
