@php
    $hubCompleted = !empty($section['is_completed']);
    $hubSkipped = !empty($section['optional_skipped']);
    $hubAccessible = !empty($section['can_access']);
    $hubCanComplete = !empty($section['can_complete']);
    $hubLocked = !$hubAccessible && !$hubCompleted;
    $productionCards = $section['steps'] ?? [];
    $skipLabel = count($productionCards) > 0 ? 'Complete Step' : 'Skip Step';
    $skipHint = count($productionCards) > 0
        ? 'All milestones done — click to unlock Final Product'
        : 'No production steps required — click to complete this step';
@endphp
<div class="order-step-card mb-4 border border-secondary {{ $hubLocked ? 'opacity-75' : '' }} {{ $hubCompleted ? 'step-completed' : '' }}">
    <div class="step-header d-flex align-items-center mb-3">
        <div class="step-number flex-shrink-0 mr-3">
            @if ($hubCompleted)
                <div class="step-icon completed"><i class="fas fa-check"></i></div>
            @else
                <div class="step-icon pending"><i class="fas fa-industry"></i></div>
            @endif
        </div>
        <div class="flex-grow-1">
            <h6 class="mb-0 fw-semibold text-dark">In Production</h6>
            <small class="text-muted">Optional — add custom milestones or skip when none are added</small>
        </div>
        <div class="flex-shrink-0">
            @if ($hubCompleted && $hubSkipped)
                <span class="badge bg-secondary">Optional — Completed</span>
            @elseif($hubCompleted)
                <span class="badge bg-success">Completed</span>
            @elseif(!$hubAccessible)
                <span class="badge bg-secondary">Locked</span>
            @else
                <span class="badge bg-info">Open</span>
            @endif
        </div>
    </div>

    @if ($hubCanComplete)
        <div class="ms-4 mb-3 p-3 border rounded bg-light d-flex flex-wrap align-items-center gap-3">
            <button type="button" class="btn btn-primary btn-sm" onclick="completeProductionHub()">
                <i class="fas fa-check me-1"></i> {{ $skipLabel }}
            </button>
            <span class="small text-muted mb-0">{{ $skipHint }}</span>
        </div>
    @elseif($hubAccessible && !$hubCompleted && !empty($productionCards))
        <p class="text-muted small ms-4 mb-3">
            Finish all production milestones below, then you can complete this step.
        </p>
    @endif

    @if ($hubCompleted && $hubSkipped)
        <p class="text-muted small ms-4 mb-3">
            Completed with no production milestones.
        </p>
    @endif

    @if (!empty($productionCards))
        @foreach ($productionCards as $prodCard)
            @php
                $stepKey = $prodCard['key'];
                $step = $prodCard['step'];
                $isCompleted = $step['is_completed'];
                $isCurrent = $step['is_current'];
                $canAccess = $step['can_access'];
            @endphp
            <div class="order-step-card mb-3 ms-4 {{ !$canAccess && !$isCompleted ? 'step-disabled' : '' }} {{ $isCurrent ? 'step-current' : '' }} {{ $isCompleted ? 'step-completed' : '' }}"
                id="step-{{ $stepKey }}">
                <div class="step-header d-flex align-items-center mb-2">
                    <h6 class="mb-0 text-dark">{{ $step['label'] }}</h6>
                    <span class="badge ms-2 bg-{{ $isCompleted ? 'success' : ($isCurrent ? 'info' : 'secondary') }}">
                        {{ $isCompleted ? 'Completed' : ($isCurrent ? 'In Progress' : 'Pending') }}
                    </span>
                </div>
                @includeIf('admin.pages.orders.steps.custom_production', ['stepTitle' => $step['label'], 'step' => $step])
            </div>
        @endforeach
    @elseif($hubAccessible && empty($section['can_add']) && !$hubCompleted)
        <p class="text-muted small ms-4 mb-0">No production steps yet.</p>
    @endif

    @if (!empty($section['can_add']))
        @include('admin.pages.orders.steps.add_production_stage', ['canAddProductionStage' => true])
    @elseif($hubAccessible && !$hubCompleted)
        @include('admin.pages.orders.steps.add_production_stage', ['canAddProductionStage' => false, 'showDisabled' => true])
    @endif
</div>
