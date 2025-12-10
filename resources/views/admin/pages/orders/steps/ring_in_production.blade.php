<div class="step-body">
    @if ($isCompleted)
        <div class="alert alert-success">
            <i class="bx bx-check-circle me-2"></i> Ring production status has been updated.
        </div>
    @endif

    <!-- Existing Submissions -->
    @if ($submissions['ring_status']->count() > 0)
        @php $submission = $submissions['ring_status']->first(); @endphp
        <div class="submission-item">
            <div class="submission-header">
                <span class="badge bg-success">Submitted</span>
                <small class="text-white-50">
                    Submitted: {{ \Carbon\Carbon::parse($submission['submitted_at'])->format('M d, Y h:i A') }}
                </small>
            </div>

            @if (!empty($submission['files']))
                <div class="file-preview-container mt-3">
                    @foreach ($submission['files'] as $file)
                        @php
                            $extension = strtolower($file['extension'] ?? pathinfo($file['url'], PATHINFO_EXTENSION));
                            $isImage = in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                            $isVideo = in_array($extension, ['mp4', 'mov', 'avi', 'mkv', 'webm']);
                        @endphp
                        <div class="file-preview-item">
                            @if ($isImage)
                                <img src="{{ $file['url'] }}" alt="{{ $file['name'] ?? 'File' }}"
                                    onclick="window.open('{{ $file['url'] }}', '_blank')" style="cursor: pointer;">
                            @elseif($isVideo)
                                <video controls style="width: 100%; height: 150px;">
                                    <source src="{{ $file['url'] }}" type="video/{{ $extension }}">
                                </video>
                            @else
                                <div class="file-icon">
                                    <i class="bx bxs-file"></i>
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
                <div class="mt-3">
                    <strong>Content:</strong>
                    <p class="mb-0">{{ $submission['notes'] }}</p>
                </div>
            @endif
        </div>
    @endif

    <!-- Submit Ring Status -->
    @if (!$isCompleted)
        <div class="mt-4 pt-3 border-top border-secondary">
            <h6 class="mb-3 text-white">Update Ring Production Status</h6>
            <p class="text-white-50 mb-3">You can provide text content, upload files (images/videos), or both.</p>

            <div class="mb-3">
                <label class="form-label">Text Content (Optional)</label>
                <textarea id="ringStatusTextInput" class="form-control" rows="5"
                    placeholder="Enter ring production status update..."></textarea>
            </div>

            <div class="mb-3">
                <label class="form-label">Upload Files (Optional)</label>
                <input type="file" id="ringStatusFilesInput" class="form-control" accept="video/*,image/*" multiple
                    onchange="previewFiles(this, 'ringStatusPreviewContainer')">
                <small class="text-white-50">You can upload multiple files. Max 100MB per file. Supported: MP4, MOV,
                    AVI, MKV, WebM (video) or JPG, PNG, GIF, WebP (image)</small>
            </div>
            <div id="ringStatusPreviewContainer" class="file-preview-container"></div>
            <button type="button" id="submitRingStatusBtn" class="btn btn-success mt-3"
                onclick="submitContentMultiple('ringStatus')">
                <i class="bx bx-upload me-1"></i> Submit Status Update
            </button>
        </div>
    @else
        <div class="mt-3">
            <button type="button" class="btn btn-primary" onclick="updateOrderStatus('certification')">
                <i class="bx bx-check me-1"></i> Proceed to Certification
            </button>
        </div>
    @endif
</div>
