<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>API Documentation</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            background-color: #0f172a;
        }
        .collapse-content {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease-out;
        }
        .collapse-content.open {
            max-height: 5000px;
            transition: max-height 0.5s ease-in;
        }
        .collapse-icon {
            transition: transform 0.3s ease;
        }
        .collapse-icon.rotated {
            transform: rotate(180deg);
        }
        .api-endpoint-content:not(.open) {
            display: none;
        }
        .api-endpoint-header {
            cursor: pointer;
            user-select: none;
        }
        .api-endpoint-header:hover {
            background-color: rgba(55, 65, 81, 0.5);
        }
        .api-endpoint-content {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease-out;
            padding: 0 !important;
        }
        .api-endpoint-content.open {
            max-height: 5000px;
            transition: max-height 0.5s ease-in;
            padding: 1.5rem !important;
            padding-bottom: 1.5rem !important;
        }
    </style>
</head>

<body class="text-gray-300">
    <div class="container mx-auto px-4 py-8">
        <h1 class="text-3xl font-bold text-white mb-8">API Documentation</h1>

        <!-- Authentication Section -->
        <div class="mb-12">
            <h2 class="text-2xl font-semibold text-white mb-6">Authentication</h2>

            <!-- Register -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6" onclick="toggleEndpoint('register')">
                    <div class="flex items-center">
                        <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">POST</span>
                        <h3 class="text-xl font-medium text-white">/api/v1/register</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="register-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </div>
                <div id="register-content" class="api-endpoint-content px-6 pb-6">
                <p class="text-gray-400 mb-4">Register a new user account</p>

                <div class="mb-4">
                    <h4 class="text-white font-medium mb-2">Request Body:</h4>
                    <div class="bg-gray-900 rounded p-4">
                        <pre class="text-sm">{
    "name": "string (required)",
    "username": "string (required)(unique)",
    "email": "string (required, unique)",
    "password": "string (required, min:8)",
    "password_confirmation": "string (required)",
    "phone": "string (optional)",
    "dob": "date (optional)",
    "avatar": "url (optional)"
}</pre>
                    </div>
                </div>

                <div>
                    <h4 class="text-white font-medium mb-2">Success Response:</h4>
                    <div class="bg-gray-900 rounded p-4">
                        <pre class="text-sm">{
    "success": true,
    "message": "User registered successfully...",
    "email_sent": true,
    "data": {
        "user": {
            "id": 1,
            "username": "johndoe",
            "name": "John Doe",
            "email": "john@example.com",
            "phone": null,
            "dob": null,
            "avatar": null,
            "active": true,
            "email_verified_at": null
        }
    }
}</pre>
                    </div>
                    </div>
                </div>
            </div>

            <!-- Login -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6" onclick="toggleEndpoint('login')">
                    <div class="flex items-center">
                        <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">POST</span>
                        <h3 class="text-xl font-medium text-white">/api/v1/login</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="login-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </div>
                <div id="login-content" class="api-endpoint-content px-6 pb-6">
                <p class="text-gray-400 mb-4">Authenticate user and get access token</p>

                <div class="mb-4">
                    <h4 class="text-white font-medium mb-2">Request Body:</h4>
                    <div class="bg-gray-900 rounded p-4">
                        <pre class="text-sm">{
    "email": "string (required)",
    "password": "string (required)"
}</pre>
                    </div>
                </div>

                <div>
                    <h4 class="text-white font-medium mb-2">Success Response:</h4>
                    <div class="bg-gray-900 rounded p-4">
                        <pre class="text-sm">{
    "success": true,
    "message": "Login successful",
    "data": {
        "user": {
            "id": 1,
            "username": "johndoe",
            "name": "John Doe",
            "email": "john@example.com",
            "phone": null,
            "dob": null,
            "avatar": null,
            "active": true,
            "email_verified_at": "2024-01-01 12:00:00"
        },
        "access_token": "token_here",
        "token_type": "Bearer"
    }
}</pre>
                    </div>
                    </div>
                </div>
            </div>
            <!-- Google Authentication -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6" onclick="toggleEndpoint('google-verify')">
                    <div class="flex items-center">
                        <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">POST</span>
                        <h3 class="text-xl font-medium text-white">/api/v1/auth/google/verify</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="google-verify-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </div>
                <div id="google-verify-content" class="api-endpoint-content px-6 pb-6">
                <p class="text-gray-400 mb-4">Verify Google OAuth ID token and authenticate user. Frontend handles the OAuth flow and sends the ID token to this endpoint.</p>
                
                <div class="mb-4">
                    <h4 class="text-white font-medium mb-2">Request Body:</h4>
                    <div class="bg-gray-900 rounded p-4">
                        <pre class="text-sm">{
    "token": "string (required) - Google ID token from frontend OAuth"
}</pre>
            </div>
                </div>

                <div class="mb-4">
                <h4 class="text-white font-medium mb-2">Success Response:</h4>
                <div class="bg-gray-900 rounded p-4">
                    <pre class="text-sm">{
                "success": true,
    "message": "Google authentication successful",
                "data": {
                    "user": {
                        "id": 1,
            "username": "john_doe_abc12",
                        "name": "John Doe",
                        "email": "john@gmail.com",
                        "avatar": "https://image-link",
            "phone": null,
            "dob": null,
            "active": true,
            "email_verified_at": "2024-01-01 12:00:00",
            "has_google": true,
            "has_facebook": false
        },
        "access_token": "sanctum_token_here",
                    "token_type": "Bearer"
                }
            }</pre>
                </div>
            </div>

                <div class="mt-4 p-4 bg-blue-900/30 rounded border border-blue-700">
                    <p class="text-blue-300 text-sm font-medium mb-2">📝 Note:</p>
                    <p class="text-blue-200 text-sm">The frontend must handle the Google OAuth flow using Google Identity Services. After the user authenticates, send the ID token to this endpoint for verification.</p>
                </div>
                </div>
            </div>

            <!-- Facebook Authentication -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6" onclick="toggleEndpoint('facebook-verify')">
                    <div class="flex items-center">
                        <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">POST</span>
                        <h3 class="text-xl font-medium text-white">/api/v1/auth/facebook/verify</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="facebook-verify-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </div>
                <div id="facebook-verify-content" class="api-endpoint-content px-6 pb-6">
                <p class="text-gray-400 mb-4">Verify Facebook OAuth access token and authenticate user. Frontend handles the OAuth flow and sends the access token to this endpoint.</p>
                
                <div class="mb-4">
                    <h4 class="text-white font-medium mb-2">Request Body:</h4>
                    <div class="bg-gray-900 rounded p-4">
                        <pre class="text-sm">{
    "token": "string (required) - Facebook access token from frontend OAuth"
}</pre>
                    </div>
                </div>

                <div class="mb-4">
                <h4 class="text-white font-medium mb-2">Success Response:</h4>
                <div class="bg-gray-900 rounded p-4">
                    <pre class="text-sm">{
                "success": true,
    "message": "Facebook authentication successful",
                "data": {
                    "user": {
                        "id": 1,
                        "username": "john_doe_3kd8f",
                        "name": "John Doe",
                        "email": "john@gmail.com",
                        "avatar": "https://image-link",
            "phone": null,
            "dob": null,
            "active": true,
            "email_verified_at": "2024-01-01 12:00:00",
            "has_google": false,
            "has_facebook": true
        },
        "access_token": "sanctum_token_here",
                    "token_type": "Bearer"
                }
            }</pre>
                </div>
            </div>

                <div class="mt-4 p-4 bg-blue-900/30 rounded border border-blue-700">
                    <p class="text-blue-300 text-sm font-medium mb-2">📝 Note:</p>
                    <p class="text-blue-200 text-sm">The frontend must handle the Facebook OAuth flow using Facebook SDK. After the user authenticates, send the access token to this endpoint for verification.</p>
                </div>
                </div>
            </div>
        </div>

        <!-- Email Verification -->
        <div class="mb-12">
            <h2 class="text-2xl font-semibold text-white mb-6">Email Verification</h2>

            <!-- Verify Email -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6" onclick="toggleEndpoint('email-verify')">
                    <div class="flex items-center">
                        <span class="bg-blue-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">GET</span>
                        <h3 class="text-xl font-medium text-white">/api/v1/email/verify/{id}/{hash}</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="email-verify-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </div>
                <div id="email-verify-content" class="api-endpoint-content px-6 pb-6">
                <p class="text-gray-400 mb-4">Verify user email address using the link sent in verification email</p>
                <p class="text-yellow-400 text-sm mb-4">Note: This is a signed URL that expires. Use the link from the verification email.</p>

                <div>
                    <h4 class="text-white font-medium mb-2">Success Response:</h4>
                    <div class="bg-gray-900 rounded p-4">
                        <pre class="text-sm">{
    "success": true,
    "message": "Email verified successfully",
    "data": {
        "verified": true,
        "user": {
            "id": 1,
            "name": "John Doe",
            "email": "john@example.com",
            "email_verified_at": "2024-01-01 12:00:00"
        }
    }
}</pre>
                    </div>
                </div>
                </div>
            </div>

            <!-- Resend Verification Email -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6" onclick="toggleEndpoint('email-resend')">
                    <div class="flex items-center">
                        <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">POST</span>
                        <h3 class="text-xl font-medium text-white">/api/v1/email/verification-notification</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="email-resend-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </div>
                <div id="email-resend-content" class="api-endpoint-content px-6 pb-6">
                <p class="text-gray-400 mb-4">Resend email verification link (No authentication required - for users who just registered)</p>
                <p class="text-yellow-400 text-sm mb-4">Rate Limit: 6 requests per minute</p>

                <div class="mb-4">
                    <h4 class="text-white font-medium mb-2">Request Body:</h4>
                    <div class="bg-gray-900 rounded p-4">
                        <pre class="text-sm">{
    "email": "string (required) - User's email address"
}</pre>
                    </div>
                </div>

                <div class="mb-4">
                    <h4 class="text-white font-medium mb-2">Success Response:</h4>
                    <div class="bg-gray-900 rounded p-4">
                        <pre class="text-sm">{
    "success": true,
    "message": "Verification link sent successfully"
}</pre>
                    </div>
                </div>

                <div class="mt-4 p-4 bg-blue-900/30 rounded border border-blue-700">
                    <p class="text-blue-300 text-sm font-medium mb-2">📝 Note:</p>
                    <p class="text-blue-200 text-sm">This endpoint does NOT require authentication. Perfect for users who just registered and need to resend the verification email. For authenticated users, use <code class="bg-gray-800 px-2 py-1 rounded">/api/v1/email/verification-notification-authenticated</code> instead.</p>
                </div>
                </div>
            </div>

            <!-- Resend Verification Email (Authenticated) -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6" onclick="toggleEndpoint('email-resend-auth')">
                    <div class="flex items-center">
                        <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">POST</span>
                        <h3 class="text-xl font-medium text-white">/api/v1/email/verification-notification-authenticated</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="email-resend-auth-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </div>
                <div id="email-resend-auth-content" class="api-endpoint-content px-6 pb-6">
                <p class="text-gray-400 mb-4">Resend email verification link (for authenticated users)</p>
                <p class="text-yellow-400 text-sm mb-4">Requires: Bearer Token | Rate Limit: 6 requests per minute</p>

                <div class="mb-4">
                    <h4 class="text-white font-medium mb-2">Success Response:</h4>
                    <div class="bg-gray-900 rounded p-4">
                        <pre class="text-sm">{
    "success": true,
    "message": "Verification link sent successfully"
}</pre>
                    </div>
                </div>

                <div class="mt-4 p-4 bg-blue-900/30 rounded border border-blue-700">
                    <p class="text-blue-300 text-sm font-medium mb-2">📝 Note:</p>
                    <p class="text-blue-200 text-sm">This endpoint requires authentication. Uses the authenticated user's email. For unauthenticated requests (e.g., after registration), use <code class="bg-gray-800 px-2 py-1 rounded">/api/v1/email/verification-notification</code> instead.</p>
                </div>
                </div>
            </div>
        </div>

        <!-- Password Management -->
        <div class="mb-12">
            <h2 class="text-2xl font-semibold text-white mb-6">Password Management</h2>

            <!-- Forgot Password -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6" onclick="toggleEndpoint('password-forgot')">
                    <div class="flex items-center">
                        <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">POST</span>
                        <h3 class="text-xl font-medium text-white">/api/v1/password/forgot</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="password-forgot-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </div>
                <div id="password-forgot-content" class="api-endpoint-content px-6 pb-6">
                <p class="text-gray-400 mb-4">Send password reset link via email</p>

                <div class="mb-4">
                    <h4 class="text-white font-medium mb-2">Request Body:</h4>
                    <div class="bg-gray-900 rounded p-4">
                        <pre class="text-sm">{
    "email": "string (required)"
}</pre>
                    </div>
                </div>

                <div class="mb-4">
                    <h4 class="text-white font-medium mb-2">Success Response:</h4>
                    <div class="bg-gray-900 rounded p-4">
                        <pre class="text-sm">{
    "success": true,
    "message": "We have emailed your password reset link.",
    "data": {
        "status": "reset_link_sent"
    }
}</pre>
                    </div>
                </div>

                <div class="mt-4 p-4 bg-blue-900/30 rounded border border-blue-700">
                    <p class="text-blue-300 text-sm font-medium mb-2">📝 Note:</p>
                    <p class="text-blue-200 text-sm">The password reset email will contain a link that redirects to: <code class="bg-gray-800 px-2 py-1 rounded">https://takshila.cloud/reset-password/{token}?email={email}</code></p>
                </div>
                </div>
            </div>

            <!-- Reset Password -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6" onclick="toggleEndpoint('password-reset')">
                    <div class="flex items-center">
                        <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">POST</span>
                        <h3 class="text-xl font-medium text-white">/api/v1/password/reset</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="password-reset-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </div>
                <div id="password-reset-content" class="api-endpoint-content px-6 pb-6">
                <p class="text-gray-400 mb-4">Reset user password using the token from the reset email</p>

                <div class="mb-4">
                    <h4 class="text-white font-medium mb-2">Request Body:</h4>
                    <div class="bg-gray-900 rounded p-4">
                        <pre class="text-sm">{
    "token": "string (required) - Reset token from email link",
    "email": "string (required) - User's email address",
    "password": "string (required, min:8)",
    "password_confirmation": "string (required)"
}</pre>
                    </div>
                </div>

                <div class="mb-4">
                    <h4 class="text-white font-medium mb-2">Success Response:</h4>
                    <div class="bg-gray-900 rounded p-4">
                        <pre class="text-sm">{
    "success": true,
    "message": "Your password has been reset.",
    "data": {
        "status": "password_reset_successful"
    }
}</pre>
                    </div>
                </div>

                <div class="mt-4 p-4 bg-blue-900/30 rounded border border-blue-700">
                    <p class="text-blue-300 text-sm font-medium mb-2">📝 Note:</p>
                    <p class="text-blue-200 text-sm">The reset token is obtained from the password reset email link. The token is typically passed in the URL path when users click the reset link.</p>
                </div>
                </div>
            </div>

            <!-- Validate Reset Token -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6" onclick="toggleEndpoint('password-validate-token')">
                    <div class="flex items-center">
                        <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">POST</span>
                        <h3 class="text-xl font-medium text-white">/api/v1/password/validate-token</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="password-validate-token-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </div>
                <div id="password-validate-token-content" class="api-endpoint-content px-6 pb-6">
                <p class="text-gray-400 mb-4">Validate if a password reset token is valid before showing the reset form</p>

                <div class="mb-4">
                    <h4 class="text-white font-medium mb-2">Request Body:</h4>
                    <div class="bg-gray-900 rounded p-4">
                        <pre class="text-sm">{
    "token": "string (required) - Reset token to validate",
    "email": "string (required) - User's email address"
}</pre>
                    </div>
                </div>

                <div class="mb-4">
                    <h4 class="text-white font-medium mb-2">Success Response:</h4>
                    <div class="bg-gray-900 rounded p-4">
                        <pre class="text-sm">{
    "success": true,
    "message": "Token is valid",
    "data": {
        "valid": true,
        "email": "user@example.com"
    }
}</pre>
                    </div>
                </div>

                <div class="mb-4">
                    <h4 class="text-white font-medium mb-2">Error Response (Invalid Token):</h4>
                    <div class="bg-gray-900 rounded p-4">
                        <pre class="text-sm">{
    "success": false,
    "message": "Invalid or expired reset token"
}</pre>
                    </div>
                </div>
                </div>
            </div>
        </div>

        <!-- Protected Routes -->
        <div class="mb-12">
            <h2 class="text-2xl font-semibold text-white mb-6">Protected Routes (Requires Auth)</h2>

            <!-- Get User -->
<div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
    <div class="api-endpoint-header flex items-center justify-between p-6" onclick="toggleEndpoint('user-get')">
        <div class="flex items-center">
            <span class="bg-blue-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">GET</span>
            <h3 class="text-xl font-medium text-white">/api/v1/user</h3>
        </div>
        <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="user-get-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
        </svg>
    </div>
    <div id="user-get-content" class="api-endpoint-content px-6 pb-6">
    <p class="text-gray-400 mb-4">Get current authenticated user profile</p>
    <p class="text-yellow-400 text-sm mb-4">Requires: Bearer Token</p>

    <h4 class="text-white font-medium mb-2">Success Response:</h4>
    <div class="bg-gray-900 rounded p-4">
        <pre class="text-sm">{
    "success": true,
    "message": "User profile fetched successfully",
    "data": {
        "id": 1,
        "username": "johndoe",
        "name": "John Doe",
        "email": "john@example.com",
        "phone": "123456789",
        "dob": "1995-04-20",
        "avatar": "https://your-app.com/storage/avatars/john.png",
        "active": true,
        "email_verified_at": "2024-01-01 12:00:00",
        "created_at": "2024-01-01T10:30:00Z",
        "updated_at": "2024-01-10T14:12:00Z"
    }
}</pre>
    </div>
    </div>
</div>


            <!-- Update User -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6" onclick="toggleEndpoint('user-update')">
                    <div class="flex items-center">
                        <span class="bg-yellow-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">PUT</span>
                        <h3 class="text-xl font-medium text-white">/api/v1/user</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="user-update-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </div>
                <div id="user-update-content" class="api-endpoint-content px-6 pb-6">
                <p class="text-gray-400 mb-4">Update user profile</p>

                <div class="mb-4">
                    <h4 class="text-white font-medium mb-2">Request Body:</h4>
                    <div class="bg-gray-900 rounded p-4">
                        <pre class="text-sm">{
    "name": "string (optional)",
    "phone": "string (optional)",
    "dob": "date (optional)",
    "avatar": "url (optional)"
}</pre>
                    </div>
                </div>
                <p class="text-yellow-400 text-sm">Requires: Bearer Token</p>
                </div>
            </div>

            <!-- Logout -->
            <div class="bg-gray-800 rounded-lg overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6" onclick="toggleEndpoint('logout')">
                    <div class="flex items-center">
                        <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">POST</span>
                        <h3 class="text-xl font-medium text-white">/api/v1/logout</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="logout-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </div>
                <div id="logout-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Logout user and revoke token</p>
                    <p class="text-yellow-400 text-sm">Requires: Bearer Token</p>
                </div>
            </div>
        </div>

        <!-- Response Codes -->
        <div class="mb-12">
            <h2 class="text-2xl font-semibold text-white mb-6">Response Codes</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="bg-gray-800 rounded-lg p-4">
                    <span class="text-green-400 font-medium">200</span> - Success
                </div>
                <div class="bg-gray-800 rounded-lg p-4">
                    <span class="text-green-400 font-medium">201</span> - Created
                </div>
                <div class="bg-gray-800 rounded-lg p-4">
                    <span class="text-yellow-400 font-medium">401</span> - Unauthorized
                </div>
                <div class="bg-gray-800 rounded-lg p-4">
                    <span class="text-yellow-400 font-medium">403</span> - Forbidden (Email not verified)
                </div>
                <div class="bg-gray-800 rounded-lg p-4">
                    <span class="text-red-400 font-medium">422</span> - Validation Error
                </div>
                <div class="bg-gray-800 rounded-lg p-4">
                    <span class="text-red-400 font-medium">500</span> - Server Error
                </div>
            </div>
        </div>
    </div>
    </div>

    <script>
        function toggleEndpoint(endpointId) {
            const content = document.getElementById(endpointId + '-content');
            const icon = document.getElementById(endpointId + '-icon');
            
            if (content.classList.contains('open')) {
                content.classList.remove('open');
                if (!icon.classList.contains('rotated')) {
                    icon.classList.add('rotated');
                }
            } else {
                content.classList.add('open');
                icon.classList.remove('rotated');
            }
        }
    </script>
</body>

</html>
