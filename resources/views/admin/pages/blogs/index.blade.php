@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="fw-bold py-3 mb-4 text-dark"><span class="text-muted fw-light"></span> All Blogs</h4>
        <!-- Action Buttons -->
        <div class="mb-3 d-flex justify-content-between align-items-center">
            <div>
                @can('blogs.create')
                <a href="{{ route('admin.blogs.create') }}" class="btn btn-primary">
                    <i class="mdi mdi-plus"></i> Create Blog
                </a>
                @endcan
            </div>
        </div>
        <div class="card">
            <h5 class="card-header">Blogs</h5>
            <div class="table-responsive text-nowrap p-3">
                <table id="blogsTable" class="table table-striped table-bordered nowrap">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Thumbnail</th>
                            <th>Title</th>
                            <th>Author</th>
                            <th>Slug</th>
                            <th>Status</th>
                            <th>Published At</th>
                            <th>Created At</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script>
        $(document).ready(function() {
            var table = $('#blogsTable').DataTable({
                processing: true,
                serverSide: true,
                responsive: false,
                order: [
                    [0, 'desc']
                ], // Order by ID descending (latest first)
                ajax: "{{ url('/portal/blogs') }}",
                columns: [{
                        data: 'id',
                        name: 'id'
                    },
                    {
                        data: 'thumbnail',
                        name: 'thumbnail',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'title',
                        name: 'title'
                    },
                    {
                        data: 'author_name',
                        name: 'author_name'
                    },
                    {
                        data: 'slug',
                        name: 'slug'
                    },
                    {
                        data: 'is_published',
                        name: 'is_published',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'published_at',
                        name: 'published_at'
                    },
                    {
                        data: 'created_at',
                        name: 'created_at'
                    },
                    {
                        data: 'action',
                        name: 'action',
                        orderable: false,
                        searchable: false
                    }
                ]
            });

            // Toggle Published Status
            $(document).on('click', '.toggle-published', function() {
                let button = $(this);
                let blogId = button.data('id');

                $.post("{{ url('/portal/blogs/toggle-published') }}", {
                    id: blogId,
                    _token: "{{ csrf_token() }}"
                }, function(response) {
                    table.ajax.reload();
                });
            });

            // Delete Blog
            $(document).on('click', '.delete-blog', function() {
                let blogId = $(this).data('id');
                if (confirm("Are you sure you want to delete this blog?")) {
                    $.ajax({
                        url: "{{ url('/portal/blogs') }}/" + blogId,
                        type: "DELETE",
                        data: {
                            _token: "{{ csrf_token() }}"
                        },
                        success: function() {
                            table.ajax.reload();
                            toastr.success('Blog deleted successfully!');
                        },
                        error: function() {
                            toastr.error('Error deleting blog. Please try again.');
                        }
                    });
                }
            });
        });
    </script>
@endsection

