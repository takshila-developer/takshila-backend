@extends('layouts.app')

@section('content')
    <title>Onboarding - Select Your Preferences | Takshila</title>
    
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8 text-center">
                <h2 class="text-white mb-4">Welcome to Takshila!</h2>
                <p class="text-white-50">Please complete your onboarding to get started.</p>
                <button class="btn btn-primary btn-lg" onclick="showOnboardingModal()">
                    <i class="fa fa-magic me-2"></i>Start Onboarding
                </button>
            </div>
        </div>
    </div>

    @include('components.onboarding-modal')

    <script>
        // Auto-show modal when page loads
        document.addEventListener('DOMContentLoaded', function() {
            showOnboardingModal();
        });
    </script>
@endsection
