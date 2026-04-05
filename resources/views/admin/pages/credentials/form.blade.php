@php
    $isEdit = !empty($credential);
    $service = old('service', $credential?->service);
    $type = old('type', $credential?->type);
    $value = $credential?->value;
    $currentModelName = is_array($value) ? ($value['model_name'] ?? null) : null;
    $currentFluxBaseUrl = is_array($value) ? ($value['base_url'] ?? null) : null;
@endphp

<div class="row">
    <div class="col-lg-8">
        <div class="border rounded p-3 mb-3">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <div class="fw-semibold">Basics</div>
                <div class="text-muted small">Organize credentials by type + service</div>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Type</label>
                    <select name="type" class="form-control" required>
                        @php
                            $typeValue = $type ?: \App\Models\Credential::TYPE_AI_MODEL;
                        @endphp
                        <option value="{{ \App\Models\Credential::TYPE_AI_MODEL }}" {{ $typeValue === \App\Models\Credential::TYPE_AI_MODEL ? 'selected' : '' }}>AI Model</option>
                        <option value="{{ \App\Models\Credential::TYPE_PAYMENT_GATEWAY }}" {{ $typeValue === \App\Models\Credential::TYPE_PAYMENT_GATEWAY ? 'selected' : '' }}>Payment Gateway</option>
                        <option value="merchant" {{ $typeValue === 'merchant' ? 'selected' : '' }}>Merchant</option>
                        <option value="other" {{ $typeValue === 'other' ? 'selected' : '' }}>Other</option>
                    </select>
                    <div class="text-muted small">Used for default selection when multiple credentials exist.</div>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Service</label>
                    <select name="service" id="credential-service" class="form-control" {{ $isEdit ? 'disabled' : '' }} required>
                        <option value="">Select</option>
                        @foreach ($serviceOptions as $key => $label)
                            <option value="{{ $key }}" {{ $service === $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                    @if ($isEdit)
                        <input type="hidden" name="service" value="{{ $credential->service }}">
                    @endif
                </div>

                <div class="col-12">
                    <label class="form-label">Name</label>
                    <input type="text" name="name" class="form-control"
                        value="{{ old('name', $credential?->name) }}"
                        placeholder="e.g. OpenAI (Images), Stripe UK">
                    <div class="text-muted small">Shown in admin list. Keep it human-friendly.</div>
                </div>
            </div>
        </div>

        <div class="border rounded p-3 mb-3">
            <div class="fw-semibold mb-3">Secrets</div>

            <div id="ai-model-name-row" class="mb-3" style="display: none;">
                <label class="form-label">Model name</label>
                <input type="text" name="model_name" class="form-control"
                    value="{{ old('model_name', $currentModelName) }}"
                    placeholder="e.g. dall-e-3, gemini-…, or flux-2-pro-preview">
                <div class="text-muted small">Stored in <code>value.model_name</code> (image model id).</div>
            </div>

            <div id="service-openai" class="service-section" data-service="{{ \App\Models\Credential::SERVICE_OPENAI }}">
                <div class="row g-3">
                    <div class="col-md-12">
                        <label class="form-label">OpenAI API key</label>
                        <input type="password" name="openai_api_key" class="form-control font-monospace"
                            placeholder="{{ $isEdit ? 'Leave blank to keep current' : 'sk-...' }}"
                            autocomplete="off">
                    </div>
                </div>
            </div>

            <div id="service-gemini" class="service-section" data-service="{{ \App\Models\Credential::SERVICE_GEMINI }}">
                <div class="row g-3">
                    <div class="col-md-12">
                        <label class="form-label">Gemini API key</label>
                        <input type="password" name="gemini_api_key" class="form-control font-monospace"
                            placeholder="{{ $isEdit ? 'Leave blank to keep current' : 'Google AI API key' }}"
                            autocomplete="off">
                        <div class="text-muted small">Used with <code>generativelanguage.googleapis.com</code> predict.</div>
                    </div>
                </div>
            </div>

            <div id="service-flux" class="service-section" data-service="{{ \App\Models\Credential::SERVICE_FLUX }}">
                <div class="row g-3">
                    <div class="col-md-12">
                        <label class="form-label">BFL API key</label>
                        <input type="password" name="flux_api_key" class="form-control font-monospace"
                            placeholder="{{ $isEdit ? 'Leave blank to keep current' : 'x-key from api.bfl.ai' }}"
                            autocomplete="off">
                        <div class="text-muted small">Sent as <code>x-key</code> for <code>api.bfl.ai</code> (FLUX).</div>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label">API base URL (optional)</label>
                        <input type="text" name="flux_base_url" class="form-control font-monospace"
                            value="{{ old('flux_base_url', $currentFluxBaseUrl) }}"
                            placeholder="https://api.bfl.ai/v1">
                        <div class="text-muted small">Use regional host if needed (e.g. <code>https://api.eu.bfl.ai/v1</code>).</div>
                    </div>
                </div>
            </div>

            <div id="service-stripe" class="service-section" data-service="{{ \App\Models\Credential::SERVICE_STRIPE }}">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Stripe publishable key</label>
                        <input type="password" name="stripe_publishable_key" class="form-control font-monospace"
                            placeholder="{{ $isEdit ? 'Leave blank to keep current' : 'pk_...' }}"
                            autocomplete="off">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Stripe secret key</label>
                        <input type="password" name="stripe_secret_key" class="form-control font-monospace"
                            placeholder="{{ $isEdit ? 'Leave blank to keep current' : 'sk_...' }}"
                            autocomplete="off">
                    </div>
                </div>
            </div>

            <div id="service-empty" class="service-empty alert alert-info mb-0 d-none">
                Select a service to enter its secret fields.
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="border rounded p-3 mb-3">
            <div class="fw-semibold mb-3">Status</div>
            @php
                $status = old('status', $credential?->status ?? true) ? 1 : 0;
            @endphp
            <div class="form-check mb-2">
                <input class="form-check-input" type="radio" name="status" id="status-active" value="1" {{ $status == 1 ? 'checked' : '' }}>
                <label class="form-check-label" for="status-active">Active</label>
            </div>
            <div class="form-check">
                <input class="form-check-input" type="radio" name="status" id="status-inactive" value="0" {{ $status == 0 ? 'checked' : '' }}>
                <label class="form-check-label" for="status-inactive">Inactive</label>
            </div>
        </div>

        <div class="border rounded p-3">
            <div class="fw-semibold mb-2">Default</div>
            @php
                $isDefault = old('is_default', $credential?->is_default ?? false) ? 1 : 0;
            @endphp
            <div class="form-check">
                <input type="hidden" name="is_default" value="0">
                <input class="form-check-input" type="checkbox" id="is-default" name="is_default" value="1" {{ $isDefault ? 'checked' : '' }}>
                <label class="form-check-label" for="is-default">Use as default</label>
            </div>
            <div class="text-muted small mt-2">When enabled, other credentials with the same type + service will be unset as default.</div>
        </div>
    </div>
</div>

<style>
    .service-section { display: none; }
</style>

