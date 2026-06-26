@extends('admin.layouts.app')

@section('content')
    <div class="container-fluid mt-3">
        <!-- Header -->
        <div class="row align-items-center mb-4">
            <div class="col">
                <h4 class="fw-bold mb-1 text-dark">Order Management</h4>
                <p class="text-muted mb-0">
                    Primary Order ID: {{ $selectedOrderItem->order_number ?? $order->order_number }}
                    @if ($selectedOrderItem)
                        | Order Item ID: {{ $selectedOrderItem->order_item_number }}
                    @endif
                </p>
            </div>
            <div class="col-auto">
                <a href="{{ route('admin.orders.items', $order->id) }}" class="btn btn-primary">
                    <i class="fas fa-arrow-left me-1"></i> Back to Orders
                </a>
            </div>
        </div>

        <!-- Order Summary Card -->
        <div class="card mb-4 text-dark">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3">
                        <h6 class="text-dark mb-1">Customer</h6>
                        <p class="mb-0 text-dark">
                            {{ ($customer['firstName'] ?? '') . ' ' . ($customer['lastName'] ?? '') }}</p>
                        <small class="text-dark">{{ $customer['email'] ?? 'N/A' }}</small>
                    </div>
                    <div class="col-md-3">
                        <h6 class="text-dark mb-1">Product</h6>
                        @if (!empty($images) && isset($images['image_1']))
                            <div class="mb-2">
                                <img src="{{ $images['image_1'] }}" alt="{{ $selectedOrderItem?->product?->name ?? 'Product' }}" 
                                     class="img-thumbnail" style="max-width: 120px; max-height: 120px; object-fit: cover; border: 1px solid #495057;">
                            </div>
                        @endif
                        <p class="mb-0 text-dark">{{ $selectedOrderItem?->product?->name ?? 'N/A' }}</p>
                        <small class="text-dark">Amount: ${{ number_format($selectedOrderItem->amount ?? 0, 2) }}</small>
                    </div>
                    <div class="col-md-3">
                        <h6 class="text-dark mb-1">Payment Status</h6>
                        <span class="badge bg-{{ strtolower($order->payment_status) === 'paid' ? 'success' : 'warning' }}">
                            {{ ucfirst($order->payment_status) }}
                        </span>
                    </div>
                    <div class="col-md-3">
                        <h6 class="text-dark mb-1">Current Stage</h6>
                        <p class="mb-0">
                            @if ($currentStageName)
                                <span
                                    class="badge bg-info">{{ $availableSteps[$currentStageName]['label'] ?? 'N/A' }}</span>
                            @else
                                <span class="badge bg-secondary">Not Started</span>
                            @endif
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Order Steps -->
        <div class="card text-dark">
            <div class="card-body">
                <div class="order-steps-container">
                    @php
                        $stepOrder = [
                            'order_placed',
                            'cad_approved',
                            'diamond_sourced',
                            'ring_in_production',
                            'certification',
                            'shipping',
                            'delivered',
                        ];
                    @endphp

                    @foreach ($stepOrder as $index => $stepKey)
                        @php
                            $step = $availableSteps[$stepKey] ?? null;
                            if (!$step) {
                                continue;
                            }

                            $isCompleted = $step['is_completed'];
                            $isCurrent = $step['is_current'];
                            $canAccess = $step['can_access'];
                            $stepNumber = $index + 1;
                        @endphp

                        <div class="order-step-card mb-4 {{ !$canAccess && !$isCompleted ? 'step-disabled' : '' }} {{ $isCurrent ? 'step-current' : '' }} {{ $isCompleted ? 'step-completed' : '' }}"
                            id="step-{{ $stepKey }}">
                            <div class="step-header d-flex align-items-center mb-3">
                                <div class="step-number flex-shrink-0 mr-3">
                                    @if ($isCompleted)
                                        <div class="step-icon completed">
                                            <i class="fas fa-check"></i>
                                        </div>
                                    @elseif($isCurrent)
                                        <div class="step-icon current">
                                            <span>{{ $stepNumber }}</span>
                                        </div>
                                    @else
                                        <div class="step-icon pending">
                                            <span>{{ $stepNumber }}</span>
                                        </div>
                                    @endif
                                </div>
                                <div class="step-header-text flex-grow-1 min-w-0">
                                    <h6 class="mb-0 fw-semibold text-dark">{{ $step['label'] }}</h6>
                                    @if ($step['stage_data'] && $step['stage_data']->started_at)
                                        <small class="text-muted d-block mt-1">
                                            Started: {{ $step['stage_data']->started_at->format('M d, Y h:i A') }}
                                        </small>
                                    @endif
                                    @if ($isCompleted && $step['stage_data'] && $step['stage_data']->completed_at)
                                        <small class="text-muted d-block mt-1">
                                            Completed: {{ $step['stage_data']->completed_at->format('M d, Y h:i A') }}
                                        </small>
                                    @endif
                                </div>
                                <div class="flex-shrink-0 ml-2">
                                    @if ($isCompleted)
                                        <span class="badge bg-success">Completed</span>
                                    @elseif($isCurrent)
                                        <span class="badge bg-info">In Progress</span>
                                    @elseif(!$canAccess)
                                        <span class="badge bg-secondary">Locked</span>
                                    @else
                                        <span class="badge bg-warning">Pending</span>
                                    @endif
                                </div>
                            </div>

                            <div class="step-content">
                                @if ($stepKey === 'order_placed')
                                    @include('admin.pages.orders.steps.order_placed')
                                @elseif($stepKey === 'cad_approved')
                                    @include('admin.pages.orders.steps.cad_approved')
                                @elseif($stepKey === 'diamond_sourced')
                                    @include('admin.pages.orders.steps.diamond_sourced')
                                @elseif($stepKey === 'ring_in_production')
                                    @include('admin.pages.orders.steps.ring_in_production')
                                @elseif($stepKey === 'certification')
                                    @include('admin.pages.orders.steps.certification')
                                @elseif($stepKey === 'shipping')
                                    @include('admin.pages.orders.steps.shipping')
                                @elseif($stepKey === 'delivered')
                                    @include('admin.pages.orders.steps.delivered')
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <style>
        .order-step-card {
            border-radius: 8px;
            padding: 20px;
            transition: all 0.3s ease;
            border: 1px solid #e9ecef;
        }

        .order-step-card.step-disabled {
            opacity: 0.6;
            background: #f8f9fa;
            pointer-events: none;
        }

        .step-icon {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 14px;
        }

        .step-icon i {
            font-size: 16px;
        }

        .step-icon.completed {
            background: #28a745;
            color: white;
        }

        .step-icon.current {
            background: #0d6efd;
            color: white;
        }

        .step-icon.pending {
            background: #6c757d;
            color: #fff;
        }

        .file-preview-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }

        .file-preview-item {
            position: relative;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            overflow: hidden;
            background: #fff;
        }

        .file-preview-item img,
        .file-preview-item video {
            width: 100%;
            height: 150px;
            object-fit: cover;
        }

        .file-preview-item .file-icon {
            width: 100%;
            height: 150px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f8f9fa;
            font-size: 48px;
            color: #6c757d;
        }

        .file-preview-item .file-name {
            padding: 8px;
            font-size: 12px;
            text-align: center;
            word-break: break-all;
            background: #f8f9fa;
        }

        .submission-item {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
            background: #f8f9fa;
        }

        .submission-item .submission-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .submission-item .submission-version {
            font-weight: bold;
        }
    </style>
@endsection

@section('script')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        const orderItemId = {{ $selectedOrderItem->id }};
        const csrfToken = '{{ csrf_token() }}';

        // Handle status update
        function updateOrderStatus(status) {
            if (!confirm('Are you sure you want to update the order status?')) {
                return;
            }

            $.ajax({
                url: `/admin/order-items/${orderItemId}/status`,
                method: 'POST',
                data: {
                    status: status,
                    _token: csrfToken
                },
                success: function(response) {
                    if (response.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Success!',
                            text: response.message,
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: response.message
                        });
                    }
                },
                error: function(xhr) {
                    const response = xhr.responseJSON || {};
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: response.message || 'Failed to update order status'
                    });
                }
            });
        }

        // Handle CAD submission
        function submitCadFiles() {
            const files = document.getElementById('cadFilesInput').files;
            if (!files || files.length === 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'No Files Selected',
                    text: 'Please select at least one file to upload.'
                });
                return;
            }

            const formData = new FormData();
            for (let i = 0; i < files.length; i++) {
                formData.append('files[]', files[i]);
            }
            formData.append('notes', document.getElementById('cadNotesInput').value);
            formData.append('_token', csrfToken);

            const btn = document.getElementById('submitCadBtn');
            const originalHtml = btn.innerHTML;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Uploading...';
            btn.disabled = true;

            $.ajax({
                url: `/admin/order-items/${orderItemId}/submissions/cad`,
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Success!',
                            text: 'CAD files submitted successfully!',
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Failed',
                            text: response.message || 'Failed to submit CAD files'
                        });
                    }
                    btn.innerHTML = originalHtml;
                    btn.disabled = false;
                },
                error: function(xhr) {
                    const response = xhr.responseJSON || {};
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: response.message || 'Failed to submit CAD files'
                    });
                    btn.innerHTML = originalHtml;
                    btn.disabled = false;
                }
            });
        }

        // Handle other submissions (diamond, ring status, certification) - NEW: supports text + multiple files
        function submitContentMultiple(type) {
            const textInput = document.getElementById(`${type}TextInput`);
            const filesInput = document.getElementById(`${type}FilesInput`);
            const notes = textInput ? textInput.value.trim() : '';
            const files = filesInput ? filesInput.files : null;

            if (!notes && (!files || files.length === 0)) {
                Swal.fire({
                    icon: 'warning',
                    title: 'No Content',
                    text: 'Please provide at least text content or upload at least one file.'
                });
                return;
            }

            const formData = new FormData();

            // Add text content if provided
            if (notes) {
                formData.append('content', notes);
            }

            // Add files if provided
            if (files && files.length > 0) {
                for (let i = 0; i < files.length; i++) {
                    formData.append('files[]', files[i]);
                }
            }

            formData.append('_token', csrfToken);

            const btn = document.getElementById(`submit${type.charAt(0).toUpperCase() + type.slice(1)}Btn`);
            const originalHtml = btn.innerHTML;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Submitting...';
            btn.disabled = true;

            const endpoint = type === 'diamondSourced' ? 'diamond-sourced' :
                type === 'ringStatus' ? 'ring-status' : 'certification';

            $.ajax({
                url: `/admin/order-items/${orderItemId}/submissions/${endpoint}`,
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Success!',
                            text: response.message,
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Failed',
                            text: response.message || 'Failed to submit content'
                        });
                    }
                    btn.innerHTML = originalHtml;
                    btn.disabled = false;
                },
                error: function(xhr) {
                    const response = xhr.responseJSON || {};
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: response.message || 'Failed to submit content'
                    });
                    btn.innerHTML = originalHtml;
                    btn.disabled = false;
                }
            });
        }

        // File preview - alias for CAD step (uses previewFiles)
        function previewFile(input, containerId) {
            previewFiles(input, containerId);
        }

        function previewFiles(input, containerId) {
            const container = document.getElementById(containerId);
            container.innerHTML = '';

            if (input.files && input.files.length > 0) {
                Array.from(input.files).forEach((file, index) => {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const previewItem = document.createElement('div');
                        previewItem.className = 'file-preview-item';

                        if (file.type.startsWith('image/')) {
                            previewItem.innerHTML = `
                                <img src="${e.target.result}" alt="${file.name}">
                                <div class="file-name">${file.name}</div>
                            `;
                        } else if (file.type.startsWith('video/')) {
                            previewItem.innerHTML = `
                                <video controls style="width: 100%; height: 150px;">
                                    <source src="${e.target.result}" type="${file.type}">
                                </video>
                                <div class="file-name">${file.name}</div>
                            `;
                        } else {
                            const icon = getFileIcon(file.name);
                            previewItem.innerHTML = `
                                <div class="file-icon">${icon}</div>
                                <div class="file-name">${file.name}</div>
                            `;
                        }

                        container.appendChild(previewItem);
                    };
                    reader.readAsDataURL(file);
                });
            }
        }

        function getFileIcon(filename) {
            const ext = filename.split('.').pop().toLowerCase();
            const icons = {
                'pdf': '<i class="fas fa-file-pdf"></i>',
                'zip': '<i class="fas fa-file-archive"></i>',
                'stl': '<i class="fas fa-cube"></i>',
                'glb': '<i class="fas fa-cube"></i>',
            };
            return icons[ext] || '<i class="fas fa-file"></i>';
        }
    </script>
@endsection
