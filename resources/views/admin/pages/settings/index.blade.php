@extends('admin.layouts.app')

@section('content')
    @php
        $grouped = collect($sections)->groupBy(fn ($section) => $section['group'] ?? 'other');
        $rateSection = $grouped->get('rates', collect())->first();
        $metalSections = $grouped->get('metals', collect());
        $stoneSections = $grouped->get('stones', collect());
    @endphp

    <div class="container-xxl flex-grow-1 container-p-y">
        <form action="{{ route('admin.jewelry_settings.update_all') }}" method="POST">
            @csrf

            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                <div>
                    <h4 class="fw-bold text-dark mb-0">Pricing Settings</h4>
                    <p class="text-muted small mb-0">
                        Customer price = piece cost + {{ number_format($markupPercent, 2) }}% platform fee + {{ number_format($commissionPercent, 2) }}% designer commission + cert + shipment + royalties
                    </p>
                </div>
                <div class="d-flex align-items-center" style="gap: 8px;">
                    <a href="{{ route('admin.jewelry_settings.calculator') }}" class="btn btn-outline-secondary btn-sm">Calculator</a>
                    <button type="submit" class="btn btn-primary btn-sm">Save</button>
                </div>
            </div>

            @if (session('success'))
                <div class="alert alert-success py-2" role="alert">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger py-2" role="alert">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger py-2" role="alert">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @include('admin.pages.settings._calc_flowchart')

            @if ($rateSection)
                <div class="card mb-3">
                    <div class="card-header py-2">{{ $rateSection['title'] }}</div>
                    <div class="card-body py-2">
                        <div class="row">
                            @foreach ($rateSection['fields'] as $field)
                                <div class="col-md-6">
                                    @include('admin.pages.settings._field', ['field' => $field])
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            @if ($metalSections->isNotEmpty())
                <h6 class="text-muted text-uppercase small mb-2">Metals</h6>
                <div class="row">
                    @foreach ($metalSections as $section)
                        <div class="col-md-6 mb-3">
                            <div class="card h-100">
                                <div class="card-header py-2">{{ $section['title'] }}</div>
                                <div class="card-body py-2">
                                    @foreach ($section['fields'] as $field)
                                        @include('admin.pages.settings._field', ['field' => $field])
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            @if ($stoneSections->isNotEmpty())
                <h6 class="text-muted text-uppercase small mb-2">Stones</h6>
                <div class="row">
                    @foreach ($stoneSections as $section)
                        <div class="col-md-6 mb-3">
                            <div class="card h-100">
                                <div class="card-header py-2">{{ $section['title'] }}</div>
                                <div class="card-body py-2">
                                    @foreach ($section['fields'] as $field)
                                        @include('admin.pages.settings._field', ['field' => $field])
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <h6 class="text-muted text-uppercase small mb-2">Reference</h6>
            <div class="row">
                @if (count($purityRows))
                    <div class="col-lg-6 mb-3">
                        <div class="card h-100">
                            <div class="card-header py-2">Gold purity (%)</div>
                            <div class="card-body py-2">
                                <p class="text-muted small mb-2">Share of piece weight counted as gold. Silver skips this.</p>
                                <div class="table-responsive">
                                    <table class="table table-sm table-bordered mb-0">
                                        <thead>
                                            <tr>
                                                <th>Karat</th>
                                                @foreach ($purityRows[0]['colors'] as $color)
                                                    <th>{{ $color['label'] }}</th>
                                                @endforeach
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($purityRows as $row)
                                                <tr>
                                                    <td class="align-middle">{{ $row['karat'] }}</td>
                                                    @foreach ($row['colors'] as $color)
                                                        <td>
                                                            <input type="number" min="0" step="0.01"
                                                                name="settings[{{ $color['id'] }}][value]"
                                                                class="form-control form-control-sm"
                                                                value="{{ $color['value'] }}">
                                                        </td>
                                                    @endforeach
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                @if (count($sizeWeights))
                    <div class="col-lg-6 mb-3">
                        <div class="card h-100">
                            <div class="card-header py-2">Ring size → weight (g)</div>
                            <div class="card-body py-2">
                                <p class="text-muted small mb-2">Rings only. Other categories use product weight.</p>
                                <div class="row">
                                    @foreach ($sizeWeights as $size)
                                        <div class="col-6 mb-2">
                                            <div class="input-group input-group-sm">
                                                <span class="input-group-text">{{ $size['size'] }}</span>
                                                <input type="number" min="0" step="0.01"
                                                    name="settings[{{ $size['id'] }}][value]"
                                                    class="form-control"
                                                    value="{{ $size['value'] }}">
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </form>
    </div>
@endsection
