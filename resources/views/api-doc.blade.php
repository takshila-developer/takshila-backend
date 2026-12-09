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
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('register')">
                    <div class="flex items-center">
                        <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">POST</span>
                        <h3 class="text-xl font-medium text-white">/api/v1/register</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="register-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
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
    "username": "string (required, unique)",
    "email": "string (required, unique)",
    "password": "string (required, min:8)",
    "password_confirmation": "string (required)",
    "phone": "string (optional)",
    "dob": "date (optional)",
    "avatar": "url (optional)",
    "school": "string (optional, max:255)"
}</pre>
                        </div>
                    </div>

                    <div>
                        <h4 class="text-white font-medium mb-2">Success Response:</h4>
                        <p class="text-gray-500 text-sm mb-2">The <code class="text-gray-300">user</code> object in the example includes all profile fields returned by the API.</p>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "message": "User registered successfully...",
    "email_sent": true,
    "data": {
        "user": {
            "id": 1,
            "name": "John Doe",
            "username": "johndoe",
            "email": "john@example.com",
            "phone": null,
            "dob": null,
            "school": null,
            "avatar": null,
            "banner": null,
            "bio": null,
            "intro_video": null,
            "social_links": null,
            "is_onboarded": false,
            "onboarding_completed_at": null,
            "last_feed_position": null,
            "active": true,
            "email_verified_at": null,
            "has_google": false,
            "has_facebook": false,
            "created_at": "2024-01-01T10:30:00.000000Z"
        }
    }
}</pre>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Login -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('login')">
                    <div class="flex items-center">
                        <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">POST</span>
                        <h3 class="text-xl font-medium text-white">/api/v1/login</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="login-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </div>
                <div id="login-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Authenticate user and get access token. The email field accepts an email address or a username.</p>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Request Body:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "email": "string (required) - email address or username",
    "password": "string (required)"
}</pre>
                        </div>
                    </div>

                    <div>
                        <h4 class="text-white font-medium mb-2">Success Response:</h4>
                        <p class="text-gray-500 text-sm mb-2">The <code class="text-gray-300">user</code> object matches <code class="text-gray-300">GET /api/v1/user</code> (same fields as below).</p>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "message": "Login successful",
    "data": {
        "user": {
            "id": 1,
            "name": "John Doe",
            "username": "johndoe",
            "email": "john@example.com",
            "phone": null,
            "dob": "1995-04-20",
            "school": null,
            "avatar": "https://example.com/storage/...",
            "banner": null,
            "bio": null,
            "intro_video": null,
            "social_links": null,
            "is_onboarded": false,
            "onboarding_completed_at": null,
            "last_feed_position": null,
            "active": true,
            "email_verified_at": "2024-01-01T12:00:00.000000Z",
            "has_google": false,
            "has_facebook": false,
            "created_at": "2024-01-01T10:30:00.000000Z"
        },
        "access_token": "sanctum_plain_text_token",
        "token_type": "Bearer"
    }
}</pre>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Google Authentication -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('google-verify')">
                    <div class="flex items-center">
                        <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">POST</span>
                        <h3 class="text-xl font-medium text-white">/api/v1/auth/google/verify</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="google-verify-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </div>
                <div id="google-verify-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Verify Google OAuth ID token and authenticate user. Frontend handles
                        the OAuth flow and sends the ID token to this endpoint.</p>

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
                        <p class="text-gray-500 text-sm mb-2"><code class="text-gray-300">has_google</code> is typically <code class="text-gray-300">true</code> after Google sign-in.</p>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "message": "Google authentication successful",
    "data": {
        "user": {
            "id": 1,
            "name": "John Doe",
            "username": "john_doe_abc12",
            "email": "john@gmail.com",
            "phone": null,
            "dob": null,
            "school": null,
            "avatar": "https://lh3.googleusercontent.com/...",
            "banner": null,
            "bio": null,
            "intro_video": null,
            "social_links": null,
            "is_onboarded": false,
            "onboarding_completed_at": null,
            "last_feed_position": null,
            "active": true,
            "email_verified_at": "2024-01-01T12:00:00.000000Z",
            "has_google": true,
            "has_facebook": false,
            "created_at": "2024-01-01T10:30:00.000000Z"
        },
        "access_token": "sanctum_plain_text_token",
        "token_type": "Bearer"
    }
}</pre>
                        </div>
                    </div>

                    <div class="mt-4 p-4 bg-blue-900/30 rounded border border-blue-700">
                        <p class="text-blue-300 text-sm font-medium mb-2">📝 Note:</p>
                        <p class="text-blue-200 text-sm">The frontend must handle the Google OAuth flow using Google
                            Identity Services. After the user authenticates, send the ID token to this endpoint for
                            verification.</p>
                    </div>
                </div>
            </div>

            <!-- Facebook Authentication -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('facebook-verify')">
                    <div class="flex items-center">
                        <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">POST</span>
                        <h3 class="text-xl font-medium text-white">/api/v1/auth/facebook/verify</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="facebook-verify-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                    </svg>
                </div>
                <div id="facebook-verify-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Verify Facebook OAuth access token and authenticate user. Frontend
                        handles the OAuth flow and sends the access token to this endpoint.</p>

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
                        <p class="text-gray-500 text-sm mb-2"><code class="text-gray-300">has_facebook</code> is typically <code class="text-gray-300">true</code> after Facebook sign-in.</p>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "message": "Facebook authentication successful",
    "data": {
        "user": {
            "id": 1,
            "name": "John Doe",
            "username": "john_doe_3kd8f",
            "email": "john@gmail.com",
            "phone": null,
            "dob": null,
            "school": null,
            "avatar": "https://platform-lookaside.fbsbx.com/...",
            "banner": null,
            "bio": null,
            "intro_video": null,
            "social_links": null,
            "is_onboarded": false,
            "onboarding_completed_at": null,
            "last_feed_position": null,
            "active": true,
            "email_verified_at": "2024-01-01T12:00:00.000000Z",
            "has_google": false,
            "has_facebook": true,
            "created_at": "2024-01-01T10:30:00.000000Z"
        },
        "access_token": "sanctum_plain_text_token",
        "token_type": "Bearer"
    }
}</pre>
                        </div>
                    </div>

                    <div class="mt-4 p-4 bg-blue-900/30 rounded border border-blue-700">
                        <p class="text-blue-300 text-sm font-medium mb-2">📝 Note:</p>
                        <p class="text-blue-200 text-sm">The frontend must handle the Facebook OAuth flow using
                            Facebook SDK. After the user authenticates, send the access token to this endpoint for
                            verification.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Email Verification -->
        <div class="mb-12">
            <h2 class="text-2xl font-semibold text-white mb-6">Email Verification</h2>

            <!-- Verify Email -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('email-verify')">
                    <div class="flex items-center">
                        <span class="bg-blue-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">GET</span>
                        <h3 class="text-xl font-medium text-white">/api/v1/email/verify/{id}/{hash}</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="email-verify-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="email-verify-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Verify user email address using the link sent in verification email
                    </p>
                    <p class="text-yellow-400 text-sm mb-4">Note: This is a signed URL that expires. Use the link from
                        the verification email.</p>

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
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('email-resend')">
                    <div class="flex items-center">
                        <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">POST</span>
                        <h3 class="text-xl font-medium text-white">/api/v1/email/verification-notification</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="email-resend-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="email-resend-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Resend email verification link (No authentication required - for
                        users who just registered)</p>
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
                        <p class="text-blue-200 text-sm">This endpoint does NOT require authentication. Perfect for
                            users who just registered and need to resend the verification email. For authenticated
                            users, use <code
                                class="bg-gray-800 px-2 py-1 rounded">/api/v1/email/verification-notification-authenticated</code>
                            instead.</p>
                    </div>
                </div>
            </div>

            <!-- Resend Verification Email (Authenticated) -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('email-resend-auth')">
                    <div class="flex items-center">
                        <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">POST</span>
                        <h3 class="text-xl font-medium text-white">
                            /api/v1/email/verification-notification-authenticated</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="email-resend-auth-icon"
                        fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="email-resend-auth-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Resend email verification link (for authenticated users)</p>
                    <p class="text-yellow-400 text-sm mb-4">Requires: Bearer Token | Rate Limit: 6 requests per minute
                    </p>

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
                        <p class="text-blue-200 text-sm">This endpoint requires authentication. Uses the authenticated
                            user's email. For unauthenticated requests (e.g., after registration), use <code
                                class="bg-gray-800 px-2 py-1 rounded">/api/v1/email/verification-notification</code>
                            instead.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Password Management -->
        <div class="mb-12">
            <h2 class="text-2xl font-semibold text-white mb-6">Password Management</h2>

            <!-- Forgot Password -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('password-forgot')">
                    <div class="flex items-center">
                        <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">POST</span>
                        <h3 class="text-xl font-medium text-white">/api/v1/password/forgot</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="password-forgot-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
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
                        <p class="text-blue-200 text-sm">The password reset email will contain a link that redirects
                            to: <code
                                class="bg-gray-800 px-2 py-1 rounded">https://takshila.cloud/reset-password/{token}?email={email}</code>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Reset Password -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('password-reset')">
                    <div class="flex items-center">
                        <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">POST</span>
                        <h3 class="text-xl font-medium text-white">/api/v1/password/reset</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="password-reset-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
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
                        <p class="text-blue-200 text-sm">The reset token is obtained from the password reset email
                            link. The token is typically passed in the URL path when users click the reset link.</p>
                    </div>
                </div>
            </div>

            <!-- Validate Reset Token -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('password-validate-token')">
                    <div class="flex items-center">
                        <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">POST</span>
                        <h3 class="text-xl font-medium text-white">/api/v1/password/validate-token</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="password-validate-token-icon"
                        fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="password-validate-token-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Validate if a password reset token is valid before showing the reset
                        form</p>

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
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('user-get')">
                    <div class="flex items-center">
                        <span class="bg-blue-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">GET</span>
                        <h3 class="text-xl font-medium text-white">/api/v1/user</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="user-get-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="user-get-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Get current authenticated user profile</p>
                    <p class="text-yellow-400 text-sm mb-4">Requires: Bearer Token</p>

                    <h4 class="text-white font-medium mb-2">Success Response:</h4>
                    <div class="bg-gray-900 rounded p-4">
                        <pre class="text-sm">{
    "success": true,
    "data": {
        "user": {
            "id": 1,
            "name": "John Doe",
            "username": "johndoe",
            "email": "john@example.com",
            "phone": "123456789",
            "dob": "1995-04-20",
            "school": null,
            "avatar": "https://your-app.com/storage/avatars/john.png",
            "banner": "https://your-app.com/storage/banners/john-cover.png",
            "bio": "Jewelry designer and storyteller",
            "intro_video": "https://your-app.com/storage/videos/intro.mp4",
            "social_links": {
                "instagram": "https://instagram.com/johndoe",
                "youtube": "https://youtube.com/@johndoe"
            },
            "is_onboarded": true,
            "onboarding_completed_at": "2024-01-15T10:00:00.000000Z",
            "last_feed_position": null,
            "active": true,
            "email_verified_at": "2024-01-01T12:00:00.000000Z",
            "has_google": false,
            "has_facebook": false,
            "created_at": "2024-01-01T10:30:00.000000Z"
        }
    }
}</pre>
                    </div>
                </div>
            </div>

            <!-- Get User Profile (with products) -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('user-profile')">
                    <div class="flex items-center">
                        <span class="bg-blue-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">GET</span>
                        <h3 class="text-xl font-medium text-white">/api/v1/user/profile</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="user-profile-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="user-profile-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Returns the authenticated user’s full profile fields, product counts,
                        and a paginated list of <strong>their</strong> products. Use <code
                            class="text-gray-300">all</code>, <code class="text-gray-300">community</code> (shared to
                        community), or <code class="text-gray-300">non_community</code> (not shared to community).</p>
                    <p class="text-yellow-400 text-sm mb-4">Requires: Bearer Token</p>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Query Parameters:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">products_filter (optional, default: all)
  - all — all of the user’s products (respects include_inactive)
  - community — only shared to community (is_community_uploaded = true)
  - non_community — only not shared to community (is_community_uploaded = false)

page (optional, default: 1) — Page number
per_page (optional, default: 12, max: 100) — Products per page
include_inactive (optional, default: false) — If true, include inactive products in the list and counts</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Example:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm text-green-300">GET /api/v1/user/profile?products_filter=community&amp;page=1&amp;per_page=20</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Success Response:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "data": {
        "user": {
            "id": 1,
            "name": "John Doe",
            "username": "johndoe",
            "email": "john@example.com",
            "phone": "+1234567890",
            "dob": "1990-01-01",
            "school": null,
            "avatar": "https://...",
            "banner": "https://...",
            "bio": "Jewelry designer and storyteller",
            "intro_video": "https://...",
            "social_links": {
                "instagram": "https://instagram.com/johndoe",
                "youtube": "https://youtube.com/@johndoe"
            },
            "active": true,
            "email_verified_at": "2024-01-01T12:00:00.000000Z",
            "has_google": false,
            "has_facebook": false,
            "is_onboarded": true,
            "onboarding_completed_at": null,
            "created_at": "2024-01-01T12:00:00.000000Z"
        },
        "product_counts": {
            "total": 25,
            "community": 10,
            "non_community": 15
        },
        "products_filter": "all",
        "products": [
            {
                "id": 1,
                "name": "Ring design",
                "description": "...",
                "image": "https://...",
                "images": ["https://..."],
                "price": 2186.33,
                "meta_data": { "goldType": "rose", "ringSize": "7.0" },
                "details": "...",
                "is_active": true,
                "is_community_uploaded": true,
                "likes_count": 10,
                "comments_count": 2,
                "ratings_count": 5,
                "average_rating": 4.5,
                "is_liked": false,
                "is_rated": false,
                "user_rating": null,
                "created_at": "2024-01-01 12:00:00"
            }
        ],
        "pagination": {
            "current_page": 1,
            "last_page": 3,
            "per_page": 12,
            "total": 25,
            "from": 1,
            "to": 12
        }
    }
}</pre>
                        </div>
                    </div>

                    <p class="text-gray-500 text-sm mb-0"><strong>Note:</strong> Each product’s <code
                            class="text-gray-300">meta_data</code> omits the internal <code
                            class="text-gray-300">prompt</code> field (full image-generation prompt). Other keys are
                        returned as stored.</p>
                </div>
            </div>

            <!-- Public User Profile (by username) -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('user-profile-public')">
                    <div class="flex items-center">
                        <span class="bg-blue-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">GET</span>
                        <h3 class="text-xl font-medium text-white">/api/v1/user/profile/{username}</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="user-profile-public-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="user-profile-public-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Public profile lookup by username. Returns basic user profile fields,
                        product counts, and a paginated list of <strong>community</strong> products only.</p>
                    <p class="text-green-400 text-sm mb-4">Auth: Not required</p>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Path Parameter:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">username (required) — the user's username</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Query Parameters:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">page (optional, default: 1) — Page number
per_page (optional, default: 12, max: 100) — Products per page
include_inactive (optional, default: false) — If true, include inactive community products</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Example:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm text-green-300">GET /api/v1/user/profile/johndoe?page=1&amp;per_page=12</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Success Response:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "data": {
        "user": {
            "id": 1,
            "name": "John Doe",
            "username": "johndoe",
            "avatar": "https://...",
            "banner": "https://...",
            "bio": "Jewelry designer and storyteller",
            "intro_video": "https://...",
            "social_links": {
                "instagram": "https://instagram.com/johndoe"
            },
            "active": true,
            "created_at": "2024-01-01T12:00:00.000000Z"
        },
        "product_counts": {
            "total": 25,
            "community": 10,
            "non_community": 15
        },
        "products_filter": "community",
        "products": [
            {
                "id": 1,
                "name": "Ring design",
                "description": "...",
                "image": "https://...",
                "images": ["https://..."],
                "price": 2186.33,
                "meta_data": { "goldType": "rose", "ringSize": "7.0" },
                "details": "...",
                "is_active": true,
                "is_community_uploaded": true,
                "likes_count": 10,
                "comments_count": 2,
                "ratings_count": 5,
                "average_rating": 4.5,
                "is_liked": false,
                "is_rated": false,
                "user_rating": null,
                "created_at": "2024-01-01 12:00:00"
            }
        ],
        "pagination": {
            "current_page": 1,
            "last_page": 3,
            "per_page": 12,
            "total": 30,
            "from": 1,
            "to": 12
        }
    }
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Error Response (Not Found):</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": false,
    "message": "User not found"
}</pre>
                        </div>
                    </div>
                </div>
            </div>


            <!-- Update User -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('user-update')">
                    <div class="flex items-center">
                        <span class="bg-yellow-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">PUT</span>
                        <span class="bg-amber-700 text-white px-3 py-1 rounded-md text-sm font-medium mr-2">POST</span>
                        <h3 class="text-xl font-medium text-white">/api/v1/user</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="user-update-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="user-update-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Update user profile. Text fields can be sent as JSON with <code
                            class="text-gray-300">PUT</code>. Avatar, banner, and intro video are <strong>upload-only</strong>
                        (multipart). For file uploads from browsers, use <code class="text-gray-300">POST</code> with
                        <code class="text-gray-300">multipart/form-data</code> and include <code
                            class="text-gray-300">_method=PUT</code> (Laravel method spoofing) so multipart bodies parse
                        reliably.</p>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">JSON body (<code class="text-gray-300">PUT</code>, no files):</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "name": "string (optional)",
    "username": "string (optional, unique)",
    "phone": "string | null (optional; send \"\" to clear)",
    "dob": "YYYY-MM-DD | null (optional; send \"\" to clear)",
    "school": "string | null (optional; send \"\" to clear)",
    "bio": "string | null (optional; send \"\" to clear)",
    "social_links": { "instagram": "...", "youtube": "...", "facebook": "...", "website": "..." } (optional),
    "remove_avatar": "boolean (optional; true to remove avatar)",
    "remove_banner": "boolean (optional; true to remove banner)",
    "remove_intro_video": "boolean (optional; true to remove intro video)"
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Multipart (<code class="text-gray-300">POST</code> + <code class="text-gray-300">_method=PUT</code>):</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">_method = PUT
name, username, phone, dob, school, bio  (text fields)
social_links_json = JSON string, e.g. {"instagram":"https://..."} (send empty string to clear all social links)

remove_avatar = true|false (optional)
remove_banner = true|false (optional)
remove_intro_video = true|false (optional)

avatar_file   (optional) image: jpeg, jpg, png, webp — max 5 MB
banner_file   (optional) image: jpeg, jpg, png, webp — max 10 MB
intro_video_file (optional) video: mp4, mov, avi, mkv, webm — max 10 MB</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Clearing fields:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">To remove/clear an optional text field (phone, dob, school, bio), send an empty string "".
To remove media:
  - remove_avatar=true
  - remove_banner=true
  - remove_intro_video=true</pre>
                        </div>
                    </div>

                    <p class="text-gray-500 text-sm mb-4"><strong>Note:</strong> Success responses for <code class="text-gray-300">PUT /api/v1/user</code> return <code class="text-gray-300">data.user</code> with the same shape as <code class="text-gray-300">GET /api/v1/user</code>. Stored paths for media are resolved to full URLs in <code
                            class="text-gray-300">GET /api/v1/user</code> and <code class="text-gray-300">GET /api/v1/user/profile</code>
                        responses. <code class="text-gray-300">dob</code> is returned as <code class="text-gray-300">YYYY-MM-DD</code>.</p>

                    <p class="text-yellow-400 text-sm">Requires: Bearer Token</p>
                </div>
            </div>

            <!-- Logout -->
            <div class="bg-gray-800 rounded-lg overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('logout')">
                    <div class="flex items-center">
                        <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">POST</span>
                        <h3 class="text-xl font-medium text-white">/api/v1/logout</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="logout-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="logout-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Logout user and revoke token</p>
                    <p class="text-yellow-400 text-sm">Requires: Bearer Token</p>
                </div>
            </div>
        </div>

        <!-- Product APIs -->
        <div class="mb-12">
            <h2 class="text-2xl font-semibold text-white mb-6">Product APIs</h2>

            <!-- Get All Products -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('product-list')">
                    <div class="flex items-center">
                        <span class="bg-blue-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">GET</span>
                        <h3 class="text-xl font-medium text-white">/api/product</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="product-list-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="product-list-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Get paginated list of all products</p>
                    <p class="text-green-400 text-sm mb-4">Public endpoint - No authentication required</p>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Query Parameters:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">per_page (optional, default: 12) - Number of items per page
page (optional, default: 1) - Page number</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Success Response:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "data": {
        "products": [
            {
                "id": 1,
                "name": "Product Name",
                "user": {
                    "id": 1,
                    "name": "User Name",
                    "username": "johndoe",
                    "avatar": "https://..."
                },
                "description": "Product description",
                "image": "https://...",
                "images": ["https://..."],
                "price": 1500.00,
                "meta_data": {...},
                "likes_count": 10,
                "comments_count": 13,
                "ratings_count": 8,
                "average_rating": 8.5,
                "is_liked": false,
                "is_rated": false,
                "user_rating": null,
                "facebook_share_url": "https://www.facebook.com/sharer/sharer.php?u=https%3A%2F%2Fapi.takshila.cloud%2Fapi%2Fv1%2Fproduct%2F1%2Fshare-meta",
                "created_at": "2024-01-01 12:00:00"
            }
        ],
        "pagination": {
            "current_page": 1,
            "last_page": 5,
            "per_page": 12,
            "total": 50,
            "from": 1,
            "to": 12
        }
    }
}</pre>
                        </div>
                    </div>

                    <div class="mt-4 p-4 bg-blue-900/30 rounded border border-blue-700">
                        <p class="text-blue-300 text-sm font-medium mb-2">📝 Notes:</p>
                        <ul class="text-blue-200 text-sm list-disc list-inside space-y-1">
                            <li>Each embedded <code class="bg-gray-800 px-1 py-0.5 rounded">user</code> object includes <code class="bg-gray-800 px-1 py-0.5 rounded">id</code>, <code class="bg-gray-800 px-1 py-0.5 rounded">name</code>, <code class="bg-gray-800 px-1 py-0.5 rounded">username</code> (string or <code class="bg-gray-800 px-1 py-0.5 rounded">null</code>), and <code class="bg-gray-800 px-1 py-0.5 rounded">avatar</code></li>
                            <li>Each product includes a <code class="bg-gray-800 px-1 py-0.5 rounded">facebook_share_url</code> field for easy sharing</li>
                            <li>The Facebook share URL is pre-encoded and ready to use in share buttons or links</li>
                            <li>The share URL points to the product's meta tags API endpoint: <code class="bg-gray-800 px-1 py-0.5 rounded">/api/v1/product/{id}/share-meta</code></li>
                            <li>When Facebook crawls the share URL, it receives HTML with Open Graph meta tags (title, description, image)</li>
                            <li>Format: <code class="bg-gray-800 px-1 py-0.5 rounded">https://www.facebook.com/sharer/sharer.php?u={encoded_meta_tags_url}</code></li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Get Single Product -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('product-get')">
                    <div class="flex items-center">
                        <span class="bg-blue-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">GET</span>
                        <h3 class="text-xl font-medium text-white">/api/product/{id}</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="product-get-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="product-get-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Get single product details with comments and likes. Comments include
                        both regular comments and reviews (comments with ratings).</p>
                    <p class="text-green-400 text-sm mb-4">Public endpoint - No authentication required (is_liked
                        will be false if not authenticated)</p>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Success Response:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "data": {
        "product": {
            "id": 1,
            "name": "Product Name",
            "user": {
                "id": 1,
                "name": "User Name",
                "username": "johndoe",
                "avatar": "https://..."
            },
            "description": "Product description",
            "image": "https://...",
            "images": ["https://..."],
            "price": 1500.00,
            "meta_data": {...},
            "attributes": {...},
            "details": "Additional product details",
            "likes_count": 10,
            "comments_count": 13,
            "ratings_count": 8,
            "average_rating": 8.5,
            "is_liked": false,
            "is_rated": true,
            "user_rating": 8.5,
            "facebook_share_url": "https://www.facebook.com/sharer/sharer.php?u=https%3A%2F%2Ftakshila.cloud%2Fcommunity%2F1",
            "comments": [
                {
                    "id": 1,
                    "user": {
                        "id": 2,
                        "name": "User Name",
                        "username": "jane_doe",
                        "avatar": "https://..."
                    },
                    "comment": "Great product!",
                    "rating": 8.5,
                    "created_at": "2024-01-02 10:00:00"
                },
                {
                    "id": 2,
                    "user": {
                        "id": 3,
                        "name": "Another User",
                        "username": "another_user",
                        "avatar": "https://..."
                    },
                    "comment": "Nice design!",
                    "rating": null,
                    "created_at": "2024-01-02 11:00:00"
                }
            ],
            "created_at": "2024-01-01 12:00:00"
        }
    }
}</pre>
                        </div>
                    </div>

                    <div class="mt-4 p-4 bg-blue-900/30 rounded border border-blue-700">
                        <p class="text-blue-300 text-sm font-medium mb-2">📝 Notes:</p>
                        <ul class="text-blue-200 text-sm list-disc list-inside space-y-1">
                            <li>The <code class="bg-gray-800 px-1 py-0.5 rounded">facebook_share_url</code> field contains a pre-formatted Facebook share URL</li>
                            <li>Use this URL to open Facebook's share dialog for the product</li>
                            <li>The share URL points to the product's meta tags API endpoint: <code class="bg-gray-800 px-1 py-0.5 rounded">/api/v1/product/{id}/share-meta</code></li>
                            <li>Facebook crawls this endpoint and receives HTML with Open Graph meta tags (og:title, og:description, og:image)</li>
                            <li>Example usage: <code class="bg-gray-800 px-1 py-0.5 rounded">window.open(product.facebook_share_url, '_blank')</code></li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Product Share Meta Tags -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('product-share-meta')">
                    <div class="flex items-center">
                        <span class="bg-blue-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">GET</span>
                        <h3 class="text-xl font-medium text-white">/api/v1/product/{id}/share-meta</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="product-share-meta-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="product-share-meta-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Returns HTML page with Open Graph meta tags for Facebook sharing. This
                        endpoint is used by Facebook's crawler when a product is shared. The HTML includes all necessary
                        meta tags (og:title, og:description, og:image, etc.) for proper link previews.
                    </p>
                    <p class="text-green-400 text-sm mb-4">Public endpoint - No authentication required</p>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">URL Parameters:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">id - Product ID (required)</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Success Response (HTML):</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">&lt;!doctype html&gt;
&lt;html lang="en"&gt;
&lt;head&gt;
    &lt;meta charset="utf-8"&gt;
    &lt;title&gt;Product Name | Takshila&lt;/title&gt;
    &lt;meta property="og:title" content="Product Name"&gt;
    &lt;meta property="og:description" content="Product description"&gt;
    &lt;meta property="og:image" content="https://...product-image.jpg"&gt;
    &lt;meta property="og:url" content="https://api.takshila.cloud/api/v1/product/1/share-meta"&gt;
    &lt;meta property="og:type" content="website"&gt;
    &lt;meta property="og:site_name" content="Takshila"&gt;
    &lt;meta name="twitter:card" content="summary_large_image"&gt;
    &lt;meta name="twitter:title" content="Product Name"&gt;
    &lt;meta name="twitter:description" content="Product description"&gt;
    &lt;meta name="twitter:image" content="https://...product-image.jpg"&gt;
    &lt;link rel="canonical" href="https://api.takshila.cloud/api/v1/product/1/share-meta"&gt;
&lt;/head&gt;
&lt;body&gt;
    &lt;p&gt;Sharing &lt;strong&gt;Product Name&lt;/strong&gt; from Takshila.&lt;/p&gt;
&lt;/body&gt;
&lt;/html&gt;</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Error Response (404 Not Found):</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">&lt;!doctype html&gt;
&lt;html&gt;
&lt;head&gt;
    &lt;meta charset="utf-8"&gt;
    &lt;title&gt;Product not found&lt;/title&gt;
&lt;/head&gt;
&lt;body&gt;
    &lt;h1&gt;Product not found&lt;/h1&gt;
&lt;/body&gt;
&lt;/html&gt;</pre>
                        </div>
                    </div>

                    <div class="mt-4 p-4 bg-blue-900/30 rounded border border-blue-700">
                        <p class="text-blue-300 text-sm font-medium mb-2">📝 Notes:</p>
                        <ul class="text-blue-200 text-sm list-disc list-inside space-y-1">
                            <li>This endpoint is designed for Facebook's crawler and other social media platforms</li>
                            <li>Returns HTML with proper Content-Type header: <code class="bg-gray-800 px-1 py-0.5 rounded">text/html; charset=UTF-8</code></li>
                            <li>Includes Open Graph (og:*) and Twitter Card meta tags for rich link previews</li>
                            <li>The <code class="bg-gray-800 px-1 py-0.5 rounded">facebook_share_url</code> in product responses points to this endpoint</li>
                            <li>When users share a product on Facebook, Facebook crawls this URL to fetch meta tags</li>
                            <li>No website page URL is used - all sharing goes through this API endpoint</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Product Engagement (Like, Comment, Rating) -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('product-engage')">
                    <div class="flex items-center">
                        <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">POST</span>
                        <h3 class="text-xl font-medium text-white">/api/product/{id}/engage</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="product-engage-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="product-engage-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Unified endpoint for product engagement. Supports three types:
                        <strong>like</strong>, <strong>comment</strong>, and <strong>rating</strong>.
                        Like, comment, and rating are separate entities - customers can submit them independently.
                    </p>
                    <p class="text-yellow-400 text-sm mb-4">Requires: Bearer Token (auth:sanctum)</p>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">URL Parameters:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">id - Product ID (required)</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Request Body:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "type": "like|comment|rating (required)",
    "status": "boolean|integer (required if type is 'like', accepts: true/false or 1/0)",
    "comment": "string (required if type is 'comment', optional if type is 'rating', max:1000)",
    "rating": "numeric (required if type is 'rating', min:0, max:10, decimal allowed)"
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">1. Like Product (type: "like"):</h4>
                        <div class="bg-gray-900 rounded p-4 mb-4">
                            <pre class="text-sm">Request (Like - status: 1 or true):
{
    "type": "like",
    "status": 1
}

Request (Unlike - status: 0 or false):
{
    "type": "like",
    "status": 0
}

Success Response (Liked):
{
    "success": true,
    "message": "Product liked successfully",
    "data": {
        "type": "like",
        "liked": true,
        "likes_count": 11
    }
}

Success Response (Unliked):
{
    "success": true,
    "message": "Product unliked successfully",
    "data": {
        "type": "like",
        "liked": false,
        "likes_count": 10
    }
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">2. Add Comment (type: "comment"):</h4>
                        <div class="bg-gray-900 rounded p-4 mb-4">
                            <pre class="text-sm">Request:
{
    "type": "comment",
    "comment": "This is a great product!"
}

Success Response:
{
    "success": true,
    "message": "Comment added successfully",
    "data": {
        "type": "comment",
        "comment": {
            "id": 1,
            "user": {
                "id": 2,
                "name": "User Name",
                "username": "johndoe",
                "avatar": "https://..."
            },
            "comment": "This is a great product!",
            "created_at": "2024-01-02 10:00:00"
        },
        "comments_count": 5
    }
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">3. Add Rating (type: "rating"):</h4>
                        <div class="bg-gray-900 rounded p-4 mb-4">
                            <pre class="text-sm">Request (rating only):
{
    "type": "rating",
    "rating": 8.5
}

Request (rating with optional comment):
{
    "type": "rating",
    "rating": 9.0,
    "comment": "Excellent quality!"
}

Success Response:
{
    "success": true,
    "message": "Rating submitted successfully",
    "data": {
        "type": "rating",
        "review": {
            "id": 1,
            "user": {
                "id": 2,
                "name": "User Name",
                "username": "johndoe",
                "avatar": "https://..."
            },
            "comment": "Excellent quality!",
            "rating": 9.0,
            "created_at": "2024-01-02 10:00:00"
        },
        "ratings_count": 10,
        "average_rating": 8.75
    }
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Error Response:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": false,
    "message": "Validation failed",
    "errors": {
        "type": ["Engagement type is required"],
        "status": ["Status is required for like type"],
        "rating": ["Rating must be at least 0"]
    }
}</pre>
                        </div>
                    </div>

                    <div class="mt-4 p-4 bg-blue-900/30 rounded border border-blue-700">
                        <p class="text-sm"><strong>Important Notes:</strong></p>
                        <ul class="text-sm list-disc list-inside mt-2 space-y-1">
                            <li>For <strong>like</strong> type, <code class="bg-gray-800 px-1 py-0.5 rounded">status</code> field is <strong>required</strong>:
                                <ul class="list-disc list-inside ml-4 mt-1 space-y-1">
                                    <li><code class="bg-gray-800 px-1 py-0.5 rounded">status: 1</code> or <code class="bg-gray-800 px-1 py-0.5 rounded">status: true</code> - Likes the product</li>
                                    <li><code class="bg-gray-800 px-1 py-0.5 rounded">status: 0</code> or <code class="bg-gray-800 px-1 py-0.5 rounded">status: false</code> - Unlikes the product</li>
                                </ul>
                            </li>
                            <li>Rating scale is <strong>0.0 to 10.0</strong> (decimal values allowed, e.g., 8.5, 9.0)
                            </li>
                            <li>Comment and rating are <strong>separate entities</strong> - you can submit them
                                independently</li>
                            <li>Rating can be submitted with or without a comment</li>
                            <li>Comment can be submitted without a rating</li>
                            <li>One rating per user per product (updates existing if resubmitted)</li>
                            <li>Multiple comments per user per product are allowed</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Get Product Engagements -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('product-engagements')">
                    <div class="flex items-center">
                        <span class="bg-blue-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">GET</span>
                        <h3 class="text-xl font-medium text-white">/api/product/{id}/engagements</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="product-engagements-icon"
                        fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="product-engagements-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Get all engagements (likes, comments, ratings) for a product</p>
                    <p class="text-green-400 text-sm mb-4">Public endpoint - No authentication required (is_liked
                        will be false if not authenticated)</p>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">URL Parameters:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">id - Product ID (required)</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Success Response:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "data": {
        "likes": {
            "count": 10,
            "is_liked": false,
            "list": [
                {
                    "id": 1,
                    "user": {
                        "id": 2,
                        "name": "User Name",
                        "username": "johndoe",
                        "avatar": "https://..."
                    },
                    "created_at": "2024-01-02 10:00:00"
                }
            ]
        },
        "comments": {
            "count": 5,
            "list": [
                {
                    "id": 2,
                    "user": {
                        "id": 3,
                        "name": "Commenter Name",
                        "username": "commenter_handle",
                        "avatar": "https://..."
                    },
                    "comment": "This is a comment",
                    "created_at": "2024-01-02 11:00:00"
                }
            ]
        },
        "ratings": {
            "count": 8,
            "average": 8.75,
            "list": [
                {
                    "id": 3,
                    "user": {
                        "id": 4,
                        "name": "Reviewer Name",
                        "username": "reviewer_handle",
                        "avatar": "https://..."
                    },
                    "comment": "Great product!",
                    "rating": 9.0,
                    "created_at": "2024-01-02 12:00:00"
                }
            ]
        }
    }
}</pre>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Upload Product -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('product-upload')">
                    <div class="flex items-center">
                        <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">POST</span>
                        <h3 class="text-xl font-medium text-white">/api/product/upload</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="product-upload-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="product-upload-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Upload an existing product (must own the product)</p>
                    <p class="text-yellow-400 text-sm mb-4">Requires: Bearer Token</p>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Request Body:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "product_id": "integer (required, must exist)",
    "name": "string (optional, max:255)"
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Success Response:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "message": "Product uploaded successfully",
    "data": {
        "product": {
            "id": 1,
            "name": "Product Name",
            "is_community_uploaded": true
        }
    }
}</pre>
                        </div>
                    </div>

                    <div class="mt-4 p-4 bg-red-900/30 rounded border border-red-700">
                        <p class="text-red-300 text-sm font-medium mb-2">⚠️ Note:</p>
                        <p class="text-red-200 text-sm">You can only upload products that you own. The product must
                            have a valid name (not empty).</p>
                    </div>
                </div>
            </div>

            <!-- Remove Product -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('product-remove')">
                    <div class="flex items-center">
                        <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">POST</span>
                        <h3 class="text-xl font-medium text-white">/api/product/{id}/remove</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="product-remove-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="product-remove-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Remove a product (must own the product)</p>
                    <p class="text-yellow-400 text-sm mb-4">Requires: Bearer Token</p>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Success Response:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "message": "Product removed successfully",
    "data": {
        "product": {
            "id": 1,
            "name": "Product Name",
            "is_community_uploaded": false
        }
    }
}</pre>
                        </div>
                    </div>

                    <div class="mt-4 p-4 bg-red-900/30 rounded border border-red-700">
                        <p class="text-red-300 text-sm font-medium mb-2">⚠️ Note:</p>
                        <p class="text-red-200 text-sm">You can only remove products that you own.</p>
                    </div>
                </div>
            </div>

            <!-- Delete Product -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('product-delete')">
                    <div class="flex items-center">
                        <span class="bg-red-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">DELETE</span>
                        <h3 class="text-xl font-medium text-white">/api/product/{id}</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="product-delete-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="product-delete-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Permanently delete a product and all its associated images. This action
                        cannot be undone.</p>
                    <p class="text-yellow-400 text-sm mb-4">Requires: Bearer Token (auth:sanctum)</p>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">URL Parameters:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">id - Product ID (required)</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Success Response:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "message": "Product deleted successfully",
    "data": {
        "product": {
            "id": 1,
            "name": "Product Name"
        }
    }
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Error Response (403 Forbidden):</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": false,
    "message": "You do not have permission to delete this product"
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Error Response (404 Not Found):</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": false,
    "message": "Product not found"
}</pre>
                        </div>
                    </div>

                    <div class="mt-4 p-4 bg-red-900/30 rounded border border-red-700">
                        <p class="text-red-300 text-sm font-medium mb-2">⚠️ Warning:</p>
                        <ul class="text-red-200 text-sm list-disc list-inside space-y-1">
                            <li>This action permanently deletes the product and all its associated images from storage</li>
                            <li>All related data (engagements, cart items, etc.) will be automatically deleted due to
                                cascade constraints</li>
                            <li>This action cannot be undone</li>
                            <li>You can only delete products that you own</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Post New Design -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('product-post-design')">
                    <div class="flex items-center">
                        <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">POST</span>
                        <h3 class="text-xl font-medium text-white">/api/product/post-design</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="product-post-design-icon"
                        fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="product-post-design-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Create a new product and upload it directly with images</p>
                    <p class="text-yellow-400 text-sm mb-4">Requires: Bearer Token | Content-Type: multipart/form-data
                    </p>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Request Body (multipart/form-data):</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">name: "string (required, max:255)"
description: "string (required)"
price: "numeric (required, min:0)"
images[]: "file (optional, image files, max:2048KB each)"
meta_data: "array (optional)"
is_community_uploaded: "boolean (optional, default: false)"</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Success Response:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "message": "Design posted successfully!",
    "data": {
        "product": {
            "id": 1,
            "name": "Product Name",
            "image": "https://...",
            "price": 1500.00,
            "is_community_uploaded": false,
            "created_at": "2024-01-01 12:00:00"
        }
    }
}</pre>
                        </div>
                    </div>

                    <div class="mt-4 p-4 bg-blue-900/30 rounded border border-blue-700">
                        <p class="text-blue-300 text-sm font-medium mb-2">📝 Note:</p>
                        <p class="text-blue-200 text-sm">Use multipart/form-data for file uploads. Images are stored
                            using S3 with local fallback. Supported formats: jpeg, png, jpg, gif (max 2MB each). The
                            <code class="bg-gray-800 px-1 py-0.5 rounded">is_community_uploaded</code> parameter
                            determines
                            if the product should be immediately visible in the community. Defaults to false if not
                            provided.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Update Product Details -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('product-update')">
                    <div class="flex items-center">
                        <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">POST</span>
                        <h3 class="text-xl font-medium text-white">/api/product/{id}/update</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="product-update-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="product-update-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Update product details including name, description, attributes (metal
                        type, stone type, ring size, etc.), and images. Price is automatically recalculated when
                        pricing-related attributes are updated. (must own the product)</p>
                    <p class="text-yellow-400 text-sm mb-4">Requires: Bearer Token</p>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">URL Parameters:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">id (required) - Product ID</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Request Body:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">// Basic Fields
{
    "name": "string (required, max:255)",
    "description": "string (optional, max:1000)"
}

// Jewelry Attributes (all optional, but conditional validation applies)
{
    "metalType": "string (optional, in:gold,silver)",
    "stoneType": "string (optional, in:diamond,moissanite)",
    "ringSize": "number (optional, min:3, max:13.5)",
    "totalCaratWeight": "number (optional, min:0). If centerStoneCarat + sideStoneCarat are provided, totalCaratWeight is derived.",
    "diamondShape": "string (optional)",
    "centerStoneCarat": "number (optional, min:0)",
    "sideStoneCarat": "number (optional, min:0)",
    "royalties": "number (optional, min:0)",
    
    // Gold-specific fields (required if metalType is gold)
    "goldKarat": "string (required_with:metalType=gold, in:10K,14K,18K)",
    "goldType": "string (required_with:metalType=gold, in:rose,yellow,white)",
    
    // Diamond-specific fields (required if stoneType is diamond)
    "quality": "string (required_with:stoneType=diamond, in:good,premium,excellent)"
}

// Images (optional, multipart/form-data)
images[] (array of image files, each max 2MB, formats: jpeg,png,jpg,gif)

// Image Management (optional)
{
    "delete_images": ["img_1234567890_1234567890.jpg", "img_0987654321_9876543210.png"],  // Array of file names to delete (use actual file names from the image URLs/paths)
    "replace_all_images": true  // Boolean: if true, replaces all existing images with new uploads
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Success Response:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "message": "Product updated successfully",
    "data": {
        "product": {
            "id": 1,
            "name": "Updated Product Name",
            "description": "Updated product description",
            "meta_data": {
                "metalType": "gold",
                "stoneType": "diamond",
                "ringSize": "7.5",
                "goldKarat": "18K",
                "goldType": "yellow",
                "quality": "premium",
                "centerStoneCarat": 1.5,
                "sideStoneCarat": 1.0,
                "totalCaratWeight": 2.5,
                "diamondShape": "round",
                "royalties": 100,
                "calculatedPrice": 2500.00,
                "commission": 125.00,
                "total": 2600.00
            },
            "images": {
                "image_1": "https://...",
                "image_2": "https://...",
                "image_3": "https://...",
                "image_4": "https://..."
            },
            "price": 2600.00,
            "updated_at": "2025-01-15 10:30:00"
        }
    }
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Error Response:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">// Validation Error (422)
{
    "success": false,
    "message": "Validation failed",
    "errors": {
        "name": ["The name field is required."],
        "goldKarat": ["Gold karat is required when metal type is gold."],
        "quality": ["Quality is required when stone type is diamond."]
    }
}

// Permission Denied (403)
{
    "success": false,
    "message": "You do not have permission to update this product"
}

// Product Not Found (404)
{
    "success": false,
    "message": "Product not found"
}</pre>
                        </div>
                    </div>

                    <div class="mt-4 p-4 bg-blue-900/30 rounded border border-blue-700">
                        <p class="text-blue-300 text-sm font-medium mb-2">📝 Notes:</p>
                        <ul class="text-blue-200 text-sm list-disc list-inside space-y-1">
                            <li>You can only update products that you own.</li>
                            <li>The <code class="bg-blue-800/50 px-1 rounded">name</code> field is required; all other
                                fields are optional.</li>
                            <li>When <code class="bg-blue-800/50 px-1 rounded">metalType</code> is <code
                                    class="bg-blue-800/50 px-1 rounded">gold</code>, <code
                                    class="bg-blue-800/50 px-1 rounded">goldKarat</code> and <code
                                    class="bg-blue-800/50 px-1 rounded">goldType</code> are required.</li>
                            <li>When <code class="bg-blue-800/50 px-1 rounded">stoneType</code> is <code
                                    class="bg-blue-800/50 px-1 rounded">diamond</code>, <code
                                    class="bg-blue-800/50 px-1 rounded">quality</code> is required.</li>
                            <li>Price is automatically recalculated when pricing-related attributes (ringSize,
                                metalType, stoneType, goldKarat, goldType, quality, totalCaratWeight) are updated.</li>
                            <li>Images can be uploaded as multipart/form-data. Each image must be max 2MB and in jpeg,
                                png, jpg, or gif format.</li>
                            <li>New images are appended to existing images by default. Use <code class="bg-blue-800/50 px-1 rounded">replace_all_images: true</code> to replace all existing images.</li>
                            <li>Use <code class="bg-blue-800/50 px-1 rounded">delete_images</code> array to delete specific images by their file names (e.g., ["img_1234567890_1234567890.jpg", "img_0987654321_9876543210.png"]).</li>
                            <li>Old image files are automatically deleted from storage when replaced or removed.</li>
                            <li>Image keys in the response follow the pattern: image_1, image_2, image_3, etc., but deletion uses file names.</li>
                        </ul>
                    </div>

                </div>
            </div>
        </div>

        <!-- My Activity API -->
        <div class="mb-12">
            <h2 class="text-2xl font-semibold text-white mb-6">My Activity API</h2>

            <!-- Get My Activity (All Products) -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('my-activity')">
                    <div class="flex items-center">
                        <span class="bg-blue-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">GET</span>
                        <h3 class="text-xl font-medium text-white">/api/my-activity</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="my-activity-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="my-activity-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Get all products belonging to the authenticated user. This endpoint
                        returns a paginated list of all active products created by the logged-in user.</p>
                    <p class="text-yellow-400 text-sm mb-4">🔒 Protected endpoint - Authentication required</p>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Query Parameters:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">per_page (optional, default: 12) - Number of products per page
page (optional, default: 1) - Page number</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Headers:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">Authorization: Bearer {access_token}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Success Response:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "data": {
        "products": [
            {
                "id": 1,
                "name": "Product Name",
                "description": "Product description",
                "image": "https://...",
                "images": ["https://..."],
                "price": 1500.00,
                "meta_data": {...},
                "details": "Additional product details",
                "is_community_uploaded": true,
                "likes_count": 10,
                "comments_count": 13,
                "ratings_count": 8,
                "average_rating": 8.5,
                "is_liked": false,
                "is_rated": false,
                "user_rating": null,
                "created_at": "2024-01-01 12:00:00"
            }
        ],
        "pagination": {
            "current_page": 1,
            "last_page": 3,
            "per_page": 12,
            "total": 25,
            "from": 1,
            "to": 12
        }
    }
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Error Response:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": false,
    "message": "Failed to fetch my activity",
    "error": "Error details"
}</pre>
                        </div>
                    </div>

                    <div class="mt-4 p-4 bg-blue-900/30 rounded border border-blue-700">
                        <p class="text-blue-300 text-sm font-medium mb-2">📝 Notes:</p>
                        <ul class="text-blue-200 text-sm list-disc list-inside space-y-1">
                            <li>Only returns active products belonging to the authenticated user</li>
                            <li>The <code class="bg-gray-800 px-1 py-0.5 rounded">is_community_uploaded</code> boolean
                                in each product indicates if it's in the community</li>
                            <li>Product prices are calculated dynamically using current rates</li>
                            <li>Image URLs are returned as full URLs (S3 or local with base path)</li>
                        </ul>
                    </div>

                </div>
            </div>
        </div>

        <!-- Onboarding API -->
        <div class="mb-12">
            <h2 class="text-2xl font-semibold text-white mb-6">Onboarding API</h2>
            <p class="text-gray-400 mb-6">All onboarding endpoints require authentication via Laravel Sanctum. Base URL: <code class="bg-gray-800 px-2 py-1 rounded">/api/v1/onboarding</code></p>

            <!-- Get Onboarding Status -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('onboarding-status')">
                    <div class="flex items-center">
                        <span class="bg-blue-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">GET</span>
                        <h3 class="text-xl font-medium text-white">/api/v1/onboarding/status</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="onboarding-status-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="onboarding-status-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Get the current onboarding status and progress for the authenticated user.</p>
                    <p class="text-yellow-400 text-sm mb-4">🔒 Protected endpoint - Authentication required</p>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Headers:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">Authorization: Bearer {access_token}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Success Response:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "data": {
        "is_onboarded": false,
        "onboarding_completed_at": null,
        "has_selections": true,
        "selections_count": 5
    }
}</pre>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Get Products for Selection -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('onboarding-products')">
                    <div class="flex items-center">
                        <span class="bg-blue-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">GET</span>
                        <h3 class="text-xl font-medium text-white">/api/v1/onboarding/products</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="onboarding-products-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="onboarding-products-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Get a paginated list of products for the user to select from during onboarding.</p>
                    <p class="text-yellow-400 text-sm mb-4">🔒 Protected endpoint - Authentication required</p>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Query Parameters:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">per_page (optional, default: 12) - Number of products per page
page (optional, default: 1) - Page number</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Headers:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">Authorization: Bearer {access_token}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Success Response:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "data": [
        {
            "id": 1,
            "name": "Product Name",
            "user_name": "Creator Name",
            "description": "Product description",
            "image": "https://...",
            "price": "99.99",
            "tags": [
                {
                    "id": 1,
                    "name": "Modern",
                    "slug": "modern",
                    "category": "Style"
                }
            ],
            "likes_count": 10,
            "average_rating": 4.5,
            "created_at": "2026-02-02 14:00:00"
        }
    ],
    "pagination": {
        "current_page": 1,
        "last_page": 5,
        "per_page": 12,
        "total": 60
    }
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Error Response:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": false,
    "message": "User already onboarded"
}</pre>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Save Product Selections -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('onboarding-selections-save')">
                    <div class="flex items-center">
                        <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">POST</span>
                        <h3 class="text-xl font-medium text-white">/api/v1/onboarding/selections</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="onboarding-selections-save-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="onboarding-selections-save-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Save user's product selections. The order of product IDs matters - earlier selections have higher weight.</p>
                    <p class="text-yellow-400 text-sm mb-4">🔒 Protected endpoint - Authentication required</p>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Request Body:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "product_ids": [1, 2, 3, 4, 5]
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Validation:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">product_ids (required, array)
product_ids.* (required, exists:products,id)</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Headers:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">Authorization: Bearer {access_token}
Content-Type: application/json</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Success Response:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "message": "Selections saved successfully",
    "count": 5
}</pre>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Get Current Selections -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('onboarding-selections-get')">
                    <div class="flex items-center">
                        <span class="bg-blue-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">GET</span>
                        <h3 class="text-xl font-medium text-white">/api/v1/onboarding/selections</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="onboarding-selections-get-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="onboarding-selections-get-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Get the user's current product selections.</p>
                    <p class="text-yellow-400 text-sm mb-4">🔒 Protected endpoint - Authentication required</p>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Success Response:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "data": [
        {
            "id": 1,
            "name": "Product Name",
            "image": "https://...",
            "selection_order": 1
        }
    ],
    "count": 5
}</pre>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Get Available Tags -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('onboarding-tags-get')">
                    <div class="flex items-center">
                        <span class="bg-blue-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">GET</span>
                        <h3 class="text-xl font-medium text-white">/api/v1/onboarding/tags</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="onboarding-tags-get-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="onboarding-tags-get-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Get all available tags grouped by category.</p>
                    <p class="text-yellow-400 text-sm mb-4">🔒 Protected endpoint - Authentication required</p>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Success Response:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "data": [
        {
            "category": "Style",
            "tags": [
                {
                    "id": 1,
                    "name": "Modern",
                    "slug": "modern",
                    "category": "Style"
                }
            ]
        }
    ],
    "total": 50
}</pre>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Save Tag Selections -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('onboarding-tags-save')">
                    <div class="flex items-center">
                        <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">POST</span>
                        <h3 class="text-xl font-medium text-white">/api/v1/onboarding/tags</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="onboarding-tags-save-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="onboarding-tags-save-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Save user's direct tag selections. Direct tag selections get higher weight than tags derived from products.</p>
                    <p class="text-yellow-400 text-sm mb-4">🔒 Protected endpoint - Authentication required</p>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Request Body:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "tag_ids": [1, 2, 3, 4]
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Validation:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">tag_ids (required, array)
tag_ids.* (required, exists:tags,id)</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Success Response:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "message": "Tag selections saved successfully",
    "count": 4
}</pre>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Get Selected Tags -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('onboarding-selected-tags')">
                    <div class="flex items-center">
                        <span class="bg-blue-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">GET</span>
                        <h3 class="text-xl font-medium text-white">/api/v1/onboarding/selected-tags</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="onboarding-selected-tags-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="onboarding-selected-tags-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Get user's selected tags with their weights. This returns tags from the user_tags table (created after onboarding completion).</p>
                    <p class="text-yellow-400 text-sm mb-4">🔒 Protected endpoint - Authentication required</p>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Success Response:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "data": [
        {
            "id": 1,
            "name": "Modern",
            "slug": "modern",
            "category": "Style",
            "weight": 85.5
        }
    ],
    "count": 10
}</pre>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Complete Onboarding -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('onboarding-complete')">
                    <div class="flex items-center">
                        <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">POST</span>
                        <h3 class="text-xl font-medium text-white">/api/v1/onboarding/complete</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="onboarding-complete-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="onboarding-complete-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Complete the onboarding process. Processes selections, creates user tags, and marks user as onboarded.</p>
                    <p class="text-yellow-400 text-sm mb-4">🔒 Protected endpoint - Authentication required</p>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Request Body:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "tag_ids": [1, 2, 3]  // Optional: additional direct tag selections
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Success Response:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "message": "Onboarding completed successfully",
    "tags_created": 15,
    "products_selected": 5,
    "tags_selected": 3
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Error Response:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": false,
    "message": "No selections found. Please select some products or tags first."
}</pre>
                        </div>
                    </div>

                    <div class="mt-4 p-4 bg-blue-900/30 rounded border border-blue-700">
                        <p class="text-blue-300 text-sm font-medium mb-2">📝 Notes:</p>
                        <ul class="text-blue-200 text-sm list-disc list-inside space-y-1">
                            <li>User must have at least some product selections OR tag selections</li>
                            <li>Tag weights are calculated based on selection order (earlier selections have higher weight)</li>
                            <li>Direct tag selections get higher weight than product-derived tags</li>
                            <li>After completion, user cannot access onboarding endpoints (except status)</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- Wishlist API -->
        <div class="mb-12">
            <h2 class="text-2xl font-semibold text-white mb-6">Wishlist API</h2>

            <!-- Add Product to Wishlist -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('wishlist-add')">
                    <div class="flex items-center">
                        <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">POST</span>
                        <h3 class="text-xl font-medium text-white">/api/wishlist/add</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="wishlist-add-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="wishlist-add-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Add a product to the authenticated user's wishlist. Supports optional
                        customization parameters for price calculation. If a product already exists in the wishlist, it
                        will be
                        replaced with the new specifications.</p>
                    <p class="text-yellow-400 text-sm mb-4">🔒 Protected endpoint - Authentication required</p>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Headers:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">Authorization: Bearer {access_token}
Content-Type: application/json</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Request Body:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "product_id": "integer (required) - Product ID",
    "quantity": "integer (optional, default:1, min:1, max:10)",
    "metalType": "string (optional, in:gold,silver)",
    "stoneType": "string (optional, in:diamond,moissanite)",
    "goldType": "string (optional, in:rose,yellow,white) - Required if metalType=gold",
    "goldKarat": "string (optional, in:10K,14K,18K) - Required if metalType=gold",
    "ringSize": "numeric (optional, min:3, max:13.5)",
    "quality": "string (optional, in:good,premium,excellent) - Required if stoneType=diamond",
    "diamondShape": "string (optional)",
    "centerStoneCarat": "numeric (optional, min:0)",
    "totalCaratWeight": "numeric (optional, min:0)"
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Success Response (201):</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "message": "Product added to wishlist successfully",
    "data": {
        "cart_item": {
            "id": 456,
            "product_id": 123,
            "quantity": 1,
            "amount": 2500.00,
            "status": "active",
            "product_options": {
                "metalType": "gold",
                "stoneType": "diamond",
                "goldType": "rose",
                "goldKarat": "18K",
                "ringSize": "7.5",
                "quality": "premium",
                "totalCaratWeight": 2.0,
                "calculatedPrice": 2500.00,
                "commission": 87.50,
                "qualityCost": 1300.00,
                "metalCost": 503.28,
                "workingChargesCost": 120.00,
                "diamondSettingCost": 150.00,
                "certificationCost": 200.00,
                "shipmentCost": 400.00
            },
            "created_at": "2024-01-15 10:30:00"
        },
        "product": {
            "id": 123,
            "name": "Rose Gold Ring",
            "image": "https://...",
            "price": 2500.00
        }
    }
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Error Response:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">// Validation Error (422)
{
    "success": false,
    "message": "Validation failed",
    "errors": {
        "product_id": ["The product id field is required."]
    }
}

// Product Not Found (404)
{
    "success": false,
    "message": "Product not found"
}

// Product Not Available (404)
{
    "success": false,
    "message": "Product is not available"
}</pre>
                        </div>
                    </div>

                    <div class="mt-4 p-4 bg-blue-900/30 rounded border border-blue-700">
                        <p class="text-blue-300 text-sm font-medium mb-2">📝 Notes:</p>
                        <ul class="text-blue-200 text-sm list-disc list-inside space-y-1">
                            <li>Only <code class="bg-gray-800 px-1 py-0.5 rounded">product_id</code> is required. All
                                other fields are optional</li>
                            <li><strong>Metal Type:</strong> Choose between <code
                                    class="bg-gray-800 px-1 py-0.5 rounded">gold</code> or <code
                                    class="bg-gray-800 px-1 py-0.5 rounded">silver</code></li>
                            <li><strong>Stone Type:</strong> Choose between <code
                                    class="bg-gray-800 px-1 py-0.5 rounded">diamond</code> or <code
                                    class="bg-gray-800 px-1 py-0.5 rounded">moissanite</code></li>
                            <li><strong>Gold Fields:</strong> <code
                                    class="bg-gray-800 px-1 py-0.5 rounded">goldKarat</code> and <code
                                    class="bg-gray-800 px-1 py-0.5 rounded">goldType</code> should be provided when
                                <code class="bg-gray-800 px-1 py-0.5 rounded">metalType=gold</code>
                            </li>
                            <li><strong>Quality:</strong> Should be provided when <code
                                    class="bg-gray-800 px-1 py-0.5 rounded">stoneType=diamond</code>. Not required for
                                moissanite</li>
                            <li>If customization parameters are provided, price is recalculated using <code
                                    class="bg-gray-800 px-1 py-0.5 rounded">JewelryCalculationService</code></li>
                            <li>If no customization is provided, product's existing meta_data is used (must include
                                metalType and stoneType)</li>
                            <li>Only one active wishlist item per product per user (adding again replaces existing item)
                            </li>
                            <li>Product must be active and have a valid name</li>
                        </ul>
                    </div>

                </div>
            </div>

            <!-- Get Wishlist Items -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('wishlist-get')">
                    <div class="flex items-center">
                        <span class="bg-blue-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">GET</span>
                        <h3 class="text-xl font-medium text-white">/api/wishlist</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="wishlist-get-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="wishlist-get-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Get all active wishlist items for the authenticated user. Returns a
                        list of
                        wishlist items with full product details and a summary with total items and total amount.</p>
                    <p class="text-yellow-400 text-sm mb-4">🔒 Protected endpoint - Authentication required</p>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Headers:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">Authorization: Bearer {access_token}
Content-Type: application/json</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Success Response:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "data": {
        "wishlist_items": [
            {
                "id": 456,
                "product_id": 123,
                "quantity": 1,
                "amount": 2500.00,
                "status": "active",
                "product_options": {
                    "metalType": "gold",
                    "stoneType": "diamond",
                    "goldType": "rose",
                    "goldKarat": "18K",
                    "ringSize": "7.5",
                    "quality": "premium",
                    "totalCaratWeight": 2.0,
                    "calculatedPrice": 2500.00,
                    "commission": 87.50
                },
                "created_at": "2024-01-15 10:30:00",
                "updated_at": "2024-01-15 10:30:00",
                "product": {
                    "id": 123,
                    "name": "Rose Gold Ring",
                    "description": "Beautiful rose gold ring",
                    "image": "https://...",
                    "images": ["https://..."],
                    "price": 2500.00,
                    "is_community_uploaded": true
                }
            }
        ],
        "summary": {
            "total_items": 2,
            "total_amount": 4300.00,
            "currency": "USD"
        }
    }
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Empty Wishlist Response:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "data": {
        "wishlist_items": [],
        "summary": {
            "total_items": 0,
            "total_amount": 0.00,
            "currency": "USD"
        }
    }
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Error Response:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">// Unauthorized (401)
{
    "message": "Unauthenticated."
}

// Server Error (500)
{
    "success": false,
    "message": "Failed to fetch wishlist items",
    "error": "Error details"
}</pre>
                        </div>
                    </div>

                    <div class="mt-4 p-4 bg-blue-900/30 rounded border border-blue-700">
                        <p class="text-blue-300 text-sm font-medium mb-2">📝 Notes:</p>
                        <ul class="text-blue-200 text-sm list-disc list-inside space-y-1">
                            <li>Only returns active wishlist items (status = 'active')</li>
                            <li>Wishlist items are sorted by most recent first</li>
                            <li>Wishlist items with deleted products are automatically filtered out and removed</li>
                            <li>Product images are returned as full URLs (S3 or local with base path)</li>
                            <li>Summary includes total count of items and total amount in USD</li>
                        </ul>
                    </div>

                </div>
            </div>
        </div>

        <!-- Calculation API -->
        <div class="mb-12">
            <h2 class="text-2xl font-semibold text-white mb-6">Calculation API</h2>

            <!-- Calculate Price -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('calculate-price')">
                    <div class="flex items-center">
                        <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">POST</span>
                        <h3 class="text-xl font-medium text-white">/api/calculate/price</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="calculate-price-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="calculate-price-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Calculate jewelry price based on metal type, stone type, materials,
                        weights, and quality</p>
                    <p class="text-green-400 text-sm mb-4">Public endpoint - No authentication required</p>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Request Body:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "ringSize": "numeric (required, min:3, max:13.5)",
    "metalType": "string (required, in:gold,silver)",
    "stoneType": "string (required, in:diamond,moissanite)",
    "centerStoneCarat": "numeric (optional, min:0)",
    "sideStoneCarat": "numeric (optional, min:0)",
    "totalCaratWeight": "numeric (required, min:0). If centerStoneCarat + sideStoneCarat are provided, totalCaratWeight is derived.",
    "goldKarat": "string (required if metalType=gold, in:10K,14K,18K)",
    "goldType": "string (required if metalType=gold, in:rose,yellow,white)",
    "quality": "string (required if stoneType=diamond, optional if moissanite, in:good,premium,excellent)",
    "royalties": "numeric (optional, min:0)"
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Example Requests:</h4>
                        <div class="bg-gray-900 rounded p-4 mb-3">
                            <p class="text-yellow-400 text-sm mb-2 font-medium">Gold + Diamond:</p>
                            <pre class="text-sm">{
    "ringSize": 7.0,
    "metalType": "gold",
    "stoneType": "diamond",
    "goldKarat": "14K",
    "goldType": "yellow",
    "centerStoneCarat": 1.0,
    "sideStoneCarat": 0.5,
    "totalCaratWeight": 1.5,
    "quality": "good"
}</pre>
                        </div>
                        <div class="bg-gray-900 rounded p-4 mb-3">
                            <p class="text-yellow-400 text-sm mb-2 font-medium">Gold + Moissanite:</p>
                            <pre class="text-sm">{
    "ringSize": 7.5,
    "metalType": "gold",
    "stoneType": "moissanite",
    "goldKarat": "18K",
    "goldType": "white",
    "centerStoneCarat": 1.0,
    "sideStoneCarat": 1.0,
    "totalCaratWeight": 2.0
}</pre>
                        </div>
                        <div class="bg-gray-900 rounded p-4 mb-3">
                            <p class="text-yellow-400 text-sm mb-2 font-medium">Silver + Diamond:</p>
                            <pre class="text-sm">{
    "ringSize": 8.0,
    "metalType": "silver",
    "stoneType": "diamond",
    "totalCaratWeight": 1.0,
    "quality": "premium"
}</pre>
                        </div>
                        <div class="bg-gray-900 rounded p-4">
                            <p class="text-yellow-400 text-sm mb-2 font-medium">Silver + Moissanite:</p>
                            <pre class="text-sm">{
    "ringSize": 6.5,
    "metalType": "silver",
    "stoneType": "moissanite",
    "totalCaratWeight": 1.5
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Success Response:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "message": "success",
    "data": {
        "totalPrice": 1500.00,
        "totalPriceWithRoyalties": 1600.00,
        "royalties": 100.00,
        "commission": 52.50,
        "platformFee": 412.50,
        "breakdown": {
            "goldWeight": 5.2,
            "qualityCost": 800.00,
            "metalCost": 400.00,
            "rodiumCost": 150.00,
            "workingChargesCost": 78.00,
            "diamondSettingCost": 150.00,
            "certificationCost": 200.00,
            "shipmentCost": 400.00,
            "baseSubtotal": 1578.00,
            "markupAmount": 473.40,
            "baseTotalPrice": 2051.40
        },
        "quality": {
            "name": "premium",
            "price": 650.00
        }
    }
}</pre>
                        </div>
                    </div>

                    <div class="mt-4 p-4 bg-blue-900/30 rounded border border-blue-700">
                        <p class="text-blue-300 text-sm font-medium mb-2">📝 Notes:</p>
                        <ul class="text-blue-200 text-sm list-disc list-inside space-y-1">
                            <li><strong>Metal Type:</strong> Choose between <code
                                    class="bg-gray-800 px-1 py-0.5 rounded">gold</code> or <code
                                    class="bg-gray-800 px-1 py-0.5 rounded">silver</code></li>
                            <li><strong>Stone Type:</strong> Choose between <code
                                    class="bg-gray-800 px-1 py-0.5 rounded">diamond</code> or <code
                                    class="bg-gray-800 px-1 py-0.5 rounded">moissanite</code></li>
                            <li><strong>Gold Fields:</strong> <code
                                    class="bg-gray-800 px-1 py-0.5 rounded">goldKarat</code> and <code
                                    class="bg-gray-800 px-1 py-0.5 rounded">goldType</code> are required only when
                                <code class="bg-gray-800 px-1 py-0.5 rounded">metalType=gold</code>
                            </li>
                            <li><strong>Quality:</strong> Required only when <code
                                    class="bg-gray-800 px-1 py-0.5 rounded">stoneType=diamond</code>. Not used for
                                moissanite.</li>
                            <li>Calculation includes metal cost, stone/quality cost, working charges, rodium, setting,
                                certification, shipment, markup, and commission. Markup and commission percentages are configured in Pricing Settings. Commission is a percent of piece cost only (not markup, certification, or shipment).</li>
                            <li>Royalties are added to the total price if provided</li>
                            <li>Silver uses different pricing structure: metalSilver ($2/gram), workingChargesSilver
                                ($5/gram), rodiumSilver ($40 fixed)</li>
                            <li>Moissanite uses: moissanite ($24/carat), stoneSettingMoissanite ($20 fixed),
                                shipmentSilverMoissanite ($50 fixed), certificationMoissanite ($0)</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- Image Generation API -->
        <div class="mb-12">
            <h2 class="text-2xl font-semibold text-white mb-6">Image Generation API</h2>

            <!-- List AI model credentials -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('generate-ai-models')">
                    <div class="flex items-center">
                        <span class="bg-blue-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">GET</span>
                        <h3 class="text-xl font-medium text-white">/api/v1/generate/ai-models</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="generate-ai-models-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="generate-ai-models-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">List active AI image credentials (OpenAI, Gemini, Flux, etc.) for the
                        design-studio model picker. No secrets are returned.</p>
                    <p class="text-yellow-400 text-sm mb-4">Requires: Bearer Token</p>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Success Response:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "data": [
        {
            "id": 1,
            "name": "OpenAI — gpt-image-2 *"
        },
        {
            "id": 2,
            "name": "Gemini — gemini-3.1-flash-image-preview"
        },
        {
            "id": 3,
            "name": "Flux — flux-2-pro-preview"
        }
    ]
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Error Response:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": false,
    "message": "Could not load AI models"
}</pre>
                        </div>
                    </div>

                    <div class="mt-4 p-4 bg-blue-900/30 rounded border border-blue-700">
                        <p class="text-blue-300 text-sm font-medium mb-2">📝 Notes:</p>
                        <ul class="text-blue-200 text-sm list-disc list-inside space-y-1">
                            <li>Each item is a row from admin <strong>credentials</strong> with <code
                                    class="text-blue-100">type = ai_model</code> and <code
                                    class="text-blue-100">status = active</code>.</li>
                            <li><code class="text-blue-100">name</code> is a display label: provider label + model id from
                                stored config (not the credential’s internal name field).</li>
                            <li>The default model for generation is marked with a trailing <code
                                    class="text-blue-100">*</code> (same ordering: default first).</li>
                            <li>To generate with a specific model, send <code class="text-blue-100">credential_id</code>
                                (or <code class="text-blue-100">ai_model_id</code>) in the body of <code
                                    class="text-blue-100">POST /api/v1/generate/image</code>.</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Generate Image -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('generate-image')">
                    <div class="flex items-center">
                        <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">POST</span>
                        <h3 class="text-xl font-medium text-white">/api/v1/generate/image</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="generate-image-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="generate-image-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Generate an AI jewelry image from specifications. The backend uses
                        the default AI model credential unless you pass a specific credential id (see <code
                            class="text-gray-300">GET /api/v1/generate/ai-models</code>).</p>
                    <p class="text-yellow-400 text-sm mb-4">Requires: Bearer Token</p>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Request Body:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "metalType": "string (required, in:gold,silver)",
    "goldType": "string (required if metalType=gold, in:rose,yellow,white)",
    "goldKarat": "string (required if metalType=gold, in:10K,14K,18K)",
    "stoneType": "string (required, in:diamond,moissanite)",
    "diamondShape": "string (required)",
    "quality": "string (required if stoneType=diamond, in:moissanites,lab_diamond_premium,lab_diamond_excellent,good,premium,excellent)",
    "centerStoneCarat": "numeric (required, min:0)",
    "totalCaratWeight": "numeric (required, min:0)",
    "ringDesign": "string (optional)",
    "ringSize": "numeric (optional)",
    "price": "numeric (optional, min:0)",
    "commission": "numeric (optional, min:0)",
    "credential_id": "integer (optional) — id from GET /api/v1/generate/ai-models",
    "ai_model_id": "integer (optional) — alias of credential_id"
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Example Requests:</h4>
                        <div class="bg-gray-900 rounded p-4 mb-3">
                            <p class="text-yellow-400 text-sm mb-2 font-medium">Gold Ring with Diamond:</p>
                            <pre class="text-sm">{
    "metalType": "gold",
    "goldType": "rose",
    "goldKarat": "14K",
    "stoneType": "diamond",
    "diamondShape": "Round",
    "quality": "premium",
    "centerStoneCarat": 1.5,
    "totalCaratWeight": 2.0,
    "ringDesign": "Elegant vintage-inspired engagement ring with intricate filigree details on the band and a halo setting around the center stone",
    "ringSize": 7.0,
    "price": 2500.00,
    "commission": 250.00
}</pre>
                        </div>
                        <div class="bg-gray-900 rounded p-4">
                            <p class="text-yellow-400 text-sm mb-2 font-medium">Silver Ring with Moissanite (No quality
                                or gold fields needed):</p>
                            <pre class="text-sm">{
    "metalType": "silver",
    "stoneType": "moissanite",
    "diamondShape": "Princess",
    "centerStoneCarat": 1.0,
    "totalCaratWeight": 1.5,
    "ringDesign": "Modern minimalist design with clean lines and a solitaire setting, perfect for everyday wear",
    "ringSize": 6.5,
    "price": 800.00,
    "commission": 80.00
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Validation Rules:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">- totalCaratWeight must be >= centerStoneCarat
- All required fields must be provided
- metalType must be either 'gold' or 'silver'
- stoneType must be either 'diamond' or 'moissanite'
- goldType and goldKarat are ONLY required when metalType='gold'
- quality is ONLY required when stoneType='diamond'
- When metalType='silver', you can omit goldType and goldKarat
- When stoneType='moissanite', you can omit quality</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Success Response:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "message": "success",
    "data": {
        "product": {
            "id": 1,
            "name": "Product Name",
            "image": "https://...",
            "images": ["https://..."],
            "price": 1500.00,
            "meta_data": {
                "metalType": "gold",
                "goldType": "rose",
                "goldKarat": "14K",
                "stoneType": "diamond",
                "diamondShape": "Round",
                "quality": "premium",
                "centerStoneCarat": 1.5,
                "totalCaratWeight": 2.0,
                "ringDesign": "...",
                "price": 2500.00,
                "commission": 250.00
            },
            "is_community_uploaded": false,
            "created_at": "2024-01-01 12:00:00"
        },
        "prompt": "Create an image of a ring with physical attributes and design elements provided below:\n\nMetal: Rose 14K Gold\nStone Type: Diamond\nStone Shape: Round\nQuality: Premium\nCenter Stone Carat: 1.5 carats\n\nDesign Details:\n\nElegant vintage-inspired engagement ring...",
        "image_url": "https://..."
    }
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Error Response (Validation):</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": false,
    "message": "Total carat weight cannot be smaller than center stone carat weight",
    "errors": {
        "totalCaratWeight": ["Total carat weight must be greater than or equal to center stone carat weight"]
    }
}</pre>
                        </div>
                    </div>

                    <div class="mt-4 p-4 bg-blue-900/30 rounded border border-blue-700">
                        <p class="text-blue-300 text-sm font-medium mb-2">📝 Notes:</p>
                        <ul class="text-blue-200 text-sm list-disc list-inside space-y-1">
                            <li>The image provider and model come from admin AI credentials (OpenAI, Gemini, Flux, etc.),
                                not only DALL-E 3</li>
                            <li>Image generation may take 30-90 seconds</li>
                            <li>The generated product is automatically saved to the user's account</li>
                            <li>The prompt is automatically generated based on the provided specifications</li>
                            <li><strong>Conditional Fields:</strong> goldType and goldKarat are only required when
                                metalType='gold'</li>
                            <li><strong>Conditional Fields:</strong> quality is only required when stoneType='diamond'
                            </li>
                            <li>For silver rings with moissanite, you only need: metalType, stoneType, diamondShape,
                                centerStoneCarat, totalCaratWeight</li>
                            <li>When metalType is 'silver', the prompt will use "Sterling Silver" instead of gold
                                specifications</li>
                            <li>When stoneType is 'moissanite', the quality field is omitted from the prompt</li>
                            <li>All product attributes are stored in meta_data for future reference</li>
                        </ul>
                    </div>

                    <div class="mt-4 p-4 bg-yellow-900/30 rounded border border-yellow-700">
                        <p class="text-yellow-300 text-sm font-medium mb-2">⚠️ Important:</p>
                        <p class="text-yellow-200 text-sm">Total carat weight must be greater than or equal to center
                            stone carat weight. The system validates this before generating the image.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Blog API -->
        <div class="mb-12">
            <h2 class="text-2xl font-semibold text-white mb-6">Blog API</h2>

            <!-- Get All Blogs -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('blog-list')">
                    <div class="flex items-center">
                        <span class="bg-blue-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">GET</span>
                        <h3 class="text-xl font-medium text-white">/api/v1/blog</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="blog-list-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="blog-list-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Get a paginated list of published blogs, plus each topic and its latest published blog.</p>
                    <p class="text-green-400 text-sm mb-4">Public endpoint - No authentication required</p>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Query Parameters:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">per_page (optional, default: 10) - Number of blogs per page
page (optional, default: 1) - Page number</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Success Response:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "data": {
        "blogs": [
            {
                "id": 1,
                "title": "Blog Title",
                "author_name": "Jane Doe",
                "author_about": "Author bio",
                "author_image": "https://...",
                "meta_title": "Blog Title",
                "meta_description": "A short summary of the blog.",
                "canonical_url": "https://takshila.co/blogs/blog-title",
                "slug": "blog-title",
                "content": "Blog content here...",
                "left_cta_section": null,
                "sources": [],
                "citation_text": null,
                "thumbnail": "https://...",
                "published_at": "2024-01-01 12:00:00",
                "created_at": "2024-01-01 10:00:00",
                "topic": {
                    "id": 4,
                    "title": "Learning",
                    "slug": "learning"
                }
            }
        ],
        "topics": [
            {
                "id": 4,
                "title": "Learning",
                "slug": "learning",
                "cover_image": "https://...",
                "latest_blog": {
                    "id": 1,
                    "title": "Blog Title",
                    "slug": "blog-title",
                    "meta_description": "A short summary of the blog.",
                    "thumbnail": "https://...",
                    "published_at": "2024-01-01 12:00:00"
                }
            }
        ],
        "pagination": {
            "current_page": 1,
            "last_page": 5,
            "per_page": 10,
            "total": 50,
            "from": 1,
            "to": 10
        }
    }
}</pre>
                        </div>
                    </div>

                    <div class="mt-4 p-4 bg-blue-900/30 rounded border border-blue-700">
                        <p class="text-blue-300 text-sm font-medium mb-2">📝 Note:</p>
                        <p class="text-blue-200 text-sm">Blogs and each topic's latest blog include published posts only. Blog listings are
                            sorted by published_at date (latest first). Image URLs are automatically resolved to S3 or local storage URLs.</p>
                    </div>
                </div>
            </div>

            <!-- Get Blogs by Topic -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6" onclick="toggleEndpoint('blog-topic')">
                    <div class="flex items-center">
                        <span class="bg-blue-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">GET</span>
                        <h3 class="text-xl font-medium text-white">/api/v1/blog/topics/{slug}</h3>
                    </div>
                </div>
                <div id="blog-topic-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Get a topic, all its published blog summaries, and its FAQs.</p>
                    <p class="text-green-400 text-sm mb-4">Public endpoint - No authentication required</p>
                    <div class="bg-gray-900 rounded p-4">
                        <pre class="text-sm">{
    "success": true,
    "data": {
        "topic": {
            "id": 4,
            "title": "Learning",
            "slug": "learning",
            "cover_image": "https://..."
        },
        "blogs": [
            {
                "id": 1,
                "title": "Blog Title",
                "slug": "blog-title",
                "meta_description": "A short summary of the blog.",
                "thumbnail": "https://...",
                "published_at": "2024-01-01 12:00:00"
            }
        ],
        "faqs": [
            {
                "number": 1,
                "question": "Example question?",
                "answer": "Example answer."
            }
        ]
    }
}</pre>
                    </div>
                </div>
            </div>

            <!-- Get Single Blog by Slug -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('blog-get')">
                    <div class="flex items-center">
                        <span class="bg-blue-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">GET</span>
                        <h3 class="text-xl font-medium text-white">/api/v1/blog/{slug}</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="blog-get-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="blog-get-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Get single blog post by slug</p>
                    <p class="text-green-400 text-sm mb-4">Public endpoint - No authentication required</p>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">URL Parameters:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">slug (required) - Blog slug (e.g., "blog-title")</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Success Response:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "data": {
        "blog": {
            "id": 1,
            "title": "Blog Title",
            "author_name": "Jane Doe",
            "slug": "blog-title",
            "content": "Full blog content here...",
            "thumbnail": "https://...",
            "published_at": "2024-01-01 12:00:00",
            "created_at": "2024-01-01 10:00:00",
            "updated_at": "2024-01-02 14:00:00",
            "topic": {
                "id": 4,
                "title": "Learning",
                "slug": "learning"
            }
        }
    }
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Error Response (404):</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": false,
    "message": "Blog not found"
}</pre>
                        </div>
                    </div>

                    <div class="mt-4 p-4 bg-blue-900/30 rounded border border-blue-700">
                        <p class="text-blue-300 text-sm font-medium mb-2">📝 Note:</p>
                        <p class="text-blue-200 text-sm">Only returns published blogs. If the blog exists but is not
                            published, it will return a 404 error. Thumbnail URLs are automatically resolved to S3 or
                            local storage URLs.</p>
                    </div>

                </div>
            </div>
        </div>

        <!-- Order API Section -->
        <div class="mb-12">
            <h2 class="text-2xl font-semibold text-white mb-6">Order Management</h2>

            <!-- Place Order -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('order-place')">
                    <div class="flex items-center">
                        <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">POST</span>
                        <h3 class="text-xl font-medium text-white">/api/order/place</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="order-place-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="order-place-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Place a new order. Supports both cart-based orders (using cart_id)
                        and direct product orders (using product_id). Optionally creates a Stripe payment session for
                        checkout.
                    </p>
                    <p class="text-yellow-400 text-sm mb-4">Requires: Bearer Token (auth:sanctum)</p>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Request Body:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "cart_id": 123,  // OR "product_id": 456 (one required)
    "customer": {
        "firstName": "John",
        "lastName": "Doe",
        "email": "john@example.com"
    },
    "shipping": {
        "address": "123 Main St",
        "address2": "Apt 4",  // optional
        "city": "New York",
        "state": "NY",
        "country": "USA",
        "zip": "10001"
    },
    "same_address": true,  // boolean (required)
    "billing": {  // Required if same_address is false
        "address": "456 Oak Ave",
        "address2": "",  // optional
        "city": "Boston",
        "state": "MA",
        "country": "USA",
        "zip": "02101"
    },
    "additional_details": "Special instructions",  // optional
    "terms_accepted": true,  // required (must be true)
    "create_payment_session": true,  // optional: creates Stripe session
    "save_customer_info": true,  // optional: save customer info for future use
    "attachments": []  // optional: array of file uploads
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Success Response (201 Created):</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "message": "Order placed successfully",
    "data": {
        "order": {
            "id": 1,
            "order_number": "ORD20250127ABC123",
            "product": {
                "id": 10,
                "name": "Diamond Ring"
            },
            "amount": 1500.00,
            "commission": 150.00,
            "royalties": 75.00,
            "payment_status": "pending",
            "complete_payment_url": "https://api.takshila.cloud/api/v1/renew/1",
            "customer_info": {
                "firstName": "John",
                "lastName": "Doe",
                "email": "john@example.com"
            },
            "shipping_address": {
                "address": "123 Main St",
                "city": "New York",
                "state": "NY",
                "country": "USA",
                "zip": "10001"
            },
            "billing_address": { ... },
            "created_at": "2025-01-27 10:30:00"
        },
        "payment_session": {  // Only if create_payment_session is true
            "session_id": "cs_test_...",
            "url": "https://checkout.stripe.com/..."
        }
    }
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Error Response (422 Validation Error):</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": false,
    "message": "Validation failed",
    "errors": {
        "customer.email": ["The customer.email must be a valid email address."],
        "shipping.address": ["The shipping.address field is required."]
    }
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Error Response (404 Not Found):</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": false,
    "message": "Product or cart item not found"
}</pre>
                        </div>
                    </div>

                    <div class="mt-4 p-4 bg-blue-900/30 rounded border border-blue-700">
                        <p class="text-sm"><strong>Notes:</strong></p>
                        <ul class="text-sm list-disc list-inside mt-2 space-y-1">
                            <li>Either <code>cart_id</code> or <code>product_id</code> must be provided (not both)</li>
                            <li>If using <code>cart_id</code>, the cart item must belong to the authenticated user and
                                be active</li>
                            <li>If <code>create_payment_session</code> is true, a Stripe checkout session will be
                                created</li>
                            <li>If <code>save_customer_info</code> is true, customer information (name, email, shipping
                                and billing addresses) will be saved for future use. This saved info can be retrieved
                                using the <code>/api/order/checkout/customer-info</code> endpoint</li>
                            <li>Attachments are optional and support: jpeg, png, jpg, gif, pdf, doc, docx (max 5MB each)
                            </li>
                            <li>Order number is automatically generated in format: ORD{YYYYMMDD}{UNIQUEID}</li>
                            <li>Cart items are automatically marked as "ordered" when order is placed</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Get Order Details -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('order-details')">
                    <div class="flex items-center">
                        <span class="bg-blue-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">GET</span>
                        <h3 class="text-xl font-medium text-white">/api/order/{id}</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="order-details-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="order-details-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Get detailed information about a specific order. Users can only
                        access their own orders.
                    </p>
                    <p class="text-yellow-400 text-sm mb-4">Requires: Bearer Token (auth:sanctum)</p>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">URL Parameters:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">id - Order ID (required)</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Success Response:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "data": {
        "order": {
            "id": 1,
            "order_number": "ORD20250127ABC123",
            "product": {
                "id": 10,
                "name": "Diamond Ring",
                "image": "https://..."
            },
            "amount": 1500.00,
            "commission": 150.00,
            "royalties": 75.00,
            "payment_status": "paid",
            "complete_payment_url": null,
            "customer_info": { ... },
            "order_info": { ... },
            "shipping_address": { ... },
            "billing_address": { ... },
            "attachments": [],
            "additional_details": "Special instructions",
            "tracking_number": "TRACK123456",
            "tracking_info": { ... },
            "created_at": "2025-01-27 10:30:00",
            "updated_at": "2025-01-27 10:30:00"
        }
    }
}</pre>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Get All Orders -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('order-list')">
                    <div class="flex items-center">
                        <span class="bg-blue-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">GET</span>
                        <h3 class="text-xl font-medium text-white">/api/order</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="order-list-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="order-list-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Get a paginated list of all orders for the authenticated user,
                        ordered by most recent first.
                    </p>
                    <p class="text-yellow-400 text-sm mb-4">Requires: Bearer Token (auth:sanctum)</p>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Query Parameters:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">per_page - Number of items per page (default: 15, optional)</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Success Response:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "data": {
        "orders": [
            {
                "id": 1,
                "order_number": "ORD20250127ABC123",
                "product": {
                    "id": 10,
                    "name": "Diamond Ring",
                    "image": "https://..."
                },
                "amount": 1500.00,
                "payment_status": "paid",
                "complete_payment_url": null,
                "created_at": "2025-01-27 10:30:00"
            },
            ...
        ],
        "pagination": {
            "current_page": 1,
            "last_page": 5,
            "per_page": 15,
            "total": 67
        }
    }
}</pre>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Get Order Stages -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('order-stages')">
                    <div class="flex items-center">
                        <span class="bg-blue-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">GET</span>
                        <h3 class="text-xl font-medium text-white">/api/order/{id}/stages</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="order-stages-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="order-stages-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Get all order stages with detailed information for a specific order.
                        Returns comprehensive data for each stage including submissions, tracking info, and status
                        details. Users can only access their own orders.
                    </p>
                    <p class="text-yellow-400 text-sm mb-4">Requires: Bearer Token (auth:sanctum)</p>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">URL Parameters:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">id - Order ID (required)</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Success Response:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "data": {
        "order_id": 123,
        "order_number": "ORD20250106ABC123",
        "stages": [
            {
                "stage": "order_placed",
                "label": "Order Status",
                "status": "completed",
                "is_current": false,
                "started_at": "2025-01-06T10:30:00Z",
                "completed_at": "2025-01-06T10:35:00Z",
                "details": {
                    "order_amount": 1500.00,
                    "order_number": "ORD20250106ABC123",
                    "order_details_link": "https://domain.com/orders/123/details"
                }
            },
            {
                "stage": "cad_approved",
                "label": "CAD Approved",
                "status": "in_progress",
                "is_current": true,
                "started_at": "2025-01-06T10:35:00Z",
                "completed_at": null,
                "submissions": [
                    {
                        "id": 1,
                        "version": 1,
                        "status": "pending",
                        "notes": "Initial CAD design",
                        "feedback": null,
                        "files": [
                            {
                                "name": "design.glb",
                                "path": "orders/cad/design.glb",
                                "url": "https://s3.../design.glb",
                                "extension": "glb"
                            }
                        ],
                        "submitted_at": "2025-01-06T11:00:00Z",
                        "reviewed_at": null,
                        "can_approve": true
                    }
                ],
                "submissions_count": 1,
                "pending_submissions": 1,
                "approved_submissions": 0
            },
            {
                "stage": "diamond_sourced",
                "label": "Diamond Sourced",
                "status": "completed",
                "is_current": false,
                "started_at": "2025-01-07T09:00:00Z",
                "completed_at": "2025-01-07T10:00:00Z",
                "submission": {
                    "id": 2,
                    "version": 1,
                    "notes": "Diamond specifications",
                    "files": [
                        {
                            "name": "diamond-cert.pdf",
                            "path": "orders/diamonds/cert.pdf",
                            "url": "https://s3.../cert.pdf",
                            "extension": "pdf"
                        }
                    ],
                    "submitted_at": "2025-01-07T09:30:00Z"
                },
                "has_submission": true
            },
            {
                "stage": "ring_in_production",
                "label": "Ring Status",
                "status": "in_progress",
                "is_current": true,
                "started_at": "2025-01-08T08:00:00Z",
                "completed_at": null,
                "submission": {
                    "id": 3,
                    "version": 1,
                    "notes": "Production progress update",
                    "files": [
                        {
                            "name": "production-video.mp4",
                            "path": "orders/production/video.mp4",
                            "url": "https://s3.../video.mp4",
                            "extension": "mp4"
                        }
                    ],
                    "submitted_at": "2025-01-08T10:00:00Z"
                },
                "has_submission": true
            },
            {
                "stage": "certification",
                "label": "Certification",
                "status": "pending",
                "is_current": false,
                "started_at": null,
                "completed_at": null,
                "has_submission": false
            },
            {
                "stage": "shipping",
                "label": "Shipping",
                "status": "pending",
                "is_current": false,
                "started_at": null,
                "completed_at": null,
                "details": {
                    "tracking_number": "TRACK123456",
                    "tracking_details": "Package in transit",
                    "shipping_status": "Preparing for shipment",
                    "estimated_delivery": "2025-01-15",
                    "shipping_address": {
                        "address": "123 Main St",
                        "city": "New York",
                        "state": "NY",
                        "zip": "10001",
                        "country": "USA"
                    },
                    "delivery_notes": null
                }
            },
            {
                "stage": "delivered",
                "label": "Delivered",
                "status": "pending",
                "is_current": false,
                "started_at": null,
                "completed_at": null,
                "details": {
                    "tracking_number": "TRACK123456",
                    "tracking_details": "Delivered successfully",
                    "shipping_status": "Delivered to customer",
                    "estimated_delivery": "2025-01-15",
                    "shipping_address": { ... },
                    "delivery_notes": "Left at front door"
                }
            }
        ],
        "current_stage": {
            "stage": "ring_in_production",
            "label": "Ring Status",
            "status": "in_progress"
        }
    }
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Error Response (404 Not Found):</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": false,
    "message": "Order not found"
}</pre>
                        </div>
                    </div>

                    <div class="mt-4 p-4 bg-blue-900/30 rounded border border-blue-700">
                        <p class="text-sm"><strong>Notes:</strong></p>
                        <ul class="text-sm list-disc list-inside mt-2 space-y-1">
                            <li>Returns all 7 order stages: order_placed, cad_approved, diamond_sourced,
                                ring_in_production, certification, shipping, delivered</li>
                            <li>Each stage includes status (pending, in_progress, completed), dates, and stage-specific
                                details</li>
                            <li>CAD stage returns ALL submissions for history, other stages return only latest
                                submission</li>
                            <li>All file paths are automatically converted to full URLs</li>
                            <li>Files support images, videos, PDFs, and 3D models (GLB, STL)</li>
                            <li>Shipping/Delivery stages include complete tracking and address information</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Get Single Order Stage -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('order-stage-single')">
                    <div class="flex items-center">
                        <span class="bg-blue-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">GET</span>
                        <h3 class="text-xl font-medium text-white">/api/order/{id}/stages/{stage}</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="order-stage-single-icon"
                        fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="order-stage-single-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Get detailed information for a specific order stage. Returns the
                        same
                        comprehensive data as the all-stages endpoint, but for just one stage. Useful for fetching
                        specific stage details when needed. Users can only access their own orders.
                    </p>
                    <p class="text-yellow-400 text-sm mb-4">Requires: Bearer Token (auth:sanctum)</p>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">URL Parameters:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">id - Order ID (required)
stage - Stage name (required)

Valid stage names:
- order_placed
- cad_approved
- diamond_sourced
- ring_in_production
- certification
- shipping
- delivered</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Success Response:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "data": {
        "order_id": 123,
        "order_number": "ORD20250106ABC123",
        "stage": {
            "stage": "cad_approved",
            "label": "CAD Approved",
            "status": "in_progress",
            "is_current": true,
            "started_at": "2025-01-06T10:35:00Z",
            "completed_at": null,
            "submissions": [
                {
                    "id": 1,
                    "version": 1,
                    "status": "pending",
                    "notes": "Initial CAD design",
                    "feedback": null,
                    "files": [
                        {
                            "name": "design.glb",
                            "path": "orders/cad/design.glb",
                            "url": "https://s3.../design.glb",
                            "extension": "glb"
                        }
                    ],
                    "submitted_at": "2025-01-06T11:00:00Z",
                    "reviewed_at": null,
                    "can_approve": true
                }
            ],
            "submissions_count": 1,
            "pending_submissions": 1,
            "approved_submissions": 0
        }
    }
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Error Response (422 Validation Error):</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": false,
    "message": "Invalid stage name. Valid stages: order_placed, cad_approved, diamond_sourced, ring_in_production, certification, shipping, delivered"
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Error Response (404 Not Found):</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": false,
    "message": "Order not found"
}</pre>
                        </div>
                    </div>

                    <div class="mt-4 p-4 bg-blue-900/30 rounded border border-blue-700">
                        <p class="text-sm"><strong>Notes:</strong></p>
                        <ul class="text-sm list-disc list-inside mt-2 space-y-1">
                            <li>Returns the same detailed structure as the all-stages endpoint, but for just one stage
                            </li>
                            <li>Useful for fetching specific stage details when a user opens a modal or needs to refresh
                                a single stage</li>
                            <li>Reduces payload size when only one stage's data is needed</li>
                            <li>Stage name must match one of the valid stage names exactly (case-sensitive)</li>
                            <li>All file paths are automatically converted to full URLs</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Renew Payment -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('renew-payment')">
                    <div class="flex items-center">
                        <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">GET</span>
                        <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">POST</span>
                        <h3 class="text-xl font-medium text-white">/api/v1/renew/{id}</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="renew-payment-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="renew-payment-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Renew payment for an unpaid order. Creates a Stripe checkout session
                        for completing payment. Supports both GET (redirects to Stripe) and POST (returns JSON with
                        checkout URL) methods.
                    </p>
                    <p class="text-yellow-400 text-sm mb-4">Requires: Bearer Token (auth:sanctum)</p>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">URL Parameters:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">id - Order ID (required)</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">GET Request (Browser Redirect):</h4>
                        <p class="text-gray-400 text-sm mb-2">When accessed via GET, the endpoint redirects directly to Stripe checkout page.</p>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">GET /api/v1/renew/123
Authorization: Bearer {token}</pre>
                        </div>
                        <p class="text-gray-400 text-sm mt-2">Response: HTTP 302 Redirect to Stripe checkout URL</p>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">POST Request (JSON Response):</h4>
                        <p class="text-gray-400 text-sm mb-2">When accessed via POST, the endpoint returns JSON with the checkout URL.</p>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">POST /api/v1/renew/123
Authorization: Bearer {token}
Content-Type: application/json</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Success Response (POST):</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "message": "Payment session created successfully",
    "data": {
        "checkout_url": "https://checkout.stripe.com/c/pay/cs_test_...",
        "session_id": "cs_test_...",
        "order_id": 123,
        "order_number": "ORD20250127ABC123",
        "amount": 1500.00
    }
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Error Response (403 Unauthorized):</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": false,
    "message": "Unauthorized access to order"
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Error Response (400 Bad Request - Already Paid):</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": false,
    "message": "This order has already been paid"
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Error Response (404 Not Found):</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": false,
    "message": "Order not found"
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Error Response (500 Server Error):</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": false,
    "message": "Failed to create payment session",
    "error": "Error details..."
}</pre>
                        </div>
                    </div>

                    <div class="mt-4 p-4 bg-blue-900/30 rounded border border-blue-700">
                        <p class="text-sm"><strong>Notes:</strong></p>
                        <ul class="text-sm list-disc list-inside mt-2 space-y-1">
                            <li><strong>GET Method:</strong> Redirects directly to Stripe checkout. Use this for browser-based access or when you want to redirect users immediately.</li>
                            <li><strong>POST Method:</strong> Returns JSON with checkout URL. Use this for API clients that need to handle the redirect programmatically.</li>
                            <li>Only the order owner can create payment sessions for their orders</li>
                            <li>Payment sessions cannot be created for orders that are already paid</li>
                            <li>The Stripe checkout session includes order metadata for tracking</li>
                            <li>After successful payment, users are redirected to the success callback which then redirects to the frontend</li>
                            <li>If payment is cancelled, users are redirected to the cancel callback</li>
                            <li>The <code class="bg-gray-800 px-1 py-0.5 rounded">complete_payment_url</code> field in order responses points to this endpoint</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Approve CAD Submission -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('cad-approve')">
                    <div class="flex items-center">
                        <span
                            class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">POST</span>
                        <h3 class="text-xl font-medium text-white">/api/order/{id}/submissions/{submissionId}/approve
                        </h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="cad-approve-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="cad-approve-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Approve a CAD submission. When a CAD submission is approved, the CAD
                        approved stage is marked as completed, and all other pending/under_review submissions for the
                        same stage are automatically marked as rejected. Users can only approve submissions for their
                        own orders.
                    </p>
                    <p class="text-yellow-400 text-sm mb-4">Requires: Bearer Token (auth:sanctum)</p>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">URL Parameters:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">id - Order ID (required)
submissionId - Submission ID (required)</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Success Response (200 OK):</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "message": "CAD submission approved successfully",
    "data": {
        "submission": {
            "id": 1,
            "version": 1,
            "status": "approved",
            "reviewed_at": "2025-01-06T12:00:00Z"
        },
        "order_id": 123,
        "order_number": "ORD20250106ABC123"
    }
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Error Response (403 Forbidden):</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": false,
    "message": "Unauthorized access"
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Error Response (404 Not Found):</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": false,
    "message": "Order or submission not found"
}</pre>
                        </div>
                    </div>

                    <div class="mt-4 p-4 bg-blue-900/30 rounded border border-blue-700">
                        <p class="text-sm"><strong>Notes:</strong></p>
                        <ul class="text-sm list-disc list-inside mt-2 space-y-1">
                            <li>Only submissions with status "pending" or "under_review" can be approved</li>
                            <li>When a submission is approved, the CAD approved stage is automatically marked as
                                completed</li>
                            <li>All other pending/under_review submissions for the same stage are automatically
                                rejected</li>
                            <li>Once approved, the submission cannot be changed back</li>
                            <li>Admin will be notified and can upload a new CAD version if needed</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Reject CAD Submission -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('cad-reject')">
                    <div class="flex items-center">
                        <span class="bg-red-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">POST</span>
                        <h3 class="text-xl font-medium text-white">/api/order/{id}/submissions/{submissionId}/reject
                        </h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="cad-reject-icon" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="cad-reject-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Reject a CAD submission with feedback. When a CAD submission is
                        rejected, the admin is notified and can upload a new version. Users can only reject
                        submissions for their own orders.
                    </p>
                    <p class="text-yellow-400 text-sm mb-4">Requires: Bearer Token (auth:sanctum)</p>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">URL Parameters:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">id - Order ID (required)
submissionId - Submission ID (required)</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Request Body:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "feedback": "string (required, max:1000)"
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Success Response (200 OK):</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "message": "CAD submission rejected. Admin can upload a new version.",
    "data": {
        "submission": {
            "id": 1,
            "version": 1,
            "status": "rejected",
            "feedback": "The design needs more detail on the prongs",
            "reviewed_at": "2025-01-06T12:00:00Z"
        },
        "order_id": 123,
        "order_number": "ORD20250106ABC123"
    }
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Error Response (422 Validation Error):</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": false,
    "message": "Validation failed",
    "errors": {
        "feedback": ["The feedback field is required."]
    }
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Error Response (403 Forbidden):</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": false,
    "message": "Unauthorized access"
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Error Response (404 Not Found):</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": false,
    "message": "Order or submission not found"
}</pre>
                        </div>
                    </div>

                    <div class="mt-4 p-4 bg-blue-900/30 rounded border border-blue-700">
                        <p class="text-sm"><strong>Notes:</strong></p>
                        <ul class="text-sm list-disc list-inside mt-2 space-y-1">
                            <li>Only submissions with status "pending" or "under_review" can be rejected</li>
                            <li>Feedback is required and must be provided (max 1000 characters)</li>
                            <li>Feedback helps the admin understand what needs to be changed</li>
                            <li>Admin will be notified and can upload a new CAD version based on the feedback</li>
                            <li>The rejected submission remains in the history for reference</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Get Customer Checkout Info -->
            <div class="bg-gray-800 rounded-lg mb-6 overflow-hidden">
                <div class="api-endpoint-header flex items-center justify-between p-6"
                    onclick="toggleEndpoint('checkout-customer-info')">
                    <div class="flex items-center">
                        <span class="bg-blue-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">GET</span>
                        <h3 class="text-xl font-medium text-white">/api/order/checkout/customer-info</h3>
                    </div>
                    <svg class="collapse-icon w-5 h-5 text-gray-400 rotated" id="checkout-customer-info-icon"
                        fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7">
                        </path>
                    </svg>
                </div>
                <div id="checkout-customer-info-content" class="api-endpoint-content px-6 pb-6">
                    <p class="text-gray-400 mb-4">Get customer's previous checkout information to pre-fill checkout
                        forms. Returns customer details, shipping address, and billing address from the most recent
                        saved information. Uses a priority system: saved customer info > latest order > user profile.
                    </p>
                    <p class="text-yellow-400 text-sm mb-4">Requires: Bearer Token (auth:sanctum)</p>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Success Response:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "data": {
        "customer": {
            "firstName": "John",
            "lastName": "Doe",
            "email": "john@example.com"
        },
        "shipping": {
            "address": "123 Main St",
            "address2": "Apt 4",
            "city": "New York",
            "country": "USA",
            "state": "NY",
            "zip": "10001"
        },
        "billing": {
            "address": "123 Main St",
            "address2": "Apt 4",
            "city": "New York",
            "country": "USA",
            "state": "NY",
            "zip": "10001"
        },
        "same_address": true,
        "source": "saved_customer_info"
    }
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Response Sources:</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">The "source" field indicates where the data came from:

1. "saved_customer_info" - From CustomerInfo table (is_default = true)
2. "latest_order" - From most recent order's customer_info, shipping_address, billing_address
3. "user_profile" - Fallback to user's basic info (name, email) with empty addresses</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Example Response (from latest order):</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "data": {
        "customer": {
            "firstName": "Jane",
            "lastName": "Smith",
            "email": "jane@example.com"
        },
        "shipping": {
            "address": "456 Oak Ave",
            "address2": "",
            "city": "Los Angeles",
            "country": "USA",
            "state": "CA",
            "zip": "90001"
        },
        "billing": {
            "address": "789 Pine St",
            "address2": "Suite 100",
            "city": "San Francisco",
            "country": "USA",
            "state": "CA",
            "zip": "94102"
        },
        "same_address": false,
        "source": "latest_order"
    }
}</pre>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h4 class="text-white font-medium mb-2">Example Response (fallback to user profile):</h4>
                        <div class="bg-gray-900 rounded p-4">
                            <pre class="text-sm">{
    "success": true,
    "data": {
        "customer": {
            "firstName": "Bob",
            "lastName": "Johnson",
            "email": "bob@example.com"
        },
        "shipping": {
            "address": "",
            "address2": "",
            "city": "",
            "country": "",
            "state": "",
            "zip": ""
        },
        "billing": {
            "address": "",
            "address2": "",
            "city": "",
            "country": "",
            "state": "",
            "zip": ""
        },
        "same_address": true,
        "source": "user_profile"
    }
}</pre>
                        </div>
                    </div>

                    <div class="mt-4 p-4 bg-blue-900/30 rounded border border-blue-700">
                        <p class="text-sm"><strong>Notes:</strong></p>
                        <ul class="text-sm list-disc list-inside mt-2 space-y-1">
                            <li>Returns customer information in the exact format needed for checkout forms</li>
                            <li>Priority order: Saved CustomerInfo (is_default) > Latest Order > User Profile</li>
                            <li>All address fields are returned even if empty (for consistent API structure)</li>
                            <li>The "source" field helps identify where the data originated</li>
                            <li>Useful for pre-filling checkout forms in mobile apps or frontend applications</li>
                            <li>If user has no previous orders or saved info, returns user's basic profile info with
                                empty addresses</li>
                        </ul>
                    </div>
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
                    <span class="text-yellow-400 font-medium">403</span> - Forbidden (No permission)
                </div>
                <div class="bg-gray-800 rounded-lg p-4">
                    <span class="text-orange-400 font-medium">404</span> - Not Found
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