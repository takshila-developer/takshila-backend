@extends('admin.layouts.app')

@section('content')
    @php
        $webRoles = $user->roles->where('guard_name', 'web')->pluck('name');
        $isAffiliate = $user->affiliateAccount || $webRoles->contains('affiliate');
    @endphp

    <div class="container-xxl flex-grow-1 container-p-y">
        <div class="row mb-4 align-items-center">
            <div class="col">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="{{ route('admin.users.index') }}">Users</a></li>
                        <li class="breadcrumb-item active">{{ $user->name }}</li>
                    </ol>
                </nav>
                <h4 class="fw-bold py-2 mb-0 text-dark">User Profile</h4>
            </div>
            <div class="col-auto d-flex gap-2">
                @can('users.update')
                    <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-primary">Edit</a>
                @endcan
                <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">
                    <i class="mdi mdi-arrow-left me-1"></i> Back to Users
                </a>
            </div>
        </div>

        <div class="row mb-2">
            <div class="col-lg-2 col-md-4 col-6 mb-4">
                <div class="card h-100">
                    <div class="card-body">
                        <span class="fw-semibold d-block mb-1 text-muted">Published products</span>
                        <h3 class="card-title mb-0">{{ number_format($stats['community_products']) }}</h3>
                        <small class="text-muted">{{ number_format($stats['products']) }} total · {{ number_format(max(0, $stats['products'] - $stats['community_products'])) }} drafts</small>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-6 mb-4">
                <div class="card h-100">
                    <div class="card-body">
                        <span class="fw-semibold d-block mb-1 text-muted">Orders</span>
                        <h3 class="card-title mb-0">{{ number_format($stats['orders']) }}</h3>
                        <small class="text-muted">{{ number_format($stats['paid_orders']) }} paid</small>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-6 mb-4">
                <div class="card h-100">
                    <div class="card-body">
                        <span class="fw-semibold d-block mb-1 text-muted">Spent</span>
                        <h3 class="card-title mb-0">${{ number_format($stats['spent'], 2) }}</h3>
                        <small class="text-muted">Paid order total</small>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-6 mb-4">
                <div class="card h-100">
                    <div class="card-body">
                        <span class="fw-semibold d-block mb-1 text-muted">Engagement</span>
                        <h3 class="card-title mb-0">{{ number_format($stats['likes'] + $stats['comments'] + $stats['reviews']) }}</h3>
                        <small class="text-muted">{{ $stats['likes'] }} likes · {{ $stats['comments'] }} comments</small>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-6 mb-4">
                <div class="card h-100">
                    <div class="card-body">
                        <span class="fw-semibold d-block mb-1 text-muted">Posts</span>
                        <h3 class="card-title mb-0">{{ number_format($stats['posts']) }}</h3>
                        <small class="text-muted">{{ number_format($stats['wishlists']) }} wishlist items</small>
                    </div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-6 mb-4">
                <div class="card h-100">
                    <div class="card-body">
                        <span class="fw-semibold d-block mb-1 text-muted">Referrals</span>
                        <h3 class="card-title mb-0">{{ number_format($stats['referrals']) }}</h3>
                        <small class="text-muted">{{ number_format($stats['redemptions']) }} discount uses</small>
                    </div>
                </div>
            </div>
        </div>

        @if ($user->is_artisan || $stats['artisan_items'] > 0)
            <div class="row mb-2">
                <div class="col-md-4 mb-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <span class="fw-semibold d-block mb-1 text-muted">Artisan order items</span>
                            <h3 class="card-title mb-0">{{ number_format($stats['artisan_items']) }}</h3>
                            <small class="text-muted">Items sold from this user’s listings</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <span class="fw-semibold d-block mb-1 text-muted">Artisan sales</span>
                            <h3 class="card-title mb-0">${{ number_format($stats['artisan_sales'], 2) }}</h3>
                            <small class="text-muted">Gross item amount</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <span class="fw-semibold d-block mb-1 text-muted">Designer payout</span>
                            <h3 class="card-title mb-0">${{ number_format($stats['artisan_commission'], 2) }}</h3>
                            <small class="text-muted">Royalties ${{ number_format($stats['artisan_royalties'], 2) }}</small>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @if ($isAffiliate)
            <div class="row mb-2">
                <div class="col-md-4 mb-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <span class="fw-semibold d-block mb-1 text-muted">Affiliate commissions</span>
                            <h3 class="card-title mb-0">{{ number_format($stats['affiliate_commissions']) }}</h3>
                            @if ($user->affiliateAccount)
                                <a href="{{ route('admin.affiliates.show', $user->affiliateAccount->id) }}" class="small">View affiliate account</a>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <span class="fw-semibold d-block mb-1 text-muted">Paid out</span>
                            <h3 class="card-title mb-0">${{ number_format($stats['affiliate_paid'], 2) }}</h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <span class="fw-semibold d-block mb-1 text-muted">Outstanding</span>
                            <h3 class="card-title mb-0">${{ number_format($stats['affiliate_outstanding'], 2) }}</h3>
                            <small class="text-muted">Pending + approved</small>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <div class="row">
            <div class="col-lg-4 mb-4">
                <div class="card">
                    <div class="card-body">
                        <div class="text-center">
                        @if (!empty($avatarUrl))
                            <img src="{{ $avatarUrl }}" alt="{{ $user->name }}" class="rounded-circle mb-3" width="100" height="100" style="object-fit: cover;">
                        @else
                            <div class="rounded-circle mb-3 d-inline-flex align-items-center justify-content-center bg-light" style="width: 100px; height: 100px;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="currentColor" class="text-muted">
                                    <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                                </svg>
                            </div>
                        @endif
                        <h5 class="mb-1 text-dark">{{ $user->name }}</h5>
                        <p class="text-muted mb-1">{{ $user->email }}</p>
                        @if ($user->username)
                            <p class="text-muted small mb-2">@{{ $user->username }}</p>
                        @endif
                        <div class="d-flex justify-content-center flex-wrap gap-2 mb-3">
                            <span class="badge bg-{{ $user->active ? 'success' : 'danger' }}">{{ $user->active ? 'Active' : 'Inactive' }}</span>
                            @if ($user->email_verified_at)
                                <span class="badge bg-success">Verified</span>
                            @else
                                <span class="badge bg-warning">Not Verified</span>
                            @endif
                            @if ($user->is_onboarded)
                                <span class="badge bg-secondary">Onboarded</span>
                            @endif
                            @if ($user->is_artisan)
                                <span class="badge bg-info">Artisan</span>
                            @endif
                            @if ($user->google_id)
                                <span class="badge bg-info">Google</span>
                            @endif
                            @if ($user->facebook_id)
                                <span class="badge bg-primary">Facebook</span>
                            @endif
                        </div>
                        </div>
                        <hr>
                        <div class="text-left">
                            <p class="mb-1 text-dark"><strong>ID:</strong> {{ $user->id }}</p>
                            @if ($user->phone)
                                <p class="mb-1 text-dark"><strong>Phone:</strong> {{ $user->phone }}</p>
                            @endif
                            @if ($user->location)
                                <p class="mb-1 text-dark"><strong>Location:</strong> {{ $user->location }}</p>
                            @endif
                            @if ($user->dob)
                                <p class="mb-1 text-dark"><strong>DOB:</strong> {{ $user->dob->format('M d, Y') }}</p>
                            @endif
                            @if ($user->school)
                                <p class="mb-1 text-dark"><strong>School:</strong> {{ $user->school }}</p>
                            @endif
                            @if ($user->pronounce)
                                <p class="mb-1 text-dark"><strong>Pronouns:</strong> {{ $user->pronounce }}</p>
                            @endif
                            <p class="mb-1 text-dark"><strong>Joined:</strong> {{ $user->created_at?->format('M d, Y') }}</p>
                            @if ($user->onboarding_completed_at)
                                <p class="mb-1 text-dark"><strong>Onboarded:</strong> {{ $user->onboarding_completed_at->format('M d, Y') }}</p>
                            @endif
                            <p class="mb-1 text-dark"><strong>Artisan:</strong>
                                @if ($user->is_artisan)
                                    <span class="badge bg-success">Yes</span>
                                    @if ($user->artisan_approved_at)
                                        <span class="text-muted small">({{ $user->artisan_approved_at->format('M d, Y') }})</span>
                                    @endif
                                @else
                                    No
                                @endif
                            </p>
                            @if ($artisanApplication)
                                <p class="mb-1 text-dark"><strong>Application:</strong>
                                    <a href="{{ route('admin.artisan-applications.show', $artisanApplication) }}">
                                        {{ $artisanApplication->application_number }}
                                    </a>
                                    <span class="badge bg-secondary">{{ str_replace('_', ' ', $artisanApplication->status) }}</span>
                                </p>
                            @endif
                            @if ($user->referral_code)
                                <p class="mb-1 text-dark"><strong>Referral code:</strong> {{ $user->referral_code }}</p>
                            @endif
                            @if ($user->referredBy)
                                <p class="mb-1 text-dark"><strong>Referred by:</strong>
                                    <a href="{{ route('admin.users.show', $user->referredBy) }}">{{ $user->referredBy->name }}</a>
                                </p>
                            @endif
                            <p class="mb-0 mt-2 text-dark"><strong>Roles:</strong>
                                @forelse ($user->roles as $role)
                                    <span class="badge bg-{{ $role->guard_name === 'web' ? 'info' : 'primary' }}">{{ $role->name }}</span>
                                @empty
                                    <span class="text-muted">None</span>
                                @endforelse
                            </p>
                            @if ($user->bio)
                                <p class="mb-0 mt-3 text-dark"><strong>Bio</strong></p>
                                <p class="text-muted small mb-0">{{ $user->bio }}</p>
                            @endif
                            @if ($socialLinks)
                                <p class="mb-1 mt-3 text-dark"><strong>Social</strong></p>
                                @foreach ($socialLinks as $network => $url)
                                    <p class="mb-0 small"><span class="text-muted">{{ ucfirst($network) }}:</span> {{ is_string($url) ? $url : json_encode($url) }}</p>
                                @endforeach
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card mb-4">
                    <h5 class="card-header text-dark">Recent Orders</h5>
                    <div class="card-body">
                        @if ($orders->isEmpty())
                            <p class="text-muted mb-0">No orders yet.</p>
                        @else
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Order #</th>
                                            <th>Items</th>
                                            <th>Amount</th>
                                            <th>Payment</th>
                                            <th>Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($orders as $order)
                                            <tr>
                                                <td>
                                                    <a href="{{ route('admin.orders.items', $order) }}" class="text-primary">
                                                        {{ $order->order_number }}
                                                    </a>
                                                </td>
                                                <td>
                                                    {{ $order->items->pluck('product.name')->filter()->take(2)->implode(', ') ?: '—' }}
                                                    @if ($order->items->count() > 2)
                                                        <span class="text-muted">+{{ $order->items->count() - 2 }}</span>
                                                    @endif
                                                </td>
                                                <td>${{ number_format((float) ($order->amount ?? 0), 2) }}</td>
                                                <td>
                                                    <span class="badge bg-{{ strtolower((string) $order->payment_status) === 'paid' ? 'success' : 'warning' }}">
                                                        {{ ucfirst($order->payment_status ?? 'N/A') }}
                                                    </span>
                                                </td>
                                                <td class="text-muted">{{ $order->created_at?->format('M d, Y') }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="card mb-4">
                    <h5 class="card-header text-dark">Engagements</h5>
                    <div class="card-body">
                        @if ($engagements->isEmpty())
                            <p class="text-muted mb-0">No engagements yet.</p>
                        @else
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Type</th>
                                            <th>Target</th>
                                            <th>Details</th>
                                            <th>Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($engagements as $eng)
                                            <tr>
                                                <td>
                                                    @switch($eng->type)
                                                        @case('like')
                                                            <span class="badge bg-danger">Like</span>
                                                            @break
                                                        @case('comment')
                                                            <span class="badge bg-info">Comment</span>
                                                            @break
                                                        @case('rating')
                                                            <span class="badge bg-warning">Rating</span>
                                                            @break
                                                        @default
                                                            <span class="badge bg-secondary">{{ $eng->type }}</span>
                                                    @endswitch
                                                </td>
                                                <td>
                                                    @if ($eng->engageable instanceof \App\Models\Product)
                                                        <a href="{{ route('admin.products.show', $eng->engageable->id) }}" class="text-primary">
                                                            Product: {{ $eng->engageable->name ?? ('#' . $eng->engageable_id) }}
                                                        </a>
                                                    @elseif ($eng->engageable instanceof \App\Models\Post)
                                                        <span class="text-primary">
                                                            Post: {{ $eng->engageable->title ?? ('#' . $eng->engageable_id) }}
                                                        </span>
                                                    @else
                                                        <span class="text-muted">{{ ucfirst((string) $eng->engageable_type) }} #{{ $eng->engageable_id }}</span>
                                                    @endif
                                                </td>
                                                <td class="text-break">
                                                    @if ($eng->type === 'rating' && $eng->rating)
                                                        {{ $eng->rating }}/5 stars
                                                    @elseif ($eng->type === 'comment' && $eng->comment)
                                                        {{ Str::limit($eng->comment, 40) }}
                                                    @else
                                                        —
                                                    @endif
                                                </td>
                                                <td class="text-muted">{{ $eng->created_at?->format('M d, Y H:i') }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="card mb-4">
                    <h5 class="card-header text-dark">Products Created</h5>
                    <div class="card-body">
                        @if ($products->isEmpty())
                            <p class="text-muted mb-0">No products created yet.</p>
                        @else
                            <div class="row g-3">
                                @foreach ($products as $product)
                                    <div class="col-6 col-md-4 col-lg-3">
                                        <a href="{{ route('admin.products.show', $product->id) }}" class="d-block text-decoration-none">
                                            <div class="card border h-100">
                                                @php $imgUrl = $imageUrlService->getProductImageUrl($product); @endphp
                                                @if ($imgUrl)
                                                    <img src="{{ $imgUrl }}" class="card-img-top" alt="{{ $product->name }}" style="height: 120px; object-fit: cover;">
                                                @else
                                                    <div class="card-img-top bg-light d-flex align-items-center justify-center" style="height: 120px;">
                                                        <span class="text-muted small">No image</span>
                                                    </div>
                                                @endif
                                                <div class="card-body p-2">
                                                    <p class="card-text text-dark small mb-0 text-truncate" title="{{ $product->name }}">{{ $product->name }}</p>
                                                    <small class="text-muted">${{ number_format($product->getDisplayPrice(), 2) }}</small>
                                                    @if ($product->is_community_uploaded)
                                                        <span class="badge bg-info">Community</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </a>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                @if ($posts->isNotEmpty())
                    <div class="card">
                        <h5 class="card-header text-dark">Recent Posts</h5>
                        <div class="card-body">
                            <ul class="list-unstyled mb-0">
                                @foreach ($posts as $post)
                                    <li class="d-flex justify-content-between border-bottom py-2">
                                        <span class="text-dark">{{ $post->title ?: Str::limit($post->caption, 60) ?: 'Untitled post' }}</span>
                                        <span class="text-muted small">{{ $post->created_at?->format('M d, Y') }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
