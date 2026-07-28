@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="fw-bold py-3 mb-4 text-dark">Job Applications</h4>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        <div class="card mb-3">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3">
                        <label for="statusFilter">Status</label>
                        <select id="statusFilter" class="form-control">
                            <option value="">All statuses</option>
                            <option value="submitted">Submitted</option>
                            <option value="under_review">Under review</option>
                            <option value="shortlisted">Shortlisted</option>
                            <option value="hired">Hired</option>
                            <option value="rejected">Rejected</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="jobFilter">Job</label>
                        <select id="jobFilter" class="form-control">
                            <option value="">All jobs</option>
                            @foreach($jobs as $job)
                                <option value="{{ $job->id }}">{{ $job->title }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <h5 class="card-header">Applications</h5>
            <div class="table-responsive text-nowrap p-3">
                <table id="applicationsTable" class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Applicant</th>
                            <th>Email</th>
                            <th>Job</th>
                            <th>Application #</th>
                            <th>Status</th>
                            <th>Submitted</th>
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
            const table = $('#applicationsTable').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('admin.careers.applications.index') }}",
                    data: function(d) {
                        d.status = $('#statusFilter').val();
                        d.job_posting_id = $('#jobFilter').val();
                    }
                },
                columns: [
                    { data: 'id', name: 'id' },
                    { data: 'applicant', name: 'first_name', orderable: false },
                    { data: 'email', name: 'email' },
                    { data: 'job_title', name: 'job_title', orderable: false, searchable: false },
                    { data: 'application_number', name: 'application_number' },
                    { data: 'status_badge', name: 'status', orderable: false, searchable: false },
                    { data: 'submitted_at', name: 'submitted_at' },
                    { data: 'action', name: 'action', orderable: false, searchable: false }
                ],
                order: [[0, 'desc']]
            });

            $('#statusFilter, #jobFilter').on('change', function() {
                table.ajax.reload();
            });
        });
    </script>
@endsection
