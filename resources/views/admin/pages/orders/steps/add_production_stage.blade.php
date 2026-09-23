@php
    $canAdd = !empty($canAddProductionStage);
    $showDisabled = !empty($showDisabled);
@endphp
@if ($canAdd || $showDisabled)
    <div class="order-step-card mb-4 border border-dashed {{ !$canAdd ? 'opacity-75' : '' }}">
        <div class="step-body">
            <h6 class="text-dark mb-2"><i class="fas fa-plus-circle me-1"></i> In Production — Add Step</h6>
            <p class="text-muted small mb-3">
                Add a production milestone with a label, notes or media for the customer.
            </p>
            <div class="mb-3">
                <label class="form-label">Label</label>
                <input type="text" id="newProductionStageLabel" class="form-control"
                    placeholder="e.g. Diamond Sourced, Casting, Polishing" maxlength="120"
                    {{ !$canAdd ? 'disabled' : '' }}>
            </div>
            <div class="mb-3">
                <label class="form-label">Notes</label>
                <textarea id="newProductionStageNotes" class="form-control" rows="3"
                    placeholder="Notes or media required for the customer..."
                    {{ !$canAdd ? 'disabled' : '' }}></textarea>
            </div>
            <div class="mb-3">
                <label class="form-label">Media</label>
                <input type="file" id="newProductionStageFiles" class="form-control" accept="image/*,video/*,.pdf,.zip,.glb,.stl" multiple
                    onchange="previewFiles(this, 'newProductionStagePreview')"
                    {{ !$canAdd ? 'disabled' : '' }}>
                <small class="text-muted">Select multiple files at once, or add more anytime. Images, videos, PDF, ZIP, GLB, or STL.</small>
            </div>
            <div id="newProductionStagePreview" class="file-preview-container"></div>
            <button type="button" class="btn btn-outline-primary" onclick="addProductionStage()"
                {{ !$canAdd ? 'disabled' : '' }}>
                <i class="fas fa-plus me-1"></i> Add Step
            </button>
        </div>
    </div>
@endif
