@php
    $submissionKey = 'shipping';
    $submitEndpoint = 'shipping';
    $allowPdf = false;
    $stageTitle = $stepTitle ?? 'Shipping';
@endphp
@include('admin.pages.orders.steps._content_stage')
