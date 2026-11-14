{{-- One product card for the halloween/engagement/product_showcase product-list sections. --}}
<div class="cms-row card card-body mb-3" data-row>
    <div class="form-row align-items-end mb-2">
        <div class="col">
            <label class="small font-weight-bold d-block">Product URL (paste to auto-fill the fields below)</label>
            <input type="text" class="form-control form-control-sm cms-product-url"
                placeholder="https://takshila.cloud/product/699-test-ring-1234">
        </div>
        <div class="col-auto">
            <button type="button" class="btn btn-sm btn-outline-primary cms-product-fetch-btn">Fetch product</button>
        </div>
    </div>
    <div class="small cms-product-fetch-status mb-2"></div>

    <div class="form-row">
        <div class="col-md-3">
            @include('admin.pages.cms.partials.image-input', [
                'name' => "{$name}[image]",
                'value' => $item['image'] ?? '',
                'page' => $page,
                'sectionKey' => $sectionKey,
            ])
        </div>
        <div class="col-md-9">
            <input type="hidden" name="{{ $name }}[product_id]" value="{{ $item['product_id'] ?? '' }}" class="cms-product-id" @if (empty($item['product_id'])) disabled @endif>
            <div class="form-row">
                <div class="col-md-6 form-group">
                    <label class="small font-weight-bold d-block">Name</label>
                    <input type="text" class="form-control form-control-sm cms-product-name"
                        name="{{ $name }}[name]" value="{{ $item['name'] ?? '' }}">
                </div>
                <div class="col-md-3 form-group">
                    <label class="small font-weight-bold d-block">Price</label>
                    <input type="text" class="form-control form-control-sm cms-product-price"
                        name="{{ $name }}[price]" value="{{ $item['price'] ?? '' }}">
                </div>
                <div class="col-md-3 form-group">
                    <label class="small font-weight-bold d-block">Badge</label>
                    <input type="text" class="form-control form-control-sm cms-product-badge"
                        name="{{ $name }}[badge]" value="{{ $item['badge'] ?? '' }}">
                </div>
                <div class="col-12 form-group mb-0">
                    <label class="small font-weight-bold d-block">Detail</label>
                    <input type="text" class="form-control form-control-sm cms-product-detail"
                        name="{{ $name }}[detail]" value="{{ $item['detail'] ?? '' }}">
                </div>
            </div>
        </div>
    </div>

    <button type="button" class="btn btn-sm btn-outline-danger mt-2 align-self-start" data-remove-row
        style="width: fit-content;">Remove product</button>
</div>
