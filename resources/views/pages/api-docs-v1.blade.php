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
    </style>
</head>

<body class="text-gray-300">
    <div class="container mx-auto px-4 py-8">
        <h1 class="text-3xl font-bold text-white mb-8">API Documentation</h1>

        <!-- Authentication Section -->
        <div class="mb-12">
            <h2 class="text-2xl font-semibold text-white mb-6">Authentication</h2>

            <!-- Register -->
            <div class="bg-gray-800 rounded-lg p-6 mb-6">
                <div class="flex items-center mb-4">
                    <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">POST</span>
                    <h3 class="text-xl font-medium text-white">/api/register</h3>
                </div>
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

            <!-- Login -->
            <div class="bg-gray-800 rounded-lg p-6 mb-6">
                <div class="flex items-center mb-4">
                    <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">POST</span>
                    <h3 class="text-xl font-medium text-white">/api/login</h3>
                </div>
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
            <!-- Google Authentication -->
            <div class="bg-gray-800 rounded-lg p-6 mb-6">
                <div class="flex items-center mb-4">
                    <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">GET</span>
                    <h3 class="text-xl font-medium text-white">/api/auth/google/redirect</h3>
                </div>
                <p class="text-gray-400 mb-4">Get Google OAuth redirect URL</p>

                <h4 class="text-white font-medium mb-2">Success Response:</h4>
                <div class="bg-gray-900 rounded p-4 mb-6">
                    <pre class="text-sm">{
    "success": true,
    "data": {
        "url": "https://accounts.google.com/o/oauth2/auth?client_id=..."
    }
}</pre>
                </div>

                <div class="flex items-center mb-4 mt-8">
                    <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">GET</span>
                    <h3 class="text-xl font-medium text-white">/api/auth/google/callback</h3>
                </div>
                <p class="text-gray-400 mb-4">Google OAuth callback URL (used internally)</p>

                <div class="flex items-center mb-4 mt-8">
                    <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">POST</span>
                    <h3 class="text-xl font-medium text-white">/api/auth/google/token</h3>
                </div>
                <p class="text-gray-400 mb-4">Login using Google access_token (for mobile apps)</p>

                <h4 class="text-white font-medium mb-2">Request Body:</h4>
                <div class="bg-gray-900 rounded p-4">
                    <pre class="text-sm">{
    "access_token": "string (required)"
}</pre>
                </div>

                <h4 class="text-white font-medium mb-2 mt-4">Success Response:</h4>
                <div class="bg-gray-900 rounded p-4">
                    <pre class="text-sm">{
    "success": true,
    "message": "Google authentication successful",
    "data": {
        "user": {
            "id": 1,
            "username": "johndoe_abc12",
            "name": "John Doe",
            "email": "john@gmail.com",
            "avatar": "https://google/avatar.jpg",
            "phone": null,
            "dob": null,
            "active": true,
            "email_verified_at": "2024-01-01 12:00:00",
            "has_google": true,
            "has_facebook": false
        },
        "access_token": "token_here",
        "token_type": "Bearer"
    }
}</pre>
                </div>
            </div>

        </div>

        <!-- Password Management -->
        <div class="mb-12">
            <h2 class="text-2xl font-semibold text-white mb-6">Password Management</h2>

            <!-- Forgot Password -->
            <div class="bg-gray-800 rounded-lg p-6 mb-6">
                <div class="flex items-center mb-4">
                    <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">POST</span>
                    <h3 class="text-xl font-medium text-white">/api/password/forgot</h3>
                </div>
                <p class="text-gray-400 mb-4">Send password reset link</p>

                <div class="mb-4">
                    <h4 class="text-white font-medium mb-2">Request Body:</h4>
                    <div class="bg-gray-900 rounded p-4">
                        <pre class="text-sm">{
    "email": "string (required)"
}</pre>
                    </div>
                </div>
            </div>

            <!-- Reset Password -->
            <div class="bg-gray-800 rounded-lg p-6 mb-6">
                <div class="flex items-center mb-4">
                    <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">POST</span>
                    <h3 class="text-xl font-medium text-white">/api/password/reset</h3>
                </div>
                <p class="text-gray-400 mb-4">Reset user password</p>

                <div class="mb-4">
                    <h4 class="text-white font-medium mb-2">Request Body:</h4>
                    <div class="bg-gray-900 rounded p-4">
                        <pre class="text-sm">{
    "token": "string (required)",
    "email": "string (required)",
    "password": "string (required, min:8)",
    "password_confirmation": "string (required)"
}</pre>
                    </div>
                </div>
            </div>
        </div>

        <!-- Protected Routes -->
        <div class="mb-12">
            <h2 class="text-2xl font-semibold text-white mb-6">Protected Routes (Requires Auth)</h2>

            <!-- Get User -->
            <div class="bg-gray-800 rounded-lg p-6 mb-6">
                <div class="flex items-center mb-4">
                    <span class="bg-blue-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">GET</span>
                    <h3 class="text-xl font-medium text-white">/api/user</h3>
                </div>
                <p class="text-gray-400 mb-4">Get current user profile</p>
                <p class="text-yellow-400 text-sm">Requires: Bearer Token</p>
            </div>

            <!-- Update User -->
            <div class="bg-gray-800 rounded-lg p-6 mb-6">
                <div class="flex items-center mb-4">
                    <span class="bg-yellow-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">PUT</span>
                    <h3 class="text-xl font-medium text-white">/api/user</h3>
                </div>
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

            <!-- Logout -->
            <div class="bg-gray-800 rounded-lg p-6">
                <div class="flex items-center mb-4">
                    <span class="bg-green-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">POST</span>
                    <h3 class="text-xl font-medium text-white">/api/logout</h3>
                </div>
                <p class="text-gray-400 mb-4">Logout user and revoke token</p>
                <p class="text-yellow-400 text-sm">Requires: Bearer Token</p>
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
</body>

</html>
