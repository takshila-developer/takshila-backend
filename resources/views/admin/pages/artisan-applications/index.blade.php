@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="fw-bold py-3 mb-4 text-dark">Artisan Applications</h4>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        <div class="card mb-3">
            <div class="card-body">
                <div class="row align-items-end">
                    <div class="col-md-3 form-group mb-0">
                        <label for="statusFilter">Filter by status</label>
                        <select id="statusFilter" class="form-control">
                            <option value="">All statuses</option>
                            <option value="draft">Draft</option>
                            <option value="submitted">Submitted</option>
                            <option value="under_review">Under review</option>
                            <option value="approved">Approved</option>
                            <option value="rejected">Rejected</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <h5 class="card-header">Applications</h5>
            <div class="table-responsive text-nowrap p-3">
                <table id="artisanApplicationsTable" class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Applicant</th>
                            <th>Email</th>
                            <th>Phone</th>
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
            const table = $('#artisanApplicationsTable').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('admin.artisan-applications.index') }}",
                    data: function(d) {
                        d.status = $('#statusFilter').val();
                    }
                },
                columns: [
                    { data: 'id', name: 'id' },
                    { data: 'applicant', name: 'applicant', orderable: false, searchable: false },
                    { data: 'email', name: 'email', orderable: false },
                    { data: 'phone', name: 'phone', orderable: false, searchable: false },
                    { data: 'application_number', name: 'application_number' },
                    { data: 'status_badge', name: 'status', orderable: false, searchable: false },
                    { data: 'submitted_at', name: 'submitted_at' },
                    { data: 'action', name: 'action', orderable: false, searchable: false }
                ],
                order: [[0, 'desc']]
            });

            $('#statusFilter').on('change', function() {
                table.ajax.reload();
            });
        });
    </script>
@endsection
