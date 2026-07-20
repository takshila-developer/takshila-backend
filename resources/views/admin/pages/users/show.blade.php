@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <div class="row mb-4 align-items-center">
            <div class="col">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="{{ url('admin/users') }}">Users</a></li>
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

        <div class="row">
            <!-- User Info Card -->
            <div class="col-lg-4 mb-4">
                <div class="card">
                    <div class="card-body text-center">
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
                        <p class="text-muted mb-2">{{ $user->email }}</p>
                        <div class="d-flex justify-content-center gap-2 mb-3">
                            <span class="badge bg-{{ $user->active ? 'success' : 'danger' }}">{{ $user->active ? 'Active' : 'Inactive' }}</span>
                            @if ($user->email_verified_at)
                                <span class="badge bg-success">Verified</span>
                            @else
                                <span class="badge bg-warning">Not Verified</span>
                            @endif
                            @if ($user->google_id)
                                <span class="badge bg-info">Google</span>
                            @endif
                            @if ($user->facebook_id)
                                <span class="badge bg-primary">Facebook</span>
                            @endif
                        </div>
                        <hr>
                        <div class="text-start">
                            @if ($user->username)
                                <p class="mb-1 text-dark"><strong>Username:</strong> {{ $user->username }}</p>
                            @endif
                            @if ($user->phone)
                                <p class="mb-1 text-dark"><strong>Phone:</strong> {{ $user->phone }}</p>
                            @endif
                            @if ($user->dob)
                                <p class="mb-1 text-dark"><strong>DOB:</strong> {{ $user->dob->format('M d, Y') }}</p>
                            @endif
                            @if ($user->school)
                                <p class="mb-1 text-dark"><strong>School:</strong> {{ $user->school }}</p>
                            @endif
                            <p class="mb-1 text-dark"><strong>Joined:</strong> {{ $user->created_at->format('M d, Y') }}</p>
                            <p class="mb-0 text-dark"><strong>Onboarded:</strong> {{ $user->is_onboarded ? 'Yes' : 'No' }}</p>
                            <p class="mb-0 text-dark"><strong>Artisan:</strong>
                                @if ($user->is_artisan)
                                    <span class="badge bg-success">Yes</span>
                                    @if ($user->artisan_approved_at)
                                        <span class="text-muted small">({{ $user->artisan_approved_at->format('M d, Y') }})</span>
                                    @endif
                                @else
                                    No
                                @endif
                            </p>
                            <p class="mb-0 mt-2 text-dark"><strong>Roles:</strong>
                                @forelse ($user->roles as $role)
                                    <span class="badge bg-{{ $role->guard_name === 'web' ? 'info' : 'primary' }}">{{ $role->name }} ({{ $role->guard_name }})</span>
                                @empty
                                    <span class="text-muted">None</span>
                                @endforelse
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Stats -->
                <div class="card mt-3">
                    <div class="card-body">
                        <h6 class="text-dark mb-3">Activity Summary</h6>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Products Created</span>
                            <span class="fw-medium text-dark">{{ $user->products_count ?? 0 }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Orders</span>
                            <span class="fw-medium text-dark">{{ $user->orders_count ?? 0 }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Likes</span>
                            <span class="fw-medium text-dark">{{ $user->likes_count ?? 0 }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Comments</span>
                            <span class="fw-medium text-dark">{{ $user->comments_count ?? 0 }}</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Ratings</span>
                            <span class="fw-medium text-dark">{{ $user->reviews_count ?? 0 }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Engagements & Products -->
            <div class="col-lg-8">
                <!-- Engagements -->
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
                                                        <span class="text-muted">{{ ucfirst($eng->engageable_type) }} #{{ $eng->engageable_id }}</span>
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
                                                <td class="text-muted">{{ $eng->created_at->format('M d, Y H:i') }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Orders -->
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
                                            <th>Product</th>
                                            <th>Amount</th>
                                            <th>Status</th>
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
                                                <td>{{ $order->product->name ?? 'N/A' }}</td>
                                                <td>${{ number_format($order->amount ?? 0, 2) }}</td>
                                                <td><span class="badge bg-{{ strtolower($order->payment_status ?? '') === 'paid' ? 'success' : 'warning' }}">{{ ucfirst($order->payment_status ?? 'N/A') }}</span></td>
                                                <td class="text-muted">{{ $order->created_at->format('M d, Y') }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Products Created -->
                <div class="card">
                    <h5 class="card-header text-dark">Products Created</h5>
                    <div class="card-body">
                        @if ($products->isEmpty())
                            <p class="text-muted mb-0">No products created yet.</p>
                        @else
                            <div class="row g-3">
                                @foreach ($products as $product)
                                    @php
                                        $product->loadMissing('mediaItems');
                                        $images = $product->getLegacyMediaMap(\App\Models\Media::COLLECTION_PRODUCT);
                                        $imgPath = $images['image_1'] ?? null;
                                    @endphp
                                    <div class="col-6 col-md-4 col-lg-3">
                                        <a href="{{ route('admin.products.show', $product->id) }}" class="d-block text-decoration-none">
                                            <div class="card border h-100">
                                                @if ($imgPath)
                                                    <img src="{{ $imageUrlService->getImageUrl($imgPath) }}" class="card-img-top" alt="{{ $product->name }}" style="height: 120px; object-fit: cover;">
                                                @else
                                                    <div class="card-img-top bg-light d-flex align-items-center justify-content-center" style="height: 120px;">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="text-muted">
                                                            <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                                                            <circle cx="8.5" cy="8.5" r="1.5"/>
                                                            <polyline points="21 15 16 10 5 21"/>
                                                        </svg>
                                                    </div>
                                                @endif
                                                <div class="card-body p-2">
                                                    <p class="card-text text-dark small mb-0 text-truncate" title="{{ $product->name }}">{{ $product->name }}</p>
                                                    <small class="text-muted">${{ number_format($product->getDisplayPrice(), 2) }}</small>
                                                </div>
                                            </div>
                                        </a>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
