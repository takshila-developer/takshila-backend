@extends('admin.layouts.app')


@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
<div class="row">
    <!-- Total Users Card -->
    <div class="col-lg-6 col-md-12 col-6 mb-4">
        <div class="card">
            <div class="card-body">
                <div class="card-title d-flex align-items-start justify-content-between">
                    <div class="avatar flex-shrink-0">
                        <i class="bx bx-user-circle bx-lg text-primary"></i>
                    </div>
                </div>
                <span class="fw-semibold d-block mb-1">Users</span>
                <h3 class="card-title mb-2">{{ $totalUsers }}</h3>
            </div>
        </div>
    </div>

    <!-- Total Products Card -->
    <div class="col-lg-6 col-md-12 col-6 mb-4">
        <div class="card">
            <div class="card-body">
                <div class="card-title d-flex align-items-start justify-content-between">
                    <div class="avatar flex-shrink-0">
                        <i class="bx bx-box bx-lg text-success"></i>
                    </div>
                </div>
                <span class="fw-semibold d-block mb-1">Products</span>
                <h3 class="card-title mb-2">{{ $totalProducts }}</h3>
            </div>
        </div>
    </div>
</div>


    </div>
@endsection
