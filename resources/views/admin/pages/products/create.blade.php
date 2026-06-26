@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="fw-bold py-3 mb-4">Create Product</h4>

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0 pl-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('admin.products.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @include('admin.pages.products._form')
            <div class="mt-2 mb-4">
                <button type="submit" class="btn btn-primary">Create product</button>
                <a href="{{ route('admin.products.index') }}" class="btn btn-light ml-2">Cancel</a>
            </div>
        </form>
    </div>
@endsection
