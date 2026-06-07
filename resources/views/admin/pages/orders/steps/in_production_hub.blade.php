@php
    $hubCompleted = !empty($section['is_completed']);
    $hubSkipped = !empty($section['optional_skipped']);
    $hubAccessible = !empty($section['can_access']);
    $hubLocked = !$hubAccessible && !$hubCompleted;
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
            <small class="text-muted">Optional — add custom milestones or skip automatically when none are added.</small>
        </div>
        <div class="flex-shrink-0">
            @if ($hubCompleted && $hubSkipped)
                <span class="badge bg-secondary">Optional — Skipped</span>
            @elseif($hubCompleted)
                <span class="badge bg-success">Completed</span>
            @elseif(!$hubAccessible)
                <span class="badge bg-secondary">Locked</span>
            @else
                <span class="badge bg-info">Open</span>
            @endif
        </div>
    </div>

    @if ($hubSkipped)
        <p class="text-muted small ms-4 mb-3">
            <i class="fas fa-forward me-1"></i> No production steps required — this section is auto-completed for tracking.
        </p>
    @endif

    @if (!empty($section['steps']))
        @foreach ($section['steps'] as $prodCard)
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
    @elseif($hubAccessible && empty($section['can_add']))
        <p class="text-muted small ms-4 mb-0">No production steps yet.</p>
    @endif

    @if (!empty($section['can_add']))
        @include('admin.pages.orders.steps.add_production_stage', ['canAddProductionStage' => true])
    @endif
</div>
