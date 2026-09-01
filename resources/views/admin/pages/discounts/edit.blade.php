@extends('admin.layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="fw-bold py-3 mb-4 text-dark">Edit Discount</h4>

        <div class="card mb-4">
            <div class="card-body">
                <form action="{{ route('admin.discounts.update', $discount->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <strong>Could not update discount.</strong>
                            <ul class="mb-0 mt-2">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <p class="mb-0 mt-2 small">
                                To set Kind to <strong>Affiliate</strong>, you must also choose an
                                <strong>Owner user</strong>, <strong>Commission type</strong>, and
                                <strong>Commission value</strong>.
                            </p>
                        </div>
                    @endif
                    @include('admin.pages.discounts._form')
                    <button type="submit" class="btn btn-primary">
                        <i class="mdi mdi-content-save me-1"></i> Update Discount
                    </button>
                    <a href="{{ route('admin.discounts.index') }}" class="btn btn-outline-secondary ms-2">Cancel</a>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('script')
    @include('admin.pages.discounts._form_script')
@endsection
