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
                    <h3 class="text-xl font-medium text-white">/api/v1/register</h3>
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
                    <h3 class="text-xl font-medium text-white">/api/v1/login</h3>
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
                    <span class="bg-blue-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">GET</span>
                    <h3 class="text-xl font-medium text-white">/api/v1/auth/google/redirect</h3>
                </div>
                <p class="text-gray-400 mb-4">Redirect user to Google OAuth login page</p>
            </div>

            <div class="bg-gray-800 rounded-lg p-6 mb-6">
                <div class="flex items-center mb-4">
                    <span class="bg-blue-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">GET</span>
                    <h3 class="text-xl font-medium text-white">/api/v1/auth/google/callback</h3>
                </div>
                <p class="text-gray-400 mb-4">Handle Google callback and login/register the user</p>

                <h4 class="text-white font-medium mb-2">Success Response:</h4>
                <div class="bg-gray-900 rounded p-4">
                    <pre class="text-sm">{
                "success": true,
                "message": "Google login successful",
                "data": {
                    "user": {
                        "id": 1,
                        "username": "john_doe",
                        "name": "John Doe",
                        "email": "john@gmail.com",
                        "avatar": "https://image-link",
                        "active": true
                    },
                    "access_token": "token_here",
                    "token_type": "Bearer"
                }
            }</pre>
                </div>
            </div>

            <!-- Facebook Authentication -->
            <div class="bg-gray-800 rounded-lg p-6 mb-6">
                <div class="flex items-center mb-4">
                    <span class="bg-blue-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">GET</span>
                    <h3 class="text-xl font-medium text-white">/api/v1/auth/facebook/redirect</h3>
                </div>
                <p class="text-gray-400 mb-4">Get Facebook OAuth redirect URL</p>
            </div>

            <div class="bg-gray-800 rounded-lg p-6 mb-6">
                <div class="flex items-center mb-4">
                    <span class="bg-blue-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">GET</span>
                    <h3 class="text-xl font-medium text-white">/api/v1/auth/facebook/callback</h3>
                </div>
                <p class="text-gray-400 mb-4">Handle Facebook callback and authenticate user</p>

                <h4 class="text-white font-medium mb-2">Success Response:</h4>
                <div class="bg-gray-900 rounded p-4">
                    <pre class="text-sm">{
                "success": true,
                "message": "Facebook login successful",
                "data": {
                    "user": {
                        "id": 1,
                        "username": "john_doe_3kd8f",
                        "name": "John Doe",
                        "email": "john@gmail.com",
                        "avatar": "https://image-link",
                        "active": true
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
                    <h3 class="text-xl font-medium text-white">/api/v1/password/forgot</h3>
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
                    <h3 class="text-xl font-medium text-white">/api/v1/password/reset</h3>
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
        <h3 class="text-xl font-medium text-white">/api/v1/user</h3>
    </div>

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


            <!-- Update User -->
            <div class="bg-gray-800 rounded-lg p-6 mb-6">
                <div class="flex items-center mb-4">
                    <span class="bg-yellow-600 text-white px-3 py-1 rounded-md text-sm font-medium mr-4">PUT</span>
                    <h3 class="text-xl font-medium text-white">/api/v1/user</h3>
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
                    <h3 class="text-xl font-medium text-white">/api/v1/logout</h3>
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
