@extends('admin.layouts.app')
@php
    // Only articles written before the visual editor (rich-text body, no sections) can still use the legacy editor.
    $allowLegacy = empty($blog->sections) && trim((string) $blog->getRawOriginal('content')) !== '';
    $contentMode = $allowLegacy ? old('content_mode', 'legacy') : 'cms';
    $contentMode = in_array($contentMode, ['cms', 'legacy'], true) ? $contentMode : 'cms';
@endphp

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="fw-bold py-3 mb-4 text-dark">Edit Blog</h4>

        <div class="row">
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
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        <strong>Unable to save the blog:</strong>
                        <ul class="mb-0 mt-2">
                            @foreach ($errors->all() as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form id="blogForm" action="{{ route('admin.blogs.update', $blog->id) }}" method="POST" enctype="multipart/form-data" novalidate>
                    @csrf
                    @method('PUT')

                    @include('admin.pages.blogs.partials.cms-builder', [
                        'initialSections' => old('sections', $blog->sections ?? []),
                        'contentMode' => $contentMode,
                        'allowLegacy' => $allowLegacy,
                    ])

                    @if ($allowLegacy)
                        @include('admin.pages.blogs.partials.legacy-editor', ['blog' => $blog])
                    @endif

                    @include('admin.pages.blogs.partials.form-fields', ['blog' => $blog, 'topics' => $topics])

                    <div class="mt-4 mb-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="mdi mdi-content-save mr-1"></i> Save changes
                        </button>
                        <a href="{{ route('admin.blogs.show', $blog->id) }}" class="btn btn-outline-primary ml-2">
                            <i class="mdi mdi-eye mr-1"></i> View
                        </a>
                        <a href="{{ route('admin.blogs.index') }}" class="btn btn-outline-secondary ml-2">
                            <i class="mdi mdi-arrow-left mr-1"></i> Back to blogs
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

