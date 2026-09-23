<div class="step-body">
    @php
        $isCompleted = $isCompleted ?? ($step['is_completed'] ?? false);
        $canAccess = $canAccess ?? ($step['can_access'] ?? true);
        $mediaAccept = 'image/*,video/*,.pdf,.zip,.glb,.stl';
    @endphp
    @if ($isCompleted)
        <div class="alert alert-success">
            <i class="fas fa-check-circle me-2"></i> {{ $stageTitle }} has been submitted.
        </div>
    @endif

    @php $existing = $submissions[$submissionKey] ?? collect(); @endphp

    @if ($existing->count() > 0)
        @php $submission = $existing->first(); @endphp
        <div class="submission-item">
            @if (!empty($submission['files']))
                <div class="file-preview-container mt-3">
                    @foreach ($submission['files'] as $file)
                        @php
                            $extension = strtolower($file['extension'] ?? pathinfo($file['url'] ?? '', PATHINFO_EXTENSION));
                            $isImage = in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                            $isVideo = in_array($extension, ['mp4', 'mov', 'avi', 'mkv', 'webm']);
                            $is3D = in_array($extension, ['stl', 'glb']);
                        @endphp
                        <div class="file-preview-item">
                            @if ($isImage)
                                <img src="{{ $file['url'] }}" alt="{{ $file['name'] ?? 'File' }}" onclick="window.open('{{ $file['url'] }}', '_blank')" style="cursor:pointer;">
                            @elseif($isVideo)
                                <video controls style="width:100%;height:150px;"><source src="{{ $file['url'] }}" type="video/{{ $extension }}"></video>
                            @elseif($is3D)
                                <div class="file-icon"><i class="fas fa-cube"></i></div>
                            @else
                                <div class="file-icon"><i class="fas fa-file"></i></div>
                            @endif
                            <div class="file-name"><a href="{{ $file['url'] }}" target="_blank">{{ $file['name'] ?? 'Download' }}</a></div>
                        </div>
                    @endforeach
                </div>
            @endif
            @if (!empty($submission['notes']))
                <div class="mt-3"><strong>Notes:</strong><p class="mb-0">{{ $submission['notes'] }}</p></div>
            @endif
        </div>
    @endif

    @if (!$isCompleted && !empty($submitEndpoint))
        <div class="mt-4 pt-3 border-top border-secondary">
            <h6 class="mb-3 text-dark">Submit {{ $stageTitle }}</h6>
            <div class="mb-3">
                <label class="form-label">Notes (Optional)</label>
                <textarea id="{{ $submissionKey }}TextInput" class="form-control" rows="5" placeholder="Add notes for the customer..."></textarea>
            </div>
            <div class="mb-3">
                <label class="form-label">Upload Files (Optional)</label>
                <input type="file" id="{{ $submissionKey }}FilesInput" class="form-control"
                    accept="{{ $mediaAccept }}" multiple
                    onchange="previewFiles(this, '{{ $submissionKey }}PreviewContainer')">
                <small class="text-muted">Images, videos, PDF, ZIP, GLB, or STL. Select multiple files at once, or add more anytime.</small>
            </div>
            <div id="{{ $submissionKey }}PreviewContainer" class="file-preview-container"></div>
            <button type="button" id="submit{{ ucfirst($submissionKey) }}Btn" class="btn btn-primary mt-3"
                onclick="submitStageContent('{{ $submissionKey }}', '{{ $submitEndpoint }}')">
                <i class="fas fa-upload me-1"></i> Submit {{ $stageTitle }}
            </button>
        </div>
    @endif
</div>
