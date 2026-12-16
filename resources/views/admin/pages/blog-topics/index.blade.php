@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold py-3 mb-0 text-dark">Blog Topics</h4>
            @can('blogs.create')
                <a href="{{ route('admin.blog-topics.create') }}" class="btn btn-primary">
                    <i class="mdi mdi-plus"></i> Create Topic
                </a>
            @endcan
        </div>

        @if (session('success'))
            <div class="alert alert-success" role="alert">{{ session('success') }}</div>
        @endif

        <div class="card">
            <div class="table-responsive p-3">
                <table class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th>Topic</th>
                            <th>Slug</th>
                            <th>Status</th>
                            <th>Blogs</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($topics as $topic)
                            <tr>
                                <td>{{ $topic->title }}</td>
                                <td>{{ $topic->slug }}</td>
                                <td>
                                    @if ($topic->coming_soon)
                                        <span class="badge bg-warning text-dark">Coming soon</span>
                                    @else
                                        <span class="badge bg-success">Published</span>
                                    @endif
                                </td>
                                <td>{{ $topic->blogs_count }}</td>
                                <td>
                                    @can('blogs.update')
                                        <a href="{{ route('admin.blog-topics.edit', $topic) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                    @endcan
                                    @can('blogs.delete')
                                        <form action="{{ route('admin.blog-topics.destroy', $topic) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this topic? Blogs will remain but become unassigned.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted">No blog topics have been created.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
