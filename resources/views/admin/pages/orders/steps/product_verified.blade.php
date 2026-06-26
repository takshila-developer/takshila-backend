@php
    $submissionKey = 'product_verified';
    $submitEndpoint = 'product-verified';
    $allowPdf = true;
    $stageTitle = $stepTitle ?? 'Product Verified';
@endphp
@include('admin.pages.orders.steps._content_stage')
