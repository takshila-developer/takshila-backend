<?php

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use App\Http\Controllers\Api\GoogleAuthController;
use App\Http\Controllers\Api\FacebookAuthController;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;

// Product API Routes
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\ProductInteractionController;
use App\Models\Product;
use App\Models\Review;
use App\Models\Like;
use App\Services\ImageUrlService;

// User Registration
Route::post('/register', function (Request $request) {
    try {
        // Validate request
        $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:255|unique:users',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'phone' => 'nullable|string|max:20',
            'dob' => 'nullable|date',
            'avatar' => 'nullable|url',
        ]);

        // Create user
        $user = User::create([
            'name' => $request->name,
            'username' => $request->username,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'phone' => $request->phone,
            'dob' => $request->dob,
            'avatar' => $request->avatar,
            'active' => true,
        ]);

        $emailSent = true;
        $emailMessage = 'Verification email sent successfully.';

        // Attempt to send verification email (API-specific)
        try {
            $user->notify(new \App\Notifications\Api\ApiVerifyEmailNotification());
        } catch (\Exception $e) {
            $emailSent = false;
            $emailMessage = 'User registered, but verification email could not be sent. Please contact support.';
            Log::error('Email verification failed for user ID ' . $user->id . ' | Error: ' . $e->getMessage());
        }

        // Return JSON response
        return response()->json([
            'success' => true,
            'message' => $emailSent
                ? 'User registered successfully. Please verify your email.'
                : $emailMessage,
            'email_sent' => $emailSent,
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'username' => $user->username,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'dob' => $user->dob,
                    'avatar' => $user->avatar,
                    'active' => $user->active,
                    'email_verified_at' => $user->email_verified_at,
                ]
            ]
        ], 201);

    } catch (ValidationException $e) {
        return response()->json([
            'success' => false,
            'message' => 'Validation failed',
            'errors' => $e->errors()
        ], 422);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Registration failed. Please try again later.',
        ], 500);
    }
});


// User Login
Route::post('/login', function (Request $request) {
    try {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        // Find user by email
        $user = User::where('email', $request->email)->first();

        // Check if user exists and password is correct
        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid email or password'
            ], 401);
        }

        // Check if user is active
        if (!$user->active) {
            return response()->json([
                'success' => false,
                'message' => 'Your account has been deactivated. Please contact support.'
            ], 401);
        }

        if (is_null($user->email_verified_at)) {
            return response()->json([
                'success' => false,
                'message' => 'Your email is not verified. Please verify your email before login.'
            ], 403);
        }

        // Create token
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login successful',
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'username' => $user->username,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'dob' => $user->dob,
                    'avatar' => $user->avatar,
                    'active' => $user->active,
                    'email_verified_at' => $user->email_verified_at,
                    'has_google' => !empty($user->google_id),
                    'has_facebook' => !empty($user->facebook_id),
                ],
                'access_token' => $token,
                'token_type' => 'Bearer',
            ]
        ]);

    } catch (ValidationException $e) {
        return response()->json([
            'success' => false,
            'message' => 'Validation failed',
            'errors' => $e->errors()
        ], 422);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Login failed. Please try again.'
        ], 500);
    }
});

Route::prefix('password')->group(function () {

    // Send password reset link
    Route::post('/forgot', function (Request $request) {
        try {
            $request->validate([
                'email' => 'required|email|exists:users,email',
            ], [
                'email.exists' => 'We could not find a user with that email address.',
            ]);

            // Use Password broker but with API-specific notification
            $user = User::where('email', $request->email)->first();
            $token = Password::createToken($user);

            // Send API-specific notification
            $user->notify(new \App\Notifications\Api\ApiResetPasswordNotification($token));

            return response()->json([
                'success' => true,
                'message' => 'We have emailed your password reset link.',
                'data' => [
                    'status' => 'reset_link_sent'
                ]
            ]);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Password reset request error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Unable to send reset link. Please try again.'
            ], 500);
        }
    });

    // Reset password
    Route::post('/reset', function (Request $request) {
        try {
            $request->validate([
                'token' => 'required',
                'email' => 'required|email',
                'password' => 'required|string|min:8|confirmed',
            ]);

            $status = Password::reset(
                $request->only('email', 'password', 'password_confirmation', 'token'),
                function (User $user, string $password) {
                    $user->forceFill([
                        'password' => Hash::make($password)
                    ])->setRememberToken(Str::random(60));

                    $user->save();
                }
            );

            if ($status === Password::PASSWORD_RESET) {
                return response()->json([
                    'success' => true,
                    'message' => __($status),
                    'data' => [
                        'status' => 'password_reset_successful'
                    ]
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => __($status),
                'errors' => [
                    'email' => [__($status)]
                ]
            ], 422);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Password reset error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Unable to reset password. Please try again.'
            ], 500);
        }
    });

    // Check reset token validity
    Route::post('/validate-token', function (Request $request) {
        try {
            $request->validate([
                'token' => 'required',
                'email' => 'required|email',
            ]);

            // Check if token exists and is valid
            $user = Password::getUser($request->only('email'));

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid email address'
                ], 422);
            }

            $tokenExists = Password::getRepository()->exists($user, $request->token);

            if (!$tokenExists) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid or expired reset token'
                ], 422);
            }

            return response()->json([
                'success' => true,
                'message' => 'Token is valid',
                'data' => [
                    'valid' => true,
                    'email' => $user->email
                ]
            ]);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Unable to validate token'
            ], 500);
        }
    });
});


// Google OAuth routes - Frontend handles OAuth, backend verifies token
Route::prefix('auth/google')->group(function () {
    Route::post('/verify', [GoogleAuthController::class, 'verify']);
});

// Facebook OAuth routes - Frontend handles OAuth, backend verifies token
Route::prefix('auth/facebook')->group(function () {
    Route::post('/verify', [FacebookAuthController::class, 'verify']);
});

// Email Verification Routes
Route::prefix('email')->group(function () {
    // Verify email
    Route::get('/verify/{id}/{hash}', function (Request $request, $id, $hash) {
        try {
            $user = User::findOrFail($id);

            // Validate hash
            if (!hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
                return redirect()->away('https://takshila.cloud?status=invalid');
            }

            // If already verified → redirect
            if ($user->hasVerifiedEmail()) {
                return redirect()->away('https://takshila.cloud?status=already_verified');
            }

            // Mark email as verified
            if ($user->markEmailAsVerified()) {
                return redirect()->away('https://takshila.cloud?status=verified');
            }

            return redirect()->away('https://takshila.cloud?status=failed');

        } catch (\Exception $e) {
            Log::error('Email verification error: ' . $e->getMessage());
            return redirect()->away('https://takshila.cloud?status=error');
        }
    })->name('api.verification.verify')->middleware('signed');


    // Resend verification email (unauthenticated - for users who just registered)
    Route::post('/verification-notification', function (Request $request) {
        try {
            $request->validate([
                'email' => 'required|email|exists:users,email',
            ], [
                'email.exists' => 'We could not find a user with that email address.',
            ]);

            $user = User::where('email', $request->email)->first();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'We could not find a user with that email address.'
                ], 404);
            }

            if ($user->hasVerifiedEmail()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email already verified'
                ], 400);
            }

            $user->notify(new \App\Notifications\Api\ApiVerifyEmailNotification());

            return response()->json([
                'success' => true,
                'message' => 'Verification link sent successfully'
            ]);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Resend verification error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to send verification email'
            ], 500);
        }
    })->middleware(['throttle:6,1']);

    // Resend verification email (authenticated - for logged-in users)
    Route::post('/verification-notification-authenticated', function (Request $request) {
        try {
            if (!$request->user()) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            $user = $request->user();

            if ($user->hasVerifiedEmail()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email already verified'
                ], 400);
            }

            $user->notify(new \App\Notifications\Api\ApiVerifyEmailNotification());

            return response()->json([
                'success' => true,
                'message' => 'Verification link sent successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Resend verification error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to send verification email'
            ], 500);
        }
    })->middleware(['auth:sanctum', 'throttle:6,1']);
});

// Protected Routes Group
Route::middleware('auth:sanctum')->group(function () {

    // Get user profile
    Route::get('/user', function (Request $request) {
        $user = $request->user();

        return response()->json([
            'success' => true,
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'dob' => $user->dob,
                    'avatar' => $user->avatar,
                    'active' => $user->active,
                    'email_verified_at' => $user->email_verified_at,
                    'has_google' => !empty($user->google_id),
                    'has_facebook' => !empty($user->facebook_id),
                    'created_at' => $user->created_at,
                ]
            ]
        ]);
    });

    // Update User Profile
    Route::put('/user', function (Request $request) {
        try {
            $user = $request->user();

            $request->validate([
                'name' => 'sometimes|string|max:255',
                'phone' => 'sometimes|nullable|string|max:20',
                'dob' => 'sometimes|nullable|date',
                'avatar' => 'sometimes|nullable|url',
            ]);

            $user->update($request->only(['name', 'phone', 'dob', 'avatar']));

            return response()->json([
                'success' => true,
                'message' => 'Profile updated successfully',
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'phone' => $user->phone,
                        'dob' => $user->dob,
                        'avatar' => $user->avatar,
                        'active' => $user->active,
                    ]
                ]
            ]);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Profile update failed'
            ], 500);
        }
    });

    // Logout
    Route::post('/logout', function (Request $request) {
        try {
            $request->user()->currentAccessToken()->delete();

            return response()->json([
                'success' => true,
                'message' => 'Successfully logged out'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Logout failed'
            ], 500);
        }
    });

});


// Public Product Routes
Route::prefix('product')->group(function () {

    // Get all products (paginated)
    Route::get('/', function (Request $request) {
        try {
            $perPage = $request->get('per_page', 12);
            $page = $request->get('page', 1);

            $generatedImages = Product::where('is_community_uploaded', true)
                ->where('is_active', true)
                ->with('user')
                ->latest()
                ->paginate($perPage, ['*'], 'page', $page);

            $imageUrlService = new ImageUrlService();
            $data = $generatedImages->map(function ($item) use ($imageUrlService) {
                $metaData = json_decode($item->meta_data, true) ?? [];
                $images = json_decode($item->images, true) ?? [];

                return [
                    'id' => $item->id,
                    'name' => $item->name ?? 'Untitled',
                    'user' => [
                        'id' => $item->user->id ?? null,
                        'name' => $item->user->name ?? 'Unknown User',
                        'avatar' => $item->user->avatar ?? null,
                    ],
                    'description' => $metaData['description'] ?? 'No description provided',
                    'image' => $imageUrlService->getImageUrl($images['image_1'] ?? 'default.jpg'),
                    'images' => collect($images)->map(function ($img) use ($imageUrlService) {
                        return $imageUrlService->getImageUrl($img);
                    })->values()->all(),
                    'price' => $item->getDisplayPrice(),
                    'meta_data' => $metaData,
                    'likes_count' => Like::where('product_id', $item->id)->count(),
                    'reviews_count' => Review::where('product_id', $item->id)->count(),
                    'created_at' => $item->created_at->format('Y-m-d H:i:s'),
                ];
            });

            return response()->json([
                'success' => true,
                'data' => [
                    'products' => $data,
                    'pagination' => [
                        'current_page' => $generatedImages->currentPage(),
                        'last_page' => $generatedImages->lastPage(),
                        'per_page' => $generatedImages->perPage(),
                        'total' => $generatedImages->total(),
                        'from' => $generatedImages->firstItem(),
                        'to' => $generatedImages->lastItem(),
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch products',
                'error' => $e->getMessage()
            ], 500);
        }
    });

    // Get single product details with reviews and likes
    Route::get('/{id}', function ($id) {
        try {
            $product = Product::with('user')->findOrFail($id);

            if (!$product->is_community_uploaded || !$product->is_active) {
                return response()->json([
                    'success' => false,
                    'message' => 'Product not found or not available'
                ], 404);
            }

            // Fetch reviews with user relationship
            $reviews = Review::with('user')
                ->where('product_id', $id)
                ->latest()
                ->get()
                ->map(function ($review) {
                    return [
                        'id' => $review->id,
                        'user' => [
                            'id' => $review->user->id ?? null,
                            'name' => $review->user->name ?? 'Unknown User',
                            'avatar' => $review->user->avatar ?? null,
                        ],
                        'review' => $review->review,
                        'rating' => $review->rating,
                        'created_at' => $review->created_at->format('Y-m-d H:i:s'),
                    ];
                });

            // Get likes count and user liked status
            $likeCount = Like::where('product_id', $id)->count();
            $userLiked = false;

            if (Auth::check()) {
                $userLiked = Like::where('product_id', $id)
                    ->where('user_id', Auth::id())
                    ->exists();
            }

            $imageUrlService = new ImageUrlService();
            $metaData = json_decode($product->meta_data, true) ?? [];
            $images = json_decode($product->images, true) ?? [];

            $productData = [
                'id' => $product->id,
                'name' => $product->name ?? 'Untitled',
                'user' => [
                    'id' => $product->user->id ?? null,
                    'name' => $product->user->name ?? 'Unknown User',
                    'avatar' => $product->user->avatar ?? null,
                ],
                'description' => $metaData['description'] ?? 'No description provided',
                'image' => $imageUrlService->getImageUrl($images['image_1'] ?? 'default.jpg'),
                'images' => collect($images)->map(function ($img) use ($imageUrlService) {
                    return $imageUrlService->getImageUrl($img);
                })->values()->all(),
                'price' => $product->getDisplayPrice(),
                'meta_data' => $metaData,
                'attributes' => $metaData,
                'details' => $product->details,
                'likes_count' => $likeCount,
                'reviews_count' => Review::where('product_id', $product->id)->count(),
                'user_liked' => $userLiked,
                'reviews' => $reviews,
                'created_at' => $product->created_at->format('Y-m-d H:i:s'),
            ];

            return response()->json([
                'success' => true,
                'data' => [
                    'product' => $productData
                ]
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch product',
                'error' => $e->getMessage()
            ], 500);
        }
    });
});

// Protected Product Routes
Route::middleware('auth:sanctum')->prefix('product')->group(function () {

    // Toggle like on a product
    Route::post('/{id}/like', function ($id) {
        try {
            $product = Product::findOrFail($id);

            if (!$product->is_community_uploaded || !$product->is_active) {
                return response()->json([
                    'success' => false,
                    'message' => 'Product not found or not available'
                ], 404);
            }

            $userId = Auth::id();
            $like = Like::where('product_id', $id)->where('user_id', $userId)->first();

            if ($like) {
                $like->delete();
                $liked = false;
            } else {
                Like::create([
                    'user_id' => $userId,
                    'product_id' => $id
                ]);
                $liked = true;
            }

            $likesCount = Like::where('product_id', $id)->count();

            return response()->json([
                'success' => true,
                'message' => $liked ? 'Product liked successfully' : 'Product unliked successfully',
                'data' => [
                    'liked' => $liked,
                    'likes_count' => $likesCount
                ]
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to toggle like',
                'error' => $e->getMessage()
            ], 500);
        }
    });

    // Add review to a product
    Route::post('/{id}/review', function (Request $request, $id) {
        try {
            $request->validate([
                'review' => 'required|string|max:500',
                'rating' => 'required|integer|min:1|max:5',
            ]);

            $product = Product::findOrFail($id);

            if (!$product->is_community_uploaded || !$product->is_active) {
                return response()->json([
                    'success' => false,
                    'message' => 'Product not found or not available'
                ], 404);
            }

            $review = Review::create([
                'user_id' => Auth::id(),
                'product_id' => $id,
                'review' => $request->review,
                'rating' => $request->rating
            ]);

            $review->load('user');

            return response()->json([
                'success' => true,
                'message' => 'Review submitted successfully',
                'data' => [
                    'review' => [
                        'id' => $review->id,
                        'user' => [
                            'id' => $review->user->id ?? null,
                            'name' => $review->user->name ?? 'Unknown User',
                            'avatar' => $review->user->avatar ?? null,
                        ],
                        'review' => $review->review,
                        'rating' => $review->rating,
                        'created_at' => $review->created_at->format('Y-m-d H:i:s'),
                    ]
                ]
            ], 201);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to submit review',
                'error' => $e->getMessage()
            ], 500);
        }
    });

    // Upload product
    Route::post('/upload', function (Request $request) {
        try {
            $request->validate([
                'product_id' => 'required|exists:products,id',
                'name' => 'sometimes|string|max:255',
            ]);

            $product = Product::findOrFail($request->product_id);

            // Check if user owns the product
            if ($product->user_id !== Auth::id()) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have permission to upload this product'
                ], 403);
            }

            $productName = $request->name ?? $product->name;

            if (empty($productName) || trim($productName) === '' || trim($productName) === 'N/A') {
                return response()->json([
                    'success' => false,
                    'message' => 'Please assign a name to your product before posting.'
                ], 422);
            }

            $product->update([
                'is_community_uploaded' => true,
                'name' => $productName,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Product uploaded successfully',
                'data' => [
                    'product' => [
                        'id' => $product->id,
                        'name' => $product->name,
                        'is_community_uploaded' => $product->is_community_uploaded,
                    ]
                ]
            ]);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to upload product',
                'error' => $e->getMessage()
            ], 500);
        }
    });

    // Remove product
    Route::post('/{id}/remove', function ($id) {
        try {
            $product = Product::findOrFail($id);

            // Check if user owns the product
            if ($product->user_id !== Auth::id()) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have permission to remove this product'
                ], 403);
            }

            $product->update([
                'is_community_uploaded' => false,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Product removed successfully',
                'data' => [
                    'product' => [
                        'id' => $product->id,
                        'name' => $product->name,
                        'is_community_uploaded' => $product->is_community_uploaded,
                    ]
                ]
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to remove product',
                'error' => $e->getMessage()
            ], 500);
        }
    });

    // Post new design (with image upload)
    Route::post('/post-design', function (Request $request) {
        try {
            $request->validate([
                'name' => 'required|string|max:255',
                'description' => 'required|string',
                'price' => 'required|numeric|min:0',
                'images.*' => 'image|mimes:jpeg,png,jpg,gif|max:2048',
                'meta_data' => 'sometimes|array',
            ]);

            $images = [];
            if ($request->hasFile('images')) {
                $s3Service = new \App\Services\S3StorageService();

                foreach ($request->file('images') as $index => $image) {
                    try {
                        $uniqueName = 'uploaded/' . uniqid('img_') . '_' . time() . '.' . $image->getClientOriginalExtension();
                        $filePath = "designs/uploaded/{$uniqueName}";
                        $storageResult = $s3Service->storeFile($filePath, file_get_contents($image), 'public');

                        if ($storageResult['success']) {
                            // Store full URL (S3 or local) including base path
                            $images["image_" . ($index + 1)] = $storageResult['url'];
                        } else {
                            Log::error('Failed to store product image', [
                                'error' => $storageResult['error'],
                                'index' => $index
                            ]);
                            throw new \Exception('Failed to store image: ' . $storageResult['error']);
                        }
                    } catch (\Exception $e) {
                        Log::error('Product image storage failed', [
                            'error' => $e->getMessage(),
                            'index' => $index
                        ]);
                        return response()->json([
                            'success' => false,
                            'message' => 'Failed to upload image: ' . $e->getMessage()
                        ], 500);
                    }
                }
            }

            $metaData = $request->meta_data ?? [];
            $metaData['description'] = $request->description;

            $product = Product::create([
                'name' => $request->name,
                'user_id' => Auth::id(),
                'meta_data' => json_encode($metaData),
                'images' => json_encode($images),
                'price' => $request->price,
                'is_community_uploaded' => true,
            ]);

            $imageUrlService = new ImageUrlService();
            $decodedImages = json_decode($product->images, true) ?? [];

            return response()->json([
                'success' => true,
                'message' => 'Design posted successfully!',
                'data' => [
                    'product' => [
                        'id' => $product->id,
                        'name' => $product->name,
                        'image' => $imageUrlService->getImageUrl($decodedImages['image_1'] ?? 'default.jpg'),
                        'price' => $product->price,
                        'is_community_uploaded' => $product->is_community_uploaded,
                        'created_at' => $product->created_at->format('Y-m-d H:i:s'),
                    ]
                ]
            ], 201);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Failed to create product', [
                'error' => $e->getMessage(),
                'user_id' => Auth::id()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to post design: ' . $e->getMessage()
            ], 500);
        }
    });
});

// User Profile API Routes
Route::prefix('user/profile')->group(function () {

    // Get user profile with products
    Route::get('/{id}', function (Request $request, $id) {
        try {
            // Find user by ID
            $user = User::find($id);

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found'
                ], 404);
            }

            // Check if user is active
            if (!$user->active) {
                return response()->json([
                    'success' => false,
                    'message' => 'User profile is not available'
                ], 404);
            }

            // Get pagination parameters
            $perPage = $request->get('per_page', 12);
            $page = $request->get('page', 1);
            $filter = $request->get('filter', 'all'); // 'all', 'community', 'private'

            // Build products query
            $productsQuery = Product::where('user_id', $user->id)
                ->where('is_active', true);

            // Apply filter
            if ($filter === 'community') {
                $productsQuery->where('is_community_uploaded', true);
            } elseif ($filter === 'private') {
                $productsQuery->where('is_community_uploaded', false);
            }
            // 'all' shows everything, no additional filter

            // Get paginated products
            $products = $productsQuery
                ->latest()
                ->paginate($perPage, ['*'], 'page', $page);

            // Calculate statistics
            $productIds = Product::where('user_id', $user->id)
                ->where('is_active', true)
                ->pluck('id');

            $totalProducts = $productIds->count();
            $totalLikes = Like::whereIn('product_id', $productIds)->count();
            $totalReviews = Review::whereIn('product_id', $productIds)->count();

            // Format products data
            $imageUrlService = new ImageUrlService();
            $productsData = $products->map(function ($product) use ($imageUrlService) {
                $metaData = json_decode($product->meta_data, true) ?? [];
                $images = json_decode($product->images, true) ?? [];

                return [
                    'id' => $product->id,
                    'name' => $product->name ?? 'Untitled',
                    'description' => $metaData['description'] ?? 'No description provided',
                    'image' => $imageUrlService->getImageUrl($images['image_1'] ?? 'default.jpg'),
                    'images' => collect($images)->map(function ($img) use ($imageUrlService) {
                        return $imageUrlService->getImageUrl($img);
                    })->values()->all(),
                    'price' => $product->getDisplayPrice(),
                    'meta_data' => $metaData,
                    'details' => $product->details,
                    'is_community_uploaded' => $product->is_community_uploaded,
                    'likes_count' => Like::where('product_id', $product->id)->count(),
                    'reviews_count' => Review::where('product_id', $product->id)->count(),
                    'created_at' => $product->created_at->format('Y-m-d H:i:s'),
                ];
            });

            // Format user profile data
            $profileData = [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'avatar' => $user->avatar,
                'phone' => $user->phone,
                'dob' => $user->dob ? $user->dob->format('Y-m-d') : null,
                'email_verified_at' => $user->email_verified_at ? $user->email_verified_at->format('Y-m-d H:i:s') : null,
                'created_at' => $user->created_at->format('Y-m-d H:i:s'),
                'statistics' => [
                    'products' => $totalProducts,
                    'total_likes' => $totalLikes,
                    'total_reviews' => $totalReviews,
                ]
            ];

            return response()->json([
                'success' => true,
                'data' => [
                    'profile' => $profileData,
                    'products' => $productsData,
                    'pagination' => [
                        'current_page' => $products->currentPage(),
                        'last_page' => $products->lastPage(),
                        'per_page' => $products->perPage(),
                        'total' => $products->total(),
                        'from' => $products->firstItem(),
                        'to' => $products->lastItem(),
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('User profile API error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch user profile',
                'error' => $e->getMessage()
            ], 500);
        }
    });
});

// Calculation API Routes
Route::prefix('calculate')->group(function () {

    // Calculate jewelry price
    Route::post('/price', function (Request $request) {
        try {
            // Validate request
            $request->validate([
                'ringSize' => 'required|numeric|min:3|max:13.5',
                'goldKarat' => 'required|string|in:10K,14K,18K',
                'goldType' => 'required|string|in:rose,yellow,white',
                'totalCaratWeight' => 'required|numeric|min:0',
                'quality' => 'sometimes|string|in:good,premium,excellent',
                'royalties' => 'sometimes|numeric|min:0',
            ]);

            // Get calculation data
            $data = [
                'ringSize' => number_format((float) $request->ringSize, 1, '.', ''),
                'goldKarat' => $request->goldKarat,
                'goldType' => $request->goldType,
                'totalCaratWeight' => $request->totalCaratWeight,
                'quality' => $request->quality ?? 'good',
            ];

            // Perform calculation
            $calculationService = new \App\Services\JewelryCalculationService();
            $result = $calculationService->calculatePrice($data);

            if (!$result['success']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Calculation failed',
                    'error' => $result['error'] ?? 'Unknown error occurred'
                ], 500);
            }

            // Get royalties if provided
            $royalties = $request->has('royalties') ? floatval($request->royalties) : 0;

            // Calculate total price including royalties
            $totalPriceWithRoyalties = $result['totalPrice'] + $royalties;

            return response()->json([
                'success' => true,
                'message' => 'success',
                'data' => [
                    'totalPrice' => $result['totalPrice'],
                    'totalPriceWithRoyalties' => $totalPriceWithRoyalties,
                    'royalties' => $royalties,
                    'commission' => $result['commission'],
                    'breakdown' => [
                        'goldWeight' => $result['goldWeight'],
                        'qualityCost' => $result['qualityCost'],
                        'metalCost' => $result['metalCost'],
                        'rodiumCost' => $result['rodiumCost'],
                        'workingChargesCost' => $result['workingChargesCost'],
                        'diamondSettingCost' => $result['diamondSettingCost'],
                        'certificationCost' => $result['certificationCost'],
                        'shipmentCost' => $result['shipmentCost'],
                        'baseSubtotal' => $result['baseSubtotal'],
                        'markupAmount' => $result['markupAmount'],
                        'baseTotalPrice' => $result['baseTotalPrice'],
                    ],
                    'quality' => [
                        'name' => $result['quality'],
                        'price' => $result['qualityPrice'],
                    ]
                ]
            ]);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Calculation API error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Calculation failed',
                'error' => $e->getMessage()
            ], 500);
        }
    });
});

// Image Generation API Routes
Route::middleware('auth:sanctum')->prefix('generate')->group(function () {

    // Generate jewelry image
    Route::post('/image', function (Request $request) {
        try {
            // Validate required fields
            $request->validate([
                'goldType' => 'required|string|in:rose,yellow,white',
                'goldKarat' => 'required|string|in:10K,14K,18K',
                'diamondShape' => 'required|string',
                'quality' => 'required|string|in:moissanites,lab_diamond_premium,lab_diamond_excellent,good,premium,excellent',
                'centerStoneCarat' => 'required|numeric|min:0',
                'totalCaratWeight' => 'required|numeric|min:0',
                'ringDesign' => 'sometimes|string',
                'ringSize' => 'sometimes|numeric',
                'price' => 'sometimes|numeric|min:0',
                'commission' => 'sometimes|numeric|min:0',
            ]);

            // Validate carat weights
            if ($request->totalCaratWeight < $request->centerStoneCarat) {
                return response()->json([
                    'success' => false,
                    'message' => 'Total carat weight cannot be smaller than center stone carat weight',
                    'errors' => [
                        'totalCaratWeight' => ['Total carat weight must be greater than or equal to center stone carat weight']
                    ]
                ], 422);
            }

            // Prepare data array (same format as web route expects)
            $data = [
                'goldType' => $request->goldType,
                'goldKarat' => $request->goldKarat,
                'diamondShape' => $request->diamondShape,
                'quality' => $request->quality,
                'centerStoneCarat' => $request->centerStoneCarat,
                'totalCaratWeight' => $request->totalCaratWeight,
                'ringDesign' => $request->ringDesign ?? '',
                'ringSize' => $request->ringSize ?? null,
                'price' => $request->price ?? 0,
                'commission' => $request->commission ?? 0,
            ];

            // Create a request with JSON content (as controller expects)
            $jsonRequest = Request::create('/generate-image', 'POST', [], [], [], [], json_encode($data));
            $jsonRequest->headers->set('Content-Type', 'application/json');

            // Call the controller method
            $controller = new \App\Http\Controllers\ImageGenerationController();
            $response = $controller->generateImage($jsonRequest);
            $responseData = json_decode($response->getContent(), true);

            if ($response->getStatusCode() !== 200 || !($responseData['success'] ?? false)) {
                return response()->json([
                    'success' => false,
                    'message' => $responseData['message'] ?? 'Image generation failed',
                    'error' => $responseData['error'] ?? 'Unknown error'
                ], $response->getStatusCode() !== 200 ? $response->getStatusCode() : 500);
            }

            // Get the created product
            $product = Product::find($responseData['item_id'] ?? null);

            if ($product) {
                $imageUrlService = new ImageUrlService();
                $images = json_decode($product->images, true) ?? [];
                $metaData = json_decode($product->meta_data, true) ?? [];

                return response()->json([
                    'success' => true,
                    'message' => 'success',
                    'data' => [
                        'product' => [
                            'id' => $product->id,
                            'name' => $product->name,
                            'image' => $imageUrlService->getImageUrl($images['image_1'] ?? 'default.jpg'),
                            'images' => collect($images)->map(function ($img) use ($imageUrlService) {
                                return $imageUrlService->getImageUrl($img);
                            })->values()->all(),
                            'price' => $product->getDisplayPrice(),
                            'meta_data' => $metaData,
                            'is_community_uploaded' => $product->is_community_uploaded,
                            'created_at' => $product->created_at->format('Y-m-d H:i:s'),
                        ],
                        'prompt' => $responseData['prompt'] ?? null,
                        'image_url' => $responseData['image_path'] ?? null,
                    ]
                ], 201);
            }

            return response()->json([
                'success' => true,
                'message' => 'success',
                'data' => [
                    'image_url' => $responseData['image_path'] ?? null,
                    'product_id' => $responseData['item_id'] ?? null,
                    'prompt' => $responseData['prompt'] ?? null,
                ]
            ], 201);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Image generation API error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Image generation failed',
                'error' => $e->getMessage()
            ], 500);
        }
    });
});