@php
    $submissionKey = 'delivered';
    $submitEndpoint = 'delivered';
    $allowPdf = false;
    $stageTitle = $stepTitle ?? 'Delivered';
@endphp
@include('admin.pages.orders.steps._content_stage')
