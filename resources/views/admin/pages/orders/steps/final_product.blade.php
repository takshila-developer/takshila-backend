@php
    $submissionKey = 'final_product';
    $submitEndpoint = 'final-product';
    $allowPdf = false;
    $stageTitle = $stepTitle ?? 'Final Product';
@endphp
@include('admin.pages.orders.steps._content_stage')
