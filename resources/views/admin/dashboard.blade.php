@extends('admin.layouts.app')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <h4 class="fw-bold py-3 mb-4"><span class="text-dark fw-semibold h5"> Dashboard </span>  </h4>




    <!-- User Statistics -->
    <div class="row mb-2">
        <div class="col-12">
            <h5 class="mb-3 text-dark fw-semibold">User Statistics</h5>
        </div>
        <div class="col-lg-3 col-md-6 col-12 mb-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                       <!--  <div class="avatar flex-shrink-0 me-3">
                            <i class="bx bx-user-circle bx-lg text-primary"></i>
                        </div> -->
                        <div>
                            <span class="fw-semibold d-block mb-1 text-dark">Total Users</span>
                            <h3 class="card-title mb-0">{{ number_format($totalUsers) }}</h3>
                        </div>
                    </div>
                    @php $userStatsMax = max(1, $totalUsers, $activeUsers, $newUsersThisMonth, $verifiedUsers); @endphp
                    <div class="progress shadow-sm mt-3" style="height: 10px;">
                          <div class="progress-bar bg-primary" role="progressbar" style="width: {{ min(100, ($totalUsers / $userStatsMax) * 100) }}%;"></div>
                     </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-12 mb-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <!-- <div class="avatar flex-shrink-0 me-3">
                            <i class="bx bx-user-check bx-lg text-success"></i>
                        </div> -->
                        <div>
                            <span class="fw-semibold d-block mb-1 text-dark">Active Users</span>
                            <h3 class="card-title mb-0">{{ number_format($activeUsers) }}</h3>
                        </div>
                    </div>
                    <div class="progress shadow-sm mt-3" style="height: 10px;">
                          <div class="progress-bar bg-success" role="progressbar" style="width: {{ min(100, ($activeUsers / $userStatsMax) * 100) }}%;"></div>
                     </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-12 mb-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <!-- <div class="avatar flex-shrink-0 me-3">
                            <i class="bx bx-user-plus bx-lg text-info"></i>
                        </div> -->
                        <div>
                            <span class="fw-semibold d-block mb-1 text-dark">New This Month</span>
                            <h3 class="card-title mb-0">{{ number_format($newUsersThisMonth) }}</h3>
                            <small class="text-muted">This Week: {{ $newUsersThisWeek }} | Today: {{ $newUsersToday }}</small>
                        </div>
                    </div>
                    <div class="progress shadow-sm mt-3" style="height: 10px;">
                          <div class="progress-bar bg-info" role="progressbar" style="width: {{ min(100, ($newUsersThisMonth / $userStatsMax) * 100) }}%;"></div>
                     </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-12 mb-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <!-- <div class="avatar flex-shrink-0 me-3">
                            <i class="bx bx-check-circle bx-lg text-warning"></i>
                        </div> -->
                        <div>
                            <span class="fw-semibold d-block mb-1 text-dark">Verified Users</span>
                            <h3 class="card-title mb-0">{{ number_format($verifiedUsers) }}</h3>
                            <small class="text-muted">Google: {{ $googleUsers }} | Facebook: {{ $facebookUsers }}</small>
                        </div>
                    </div>
                     <div class="progress shadow-sm mt-3" style="height: 10px;">
                          <div class="progress-bar bg-warning" role="progressbar" style="width: {{ min(100, ($verifiedUsers / $userStatsMax) * 100) }}%;"></div>
                     </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Product Statistics -->
    @php $productStatsMax = max(1, $totalProducts, $activeProducts, $communityProducts, $productsThisMonth); @endphp
    <div class="row mb-2">
        <div class="col-12">
            <h5 class="mb-3 text-dark fw-semibold">Product Statistics</h5>
        </div>
        <div class="col-lg-3 col-md-6 col-12 mb-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div>
                            <span class="fw-semibold d-block mb-1 text-dark">Total Products</span>
                            <h3 class="card-title mb-0">{{ number_format($totalProducts) }}</h3>
                        </div>
                    </div>
                    <div class="progress shadow-sm mt-3" style="height: 10px;">
                          <div class="progress-bar bg-primary" role="progressbar" style="width: {{ min(100, ($totalProducts / $productStatsMax) * 100) }}%;"></div>
                     </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-12 mb-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <!-- <div class="avatar flex-shrink-0 me-3">
                            <i class="bx bx-check-square bx-lg text-primary"></i>
                        </div> -->
                        <div>
                            <span class="fw-semibold d-block mb-1 text-dark">Active Products</span>
                            <h3 class="card-title mb-0">{{ number_format($activeProducts) }}</h3>
                        </div>
                    </div>
                    <div class="progress shadow-sm mt-3" style="height: 10px;">
                          <div class="progress-bar bg-success" role="progressbar" style="width: {{ min(100, ($activeProducts / $productStatsMax) * 100) }}%;"></div>
                     </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-12 mb-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div>
                            <span class="fw-semibold d-block mb-1 text-dark">Community Products</span>
                            <h3 class="card-title mb-0">{{ number_format($communityProducts) }}</h3>
                        </div>
                    </div>
                    <div class="progress shadow-sm mt-3" style="height: 10px;">
                          <div class="progress-bar bg-info" role="progressbar" style="width: {{ min(100, ($communityProducts / $productStatsMax) * 100) }}%;"></div>
                     </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-12 mb-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <!-- <div class="avatar flex-shrink-0 me-3">
                            <i class="bx bx-plus-circle bx-lg text-warning"></i>
                        </div> -->
                        <div>
                            <span class="fw-semibold d-block mb-1 text-dark">New This Month</span>
                            <h3 class="card-title mb-0">{{ number_format($productsThisMonth) }}</h3>
                            <small class="text-muted">This Week: {{ $productsThisWeek }} | Today: {{ $productsToday }}</small>
                        </div>
                    </div>
                    <div class="progress shadow-sm mt-3" style="height: 10px;">
                          <div class="progress-bar bg-warning" role="progressbar" style="width: {{ min(100, ($productsThisMonth / $productStatsMax) * 100) }}%;"></div>
                     </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Order Statistics -->
    @php $orderStatsMax = max(1, $totalOrders, $pendingOrders, $processingOrders, $completedOrders); @endphp
    <div class="row mb-2">
        <div class="col-12">
            <h5 class="mb-3 text-dark fw-semibold">Order Statistics</h5>
        </div>
        <div class="col-lg-3 col-md-6 col-12 mb-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <!-- <div class="avatar flex-shrink-0 me-3">
                            <i class="bx bx-shopping-bag bx-lg text-primary"></i>
                        </div> -->
                        <div>
                            <span class="fw-semibold d-block mb-1 text-dark">Total Orders</span>
                            <h3 class="card-title mb-0">{{ number_format($totalOrders) }}</h3>
                        </div>
                    </div>
                    <div class="progress shadow-sm mt-3" style="height: 10px;">
                          <div class="progress-bar bg-primary" role="progressbar" style="width: {{ min(100, ($totalOrders / $orderStatsMax) * 100) }}%;"></div>
                     </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-12 mb-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div>
                            <span class="fw-semibold d-block mb-1 text-dark">Pending</span>
                            <h3 class="card-title mb-0">{{ number_format($pendingOrders) }}</h3>
                        </div>
                    </div>
                    <div class="progress shadow-sm mt-3" style="height: 10px;">
                          <div class="progress-bar bg-warning" role="progressbar" style="width: {{ min(100, ($pendingOrders / $orderStatsMax) * 100) }}%;"></div>
                     </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-12 mb-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <!-- <div class="avatar flex-shrink-0 me-3">
                            <i class="bx bx-cog bx-lg text-info"></i>
                        </div> -->
                        <div>
                            <span class="fw-semibold d-block mb-1 text-dark">Processing</span>
                            <h3 class="card-title mb-0">{{ number_format($processingOrders) }}</h3>
                        </div>
                    </div>
                    <div class="progress shadow-sm mt-3" style="height: 10px;">
                          <div class="progress-bar bg-info" role="progressbar" style="width: {{ min(100, ($processingOrders / $orderStatsMax) * 100) }}%;"></div>
                     </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-12 mb-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div>
                            <span class="fw-semibold d-block mb-1 text-dark">Completed</span>
                            <h3 class="card-title mb-0">{{ number_format($completedOrders) }}</h3>
                            <small class="text-muted">Shipped: {{ $shippedOrders }} | Cancelled: {{ $cancelledOrders }}</small>
                        </div>
                    </div>
                    <div class="progress shadow-sm mt-3" style="height: 10px;">
                          <div class="progress-bar bg-success" role="progressbar" style="width: {{ min(100, ($completedOrders / $orderStatsMax) * 100) }}%;"></div>
                     </div>
                </div>
            </div>
        </div>
    </div>

    <!-- User Traffic & Activity Statistics -->
    <div class="row mb-2">
        <div class="col-12">
            <h5 class="mb-3 text-dark fw-semibold">User Traffic & Activity</h5>
        </div>
        <div class="col-lg-3 col-md-6 col-12 mb-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                       <!--  <div class="avatar flex-shrink-0 me-3">
                            <i class="bx bx-user-voice bx-lg text-primary"></i>
                        </div> -->
                        <div>
                            <span class="fw-semibold d-block mb-1 text-dark">Users with Products</span>
                            <h3 class="card-title mb-0">{{ number_format($usersWithProducts) }}</h3>
                            <small class="text-muted">{{ $usersCreatedProductsThisWeek }} created this week</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-12 mb-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <!-- <div class="avatar flex-shrink-0 me-3">
                            <i class="bx bx-shopping-bag bx-lg text-success"></i>
                        </div> -->
                        <div>
                            <span class="fw-semibold d-block mb-1 text-dark">Users with Orders</span>
                            <h3 class="card-title mb-0">{{ number_format($usersWithOrders) }}</h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-12 mb-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <!-- <div class="avatar flex-shrink-0 me-3">
                            <i class="bx bx-chat bx-lg text-info"></i>
                        </div> -->
                        <div>
                            <span class="fw-semibold d-block mb-1 text-dark">Users with Reviews</span>
                            <h3 class="card-title mb-0">{{ number_format($usersWithReviews) }}</h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-12 mb-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <!-- <div class="avatar flex-shrink-0 me-3">
                            <i class="bx bx-heart-circle bx-lg text-danger"></i>
                        </div> -->
                        <div>
                            <span class="fw-semibold d-block mb-1 text-dark">Users with Likes</span>
                            <h3 class="card-title mb-0">{{ number_format($usersWithLikes) }}</h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-12 mb-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <!-- <div class="avatar flex-shrink-0 me-3">
                            <i class="bx bx-trending-up bx-lg text-warning"></i>
                        </div> -->
                        <div>
                            <span class="fw-semibold d-block mb-1 text-dark">Active This Week</span>
                            <h3 class="card-title mb-0">{{ number_format($activeUsersThisWeek) }}</h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-12 mb-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <!-- <div class="avatar flex-shrink-0 me-3">
                            <i class="bx bx-bar-chart-alt-2 bx-lg text-primary"></i>
                        </div> -->
                        <div>
                            <span class="fw-semibold d-block mb-1 text-dark">Engagement Rate</span>
                            <h3 class="card-title mb-0">{{ number_format($engagementRate, 1) }}%</h3>
                            <small class="text-muted">{{ number_format($engagedUsers) }} engaged users</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-12 mb-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <!-- <div class="avatar flex-shrink-0 me-3">
                            <i class="bx bx-group bx-lg text-success"></i>
                        </div> -->
                        <div>
                            <span class="fw-semibold d-block mb-1 text-dark">Community Users</span>
                            <h3 class="card-title mb-0">{{ number_format($communityEngagedUsers) }}</h3>
                            <small class="text-muted">Users sharing products</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-12 mb-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                       <!--  <div class="avatar flex-shrink-0 me-3">
                            <i class="bx bx-plus-circle bx-lg text-info"></i>
                        </div> -->
                        <div>
                            <span class="fw-semibold d-block mb-1 text-dark">Product Creators Today</span>
                            <h3 class="card-title mb-0">{{ number_format($usersCreatedProductsToday) }}</h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Engagement Statistics -->
    <div class="row mb-2">
        <div class="col-12">
            <h5 class="mb-3 text-dark fw-semibold">Engagement Statistics</h5>
        </div>
        <div class="col-lg-3 col-md-6 col-12 mb-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <!-- <div class="avatar flex-shrink-0 me-3">
                            <i class="bx bx-star bx-lg text-warning"></i>
                        </div> -->
                        <div>
                            <span class="fw-semibold d-block mb-1 text-dark">Total Reviews</span>
                            <h3 class="card-title mb-0">{{ number_format($totalReviews) }}</h3>
                            <small class="text-muted">Avg Rating: {{ number_format($averageRating, 1) }}/5</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-12 mb-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <!-- <div class="avatar flex-shrink-0 me-3">
                            <i class="bx bx-heart bx-lg text-danger"></i>
                        </div> -->
                        <div>
                            <span class="fw-semibold d-block mb-1 text-dark">Total Likes</span>
                            <h3 class="card-title mb-0">{{ number_format($totalLikes) }}</h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-12 mb-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                       <!--  <div class="avatar flex-shrink-0 me-3">
                            <i class="bx bx-cart bx-lg text-primary"></i>
                        </div> -->
                        <div>
                            <span class="fw-semibold d-block mb-1 text-dark">Active Carts</span>
                            <h3 class="card-title mb-0">{{ number_format($activeCartItems) }}</h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-12 mb-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <!-- <div class="avatar flex-shrink-0 me-3">
                            <i class="bx bx-x-circle bx-lg text-secondary"></i>
                        </div> -->
                        <div>
                            <span class="fw-semibold d-block mb-1 text-dark">Abandoned Carts</span>
                            <h3 class="card-title mb-0">{{ number_format($abandonedCarts) }}</h3>
                            <small class="text-muted">Ordered: {{ $orderedCarts }}</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- AI Image Generation Usage -->
    @php
        $aiUsageMax = max(1, $totalImageGenerations ?? 0, $imageGenerationsThisMonth ?? 0, $imageGenerationsThisWeek ?? 0);
        $topProvider = '';
        $topProviderCount = 0;
        if (!empty($imageGenerationsByProvider ?? [])) {
            $topProvider = (string) array_key_first($imageGenerationsByProvider);
            $topProviderCount = (int) ($imageGenerationsByProvider[$topProvider] ?? 0);
        }
    @endphp
    <div class="row mb-2">
        <div class="col-12">
            <h5 class="mb-3 text-dark fw-semibold">AI Image Generation Usage</h5>
        </div>
        <div class="col-lg-3 col-md-6 col-12 mb-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div>
                            <span class="fw-semibold d-block mb-1 text-dark">Total Generations</span>
                            <h3 class="card-title mb-0">{{ number_format($totalImageGenerations ?? 0) }}</h3>
                        </div>
                    </div>
                    <div class="progress shadow-sm mt-3" style="height: 10px;">
                        <div class="progress-bar bg-primary" role="progressbar" style="width: {{ min(100, (($totalImageGenerations ?? 0) / $aiUsageMax) * 100) }}%;"></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-12 mb-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div>
                            <span class="fw-semibold d-block mb-1 text-dark">Today</span>
                            <h3 class="card-title mb-0">{{ number_format($imageGenerationsToday ?? 0) }}</h3>
                            <small class="text-muted">This Week: {{ number_format($imageGenerationsThisWeek ?? 0) }}</small>
                        </div>
                    </div>
                    <div class="progress shadow-sm mt-3" style="height: 10px;">
                        <div class="progress-bar bg-success" role="progressbar" style="width: {{ min(100, (($imageGenerationsThisWeek ?? 0) / $aiUsageMax) * 100) }}%;"></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-12 mb-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div>
                            <span class="fw-semibold d-block mb-1 text-dark">This Month</span>
                            <h3 class="card-title mb-0">{{ number_format($imageGenerationsThisMonth ?? 0) }}</h3>
                        </div>
                    </div>
                    <div class="progress shadow-sm mt-3" style="height: 10px;">
                        <div class="progress-bar bg-info" role="progressbar" style="width: {{ min(100, (($imageGenerationsThisMonth ?? 0) / $aiUsageMax) * 100) }}%;"></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 col-12 mb-4">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div>
                            <span class="fw-semibold d-block mb-1 text-dark">Top Provider</span>
                            <h3 class="card-title mb-0">{{ $topProvider !== '' ? strtoupper($topProvider) : 'N/A' }}</h3>
                            <small class="text-muted">{{ number_format($topProviderCount) }} generations</small>
                        </div>
                    </div>
                    <div class="progress shadow-sm mt-3" style="height: 10px;">
                        <div class="progress-bar bg-warning" role="progressbar" style="width: {{ min(100, ($topProviderCount / $aiUsageMax) * 100) }}%;"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>





    <!-- Charts Row -->
    <div class="row mb-2">
        <div class="col-lg-6 col-12 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0 text-dark fw-semibold">Orders by Status</h5>
                </div>
                <div class="card-body">
                    <canvas id="ordersByStatusChart" height="300"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-6 col-12 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">User Growth Trend (Last 6 Months)</h5>
                </div>
                <div class="card-body">
                    <canvas id="monthlyUserGrowthChart" height="300"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-2">
        <div class="col-lg-6 col-12 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Daily User Registrations (Last 7 Days)</h5>
                </div>
                <div class="card-body">
                    <canvas id="dailyUserRegistrationsChart" height="300"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-6 col-12 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Daily Product Creation (Last 7 Days)</h5>
                </div>
                <div class="card-body">
                    <canvas id="dailyProductCreationChart" height="300"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-2">
        <div class="col-lg-6 col-12 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">User Activity by Day of Week (This Month)</h5>
                </div>
                <div class="card-body">
                    <canvas id="userActivityByDayChart" height="300"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-6 col-12 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Community Engagement</h5>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6 mb-3">
                            <h4 class="mb-0 text-primary">{{ number_format($productsWithLikes) }}</h4>
                            <small class="text-muted">Products with Likes</small>
                        </div>
                        <div class="col-6 mb-3">
                            <h4 class="mb-0 text-success">{{ number_format($productsWithReviews) }}</h4>
                            <small class="text-muted">Products with Reviews</small>
                        </div>
                        @if($mostLikedProduct)
                        <div class="col-12 mt-3">
                            <small class="text-muted d-block">Most Liked Product</small>
                            <strong>{{ $mostLikedProduct->name }}</strong>
                            <span class="badge bg-danger ms-2">{{ $mostLikedProduct->likes_count }} likes</span>
                        </div>
                        @endif
                        @if($mostReviewedProduct)
                        <div class="col-12 mt-2">
                            <small class="text-muted d-block">Most Reviewed Product</small>
                            <strong>{{ $mostReviewedProduct->name }}</strong>
                            <span class="badge bg-warning ms-2">{{ $mostReviewedProduct->reviews_count }} reviews</span>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Top Users and Products -->
    <div class="row mb-2">
        <div class="col-lg-6 col-12 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Top Active Users (Product Creators)</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Email</th>
                                    <th>Products</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($topActiveUsers as $user)
                                <tr>
                                    <td>{{ $user->name }}</td>
                                    <td>{{ $user->email }}</td>
                                    <td><span class="badge bg-primary">{{ $user->products_count }}</span></td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="3" class="text-center">No users found</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-6 col-12 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Most Engaged Users</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Email</th>
                                    <th>Activity Score</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($mostEngagedUsers as $user)
                                <tr>
                                    <td>{{ $user->name }}</td>
                                    <td>{{ $user->email }}</td>
                                    <td>
                                        <span class="badge bg-success">{{ $user->total_activity }}</span>
                                        <small class="text-muted ms-2">
                                            (P:{{ $user->products_count }} O:{{ $user->orders_count }} R:{{ $user->reviews_count }} L:{{ $user->likes_count }})
                                        </small>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="3" class="text-center">No users found</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-2">
        <div class="col-lg-12 col-12 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Top Engaged Products (Likes + Reviews)</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Owner</th>
                                    <th>Engagement Score</th>
                                    <th>Likes</th>
                                    <th>Reviews</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($topEngagedProducts as $product)
                                <tr>
                                    <td>{{ $product->name }}</td>
                                    <td>{{ $product->user->name ?? 'N/A' }}</td>
                                    <td><span class="badge bg-primary">{{ $product->engagement_score }}</span></td>
                                    <td><span class="badge bg-danger">{{ $product->likes_count }}</span></td>
                                    <td><span class="badge bg-warning">{{ $product->reviews_count }}</span></td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center">No products found</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activity -->
    <div class="row mb-2">
        <div class="col-lg-4 col-12 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Recent Orders</h5>
                </div>
                <div class="card-body">
                    <div class="list-group list-group-flush">
                        @forelse($recentOrders->take(5) as $order)
                        <div class="list-group-item px-0">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1">{{ $order->order_number ?? 'N/A' }}</h6>
                                    <small class="text-muted">{{ $order->product->name ?? 'N/A' }}</small>
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-{{ $order->payment_status == 'completed' ? 'success' : ($order->payment_status == 'pending' ? 'warning' : 'info') }}">
                                        {{ ucfirst($order->payment_status) }}
                                    </span>
                                    <div class="mt-1"><small>${{ number_format($order->amount, 2) }}</small></div>
                                </div>
                            </div>
                        </div>
                        @empty
                        <div class="list-group-item">No recent orders</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4 col-12 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Recent Users</h5>
                </div>
                <div class="card-body">
                    <div class="list-group list-group-flush">
                        @forelse($recentUsers->take(5) as $user)
                        <div class="list-group-item px-0">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1">{{ $user->name }}</h6>
                                    <small class="text-muted">{{ $user->email }}</small>
                                </div>
                                <div>
                                    <span class="badge bg-{{ $user->active ? 'success' : 'secondary' }}">
                                        {{ $user->active ? 'Active' : 'Inactive' }}
                                    </span>
                                </div>
                            </div>
                        </div>
                        @empty
                        <div class="list-group-item">No recent users</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4 col-12 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Recent Products</h5>
                </div>
                <div class="card-body">
                    <div class="list-group list-group-flush">
                        @forelse($recentProducts->take(5) as $product)
                        <div class="list-group-item px-0">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1">{{ $product->name }}</h6>
                                    <small class="text-muted">By {{ $product->user->name ?? 'N/A' }}</small>
                                </div>
                                <div>
                                    <span class="badge bg-{{ $product->is_active ? 'success' : 'secondary' }}">
                                        {{ $product->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                    @if($product->is_community_uploaded)
                                    <span class="badge bg-info mt-1">Community</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        @empty
                        <div class="list-group-item">No recent products</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>


    <!-- Revenue Overview -->
    <div class="row mb-2">
        <div class="col-lg-6 col-12 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0 text-dark">Daily Revenue (Last 7 Days)</h5>
                </div>
                <div class="card-body">
                    <div style="height: 260px; position: relative;">
                        <canvas id="dailyRevenueChart"></canvas>
                    </div>
                    <div class="row text-center mt-4">
                        <div class="col-4">
                            <h5 class="text-dark mb-0">${{ number_format($totalRevenue, 2) }}</h5>
                            <small class="text-muted">Total Revenue</small>
                        </div>
                        <div class="col-4">
                            <h5 class="text-dark mb-0">${{ number_format($revenueThisMonth, 2) }}</h5>
                            <small class="text-muted">This Month</small>
                        </div>
                        <div class="col-4">
                            <h5 class="text-dark mb-0">${{ number_format($revenueLast7Days, 2) }}</h5>
                            <small class="text-muted">Last 7 Days</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-6 col-12 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0 text-dark">Revenue Summary</h5>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6 mb-4">
                            <h4 class="mb-0 text-primary">${{ number_format($totalRevenue, 2) }}</h4>
                            <small class="text-muted">Total Revenue (Paid/Completed Orders)</small>
                        </div>
                        <div class="col-6 mb-4">
                            <h4 class="mb-0 text-success">{{ number_format($totalOrders) }}</h4>
                            <small class="text-muted">Total Orders</small>
                        </div>
                        <div class="col-6">
                            <h4 class="mb-0 text-info">{{ number_format($completedOrders + $shippedOrders) }}</h4>
                            <small class="text-muted">Fulfilled Orders</small>
                        </div>
                        <div class="col-6">
                            <h4 class="mb-0 text-warning">{{ number_format($pendingOrders + $processingOrders) }}</h4>
                            <small class="text-muted">In Progress</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
        <!-- chart row -->


    <!-- Recent Customers & Transactions -->
    <div class="row mt-4">
        <div class="col-xl-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0 text-dark">Recent Users</h5>
                    <p class="card-subtitle mb-0 font-size-13 text-muted">Latest registered users</p>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-centered table-striped table-nowrap mb-0">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Email</th>
                                    <th>Status</th>
                                    <th>Joined</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentUsers->take(5) as $user)
                                <tr>
                                    <td>
                                        <img src="{{ $user->avatar ?? (env('ASSET_URL', url('')) . '/dashboard/assets/images/users/avatar-1.jpg') }}" alt="" class="avatar-xs rounded-circle mr-2">
                                        <span class="font-weight-semibold">{{ $user->name }}</span>
                                    </td>
                                    <td>{{ $user->email }}</td>
                                    <td>
                                        <span class="badge bg-{{ $user->active ? 'success' : 'secondary' }}">
                                            {{ $user->active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>
                                    <td>{{ $user->created_at->format('M d, Y') }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4">No users yet</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0 text-dark">Recent Orders</h5>
                    <p class="card-subtitle mb-0 font-size-13 text-muted">Latest orders</p>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-borderless table-hover table-centered mb-0">
                            <tbody>
                                @forelse($recentOrders->take(5) as $order)
                                @php
                                    $customer = is_array($order->customer_info) ? $order->customer_info : (array) json_decode($order->customer_info ?? '{}');
                                    $customerName = trim(($customer['firstName'] ?? '') . ' ' . ($customer['lastName'] ?? '')) ?: 'Customer';
                                @endphp
                                <tr>
                                    <td>
                                        <h6 class="font-size-15 mb-0 font-weight-semibold">{{ $order->order_number }}</h6>
                                        <span class="text-muted font-size-12">{{ $order->created_at->format('M d, Y') }}</span>
                                    </td>
                                    <td>
                                        <h6 class="font-size-15 mb-0">${{ number_format($order->amount, 2) }}</h6>
                                        <span class="text-muted font-size-12">Amount</span>
                                    </td>
                                    <td>
                                        <span class="badge bg-{{ in_array($order->payment_status, ['paid','completed','shipped']) ? 'success' : ($order->payment_status == 'pending' ? 'warning' : 'info') }}">
                                            {{ ucfirst($order->payment_status) }}
                                        </span>
                                    </td>
                                    <td>
                                        <h6 class="font-size-15 mb-0">{{ $customerName }}</h6>
                                        <span class="text-muted font-size-12">{{ $customer['email'] ?? '' }}</span>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4">No orders yet</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>



</div>  

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // Orders by Status Chart
    const ordersByStatusCtx = document.getElementById('ordersByStatusChart').getContext('2d');
    const ordersByStatusData = @json($ordersByStatus);
    new Chart(ordersByStatusCtx, {
        type: 'doughnut',
        data: {
            labels: Object.keys(ordersByStatusData),
            datasets: [{
                data: Object.values(ordersByStatusData),
                backgroundColor: [
                    '#ffc107', // pending - yellow
                    '#0dcaf0', // processing - cyan
                    '#198754', // completed - green
                    '#0d6efd', // shipped - blue
                    '#dc3545'  // cancelled - red
                ]
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });

    // Monthly User Growth Chart
    const monthlyUserGrowthCtx = document.getElementById('monthlyUserGrowthChart').getContext('2d');
    const monthlyUserGrowthData = @json($monthlyUserGrowth);
    new Chart(monthlyUserGrowthCtx, {
        type: 'line',
        data: {
            labels: Object.keys(monthlyUserGrowthData),
            datasets: [{
                label: 'New Users',
                data: Object.values(monthlyUserGrowthData),
                borderColor: '#0d6efd',
                backgroundColor: 'rgba(13, 110, 253, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            }
        }
    });

    // Daily User Registrations Chart
    const dailyUserRegistrationsCtx = document.getElementById('dailyUserRegistrationsChart').getContext('2d');
    const dailyUserRegistrationsData = @json($dailyUserRegistrations);
    new Chart(dailyUserRegistrationsCtx, {
        type: 'bar',
        data: {
            labels: Object.keys(dailyUserRegistrationsData),
            datasets: [{
                label: 'New Users',
                data: Object.values(dailyUserRegistrationsData),
                backgroundColor: '#0d6efd'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            }
        }
    });

    // Daily Product Creation Chart
    const dailyProductCreationCtx = document.getElementById('dailyProductCreationChart').getContext('2d');
    const dailyProductCreationData = @json($dailyProductCreation);
    new Chart(dailyProductCreationCtx, {
        type: 'bar',
        data: {
            labels: Object.keys(dailyProductCreationData),
            datasets: [{
                label: 'Products Created',
                data: Object.values(dailyProductCreationData),
                backgroundColor: '#198754'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            }
        }
    });

    // Daily Revenue Chart
    const dailyRevenueCtx = document.getElementById('dailyRevenueChart');
    if (dailyRevenueCtx) {
        const dailyRevenueData = @json($dailyRevenue);
        new Chart(dailyRevenueCtx.getContext('2d'), {
            type: 'bar',
            data: {
                labels: Object.keys(dailyRevenueData),
                datasets: [{
                    label: 'Revenue ($)',
                    data: Object.values(dailyRevenueData),
                    backgroundColor: '#198754'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                layout: {
                    padding: { top: 5, bottom: 5 }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) { return '$' + value; }
                        }
                    }
                }
            },
            plugins: {
                legend: { display: false }
            }
        });
    }

    // User Activity by Day of Week Chart
    const userActivityByDayCtx = document.getElementById('userActivityByDayChart').getContext('2d');
    const userActivityByDayData = @json($userActivityByDay);
    const dayOrder = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
    const orderedActivityData = {};
    dayOrder.forEach(day => {
        orderedActivityData[day] = userActivityByDayData[day] || 0;
    });
    new Chart(userActivityByDayCtx, {
        type: 'bar',
        data: {
            labels: Object.keys(orderedActivityData),
            datasets: [{
                label: 'User Registrations',
                data: Object.values(orderedActivityData),
                backgroundColor: '#ffc107'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            }
        }
    });
</script>
@endsection
