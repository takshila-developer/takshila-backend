<div class="form-group row align-items-center mb-2">
    <label class="col-6 col-form-label py-0" title="{{ $field['help'] ?? '' }}">{{ $field['label'] }}</label>
    <div class="col-6">
        <div class="input-group input-group-sm">
            <input type="number" min="0" step="0.01"
                name="settings[{{ $field['id'] }}][value]"
                class="form-control"
                value="{{ $field['value'] }}">
            <span class="input-group-text">{{ $field['unit'] }}</span>
        </div>
    </div>
</div>
