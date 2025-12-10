@extends('layouts.app')

@section('content')
<style>
    .profile-container {
        max-width: 800px;
        margin: 0 auto;
    }

    .profile-header {
        text-align: center;
        margin-bottom: 2rem;
    }

    .profile-avatar {
        width: 120px;
        height: 120px;
        border-radius: 50%;
        object-fit: cover;
        border: 3px solid #537d7f;
        margin-bottom: 1rem;
    }

    .profile-form {
        background: rgba(146, 145, 142, 0.3);
        padding: 2rem;
        border-radius: 15px;
        backdrop-filter: blur(6px);
    }

    .form-group {
        margin-bottom: 1.5rem;
    }

    .form-label {
        color: #fff;
        font-weight: 500;
        margin-bottom: 0.5rem;
        display: block;
    }

    .form-control {
        background-color: rgba(124, 124, 124, 0.3) !important;
        border-color: #252525 !important;
        padding: 12px 16px !important;
        color: #fff !important;
        border-radius: 8px !important;
    }

    .form-control:focus {
        background-color: rgba(124, 124, 124, 0.5) !important;
        border-color: #537d7f !important;
        color: #fff !important;
        box-shadow: 0 0 0 0.2rem rgba(83, 125, 127, 0.25) !important;
    }

    .form-control::placeholder {
        color: #bbb;
        opacity: 1;
    }

    .btn-submit {
        background: linear-gradient(90deg, rgb(24 51 55) 16%, rgb(83 125 127) 80%);
        color: #fff;
        padding: 12px 30px;
        border: none;
        border-radius: 30px;
        font-weight: 600;
        transition: all 0.3s ease;
    }

    .btn-submit:hover {
        opacity: 0.9;
        transform: translateY(-2px);
    }

    .alert {
        border-radius: 10px;
        padding: 1rem;
        margin-bottom: 1.5rem;
    }

    .alert-success {
        background-color: rgba(40, 167, 69, 0.2);
        border: 1px solid rgba(40, 167, 69, 0.5);
        color: #fff;
    }

    .text-danger {
        color: #ff6b6b !important;
        font-size: 0.875rem;
        margin-top: 0.25rem;
    }

    .password-section {
        border-top: 1px solid rgba(255, 255, 255, 0.2);
        padding-top: 1.5rem;
        margin-top: 1.5rem;
    }

    .section-title {
        color: #537d7f;
        font-weight: 600;
        margin-bottom: 1rem;
        font-size: 1.1rem;
    }

    .info-text {
        color: #bbb;
        font-size: 0.875rem;
        margin-top: 0.5rem;
    }

    .email-verification-notice {
        background-color: rgba(255, 193, 7, 0.2);
        border: 1px solid rgba(255, 193, 7, 0.5);
        color: #fff;
        padding: 1rem;
        border-radius: 8px;
        margin-bottom: 1rem;
    }
</style>

<section class="pt-5 pb-5">
    <div class="container">
        <div class="profile-container">
            <div class="profile-header">
                <h2 class="text-white mb-4">Profile Settings</h2>
                @if($user->avatar)
                    <img src="{{ $user->avatar }}" alt="Profile Avatar" class="profile-avatar">
                @else
                    <div class="profile-avatar d-flex align-items-center justify-content-center" style="background: linear-gradient(90deg, rgb(24 51 55) 16%, rgb(83 125 127) 80%);">
                        <i class="fa fa-user fa-3x text-white"></i>
                    </div>
                @endif
                <h4 class="text-white">{{ $user->name }}</h4>
                <p class="text-light">{{ $user->email }}</p>
            </div>

            @if(session('success'))
                <div class="alert alert-success">
                    <i class="fa fa-check-circle me-2"></i>{{ session('success') }}
                </div>
            @endif


            <form action="{{ route('profile.update') }}" method="POST" class="profile-form">
                @csrf
                @method('PUT')

                <!-- Personal Information Section -->
                <div class="section-title">
                    <i class="fa fa-user me-2"></i>Personal Information
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="name" class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" 
                                value="{{ old('name', $user->name) }}" required>
                            @error('name')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="username" class="form-label">Username <span class="text-danger">*</span></label>
                            <input type="text" name="username" id="username" class="form-control @error('username') is-invalid @enderror" 
                                value="{{ old('username', $user->username) }}" required>
                            @error('username')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                            <div class="info-text">Your unique username for the platform</div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="phone" class="form-label">Phone Number</label>
                            <input type="text" name="phone" id="phone" class="form-control @error('phone') is-invalid @enderror" 
                                value="{{ old('phone', $user->phone) }}" placeholder="e.g., +1234567890">
                            @error('phone')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="dob" class="form-label">Date of Birth</label>
                            <input type="date" name="dob" id="dob" class="form-control @error('dob') is-invalid @enderror" 
                                value="{{ old('dob', $user->dob ? $user->dob->format('Y-m-d') : '') }}">
                            @error('dob')
                                <div class="text-danger">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Social Login Info -->
                @if($user->google_id || $user->facebook_id)
                <div class="form-group">
                    <label class="form-label">Connected Accounts</label>
                    <div class="d-flex gap-3">
                        @if($user->google_id)
                            <span class="badge bg-danger">
                                <i class="fa fa-google me-1"></i>Google
                            </span>
                        @endif
                        @if($user->facebook_id)
                            <span class="badge bg-primary">
                                <i class="fa fa-facebook me-1"></i>Facebook
                            </span>
                        @endif
                    </div>
                    <div class="info-text">Your account is connected to these services</div>
                </div>
                @endif

                <!-- Password Change Section -->
                <div class="password-section">
                    <div class="section-title">
                        <i class="fa fa-lock me-2"></i>Change Password
                    </div>
                    <div class="info-text mb-3">Leave blank if you don't want to change your password</div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="password" class="form-label">New Password</label>
                                <input type="password" name="password" id="password" 
                                    class="form-control @error('password') is-invalid @enderror" 
                                    placeholder="Enter new password (min 8 characters)">
                                @error('password')
                                    <div class="text-danger">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="password_confirmation" class="form-label">Confirm New Password</label>
                                <input type="password" name="password_confirmation" id="password_confirmation" 
                                    class="form-control" 
                                    placeholder="Confirm new password">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="text-center mt-4">
                    <button type="submit" class="btn btn-submit">
                        <i class="fa fa-save me-2"></i>Update Profile
                    </button>
                </div>
            </form>
        </div>
    </div>
</section>

@endsection

@section('script')
<script>
    $(document).ready(function() {
        // Password confirmation validation
        $('#password_confirmation').on('input', function() {
            const password = $('#password').val();
            const confirmation = $(this).val();
            
            if (confirmation && password !== confirmation) {
                $(this).addClass('is-invalid');
                if ($(this).next('.text-danger').length === 0) {
                    $(this).after('<div class="text-danger">Passwords do not match</div>');
                }
            } else {
                $(this).removeClass('is-invalid');
                $(this).next('.text-danger').remove();
            }
        });
    });
</script>
@endsection

