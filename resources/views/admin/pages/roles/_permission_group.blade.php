<div class="border rounded p-3 mb-3 permission-group">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <strong>{{ $group }}</strong>
        <button type="button" class="btn btn-sm btn-link p-0 toggle-group" data-group="{{ $prefix }}-{{ Str::slug($group) }}">Toggle group</button>
    </div>
    <div class="row">
        @foreach ($permissions as $name => $label)
            <div class="col-md-6 col-lg-4 permission-item" data-search="{{ $label }} {{ $name }} {{ $group }}">
                <div class="form-check mb-2">
                    <input
                        type="checkbox"
                        name="permissions[]"
                        value="{{ $name }}"
                        class="form-check-input permission-checkbox group-{{ $prefix }}-{{ Str::slug($group) }}"
                        id="perm_{{ $prefix }}_{{ Str::slug($name, '_') }}"
                        {{ in_array($name, $selected, true) ? 'checked' : '' }}
                    >
                    <label class="form-check-label" for="perm_{{ $prefix }}_{{ Str::slug($name, '_') }}">
                        <span class="d-block">{{ $label }}</span>
                        <small class="text-muted">{{ $name }}</small>
                    </label>
                </div>
            </div>
        @endforeach
    </div>
</div>
