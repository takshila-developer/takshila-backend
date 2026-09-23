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

@php
    $selectedCountries = old('country', optional($job)->country ?? []);
    if (! is_array($selectedCountries)) {
        $selectedCountries = $selectedCountries ? [$selectedCountries] : [];
    }
    $selectedCountries = array_map('strval', $selectedCountries);
    $assetUrl = rtrim(env('ASSET_URL', ''), '/');
@endphp

<div class="row">
    <div class="col-md-4 mb-3">
        <label class="form-label">City <span class="text-danger">*</span></label>
        <input type="text" name="location" class="form-control" value="{{ old('location', optional($job)->location) }}" required>
        @error('location')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">Country <span class="text-danger">*</span></label>
        <select name="country[]" id="job_countries" class="form-control" multiple>
            @foreach($countries as $value => $label)
                <option value="{{ $value }}" @selected(in_array($value, $selectedCountries, true))>{{ $label }}</option>
            @endforeach
        </select>
        <small class="text-muted">Search and select one or more countries.</small>
        @error('country')<div class="text-danger">{{ $message }}</div>@enderror
        @error('country.*')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">WFH <span class="text-danger">*</span></label>
        <select name="wfh" class="form-control" required>
            @foreach($wfhOptions as $value => $label)
                <option value="{{ $value }}" @selected(old('wfh', optional($job)->wfh ?? 'office') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('wfh')<div class="text-danger">{{ $message }}</div>@enderror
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
        <label class="form-label">Publish Job <span class="text-danger">*</span></label>
        @php
            $oldPublished = old('is_published', optional($job)->is_published);
            $isPublishedSelected = $oldPublished === true || $oldPublished === 1 || $oldPublished === '1';
        @endphp
        <select name="is_published" id="is_published" class="form-control" required>
            <option value="1" @selected($isPublishedSelected)>Yes</option>
            <option value="0" @selected(! $isPublishedSelected)>No</option>
        </select>
        @error('is_published')<div class="text-danger">{{ $message }}</div>@enderror
    </div>
</div>

<div class="mb-3" id="published_at_container" style="display: none;">
    <label class="form-label">Published At</label>
    <input type="datetime-local" name="published_at" class="form-control"
        value="{{ old('published_at', isset($job) && $job->published_at ? $job->published_at->format('Y-m-d\TH:i') : '') }}">
</div>

@once
    @push('styles')
        <link href="{{ $assetUrl }}/dashboard/assets/plugins/select2/select2.min.css" rel="stylesheet">
        <style>
            #job_countries + .select2-container {
                width: 100% !important;
            }
            #job_countries + .select2-container .select2-selection--multiple {
                min-height: 38px;
            }
        </style>
    @endpush
    @push('scripts')
        <script src="{{ $assetUrl }}/dashboard/assets/plugins/select2/select2.min.js"></script>
        <script>
        (function () {
            if (!window.jQuery) return;
            jQuery('#job_countries').select2({
                width: '100%',
                placeholder: 'Search countries…',
                allowClear: true,
                closeOnSelect: false,
            });
        })();
        </script>
    @endpush
@endonce
