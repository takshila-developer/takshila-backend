@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <div class="row mb-4 align-items-center">
            <div class="col">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="{{ route('admin.products.index') }}">Products</a></li>
                        <li class="breadcrumb-item active">{{ $product->name }}</li>
                    </ol>
                </nav>
                <h4 class="fw-bold py-2 mb-0 text-dark">Product Details</h4>
            </div>
            <div class="col-auto">
                <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary me-2">
                    <i class="mdi mdi-arrow-left me-1"></i> Back to Products
                </a>
                <a href="{{ route('admin.products.edit', $product->id) }}" class="btn btn-primary">
                    <i class="mdi mdi-pencil me-1"></i> Edit
                </a>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-5 mb-4">
                <div class="card">
                    <div class="card-body">
                        @if (!empty($listingMedia))
                            @php $primaryMedia = $listingMedia[0]; @endphp
                            <div class="mb-3">
                                @if (($primaryMedia['type'] ?? 'image') === 'video')
                                    <video src="{{ $primaryMedia['url'] }}" class="rounded w-100" style="max-height: 400px;" controls></video>
                                @else
                                    <img src="{{ $primaryMedia['url'] }}" alt="{{ $product->name }}" class="img-fluid rounded w-100" style="max-height: 400px; object-fit: contain;">
                                @endif
                            </div>
                            @if (count($listingMedia) > 1)
                                <div class="d-flex flex-wrap gap-2">
                                    @foreach ($listingMedia as $entry)
                                        @if (($entry['type'] ?? 'image') === 'video')
                                            <video src="{{ $entry['url'] }}" class="rounded border" width="80" height="80" style="object-fit: cover;" controls></video>
                                        @else
                                            <img src="{{ $entry['url'] }}" alt="" class="rounded border" width="80" height="80" style="object-fit: cover;">
                                        @endif
                                    @endforeach
                                </div>
                            @endif
                        @else
                            <div class="bg-light rounded d-flex align-items-center justify-content-center" style="height: 300px;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="text-muted">
                                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                                    <circle cx="8.5" cy="8.5" r="1.5"/>
                                    <polyline points="21 15 16 10 5 21"/>
                                </svg>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="text-dark mb-3">{{ $product->name }}</h5>
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <span class="badge bg-{{ $product->is_active ? 'success' : 'danger' }}">{{ $product->is_active ? 'Active' : 'Inactive' }}</span>
                            <span class="badge bg-{{ $product->is_community_uploaded ? 'primary' : 'secondary' }}">{{ $product->is_community_uploaded ? 'Community' : 'Standard' }}</span>
                            <span class="badge bg-dark">{{ $product->isCoFabricated() ? 'Co-fabricated' : 'Pre-fabricated' }}</span>
                            <span class="badge bg-info text-white">{{ $listingType === 'custom' ? 'Custom listing' : 'Jewellery' }}</span>
                            @if ($product->certificationIsRequired())
                                <span class="badge bg-warning text-dark">Certification required</span>
                            @endif
                        </div>
                        <p class="text-dark mb-1"><strong>Category:</strong> {{ $categoryLabel }}</p>
                        @if ($listingType === 'custom' && $product->resolvedProductTypeLabel())
                            <p class="text-dark mb-1"><strong>Sub-type:</strong> {{ $product->resolvedProductTypeLabel() }}</p>
                        @endif
                        <p class="text-dark mb-1"><strong>Price:</strong> ${{ number_format($product->getDisplayPrice(), 2) }}</p>
                        <p class="text-dark mb-1"><strong>Designer commission:</strong> ${{ number_format($designerPay['commission'] ?? 0, 2) }}</p>
                        <p class="text-dark mb-1"><strong>Royalties:</strong> ${{ number_format($designerPay['royalties'] ?? 0, 2) }}</p>
                        <p class="text-dark mb-1">
                            <strong>Designer pay:</strong>
                            ${{ number_format($designerPay['designer_pay'] ?? 0, 2) }}
                            <small class="text-muted">(commission + royalties)</small>
                        </p>
                        @if (! empty($productDescription))
                            <p class="text-dark mb-1"><strong>Description:</strong> {{ $productDescription }}</p>
                        @endif
                        @if ($generationModelLabel)
                            <p class="text-dark mb-1"><strong>Image model:</strong> {{ $generationModelLabel }}</p>
                        @endif
                        @if ($product->user)
                            <p class="text-dark mb-1">
                                <strong>Designer:</strong>
                                <a href="{{ route('admin.users.show', $product->user) }}" class="text-primary">{{ $product->user->name }}</a>
                            </p>
                        @endif
                        <p class="text-muted mb-0"><small>Created {{ $product->created_at->format('M d, Y') }}</small></p>
                    </div>
                </div>

                <div class="card mb-4">
                    <h5 class="card-header text-dark">Tags</h5>
                    <div class="card-body">
                        @can('products.update')
                            <p class="text-muted small mb-2">Click a tag to assign or remove it from this product.</p>
                            <div id="productTagsPicker" class="d-flex flex-wrap gap-2">
                                @forelse ($allTags as $tag)
                                    @php $isAssigned = $product->tags->contains('id', $tag->id); @endphp
                                    <button type="button"
                                        class="btn btn-sm product-tag-pill {{ $isAssigned ? 'btn-primary' : 'btn-outline-secondary' }}"
                                        data-id="{{ $tag->id }}"
                                    >
                                        {{ $tag->name }}{{ $tag->category ? ' · '.$tag->category : '' }}
                                    </button>
                                @empty
                                    <span class="text-muted">No platform tags yet. <a href="{{ route('admin.tags.index') }}">Create one</a>.</span>
                                @endforelse
                            </div>
                        @else
                            <div class="d-flex flex-wrap gap-2">
                                @forelse ($product->tags as $tag)
                                    <span class="badge bg-secondary">{{ $tag->name }}</span>
                                @empty
                                    <span class="text-muted">No tags assigned.</span>
                                @endforelse
                            </div>
                        @endcan
                    </div>
                </div>

                <div class="card mb-4">
                    <h5 class="card-header text-dark">Engagement Stats</h5>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-4">
                                <p class="mb-0 font-weight-bold text-dark">{{ $product->likes_count ?? 0 }}</p>
                                <small class="text-muted">Likes</small>
                            </div>
                            <div class="col-4">
                                <p class="mb-0 font-weight-bold text-dark">{{ $product->comments_count ?? 0 }}</p>
                                <small class="text-muted">Comments</small>
                            </div>
                            <div class="col-4">
                                <p class="mb-0 font-weight-bold text-dark">{{ $product->reviews_count ?? 0 }}</p>
                                <small class="text-muted">Ratings</small>
                            </div>
                        </div>
                        <hr>
                        <p class="mb-0 text-dark"><strong>Avg Rating:</strong> {{ number_format($product->getAverageRating(), 1) }}/5</p>
                        <p class="mb-0 text-dark"><strong>Orders:</strong> {{ $product->orders_count ?? 0 }}</p>
                    </div>
                </div>

                @if (! empty($productStory))
                    <div class="card mb-4">
                        <h5 class="card-header text-dark">
                            Product story
                            @if ($contentTypeLabel)
                                <span class="badge bg-secondary ms-1">{{ $contentTypeLabel }}</span>
                            @endif
                        </h5>
                        <div class="card-body">
                            <p class="text-dark mb-0">{{ $productStory }}</p>
                        </div>
                    </div>
                @endif

                @if (! empty($contentMediaEntries))
                    <div class="card mb-4">
                        <h5 class="card-header text-dark">Story media</h5>
                        <div class="card-body d-flex flex-wrap" style="gap: 0.5rem;">
                            @foreach ($contentMediaEntries as $entry)
                                @if (($entry['type'] ?? 'image') === 'video')
                                    <video src="{{ $entry['url'] }}" class="rounded border" width="120" height="120" style="object-fit: cover;" controls></video>
                                @else
                                    <img src="{{ $entry['url'] }}" alt="" class="rounded border" width="80" height="80" style="object-fit: cover;">
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endif

                @if (!empty($metaData))
                    <div class="card">
                        <h5 class="card-header text-dark">Product Details</h5>
                        <div class="card-body">
                            <ul class="list-unstyled mb-0">
                                @foreach ($metaData as $key => $value)
                                    <li class="mb-2 text-dark d-flex justify-content-between gap-3 border-bottom pb-2">
                                        <span class="text-muted">{{ $key }}</span>
                                        <span class="text-end">{{ $value }}</span>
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

@can('products.update')
    @push('scripts')
        <script>
        (function () {
            if (!window.jQuery) return;

            var $picker = jQuery('#productTagsPicker');
            if (!$picker.length) return;

            var syncUrl = "{{ route('admin.products.tags.sync', $product->id) }}";
            var csrfToken = "{{ csrf_token() }}";

            function assignedIds() {
                return $picker.find('.product-tag-pill.btn-primary').map(function () {
                    return parseInt(jQuery(this).data('id'), 10);
                }).get();
            }

            $picker.on('click', '.product-tag-pill', function () {
                var $btn = jQuery(this);
                var willAssign = ! $btn.hasClass('btn-primary');
                var tagId = parseInt($btn.data('id'), 10);
                var ids = assignedIds().filter(function (id) { return id !== tagId; });

                if (willAssign) {
                    ids.push(tagId);
                }

                $btn.prop('disabled', true);
                jQuery.post(syncUrl, { tag_ids: ids, _token: csrfToken })
                    .done(function () {
                        $btn.toggleClass('btn-primary', willAssign).toggleClass('btn-outline-secondary', ! willAssign);
                    })
                    .fail(function (xhr) {
                        alert((xhr.responseJSON && xhr.responseJSON.message) || 'Failed to update tag.');
                    })
                    .always(function () {
                        $btn.prop('disabled', false);
                    });
            });
        })();
        </script>
    @endpush
@endcan
