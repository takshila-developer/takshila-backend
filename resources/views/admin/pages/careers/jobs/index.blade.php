@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="fw-bold py-3 mb-4 text-dark">Job Postings</h4>

        <div class="mb-3">
            <a href="{{ route('admin.careers.jobs.create') }}" class="btn btn-primary">
                <i class="mdi mdi-plus"></i> Create Job
            </a>
            <a href="{{ route('admin.careers.applications.index') }}" class="btn btn-outline-secondary ms-2">
                View Applications
            </a>
        </div>

        <div class="card">
            <h5 class="card-header">Jobs</h5>
            <div class="table-responsive text-nowrap p-3">
                <table id="jobsTable" class="table table-striped table-bordered nowrap">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Title</th>
                            <th>Slug</th>
                            <th>Department</th>
                            <th>City</th>
                            <th>Country</th>
                            <th>WFH</th>
                            <th>Type</th>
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
        $(function() {
            const table = $('#jobsTable').DataTable({
                processing: true,
                serverSide: true,
                order: [[0, 'desc']],
                ajax: "{{ route('admin.careers.jobs.index') }}",
                columns: [
                    { data: 'id', name: 'id' },
                    { data: 'title', name: 'title' },
                    { data: 'slug', name: 'slug' },
                    { data: 'department', name: 'department' },
                    { data: 'location', name: 'location' },
                    { data: 'country', name: 'country' },
                    { data: 'wfh', name: 'wfh' },
                    { data: 'employment_type', name: 'employment_type' },
                    { data: 'is_published', name: 'is_published', orderable: false, searchable: false },
                    { data: 'published_at', name: 'published_at' },
                    { data: 'created_at', name: 'created_at' },
                    { data: 'action', name: 'action', orderable: false, searchable: false }
                ]
            });

            $(document).on('click', '.toggle-published', function() {
                $.post("{{ route('admin.careers.jobs.toggle-published') }}", {
                    id: $(this).data('id'),
                    _token: "{{ csrf_token() }}"
                }, function() {
                    table.ajax.reload();
                });
            });

            $(document).on('click', '.delete-job', function() {
                const jobId = $(this).data('id');
                if (confirm('Are you sure you want to delete this job posting?')) {
                    $.ajax({
                        url: "{{ url('/admin/careers/jobs') }}/" + jobId,
                        type: 'DELETE',
                        data: { _token: "{{ csrf_token() }}" },
                        success: function() {
                            table.ajax.reload();
                            toastr.success('Job deleted successfully!');
                        },
                        error: function() {
                            toastr.error('Error deleting job.');
                        }
                    });
                }
            });
        });
    </script>
@endsection
