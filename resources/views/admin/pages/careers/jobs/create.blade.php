@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="fw-bold py-3 mb-4 text-dark">Create Job Posting</h4>

        <div class="card mb-4">
            <div class="card-body">
                <form action="{{ route('admin.careers.jobs.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @include('admin.pages.careers.jobs._form')
                    <button type="submit" class="btn btn-primary">Save Job</button>
                    <a href="{{ route('admin.careers.jobs.index') }}" class="btn btn-outline-secondary ms-2">Cancel</a>
                </form>
            </div>
        </div>
    </div>
@endsection

@include('admin.pages.careers.jobs._editor')

@section('script')
    <script>
        $(function() {
            $('#is_published').on('change', function() {
                $('#published_at_container').toggle($(this).val() === '1');
            }).trigger('change');
        });
    </script>
@endsection
