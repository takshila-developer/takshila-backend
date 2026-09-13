@extends('admin.layouts.app')


@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="fw-bold py-3 mb-4 text-dark"><span class="text-muted fw-light"></span>Jewelry Settings</h4>


        <!-- Basic Layout & Basic with Icons -->
        <div class="row">
            <!-- Basic Layout -->
            <div class="col-12">
                @if (session('success'))
                    <div class="alert alert-success" role="alert">
                        {{ session('success') }}
                    </div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger" role="alert">
                        {{ session('error') }}
                    </div>
                @endif

                <div class="card mb-4">

                    <div class="card-body">
                        <form action="{{ route('admin.jewelry_settings.update_all') }}" method="POST">
                            @csrf

                            @foreach ($settings->groupBy('category') as $category => $group)
                                <h5 class="mt-4 text-primary">{{ ucfirst(str_replace('_', ' ', $category)) }}</h5>
                                @if ($category === 'pricing')
                                    <p class="text-muted small mb-3">Enter percentages. Markup is the platform fee on ring cost. Commission is taken from ring price (after markup), not from certification or shipment.</p>
                                @endif
                                @foreach ($group as $setting)
                                    <input type="hidden" name="settings[{{ $setting->id }}][id]"
                                        value="{{ $setting->id }}">

                                    @if ($category === 'pricing')
                                        <input type="hidden" name="settings[{{ $setting->id }}][name]"
                                            value="{{ $setting->name }}">
                                        <input type="hidden" name="settings[{{ $setting->id }}][sub_name]"
                                            value="{{ $setting->sub_name }}">
                                        <div class="row mb-2 align-items-center">
                                            <label class="col-sm-3 col-form-label">{{ ucfirst($setting->name) }}</label>
                                            <div class="col-sm-2">
                                                <input type="number" min="0" step="0.01"
                                                    name="settings[{{ $setting->id }}][value]" class="form-control"
                                                    value="{{ $setting->value }}">
                                            </div>
                                            <div class="col-sm-2">
                                                <span class="badge bg-light text-dark">%</span>
                                            </div>
                                        </div>
                                    @else
                                        <div class="row mb-2 align-items-center">
                                            <label class="col-sm-2 col-form-label">Name</label>
                                            <div class="col-sm-2">
                                                <input type="text" name="settings[{{ $setting->id }}][name]"
                                                    class="form-control" value="{{ $setting->name }}">
                                            </div>

                                            <label class="col-sm-2 col-form-label">Sub Name</label>
                                            <div class="col-sm-2">
                                                <input type="text" name="settings[{{ $setting->id }}][sub_name]"
                                                    class="form-control" value="{{ $setting->sub_name }}">
                                            </div>

                                            <label class="col-sm-1 col-form-label">Value</label>
                                            <div class="col-sm-1">
                                                <input type="number" min="0" step="0.0001"
                                                name="settings[{{ $setting->id }}][value]" class="form-control"
                                                value="{{ $setting->value }}">
                                            
                                            </div>

                                            <div class="col-sm-2">
                                                <span class="badge bg-light text-dark">{{ $setting->unit }}</span>
                                            </div>
                                        </div>
                                    @endif
                                @endforeach
                            @endforeach

                            <div class="row mt-4">
                                <div class="col-sm-12">
                                    <button type="submit" class="btn btn-primary">Update All</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

        </div>
    </div>
@endsection


@section('script')
@endsection
