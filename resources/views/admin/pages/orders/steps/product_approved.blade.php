@php
    $isCompleted = $isCompleted ?? ($step['is_completed'] ?? false);
    $isCurrent = $isCurrent ?? ($step['is_current'] ?? false);
    $canAccess = $canAccess ?? ($step['can_access'] ?? true);
@endphp
<div class="step-body">
    @if ($isCompleted)
        <div class="alert alert-success">
            <i class="fas fa-check-circle me-2"></i> Product has been approved by the customer.
        </div>
    @elseif($isCurrent && $submissions['cad']->count() > 0 && $submissions['cad']->first()['status'] === 'under_review')
        <div class="alert alert-warning">
            <i class="fas fa-clock me-2"></i> Product files submitted and pending customer review. Status will update once customer approves or rejects.
        </div>
    @endif

    @if ($submissions['cad']->count() > 0)
        <h6 class="mb-3 text-dark">Product Approved — Submission History</h6>
        @foreach ($submissions['cad'] as $submission)
            <div class="submission-item">
                <div class="submission-header">
                    <div>
                        <span class="submission-version">Version {{ $submission['version'] }}</span>
                        <span
                            class="badge bg-{{ $submission['status'] === 'approved' ? 'success' : ($submission['status'] === 'rejected' ? 'danger' : 'info') }} submission-status ms-2">
                            {{ ucfirst(str_replace('_', ' ', $submission['status'])) }}
                        </span>
                    </div>
                    <small class="text-dark">
                        Submitted: {{ \Carbon\Carbon::parse($submission['submitted_at'])->format('M d, Y h:i A') }}
                    </small>
                </div>

                @if (!empty($submission['files']))
                    <div class="file-preview-container">
                        @foreach ($submission['files'] as $file)
                            @php
                                $extension = strtolower(
                                    $file['extension'] ?? pathinfo($file['url'], PATHINFO_EXTENSION),
                                );
                                $isImage = in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                                $isVideo = in_array($extension, ['mp4', 'mov', 'avi', 'mkv', 'webm']);
                                $is3D = in_array($extension, ['stl', 'glb']);
                            @endphp
                            <div class="file-preview-item">
                                @if ($isImage)
                                    <img src="{{ $file['url'] }}" alt="{{ $file['name'] ?? 'File' }}"
                                        onclick="window.open('{{ $file['url'] }}', '_blank')" style="cursor: pointer;">
                                @elseif($isVideo)
                                    <video controls style="width: 100%; height: 150px;">
                                        <source src="{{ $file['url'] }}" type="video/{{ $extension }}">
                                    </video>
                                @elseif($is3D)
                                    <div class="file-icon">
                                        <i class="fas fa-cube" style="font-size: 48px;"></i>
                                    </div>
                                @else
                                    <div class="file-icon">
                                        <i class="fas fa-file"></i>
                                    </div>
                                @endif
                                <div class="file-name">
                                    <a href="{{ $file['url'] }}" target="_blank" class="text-decoration-none">
                                        {{ $file['name'] ?? 'Download File' }}
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if ($submission['notes'])
                    <div class="mt-2">
                        <strong>Notes:</strong>
                        <p class="mb-0">{{ $submission['notes'] }}</p>
                    </div>
                @endif

                @if ($submission['status'] === 'rejected' && $submission['feedback'])
                    <div class="alert alert-danger mt-2 mb-0">
                        <strong>Customer Feedback:</strong> {{ $submission['feedback'] }}
                    </div>
                @endif
            </div>
        @endforeach
    @endif

    @if ((!$isCompleted || ($submissions['cad']->count() > 0 && $submissions['cad']->first()['status'] === 'rejected')) && ($canAccess ?? ($step['can_access'] ?? true)))
        <div class="mt-4 pt-3 border-top border-secondary">
            <h6 class="mb-3 text-dark">Submit Product Approved Files</h6>
            <div class="mb-3">
                <label class="form-label">Upload Files</label>
                <input type="file" id="cadFilesInput" class="form-control" multiple
                    accept="image/*,.pdf,.zip,.glb,.stl" onchange="previewFile(this, 'cadPreviewContainer')">
                <small class="text-muted">Select multiple files at once, or add more anytime (Images, PDF, ZIP, GLB, STL). Max 10MB per
                    file.</small>
            </div>
            <div id="cadPreviewContainer" class="file-preview-container"></div>
            <div class="mb-3">
                <label class="form-label">Notes (Optional)</label>
                <textarea id="cadNotesInput" class="form-control" rows="3"
                    placeholder="Add any notes about this submission..."></textarea>
            </div>
            <button type="button" id="submitCadBtn" class="btn btn-primary" onclick="submitCadFiles()">
                <i class="fas fa-upload me-1"></i> Submit for Product Approved
            </button>
            <small class="text-dark d-block mt-2">
                Files will be submitted for customer review. Customer must approve before proceeding to next step.
            </small>
        </div>
    @endif
</div>
