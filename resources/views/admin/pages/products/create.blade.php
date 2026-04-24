@extends('admin.layouts.app')


@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <h4 class="fw-bold py-3 mb-4"><span class="text-muted fw-light"></span>Create Product</h4>


        <!-- Basic Layout & Basic with Icons -->
        <div class="row">
            <!-- Basic Layout -->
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

                <div class="card mb-4">

                    <div class="card-body">
                        <form action="{{ route('admin.products.store') }}" method="POST" enctype="multipart/form-data">
                            @csrf



                            <div class="mb-3">
                                <label class="mb-1">Name</label>
                                <input type="text" name="name" class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <label class="mb-1">Product type</label>
                                <select name="product_type_id" class="form-control">
                                    @foreach(($productTypes ?? []) as $type)
                                        <option value="{{ $type->id }}" @selected($type->slug === 'ring')>{{ $type->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Meta Data Fields -->
                            <div class="row mb-2">
                                <div class="col">
                                    <label class="mb-1">Gold Type</label>
                                    <select name="meta_data[goldType]" id="" class="form-control">
                                        <option value="Rose">Rose</option>
                                        <option value="Yellow">Yellow</option>
                                        <option value="White">White</option>
                                    </select>
                                </div>
                                <div class="col">
                                    <label class="mb-1">Gold Karat</label>
                                    <select name="meta_data[goldKarat]" id="" class="form-control">
                                        <option value="10K">10K</option>
                                        <option value="14K">14K</option>
                                        <option value="18K">18K</option>
                                    </select>
                                </div>
                            </div>

                            <div class="row mb-2">
                                <div class="col">
                                    <label class="mb-1">Ring Size</label>
                                    <select name="meta_data[ringSize]" id="" class="form-control">
                                        <script>
                                            for (let i = 3; i <= 13.5; i += 0.5) {
                                                let decimalValue = i.toFixed(1);
                                                document.write(`<option value="${decimalValue}">${decimalValue}</option>`);
                                            }
                                        </script>
                                    </select>
                                </div>
                                <div class="col">
                                    <label class="mb-1">Diamond Shape</label>
                                    <select name="meta_data[diamondShape]" id="" class="form-control">
                                        <option value="Round">
                                            Round
                                        </option>
                                        <option value="Princess">
                                            Princess
                                        </option>
                                        <option value="Emerald">
                                            Emerald
                                        </option>
                                        <option value="Oval">
                                            Oval
                                        </option>
                                        <option value="Marquise">
                                            Marquise
                                        </option>
                                        <option value="Cushion">
                                            Cushion
                                        </option>
                                        <option value="Radiant">
                                            Radiant
                                        </option>
                                        <option value="Pear">
                                            Pear
                                        </option>
                                        <option value="Asscher">
                                            Asscher
                                        </option>
                                        <option value="Heart">
                                            Heart
                                        </option>
                                    </select>
                                </div>
                            </div>

                            <div class="row mb-2">
                                <div class="col">
                                    <label class="mb-1">Clarity</label>
                                    <select name="meta_data[goldKarat]" id="" class="form-control">
                                        <option value="Fair">Fair</option>
                                        <option value="Good">Good</option>
                                        <option value="Very Good">Very Good</option>
                                        <option value="Excellent or better">Excellent or better</option>
                                    </select>
                                </div>
                                <div class="col">
                                    <label class="mb-1">Center Stone Carat</label>
                                    <input type="number" step="0.01" name="meta_data[centerStoneCarat]"
                                        class="form-control">
                                </div>
                            </div>
                            <div class="row mb-2">
                                <div class="col">
                                    <label class="mb-1">Total Carat Weight</label>
                                    <input type="number" step="0.01" name="meta_data[totalCaratWeight]"
                                        class="form-control">
                                </div>
                            </div>

                            {{-- <div class="mb-2">
                                    <label>Custom Prompt</label>
                                    <input type="text" name="meta_data[customPrompt]" class="form-control">
                                </div> --}}

                            <!-- Multiple Images Upload -->
                            <div class="mb-3">
                                <label class="mb-1">Product Images</label>
                                <input type="file" name="images[]" class="form-control" multiple>
                                 
                            </div>

                            <div class="mb-3">
                                <label class="mb-1">Price</label>
                                <input type="number" step="0.01" name="price" class="form-control">
                            </div>

                            <div class="mb-3">
                                <div class="custom-control custom-checkbox custom-control-inline">
                                            <input type="checkbox" class="custom-control-input" name="is_active" value="1" id="customCheck3" checked>
                                            <label class="custom-control-label" for="customCheck3">Is Active </label>
                                        </div>
                                        <div class="custom-control custom-checkbox custom-control-inline">
                                            <input type="checkbox" class="custom-control-input" name="is_community_uploaded" value="1" id="customCheck4">
                                            <label class="custom-control-label" for="customCheck4"> Is Community Uploaded </label>
                                        </div>
                               <!--  <label>Is Active</label>
                                <input type="checkbox" name="is_active" value="1" checked> -->
                            </div>

                            <!-- <div class="mb-3">
                                <label>Is Community Uploaded</label>
                                <input type="checkbox" name="is_community_uploaded" value="1">
                            </div> -->



                            <div class="row mt-4">
                                <div class="col-sm-12">
                                    <button type="submit" class="btn btn-primary"> Submit </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

        </div>
    </div>
@endsection


@section('script')
@endsection
