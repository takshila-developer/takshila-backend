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
                    @if (!empty($trackingPipelineLabel))
                        | Workflow: {{ $trackingPipelineLabel }}
                    @endif
                    @if (!empty($requires_certification))
                        | <span class="text-info">Certification required</span>
                    @endif
                </p>
            </div>
            <div class="col-auto d-flex gap-2">
                <a href="{{ route('admin.order-items.show', $selectedOrderItem->id) }}" class="btn btn-outline-primary">
                    <i class="fas fa-eye me-1"></i> View Details
                </a>
                <a href="{{ route('admin.orders.items', $order->id) }}" class="btn btn-primary">
                    <i class="fas fa-arrow-left me-1"></i> Back to Order Items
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
                        <small class="text-dark">Amount:
                            @include('admin.pages.orders.partials.item-price-inline', [
                                'order' => $order,
                                'item' => $selectedOrderItem,
                                'pricing' => $itemPricing ?? null,
                            ])
                        </small>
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
                    @php $stepNumber = 0; @endphp
                    @foreach ($manageSections ?? [] as $section)
                        @if (($section['type'] ?? '') === 'production_hub')
                            @php $stepNumber++; @endphp
                            @include('admin.pages.orders.steps.in_production_hub', ['section' => $section])
                            @continue
                        @endif

                        @php
                            $stepKey = $section['key'];
                            $step = $section['step'] ?? null;
                            if (!$step) {
                                continue;
                            }
                            $stepNumber++;
                            $isCompleted = $step['is_completed'];
                            $isCurrent = $step['is_current'];
                            $canAccess = $step['can_access'];
                        @endphp

                        <div class="order-step-card mb-4 {{ !$canAccess && !$isCompleted ? 'step-disabled' : '' }} {{ $isCurrent ? 'step-current' : '' }} {{ $isCompleted ? 'step-completed' : '' }}"
                            id="step-{{ $stepKey }}">
                            <div class="step-header d-flex align-items-center mb-3">
                                <div class="step-number flex-shrink-0 mr-3">
                                    @if ($isCompleted)
                                        <div class="step-icon completed"><i class="fas fa-check"></i></div>
                                    @elseif($isCurrent)
                                        <div class="step-icon current"><span>{{ $stepNumber }}</span></div>
                                    @else
                                        <div class="step-icon pending"><span>{{ $stepNumber }}</span></div>
                                    @endif
                                </div>
                                <div class="step-header-text flex-grow-1 min-w-0">
                                    <h6 class="mb-0 fw-semibold text-dark">{{ $step['label'] }}</h6>
                                    @if (!empty($step['stage_data']->started_at ?? null))
                                        <small class="text-muted d-block mt-1">
                                            Started: {{ \Carbon\Carbon::parse($step['stage_data']->started_at)->format('M d, Y h:i A') }}
                                        </small>
                                    @endif
                                    @if ($isCompleted && !empty($step['stage_data']->completed_at ?? null))
                                        <small class="text-muted d-block mt-1">
                                            Completed: {{ \Carbon\Carbon::parse($step['stage_data']->completed_at)->format('M d, Y h:i A') }}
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
                                @php
                                    $stepView = $step['view'] ?? $stepKey;
                                    $stepTitle = $step['label'] ?? $stepKey;
                                @endphp
                                @includeIf('admin.pages.orders.steps.' . $stepView, ['stepTitle' => $stepTitle, 'step' => $step])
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
                url: `/portal/order-items/${orderItemId}/status`,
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
                url: `/portal/order-items/${orderItemId}/submissions/cad`,
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Success!',
                            text: 'Product approved files submitted successfully!',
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

        // Stage content submissions (notes/files — not shipping/delivered)
        function submitStageContent(submissionKey, endpoint) {
            const textInput = document.getElementById(`${submissionKey}TextInput`);
            const filesInput = document.getElementById(`${submissionKey}FilesInput`);
            const labelInput = document.getElementById(`${submissionKey}LabelInput`);
            const notes = textInput ? textInput.value.trim() : '';
            const files = filesInput ? filesInput.files : null;
            if (!notes && (!files || files.length === 0)) {
                Swal.fire({ icon: 'warning', title: 'No Content', text: 'Please provide notes or at least one media file.' });
                return;
            }
            const formData = new FormData();
            if (labelInput && labelInput.value.trim()) formData.append('label', labelInput.value.trim());
            if (notes) formData.append('content', notes);
            if (files && files.length > 0) {
                for (let i = 0; i < files.length; i++) formData.append('files[]', files[i]);
            }
            formData.append('_token', csrfToken);
            $.ajax({
                url: `/portal/order-items/${orderItemId}/submissions/${endpoint}`,
                method: 'POST', data: formData, processData: false, contentType: false,
                success: function(response) {
                    if (response.success) {
                        Swal.fire({ icon: 'success', title: 'Success!', text: response.message, timer: 2000, showConfirmButton: false })
                            .then(() => location.reload());
                    } else {
                        Swal.fire({ icon: 'error', title: 'Failed', text: response.message });
                    }
                },
                error: function(xhr) {
                    Swal.fire({ icon: 'error', title: 'Error', text: xhr.responseJSON?.message || 'Failed to submit content' });
                }
            });
        }

        // Shipping — tracking ID required (matches artisan manage)
        function submitShippingStage() {
            const trackingId = document.getElementById('shippingTrackingInput')?.value?.trim() || '';
            const notes = document.getElementById('shippingTextInput')?.value?.trim() || '';
            if (!trackingId) {
                Swal.fire({ icon: 'warning', title: 'Tracking ID required', text: 'Please enter a tracking ID.' });
                return;
            }
            const formData = new FormData();
            formData.append('tracking_id', trackingId);
            formData.append('tracking_number', trackingId);
            if (notes) formData.append('content', notes);
            formData.append('_token', csrfToken);
            $.ajax({
                url: `/portal/order-items/${orderItemId}/submissions/shipping`,
                method: 'POST', data: formData, processData: false, contentType: false,
                success: function(response) {
                    if (response.success) {
                        Swal.fire({ icon: 'success', title: 'Success!', text: response.message, timer: 2000, showConfirmButton: false })
                            .then(() => location.reload());
                    } else {
                        Swal.fire({ icon: 'error', title: 'Failed', text: response.message });
                    }
                },
                error: function(xhr) {
                    Swal.fire({ icon: 'error', title: 'Error', text: xhr.responseJSON?.message || 'Failed to submit shipping' });
                }
            });
        }

        // Delivered — confirmation only via /completed (matches artisan manage)
        function markOrderAsDelivered() {
            Swal.fire({
                icon: 'question',
                title: 'Mark as Delivered?',
                text: 'This will mark the order item as delivered.',
                showCancelButton: true,
                confirmButtonText: 'Mark as Delivered',
            }).then((result) => {
                if (!result.isConfirmed) return;
                $.ajax({
                    url: `/portal/order-items/${orderItemId}/completed`,
                    method: 'POST',
                    data: { _token: csrfToken },
                    success: function(response) {
                        if (response.success) {
                            Swal.fire({ icon: 'success', title: 'Success!', text: response.message || 'Order marked as delivered', timer: 2000, showConfirmButton: false })
                                .then(() => location.reload());
                        } else {
                            Swal.fire({ icon: 'error', title: 'Failed', text: response.message });
                        }
                    },
                    error: function(xhr) {
                        Swal.fire({ icon: 'error', title: 'Error', text: xhr.responseJSON?.message || 'Failed to mark as delivered' });
                    }
                });
            });
        }

        function addProductionStage() {
            const label = document.getElementById('newProductionStageLabel')?.value?.trim();
            if (!label) {
                Swal.fire({ icon: 'warning', title: 'Label required', text: 'Enter a label for this production step.' });
                return;
            }
            const notes = document.getElementById('newProductionStageNotes')?.value?.trim() || '';
            const filesInput = document.getElementById('newProductionStageFiles');
            if (!notes && !(filesInput?.files?.length)) {
                Swal.fire({ icon: 'warning', title: 'Content required', text: 'Please provide notes or at least one media file.' });
                return;
            }
            const formData = new FormData();
            formData.append('label', label);
            formData.append('_token', csrfToken);
            if (notes) formData.append('content', notes);
            if (filesInput?.files?.length) {
                for (let i = 0; i < filesInput.files.length; i++) {
                    formData.append('files[]', filesInput.files[i]);
                }
            }
            $.ajax({
                url: `/portal/order-items/${orderItemId}/production-stages`,
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.success) location.reload();
                    else Swal.fire({ icon: 'error', title: 'Error', text: response.message });
                },
                error: function(xhr) {
                    Swal.fire({ icon: 'error', title: 'Error', text: xhr.responseJSON?.message || 'Could not add stage' });
                }
            });
        }

        function completeProductionHub() {
            $.ajax({
                url: `/portal/order-items/${orderItemId}/production-hub/complete`,
                method: 'POST',
                data: { _token: csrfToken },
                success: function(response) {
                    if (response.success) location.reload();
                    else Swal.fire({ icon: 'error', title: 'Error', text: response.message });
                },
                error: function(xhr) {
                    Swal.fire({ icon: 'error', title: 'Error', text: xhr.responseJSON?.message || 'Could not complete In Production' });
                }
            });
        }

        function submitContentMultiple(type) {
            const map = {
                certification: 'product-verified',
                product_verified: 'product-verified',
                final_product: 'final-product',
                shipping: 'shipping',
                delivered: 'delivered',
            };
            submitStageContent(type, map[type] || type);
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
