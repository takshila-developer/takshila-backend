@if (!empty($canAddProductionStage))
    <div class="order-step-card mb-4 border border-dashed">
        <div class="step-body">
            <h6 class="text-dark mb-2"><i class="fas fa-plus-circle me-1"></i> In Production — Add Step</h6>
            <p class="text-muted small mb-3">Add a production milestone with a label, optional notes, and media for the customer.</p>
            <div class="mb-3">
                <label class="form-label">Label</label>
                <input type="text" id="newProductionStageLabel" class="form-control" placeholder="e.g. Diamond Sourced, Casting, Polishing" maxlength="120">
            </div>
            <div class="mb-3">
                <label class="form-label">Notes</label>
                <textarea id="newProductionStageNotes" class="form-control" rows="3" placeholder="Optional notes for the customer..."></textarea>
            </div>
            <div class="mb-3">
                <label class="form-label">Media</label>
                <input type="file" id="newProductionStageFiles" class="form-control" accept="video/*,image/*,.pdf" multiple
                    onchange="previewFiles(this, 'newProductionStagePreview')">
                <small class="text-muted">Optional images, videos, or PDF.</small>
            </div>
            <div id="newProductionStagePreview" class="file-preview-container"></div>
            <button type="button" class="btn btn-outline-primary" onclick="addProductionStage()">
                <i class="fas fa-plus me-1"></i> Add Step
            </button>
        </div>
    </div>
@endif
