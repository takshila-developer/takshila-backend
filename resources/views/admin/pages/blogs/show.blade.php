@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <div class="row mb-4 align-items-center">
            <div class="col">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0">
                        <li class="breadcrumb-item"><a href="{{ route('admin.blogs.index') }}">Blogs</a></li>
                        <li class="breadcrumb-item active">{{ Str::limit($blog->title, 40) }}</li>
                    </ol>
                </nav>
                <h4 class="fw-bold py-2 mb-0 text-dark">Blog Detail</h4>
            </div>
            <div class="col-auto">
                <a href="{{ route('admin.blogs.index') }}" class="btn btn-outline-secondary me-2">
                    <i class="mdi mdi-arrow-left me-1"></i> Back to Blogs
                </a>
                <a href="{{ route('admin.blogs.edit', $blog->id) }}" class="btn btn-primary">
                    <i class="mdi mdi-pencil me-1"></i> Edit
                </a>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-body">
                        <h5 class="text-dark mb-3">{{ $blog->title }}</h5>
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <span class="badge bg-{{ $blog->is_published ? 'success' : 'secondary' }}">
                                {{ $blog->is_published ? 'Published' : 'Draft' }}
                            </span>
                            @if ($blog->published_at)
                                <span class="text-muted small">{{ $blog->published_at->format('M d, Y H:i') }}</span>
                            @endif
                        </div>
                        @if ($blog->author_name)
                            <p class="text-muted small mb-1">Author: {{ $blog->author_name }}</p>
                        @endif
                        <p class="text-muted small mb-2">Slug: {{ $blog->slug }}</p>
                        <hr>
                        <h6 class="text-dark mb-2">SEO</h6>
                        <p class="text-muted small mb-1"><strong>Description:</strong> {{ $blog->description ?: '—' }}</p>
                        <p class="text-muted small mb-1"><strong>Meta Title:</strong> {{ $blog->meta_title ?: '—' }}</p>
                        <p class="text-muted small mb-1"><strong>Meta Description:</strong> {{ $blog->meta_description ?: '—' }}</p>
                        <p class="text-muted small mb-3"><strong>Canonical:</strong> {{ $blog->canonical_url ?: 'https://takshila.co/blogs/'.$blog->slug }}</p>
                        <hr>
                        <div class="blog-content text-dark" style="white-space: pre-wrap;">{{ $blog->content }}</div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-body">
                        <h6 class="text-dark mb-3">Thumbnail</h6>
                        @if ($thumbnailUrl)
                            <img src="{{ $thumbnailUrl }}" alt="{{ $blog->title }}" class="img-fluid rounded">
                        @else
                            <div class="bg-light rounded d-flex align-items-center justify-content-center text-muted" style="height: 200px;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                                    <circle cx="8.5" cy="8.5" r="1.5"/>
                                    <polyline points="21 15 16 10 5 21"/>
                                </svg>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="card mt-3">
                    <div class="card-body">
                        <p class="mb-1 text-dark"><strong>Created:</strong> {{ $blog->created_at->format('M d, Y H:i') }}</p>
                        <p class="mb-0 text-dark"><strong>Updated:</strong> {{ $blog->updated_at->format('M d, Y H:i') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
