<?php

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use App\Http\Controllers\Api\Auth\GoogleAuthController;
use App\Http\Controllers\Api\Auth\FacebookAuthController;
use App\Http\Controllers\Api\Auth\SpaAuthController;
use App\Http\Controllers\Api\UserProfileController;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Mail;
use App\Mail\WelcomeMail;

// Product API Routes
use App\Http\Controllers\CommunityController;
use App\Models\Product;
use App\Models\ProductEngagement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderSubmission;
use App\Models\Cart;
use App\Models\CustomerInfo;
use App\Models\Tag;
use App\Services\ProductMediaStorage;
use App\Services\ImageUrlService;
use App\Services\S3StorageService;
use App\Services\PinataService;
use App\Services\BlockchainApiService;
use App\Models\AiModel;
use App\Models\Account;
use App\Models\Provider;
use Stripe\Stripe;
use Stripe\Checkout\Session as StripeSession;

Route::post('/register', [App\Http\Controllers\Api\Auth\RegisterController::class, 'register']);
Route::post('/login', [App\Http\Controllers\Api\Auth\LoginController::class, 'login']);
// Cookie-based auth for first-party SPA clients (Sanctum SPA mode)
Route::post('/spa/login', [SpaAuthController::class, 'login']);
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/spa/user', [SpaAuthController::class, 'me']);
    Route::post('/spa/logout', [SpaAuthController::class, 'logout']);
});

Route::middleware('auth:sanctum')->prefix('tags')->group(function () {
    Route::post('/create', function (Request $request) {
        try {
            $request->validate([
                'name' => 'required|string|max:255',
                'category' => 'nullable|string|max:255',
            ], [
                'name.required' => 'Tag name is required',
            ]);

            $name = trim($request->input('name'));
            $category = $request->input('category');
            $slug = Str::slug($name);

            $tag = Tag::firstOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'slug' => $slug,
                    'category' => $category,
                    'is_active' => true,
                ]
            );

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $tag->id,
                    'name' => $tag->name,
                    'slug' => $tag->slug,
                    'category' => $tag->category,
                ],
                'message' => $tag->wasRecentlyCreated ? 'Tag created successfully' : 'Tag already exists',
            ]);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Failed to create/get tag', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to create tag'
            ], 500);
        }
    });
});

Route::prefix('password')->group(function () {

    Route::post('/forgot', [App\Http\Controllers\Api\Auth\PasswordForgotController::class, 'forgot']);
    Route::post('/reset', [App\Http\Controllers\Api\Auth\PasswordResetController::class, 'reset']);
    Route::post('/validate-token', [App\Http\Controllers\Api\Auth\validateTokenController::class, 'validateToken']);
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
                return redirect()->away(env('API_FRONTEND_URL', 'https://takshila.cloud') . '?status=invalid');
            }

            // If already verified → redirect
            if ($user->hasVerifiedEmail()) {
                return redirect()->away(env('API_FRONTEND_URL', 'https://takshila.cloud') . '?status=already_verified');
            }

            // Mark email as verified
            if ($user->markEmailAsVerified()) {
                // Send welcome email after successful verification
                try {
                    Mail::to($user->email)->send(new WelcomeMail($user));
                } catch (\Exception $e) {
                    Log::error('Welcome email failed for user ID ' . $user->id . ' | Error: ' . $e->getMessage());
                }
                
                return redirect()->away(env('API_FRONTEND_URL', 'https://takshila.cloud') . '?status=verified');
            }

            return redirect()->away(env('API_FRONTEND_URL', 'https://takshila.cloud') . '?status=failed');

        } catch (\Exception $e) {
            Log::error('Email verification error: ' . $e->getMessage());
            return redirect()->away(env('API_FRONTEND_URL', 'https://takshila.cloud') . '?status=error');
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

// Public user profile by username (no auth)
Route::get('/user/profile/{username}', [UserProfileController::class, 'publicShow']);

// Protected Routes Group
Route::middleware('auth:sanctum')->group(function () {

    // Get user profile (basic)
    Route::get('/user', function (Request $request) {
        $user = $request->user();

        return response()->json([
            'success' => true,
            'data' => [
                'user' => $user->toApiAuthPayload(),
            ]
        ]);
    });

    // Authenticated user profile with paginated products (?products_filter=all|community|non_community&page=&per_page=&include_inactive=)
    Route::get('/user/profile', [UserProfileController::class, 'show']);

    // Update User Profile
    Route::put('/user', function (Request $request) {
        try {
            $user = $request->user();

            $request->validate([
                'name' => 'sometimes|string|max:255',
                'username' => 'sometimes|string|max:255|unique:users,username,' . $user->id,
                'phone' => 'sometimes|nullable|string|max:20',
                'dob' => 'sometimes|nullable|date',
                'school' => 'sometimes|nullable|string|max:255',
                'bio' => 'sometimes|nullable|string|max:2000',
                'social_links' => 'sometimes|nullable|array',
                'social_links_json' => 'sometimes|nullable|string',
                'avatar_file' => 'sometimes|nullable|image|mimes:jpeg,jpg,png,webp|max:5120',
                'banner_file' => 'sometimes|nullable|image|mimes:jpeg,jpg,png,webp|max:10240',
                'intro_video_file' => 'sometimes|nullable|file|mimes:mp4,mov,avi,mkv,webm|max:10240',
                'remove_avatar' => 'sometimes|boolean',
                'remove_banner' => 'sometimes|boolean',
                'remove_intro_video' => 'sometimes|boolean',
            ]);

            $updateData = [];

            // Allow clearing fields by sending empty string
            if ($request->has('name')) {
                $updateData['name'] = trim((string) $request->input('name'));
            }
            if ($request->has('username')) {
                $updateData['username'] = trim((string) $request->input('username'));
            }
            if ($request->has('phone')) {
                $phone = trim((string) $request->input('phone'));
                $updateData['phone'] = $phone === '' ? null : $phone;
            }
            if ($request->has('dob')) {
                $dob = trim((string) $request->input('dob'));
                $updateData['dob'] = $dob === '' ? null : $dob;
            }
            if ($request->has('school')) {
                $school = trim((string) $request->input('school'));
                $updateData['school'] = $school === '' ? null : $school;
            }
            if ($request->has('bio')) {
                $bio = trim((string) $request->input('bio'));
                $updateData['bio'] = $bio === '' ? null : $bio;
            }
            if ($request->has('social_links') && is_array($request->input('social_links'))) {
                $updateData['social_links'] = $request->input('social_links');
            }

            // Allow clearing social links by sending empty string or "{}"
            if ($request->has('social_links_json')) {
                $raw = (string) $request->input('social_links_json');
                $trimmed = trim($raw);

                if ($trimmed === '') {
                    $updateData['social_links'] = [];
                } else {
                    $decodedSocialLinks = json_decode($trimmed, true);
                    if (json_last_error() !== JSON_ERROR_NONE || !is_array($decodedSocialLinks)) {
                        throw ValidationException::withMessages([
                            'social_links_json' => ['social_links_json must be a valid JSON object'],
                        ]);
                    }
                    $updateData['social_links'] = $decodedSocialLinks;
                }
            }

            $s3StorageService = new S3StorageService();

            if ($request->hasFile('avatar_file')) {
                $avatarFile = $request->file('avatar_file');
                $avatarFileName = 'uploads/profiles/' . $user->id . '/avatar_' . uniqid() . '.' . strtolower($avatarFile->getClientOriginalExtension());
                $avatarContent = file_get_contents($avatarFile->getRealPath());
                $avatarResult = $s3StorageService->storeFile($avatarFileName, $avatarContent, 'public');

                if (!$avatarResult['success']) {
                    throw new \Exception('Failed to upload avatar file');
                }
                $updateData['avatar'] = $avatarResult['path'];
            }

            if ($request->boolean('remove_avatar')) {
                $updateData['avatar'] = null;
            }

            if ($request->hasFile('banner_file')) {
                $bannerFile = $request->file('banner_file');
                $bannerFileName = 'uploads/profiles/' . $user->id . '/banner_' . uniqid() . '.' . strtolower($bannerFile->getClientOriginalExtension());
                $bannerContent = file_get_contents($bannerFile->getRealPath());
                $bannerResult = $s3StorageService->storeFile($bannerFileName, $bannerContent, 'public');

                if (!$bannerResult['success']) {
                    throw new \Exception('Failed to upload banner file');
                }
                $updateData['banner'] = $bannerResult['path'];
            }

            if ($request->boolean('remove_banner')) {
                $updateData['banner'] = null;
            }

            if ($request->hasFile('intro_video_file')) {
                $introVideoFile = $request->file('intro_video_file');
                $introVideoFileName = 'uploads/profiles/' . $user->id . '/intro_' . uniqid() . '.' . strtolower($introVideoFile->getClientOriginalExtension());
                $introVideoContent = file_get_contents($introVideoFile->getRealPath());
                $introVideoResult = $s3StorageService->storeFile($introVideoFileName, $introVideoContent, 'public');

                if (!$introVideoResult['success']) {
                    throw new \Exception('Failed to upload intro video');
                }
                $updateData['intro_video'] = $introVideoResult['path'];
            }

            if ($request->boolean('remove_intro_video')) {
                $updateData['intro_video'] = null;
            }

            if (empty($updateData)) {
                throw ValidationException::withMessages([
                    'request' => ['No profile changes were provided'],
                ]);
            }

            $user->update($updateData);
            $user->refresh();

            return response()->json([
                'success' => true,
                'message' => 'Profile updated successfully',
                'data' => [
                    'user' => $user->toApiAuthPayload(),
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
            // Backward compatible: revoke token (if any) + end session (if any).
            $token = $request->user()?->currentAccessToken();
            // In Sanctum SPA (cookie/session) mode, currentAccessToken() is a TransientToken
            // which does not support deletion. Only delete if the token is deletable.
            if ($token && method_exists($token, 'delete')) {
                $token->delete();
            }

            Auth::guard('web')->logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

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
Route::get('/product-types', function () {
    try {
        $types = \App\Models\ProductType::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'slug', 'name', 'parent_id', 'sort_order']);

        return response()->json([
            'success' => true,
            'data' => [
                'product_types' => $types,
            ],
        ]);
    } catch (\Exception $e) {
        Log::error('product-types list: ' . $e->getMessage());

        return response()->json([
            'success' => false,
            'message' => 'Failed to load product types',
        ], 500);
    }
});

// Public Product Routes
Route::prefix('product')->group(function () {

    // Facebook crawler/meta tags endpoint for products
    Route::get('/{id}/share-meta', function (Request $request, $id) {
        try {
            $product = Product::with('user')->findOrFail($id);

            // Check if request is from Facebook/Meta crawler
            $userAgent = $request->header('User-Agent', '');
            $isFacebookCrawler = preg_match('/facebookexternalhit|Facebot|MetaBot|facebook/i', $userAgent);

            // If not a Facebook crawler, redirect to frontend URL
            if (!$isFacebookCrawler) {
                $frontendUrl = env('API_FRONTEND_URL', 'https://takshila.co');
                $redirectUrl = rtrim($frontendUrl, '/') . '/product/' . $id;
                return redirect()->away($redirectUrl);
            }

            $imageUrlService = new ImageUrlService();
            $metaData = json_decode($product->meta_data, true) ?? [];
            $images = json_decode($product->images, true) ?? [];

            $title = $product->name ?? 'Product Details';
            $description = $metaData['description'] ?? 'Check out this amazing product!';
            $imageUrl = $imageUrlService->getImageUrl($images['image_1'] ?? 'default.jpg');
            $apiUrl = env('APP_URL', url('/'));
            $pageUrl = rtrim($apiUrl, '/') . "/api/v1/product/{$id}/share-meta";
            $siteName = 'Takshila';

            $html = '<!doctype html><html lang="en"><head>'
                . '<meta charset="utf-8">'
                . '<title>' . e($title) . ' | ' . e($siteName) . '</title>'
                . '<meta property="og:title" content="' . e($title) . '">'
                . '<meta property="og:description" content="' . e($description) . '">'
                . '<meta property="og:image" content="' . e($imageUrl) . '">'
                . '<meta property="og:url" content="' . e($pageUrl) . '">'
                . '<meta property="og:type" content="website">'
                . '<meta property="og:site_name" content="' . e($siteName) . '">'
                . '<meta name="twitter:card" content="summary_large_image">'
                . '<meta name="twitter:title" content="' . e($title) . '">'
                . '<meta name="twitter:description" content="' . e($description) . '">'
                . '<meta name="twitter:image" content="' . e($imageUrl) . '">'
                . '<link rel="canonical" href="' . e($pageUrl) . '">'
                . '</head><body>'
                . '<p>Sharing <strong>' . e($title) . '</strong> from ' . e($siteName) . '.</p>'
                . '</body></html>';

            return response($html, 200)->header('Content-Type', 'text/html; charset=UTF-8');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response('<!doctype html><html><head><meta charset="utf-8"><title>Product not found</title></head><body><h1>Product not found</h1></body></html>', 404)
                ->header('Content-Type', 'text/html; charset=UTF-8');
        } catch (\Exception $e) {
            return response('<!doctype html><html><head><meta charset="utf-8"><title>Error</title></head><body><h1>Failed to generate share metadata</h1></body></html>', 500)
                ->header('Content-Type', 'text/html; charset=UTF-8');
        }
    });

    // Get all engagements (likes, comments, ratings) for a product - public
    Route::get('/{id}/engagements', function ($id) {
        try {
            $product = Product::findOrFail($id);

            // Get all engagements with user relationship
            $engagements = ProductEngagement::with('user')
                ->where('product_id', $id)
                ->latest()
                ->get();

            // Separate by type
            $likes = $engagements->where('type', 'like')->map(function ($engagement) {
                return [
                    'id' => $engagement->id,
                    'user' => [
                        'id' => $engagement->user->id ?? null,
                        'name' => $engagement->user->name ?? 'Unknown User',
                        'username' => $engagement->user->username ?? null,
                        'avatar' => $engagement->user->avatar ?? null,
                    ],
                    'created_at' => $engagement->created_at->format('Y-m-d H:i:s'),
                ];
            });

            $comments = $engagements->where('type', 'comment')->map(function ($engagement) {
                return [
                    'id' => $engagement->id,
                    'user' => [
                        'id' => $engagement->user->id ?? null,
                        'name' => $engagement->user->name ?? 'Unknown User',
                        'username' => $engagement->user->username ?? null,
                        'avatar' => $engagement->user->avatar ?? null,
                    ],
                    'comment' => $engagement->comment,
                    'created_at' => $engagement->created_at->format('Y-m-d H:i:s'),
                ];
            });

            $ratings = $engagements->where('type', 'rating')->map(function ($engagement) {
                return [
                    'id' => $engagement->id,
                    'user' => [
                        'id' => $engagement->user->id ?? null,
                        'name' => $engagement->user->name ?? 'Unknown User',
                        'username' => $engagement->user->username ?? null,
                        'avatar' => $engagement->user->avatar ?? null,
                    ],
                    'comment' => $engagement->comment,
                    'rating' => $engagement->rating,
                    'created_at' => $engagement->created_at->format('Y-m-d H:i:s'),
                ];
            });

            // Check if authenticated user has liked
            $user = auth('sanctum')->user();
            $userLiked = $user && $engagements->where('type', 'like')
                ->where('user_id', $user->id)
                ->isNotEmpty();

            return response()->json([
                'success' => true,
                'data' => [
                    'likes' => [
                        'count' => $likes->count(),
                        'is_liked' => $userLiked,
                        'list' => $likes->values(),
                    ],
                    'comments' => [
                        'count' => $comments->count(),
                        'list' => $comments->values(),
                    ],
                    'ratings' => [
                        'count' => $ratings->count(),
                        'average' => $ratings->count() > 0 ? round($ratings->avg('rating'), 2) : 0,
                        'list' => $ratings->values(),
                    ],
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
                'message' => 'Failed to fetch engagements',
                'error' => $e->getMessage()
            ], 500);
        }
    });

    // Get all products (paginated)
    Route::get('/', function (Request $request) {
        try {
              $request->validate([
                'product_type_id' => 'sometimes|integer|exists:product_types,id',
            ]);
            $perPage = $request->get('per_page', 12);
            $page = $request->get('page', 1);

            $user = auth('sanctum')->user();

            $productsQuery = Product::query()
                ->where('is_community_uploaded', true)
                ->where('is_active', true)
                ->with(['user', 'productType']);

            if ($request->filled('product_type_id')) {
                $productsQuery->where('product_type_id', (int) $request->input('product_type_id'));
            }

            if ($user) {
                $preferenceSubQuery = DB::table('product_tags as pt')
                    ->join('user_tags as ut', function ($join) use ($user) {
                        $join->on('ut.tag_id', '=', 'pt.tag_id')
                            ->where('ut.user_id', '=', $user->id);
                    })
                    ->selectRaw('pt.product_id, SUM(ut.weight) as preference_score')
                    ->groupBy('pt.product_id');

                $productsQuery
                    ->leftJoinSub($preferenceSubQuery, 'pref', function ($join) {
                        $join->on('products.id', '=', 'pref.product_id');
                    })
                    ->select('products.*')
                    ->selectRaw('COALESCE(pref.preference_score, 0) as preference_score');
            }

            $productsQuery->withEngagementStats();

            if ($user) {
                $productsQuery
                    ->orderByDesc('preference_score')
                    ->orderByDesc('products.created_at');
            } else {
                $productsQuery
                    ->orderByDesc('likes_count')
                    ->orderByDesc('comments_count')
                    ->orderByDesc('average_rating')
                    ->orderByDesc('ratings_count')
                    ->orderByDesc('products.created_at');
            }

            $generatedImages = $productsQuery->paginate($perPage, ['*'], 'page', $page);

            $imageUrlService = new ImageUrlService();

            // Get authenticated user and their liked/rated products (optimize to avoid N+1 queries)
            $userLikedProductIds = [];
            $userRatedProductIds = [];
            $userRatings = [];
            if ($user) {
                $userLikedProductIds = ProductEngagement::where('user_id', $user->id)
                    ->where('type', 'like')
                    ->pluck('product_id')
                    ->toArray();
                $userRatings = ProductEngagement::where('user_id', $user->id)
                    ->where('type', 'rating')
                    ->pluck('rating', 'product_id')
                    ->toArray();
                $userRatedProductIds = array_keys($userRatings);
            }

            $apiUrl = env('APP_URL', url('/'));

            $data = $generatedImages->map(function ($item) use ($imageUrlService, $userLikedProductIds, $userRatedProductIds, $userRatings, $apiUrl) {
                $metaData = json_decode($item->meta_data, true) ?? [];
                $images = json_decode($item->images, true) ?? [];
                $metaForApi = Product::metaDataForApiResponse($metaData);

                // Build share URL pointing to meta tags endpoint
                $shareMetaUrl = rtrim($apiUrl, '/') . "/api/v1/product/{$item->id}/share-meta";
                $facebookShareUrl = 'https://www.facebook.com/sharer/sharer.php?u=' . urlencode($shareMetaUrl);

                return [
                    'id' => $item->id,
                    'name' => $item->name ?? 'Untitled',
                    'preference_score' => isset($item->preference_score) ? (float) $item->preference_score : 0,
                    'user' => [
                        'id' => $item->user->id ?? null,
                        'name' => $item->user->name ?? 'Unknown User',
                        'username' => $item->user->username ?? null,
                        'avatar' => $item->user->avatar ?? null,
                    ],
                    'description' => $metaData['description'] ?? '',
                    'image' => $imageUrlService->getImageUrl($images['image_1'] ?? 'default.jpg'),
                    'images' => collect($images)->map(function ($img) use ($imageUrlService) {
                        return $imageUrlService->getImageUrl($imageUrlService->resolveStoredPath($img));
                    })->values()->all(),
                    'price' => $item->getDisplayPrice(),
                    'product_type' => Product::productTypeForApi($item->productType),
                    'meta_data' => $metaForApi,
                    'likes_count' => $item->getLikesCount(),
                    'comments_count' => $item->getCommentsCount(),
                    'ratings_count' => $item->getRatingsCount(),
                    'average_rating' => $item->getAverageRating(),
                    'is_liked' => in_array($item->id, $userLikedProductIds),
                    'is_rated' => in_array($item->id, $userRatedProductIds),
                    'user_rating' => $userRatings[$item->id] ?? null,
                    'facebook_share_url' => $facebookShareUrl,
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
            $product = Product::with(['user', 'productType'])
                ->withEngagementStats()
                ->findOrFail($id);

            // if (!$product->is_community_uploaded || !$product->is_active) {
            //     return response()->json([
            //         'success' => false,
            //         'message' => 'Product not found or not available'
            //     ], 404);
            // }

            // Fetch all comments (both 'comment' and 'rating' types) with user relationship
            $comments = ProductEngagement::with('user')
                ->where('product_id', $id)
                ->whereIn('type', ['comment', 'rating'])
                ->latest()
                ->get()
                ->map(function ($engagement) {
                    return [
                        'id' => $engagement->id,
                        'user' => [
                            'id' => $engagement->user->id ?? null,
                            'name' => $engagement->user->name ?? 'Unknown User',
                            'username' => $engagement->user->username ?? null,
                            'avatar' => $engagement->user->avatar ?? null,
                        ],
                        'comment' => $engagement->comment,
                        'rating' => $engagement->rating, // Will be null for 'comment' type
                        'created_at' => $engagement->created_at->format('Y-m-d H:i:s'),
                    ];
                });

            $user = auth('sanctum')->user();
            $userLiked = $user ? $product->isLikedBy($user->id) : false;
            $userRated = $user ? $product->isRatedBy($user->id) : false;
            $userRating = $user ? $product->getUserRating($user->id) : null;

            $imageUrlService = new ImageUrlService();
            $metaData = json_decode($product->meta_data, true) ?? [];
            $metaForApi = Product::metaDataForApiResponse($metaData);
            $images = json_decode($product->images, true) ?? [];

            // Extract description from meta_data
            $description = $metaData['description'] ?? '';

            // Build share URL pointing to meta tags endpoint
            $apiUrl = env('APP_URL', url('/'));
            $shareMetaUrl = rtrim($apiUrl, '/') . "/api/v1/product/{$product->id}/share-meta";
            $facebookShareUrl = 'https://www.facebook.com/sharer/sharer.php?u=' . urlencode($shareMetaUrl);

            $productData = [
                'id' => $product->id,
                'name' => $product->name ?? 'Untitled',
                'user' => [
                    'id' => $product->user->id ?? null,
                    'name' => $product->user->name ?? 'Unknown User',
                    'username' => $product->user->username ?? null,
                    'avatar' => $product->user->avatar ?? null,
                ],
                'description' => $description,
                'image' => $imageUrlService->getProductImageUrl($product),
                'images' => array_values($imageUrlService->getProductImageUrls($product)),
                'price' => $product->isCustomListing()
                    ? (float) ($product->price ?? 0)
                    : $product->getDisplayPrice(),
                'meta_data' => $metaForApi,
                'attributes' => $metaForApi,
                'details' => $description,
                'product_category' => $product->product_category,
                'product_type_label' => $product->product_type,
                'content_type' => $product->content_type,
                'product_media_input' => $product->media_input,
                'content_media_input' => $product->content_media_input,
                'media_input' => $product->media_input,
                'content_media' => ProductMediaStorage::urlsForApi(
                    is_array(($metaData['content_media'] ?? null)) ? $metaData['content_media'] : []
                ),
                'product_type' => Product::productTypeForApi($product->productType),
                'likes_count' => $product->getLikesCount(),
                'comments_count' => $product->getCommentsCount(),
                'ratings_count' => $product->getRatingsCount(),
                'average_rating' => $product->getAverageRating(),
                'is_liked' => $userLiked,
                'is_rated' => $userRated,
                'user_rating' => $userRating,
                'facebook_share_url' => $facebookShareUrl,
                'comments' => $comments,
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

    // Unified engagement endpoint (like, comment, rating)
    Route::post('/{id}/engage', function (Request $request, $id) {
        try {
            // Validate request
            $request->validate([
                'type' => 'required|string|in:like,comment,rating',
                'status' => 'required_if:type,like|nullable',
                'comment' => 'required_if:type,comment|nullable|string|max:1000',
                'rating' => 'required_if:type,rating|nullable|numeric|min:0|max:10',
            ], [
                'type.required' => 'Engagement type is required',
                'type.in' => 'Engagement type must be one of: like, comment, rating',
                'status.required_if' => 'Status is required for like type',
                'comment.required_if' => 'Comment is required for comment type',
                'rating.required_if' => 'Rating is required for rating type',
                'rating.numeric' => 'Rating must be a number',
                'rating.min' => 'Rating must be at least 0',
                'rating.max' => 'Rating must be at most 10',
            ]);

            $type = $request->type;
            $userId = Auth::id();

            // Verify product exists
            $product = Product::find($id);
            if (!$product) {
                return response()->json([
                    'success' => false,
                    'message' => 'Product not found'
                ], 404);
            }

            // Check if product is available for engagement
            if (!$product->is_community_uploaded || !$product->is_active) {
                return response()->json([
                    'success' => false,
                    'message' => 'Product not found or not available'
                ], 404);
            }

            $response = [];
            $statusCode = 201; // Default status code

            // Handle different engagement types
            switch ($type) {
                case 'like':
                    // Get status from request (convert to boolean if needed)
                    $status = filter_var($request->status, FILTER_VALIDATE_BOOLEAN);
                    
                    // Check if engagement exists
                    $engagement = ProductEngagement::where('product_id', $id)
                        ->where('user_id', $userId)
                        ->where('type', 'like')
                        ->first();

                    if ($status) {
                        // Like: Create or keep the like
                        if (!$engagement) {
                            ProductEngagement::create([
                                'user_id' => $userId,
                                'product_id' => $id,
                                'type' => 'like',
                            ]);
                            $statusCode = 201; // Create operation
                        } else {
                            $statusCode = 200; // Already exists
                        }
                        $liked = true;
                        $message = 'Product liked successfully';
                    } else {
                        // Unlike: Remove the like
                        if ($engagement) {
                            $engagement->delete();
                            $statusCode = 200; // Delete operation
                        } else {
                            $statusCode = 200; // Already unliked
                        }
                        $liked = false;
                        $message = 'Product unliked successfully';
                    }

                    // Reload product to get accurate engagement stats
                    $product = Product::withEngagementStats()->findOrFail($id);

                    $response = [
                        'success' => true,
                        'message' => $message,
                        'data' => [
                            'type' => 'like',
                            'liked' => $liked,
                            'comments_count' => $product->getCommentsCount(),
                            'ratings_count' => $product->getRatingsCount(),
                            'likes_count' => $product->getLikesCount(),
                        ]
                    ];
                    break;

                case 'comment':
                    // Add comment
                    $engagement = ProductEngagement::create([
                        'user_id' => $userId,
                        'product_id' => $id,
                        'type' => 'comment',
                        'comment' => $request->comment,
                    ]);

                    $engagement->load('user');

                    // Reload product to get accurate engagement stats
                    $product = Product::withEngagementStats()->findOrFail($id);

                    $response = [
                        'success' => true,
                        'message' => 'Comment added successfully',
                        'data' => [
                            'type' => 'comment',
                            'comment' => [
                                'id' => $engagement->id,
                                'user' => [
                                    'id' => $engagement->user->id ?? null,
                                    'name' => $engagement->user->name ?? 'Unknown User',
                                    'username' => $engagement->user->username ?? null,
                                    'avatar' => $engagement->user->avatar ?? null,
                                ],
                                'comment' => $engagement->comment,
                                'created_at' => $engagement->created_at->format('Y-m-d H:i:s'),
                            ],
                            'comments_count' => $product->getCommentsCount(),
                            'ratings_count' => $product->getRatingsCount(),
                            'likes_count' => $product->getLikesCount(),
                        ]
                    ];
                    break;

                case 'rating':
                    // Add or update rating (one rating per user per product)
                    $engagement = ProductEngagement::updateOrCreate(
                        [
                            'user_id' => $userId,
                            'product_id' => $id,
                            'type' => 'rating',
                        ],
                        [
                            'comment' => $request->comment,
                            'rating' => $request->rating,
                        ]
                    );

                    $engagement->load('user');

                    // Reload product to get accurate engagement stats
                    $product = Product::withEngagementStats()->findOrFail($id);

                    $response = [
                        'success' => true,
                        'message' => 'Rating submitted successfully',
                        'data' => [
                            'type' => 'rating',
                            'review' => [
                                'id' => $engagement->id,
                                'user' => [
                                    'id' => $engagement->user->id ?? null,
                                    'name' => $engagement->user->name ?? 'Unknown User',
                                    'username' => $engagement->user->username ?? null,
                                    'avatar' => $engagement->user->avatar ?? null,
                                ],
                                'comment' => $engagement->comment,
                                'rating' => $engagement->rating,
                                'created_at' => $engagement->created_at->format('Y-m-d H:i:s'),
                            ],
                            'comments_count' => $product->getCommentsCount(),
                            'ratings_count' => $product->getRatingsCount(),
                            'likes_count' => $product->getLikesCount(),
                            'average_rating' => $product->getAverageRating(),
                        ]
                    ];
                    break;
            }

            return response()->json($response, $statusCode);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to process engagement: ' . $e->getMessage()
            ], 500);
        }
    });

    // Get tags assigned to a product (owner-only)
    Route::get('/{id}/tags', function ($id) {
        try {
            $product = Product::with('tags')->findOrFail($id);

            if ($product->user_id !== Auth::id()) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have permission to view tags for this product'
                ], 403);
            }

            $tags = $product->tags->map(function ($tag) {
                return [
                    'id' => $tag->id,
                    'name' => $tag->name,
                    'slug' => $tag->slug,
                    'category' => $tag->category,
                ];
            })->values();

            return response()->json([
                'success' => true,
                'data' => [
                    'product_id' => $product->id,
                    'tags' => $tags,
                ]
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found'
            ], 404);
        } catch (\Exception $e) {
            Log::error('Failed to fetch product tags', [
                'product_id' => $id,
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch product tags'
            ], 500);
        }
    });

    // Sync tags assigned to a product (owner-only)
    Route::post('/{id}/tags', function (Request $request, $id) {
        try {
            $request->validate([
                'tag_ids' => 'present|array',
                'tag_ids.*' => 'integer|exists:tags,id',
            ], [
                'tag_ids.present' => 'tag_ids is required',
                'tag_ids.array' => 'tag_ids must be an array',
                'tag_ids.*.exists' => 'One or more tags do not exist',
            ]);

            $product = Product::with('tags')->findOrFail($id);

            if ($product->user_id !== Auth::id()) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have permission to update tags for this product'
                ], 403);
            }

            $tagIds = array_values(array_unique(array_map('intval', $request->input('tag_ids', []))));

            $syncData = [];
            foreach ($tagIds as $tagId) {
                $syncData[$tagId] = ['source' => 'manual'];
            }

            $product->tags()->sync($syncData);
            $product->load('tags');

            $tags = $product->tags->map(function ($tag) {
                return [
                    'id' => $tag->id,
                    'name' => $tag->name,
                    'slug' => $tag->slug,
                    'category' => $tag->category,
                ];
            })->values();

            return response()->json([
                'success' => true,
                'message' => 'Tags updated successfully',
                'data' => [
                    'product_id' => $product->id,
                    'tags' => $tags,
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
            Log::error('Failed to update product tags', [
                'product_id' => $id,
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update product tags'
            ], 500);
        }
    });

    // Upload product
    Route::post('/upload', function (Request $request) {
        try {
            $request->validate([
                'product_id' => ['required', Rule::exists('products', 'id')->whereNull('deleted_at')],
                'name' => 'sometimes|string|max:255',
            ]);

            $product = Product::with('productType')->findOrFail($request->product_id);
            // Check if user owns the product
            if ($product->user_id !== Auth::id()) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have permission to upload this product'
                ], 403);
            }

            $productName = $request->name ?? $product->name;

            if (empty($productName) || trim($productName) === '') {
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
                        'product_type' => Product::productTypeForApi($product->productType),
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
            $product = Product::with('productType')->findOrFail($id);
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
                        'product_type' => Product::productTypeForApi($product->productType),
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
                'images' => 'required|array|min:1',
                'images.*' => 'image|mimes:jpeg,png,jpg,gif|max:2048',
                'meta_data' => 'sometimes|array',
                'is_community_uploaded' => 'sometimes|boolean',
                'product_type_id' => ['nullable', 'integer', Rule::exists('product_types', 'id')->where('is_active', 1)],
                'product_type_slug' => ['nullable', 'string', 'max:64', Rule::exists('product_types', 'slug')->where('is_active', 1)],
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
            $typeId = Product::resolveProductTypeIdFromRequest($request, true);

            $product = Product::create([
                'name' => $request->name,
                'user_id' => Auth::id(),
                'product_category' => 'jewellery',
                'product_type_id' => $typeId,
                'meta_data' => json_encode($metaData),
                'images' => json_encode($images),
                'price' => $request->price,
                'is_community_uploaded' => $request->boolean('is_community_uploaded', false),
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
                        'product_type' => Product::productTypeForApi($product->loadMissing('productType')->productType),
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

    // Update product details (name, description, meta_data, images)
    Route::post('/{id}/update', function (Request $request, $id) {
        try {
            // All fields are optional - user can update single or multiple fields
            $rules = [
                'name' => 'nullable|string|max:255',
                'description' => 'nullable|string|max:1000',
                'images.*' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
                'delete_images' => 'nullable|array',
                'delete_images.*' => 'nullable|string',
                'replace_all_images' => 'nullable|boolean',
                'ringSize' => 'nullable|numeric|min:3|max:13.5',
                'weight' => 'nullable|numeric|min:0',
                'metalType' => 'nullable|string|in:gold,silver',
                'stoneType' => 'nullable|string|in:diamond,moissanite',
                'totalCaratWeight' => 'nullable|numeric|min:0',
                'diamondShape' => 'nullable|string',
                'centerStoneCarat' => 'nullable|numeric|min:0',
                'royalties' => 'nullable|numeric|min:0',
                'goldKarat' => 'nullable|string|in:10K,14K,18K',
                'goldType' => 'nullable|string|in:rose,yellow,white',
                'quality' => 'nullable|string|in:good,premium,excellent',
                'product_type_id' => ['nullable', 'integer', Rule::exists('product_types', 'id')->where('is_active', 1)],
                'product_type_slug' => ['nullable', 'string', 'max:64', Rule::exists('product_types', 'slug')->where('is_active', 1)],
                'product_category' => 'nullable|string|max:255',
            ];

            $request->validate($rules, [
                'name.string' => 'Product name must be text.',
                'name.max' => 'Product name cannot exceed 255 characters.',
                'description.string' => 'Description must be text.',
                'description.max' => 'Description cannot exceed 1000 characters.',
                'images.*.image' => 'Each image must be a valid image file.',
                'images.*.mimes' => 'Images must be jpeg, png, jpg, or gif format.',
                'images.*.max' => 'Each image cannot exceed 2MB.',
                'delete_images.array' => 'Delete images must be an array.',
                'delete_images.*.string' => 'Delete images must be file names (strings).',
                'replace_all_images.boolean' => 'Replace all images must be true or false.',
                'ringSize.numeric' => 'Ring size must be a number.',
                'ringSize.min' => 'Ring size must be at least 3.',
                'ringSize.max' => 'Ring size cannot exceed 13.5.',
                'metalType.in' => 'Metal type must be gold or silver.',
                'stoneType.in' => 'Stone type must be diamond or moissanite.',
                'totalCaratWeight.numeric' => 'Total carat weight must be a number.',
                'totalCaratWeight.min' => 'Total carat weight must be at least 0.',
                'goldKarat.in' => 'Gold karat must be 10K, 14K, or 18K.',
                'goldType.in' => 'Gold type must be rose, yellow, or white.',
                'quality.in' => 'Quality must be good, premium, or excellent.',
            ]);

            $product = Product::findOrFail($id);

            // Check if user owns the product
            if ($product->user_id !== Auth::id()) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have permission to update this product'
                ], 403);
            }

            // Update product name only if provided
            if ($request->has('name')) {
                $product->name = $request->name;
            }

            // Load existing meta_data
            $metaData = [];
            if (is_array($product->meta_data)) {
                $metaData = $product->meta_data;
            } elseif (is_string($product->meta_data)) {
                $metaData = json_decode($product->meta_data, true) ?? [];
            }

            // Update description in meta_data only if provided
            if ($request->has('description')) {
                $metaData['description'] = $request->description ?? null;
            }

            // Update meta_data fields if provided
            $metaDataFields = [
                'ringSize',
                 'weight',
                'lengthInches',
                'metalType',
                'stoneType',
                'goldKarat',
                'goldType',
                'quality',
                'diamondShape',
                'centerStoneCarat',
                'totalCaratWeight',
                'royalties'
            ];

            foreach ($metaDataFields as $field) {
                if ($request->has($field)) {
                    // Format ringSize to decimal
                    if ($field === 'ringSize' && $request->has($field)) {
                        $metaData[$field] = number_format((float) $request->$field, 1, '.', '');
                    } else {
                        $metaData[$field] = $request->$field;
                    }
                }
            }
            if ($request->filled('product_type_slug') || $request->filled('product_type_id')) {
                $typeId = Product::resolveProductTypeIdFromRequest($request, false);
                if ($typeId !== null) {
                    $product->product_type_id = $typeId;
                }
            }

            if ($request->has('product_category')) {
                $product->product_category = $request->filled('product_category')
                    ? $request->input('product_category')
                    : null;
            }

            // Handle image management
            $existingImages = [];
            if (is_array($product->images)) {
                $existingImages = $product->images;
            } elseif (is_string($product->images)) {
                $existingImages = json_decode($product->images, true) ?? [];
            }

            $s3Service = new \App\Services\S3StorageService();

            // Helper function to extract storage path from URL or path
            $extractStoragePath = function ($imageValue) {
                if (empty($imageValue)) {
                    return null;
                }

                // If it's already a path (starts with designs/, uploads/, storage/, etc.)
                if (preg_match('/^(designs\/|uploads\/|storage\/|orders\/|blogs\/)/', $imageValue)) {
                    // Remove 'storage/' prefix if present (for local storage paths)
                    return str_replace('storage/', '', $imageValue);
                }

                // If it's a URL, extract the path
                if (str_starts_with($imageValue, 'http')) {
                    // Extract path from S3 URL (bucket.s3.region.amazonaws.com/path or custom endpoint)
                    $parsedUrl = parse_url($imageValue);
                    if (isset($parsedUrl['path'])) {
                        $path = ltrim($parsedUrl['path'], '/');
                        // Remove bucket name from path if present
                        $pathParts = explode('/', $path, 2);
                        if (count($pathParts) > 1) {
                            return $pathParts[1];
                        }
                        return $path;
                    }

                    // Try to extract from storage URL pattern
                    if (preg_match('/\/storage\/(.+)$/', $imageValue, $matches)) {
                        return $matches[1];
                    }
                }

                return $imageValue;
            };

            // Helper function to extract file name from URL or path
            $extractFileName = function ($imageValue) use ($extractStoragePath) {
                if (empty($imageValue)) {
                    return null;
                }

                // Extract path first
                $path = $extractStoragePath($imageValue);
                if (!$path) {
                    return null;
                }

                // Extract just the file name (last part after /)
                $pathParts = explode('/', $path);
                return end($pathParts);
            };

            // Handle image deletion if delete_images parameter is provided
            if ($request->has('delete_images') && is_array($request->delete_images)) {
                foreach ($request->delete_images as $fileName) {
                    // Find the image key by matching file name
                    $matchedKey = null;
                    foreach ($existingImages as $imageKey => $imageValue) {
                        $extractedFileName = $extractFileName($imageValue);
                        // Match by exact file name or by checking if the file name is contained in the path
                        if ($extractedFileName === $fileName || 
                            str_contains($imageValue, $fileName) ||
                            str_ends_with($extractStoragePath($imageValue), $fileName)) {
                            $matchedKey = $imageKey;
                            break;
                        }
                    }

                    if ($matchedKey && isset($existingImages[$matchedKey])) {
                        $imagePath = $extractStoragePath($existingImages[$matchedKey]);
                        if ($imagePath) {
                            try {
                                // Determine storage type from path or URL
                                $storageType = null;
                                if (isset($existingImages[$matchedKey]) && str_starts_with($existingImages[$matchedKey], 'http')) {
                                    // Check if it's S3 URL
                                    $isS3Url = str_contains($existingImages[$matchedKey], '.s3.') ||
                                        str_contains($existingImages[$matchedKey], 'amazonaws.com') ||
                                        str_contains($existingImages[$matchedKey], 'digitaloceanspaces.com');
                                    $storageType = $isS3Url ? 's3' : null;
                                }

                                $s3Service->deleteFile($imagePath, $storageType);
                                Log::info('Deleted product image during update', [
                                    'file_name' => $fileName,
                                    'image_key' => $matchedKey,
                                    'path' => $imagePath,
                                    'product_id' => $id
                                ]);
                            } catch (\Exception $e) {
                                Log::warning('Failed to delete old product image', [
                                    'file_name' => $fileName,
                                    'image_key' => $matchedKey,
                                    'path' => $imagePath,
                                    'error' => $e->getMessage(),
                                    'product_id' => $id
                                ]);
                                // Continue even if deletion fails
                            }
                        }
                        unset($existingImages[$matchedKey]);
                    } else {
                        Log::warning('Image file name not found for deletion', [
                            'file_name' => $fileName,
                            'product_id' => $id
                        ]);
                    }
                }
            }

            // Handle new image uploads
            if ($request->hasFile('images')) {
                // If replace_all_images is true, clear existing images first
                // Handle both boolean and string values from FormData
                $replaceAll = $request->has('replace_all_images') && (
                    $request->replace_all_images === true ||
                    $request->replace_all_images === 'true' ||
                    $request->replace_all_images === '1'
                );

                if ($replaceAll) {
                    // Delete all existing images from storage
                    foreach ($existingImages as $imageKey => $imageValue) {
                        $imagePath = $extractStoragePath($imageValue);
                        if ($imagePath) {
                            try {
                                $storageType = null;
                                if (str_starts_with($imageValue, 'http')) {
                                    $isS3Url = str_contains($imageValue, '.s3.') ||
                                        str_contains($imageValue, 'amazonaws.com') ||
                                        str_contains($imageValue, 'digitaloceanspaces.com');
                                    $storageType = $isS3Url ? 's3' : null;
                                }
                                $s3Service->deleteFile($imagePath, $storageType);
                            } catch (\Exception $e) {
                                Log::warning('Failed to delete old product image during replace', [
                                    'image_key' => $imageKey,
                                    'path' => $imagePath,
                                    'error' => $e->getMessage()
                                ]);
                            }
                        }
                    }
                    $existingImages = [];
                }

                // Find the next available image index
                $maxIndex = 0;
                foreach ($existingImages as $key => $value) {
                    if (preg_match('/^image_(\d+)$/', $key, $matches)) {
                        $index = (int) $matches[1];
                        if ($index > $maxIndex) {
                            $maxIndex = $index;
                        }
                    }
                }

                // Upload new images
                foreach ($request->file('images') as $index => $image) {
                    try {
                        $uniqueName = 'uploaded/' . uniqid('img_') . '_' . time() . '.' . $image->getClientOriginalExtension();
                        $filePath = "designs/product/{$uniqueName}";
                        $storageResult = $s3Service->storeFile($filePath, file_get_contents($image->getRealPath()), 'public');

                        if ($storageResult['success']) {
                            // Store the path (not URL) for easier management, but we'll use URL in response
                            // Store both path and URL - path for deletion, URL for display
                            $imageKey = "image_" . ($maxIndex + $index + 1);
                            $existingImages[$imageKey] = $storageResult['url'];
                        } else {
                            Log::error('Failed to store product image during update', [
                                'error' => $storageResult['error'],
                                'index' => $index,
                                'product_id' => $id
                            ]);
                            throw new \Exception('Failed to store image: ' . $storageResult['error']);
                        }
                    } catch (\Exception $e) {
                        Log::error('Product image upload failed during update', [
                            'error' => $e->getMessage(),
                            'index' => $index,
                            'product_id' => $id
                        ]);
                        throw new \Exception('Failed to upload image: ' . $e->getMessage());
                    }
                }
            }

            // Update product meta_data
            $product->meta_data = $metaData;

            // Update product images if images were modified
            if ($request->hasFile('images') || $request->has('delete_images')) {
                $product->images = $existingImages;
            }

            // Recalculate price if meta_data fields that affect price were updated
            $priceAffectingFields = ['ringSize', 'weight', 'metalType', 'stoneType', 'goldKarat', 'goldType', 'quality', 'totalCaratWeight'];
            $shouldRecalculatePrice = false;

            foreach ($priceAffectingFields as $field) {
                if ($request->has($field)) {
                    $shouldRecalculatePrice = true;
                    break;
                }
            }

            if ($shouldRecalculatePrice) {
                // Check if we have required fields for calculation
                $hasRequiredFields = (isset($metaData['ringSize']) || isset($metaData['weight']))
                    && isset($metaData['metalType'])
                    && isset($metaData['stoneType'])
                    && isset($metaData['totalCaratWeight']);

                // Additional requirements based on metalType and stoneType
                if ($metaData['metalType'] === 'gold') {
                    $hasRequiredFields = $hasRequiredFields && isset($metaData['goldKarat']) && isset($metaData['goldType']);
                }
                if ($metaData['stoneType'] === 'diamond') {
                    $hasRequiredFields = $hasRequiredFields && isset($metaData['quality']);
                }

                if ($hasRequiredFields) {
                    $calculationService = new \App\Services\JewelryCalculationService();

                    $calculationData = [
                        'metalType' => $metaData['metalType'] ?? 'gold',
                        'stoneType' => $metaData['stoneType'] ?? 'diamond',
                        'totalCaratWeight' => floatval($metaData['totalCaratWeight']),
                    ];
                    if (isset($metaData['weight'])) {
                        $calculationData['weight'] = floatval($metaData['weight']);
                    }
                    if (isset($metaData['ringSize'])) {
                        $calculationData['ringSize'] = number_format((float) $metaData['ringSize'], 1, '.', '');
                    }

                    // Add quality only if stone type is diamond
                    if ($calculationData['stoneType'] === 'diamond') {
                        $calculationData['quality'] = $metaData['quality'] ?? 'good';
                    } else {
                        $calculationData['quality'] = 'good'; // Default for moissanite (not used)
                    }

                    // Add gold-specific data if metal type is gold
                    if ($calculationData['metalType'] === 'gold') {
                        $calculationData['goldKarat'] = $metaData['goldKarat'];
                        $calculationData['goldType'] = $metaData['goldType'];
                    }

                    $calculationResult = $calculationService->calculatePrice($calculationData);

                    if ($calculationResult['success']) {
                        $calculatedPrice = $calculationResult['totalPrice'];
                        $royalties = $metaData['royalties'] ?? 0;
                        $product->price = round($calculatedPrice + $royalties, 2);

                        // Store calculated breakdown in meta_data
                        $metaData['calculatedPrice'] = round($calculatedPrice, 2);
                        $metaData['commission'] = round($calculationResult['commission'] ?? 0, 2);
                        $metaData['total'] = $product->price;
                        $product->meta_data = $metaData;
                    }
                }
            }

            $product->save();

            // Prepare response data
            $imageUrlService = new ImageUrlService();
            $decodedImages = is_array($product->images) ? $product->images : (json_decode($product->images, true) ?? []);

            $responseImages = [];
            foreach ($decodedImages as $key => $imagePath) {
                $responseImages[$key] = $imageUrlService->getImageUrl($imagePath);
            }

            return response()->json([
                'success' => true,
                'message' => 'Product updated successfully',
                'data' => [
                    'product' => [
                        'id' => $product->id,
                        'name' => $product->name,
                        'description' => $metaData['description'] ?? null,
                        'meta_data' => Product::metaDataForApiResponse($metaData),
                        'images' => $responseImages,
                        'price' => $product->price,
                         'product_type' => Product::productTypeForApi($product->loadMissing('productType')->productType),
                        'updated_at' => $product->updated_at->format('Y-m-d H:i:s'),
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
            Log::error('Failed to update product', [
                'error' => $e->getMessage(),
                'product_id' => $id,
                'user_id' => Auth::id()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update product: ' . $e->getMessage()
            ], 500);
        }
    });

    // Delete product
    Route::delete('/{id}', function ($id) {
        try {
            $product = Product::findOrFail($id);

            // Check if user owns the product
            if ($product->user_id !== Auth::id()) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have permission to delete this product'
                ], 403);
            }

            // Store product info before soft delete for response
            $productId = $product->id;
            $productName = $product->name;

            // Soft delete: keeps the row so related orders and history stay intact
            $product->delete();

            return response()->json([
                'success' => true,
                'message' => 'Product removed successfully',
                'data' => [
                    'product' => [
                        'id' => $productId,
                        'name' => $productName,
                    ]
                ]
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found'
            ], 404);
        } catch (\Exception $e) {
            Log::error('Failed to delete product', [
                'error' => $e->getMessage(),
                'product_id' => $id,
                'user_id' => Auth::id()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to delete product: ' . $e->getMessage()
            ], 500);
        }
    });
});

// Order API Routes (Authenticated)
Route::middleware('auth:sanctum')->prefix('order')->group(function () {

    // Place order (Create order with payment session)
    // Route::post('/place', function (Request $request) {
    //     try {
    //         // Validate request - support both cart_id and direct product_id
    //         $request->validate([
    //             'cart_id' => 'required_without:product_id|exists:carts,id',
    //             'product_id' => ['required_without:cart_id', Rule::exists('products', 'id')->whereNull('deleted_at')],
    //             'customer' => 'required|array',
    //             'customer.firstName' => 'required|string|max:255',
    //             'customer.lastName' => 'required|string|max:255',
    //             'customer.email' => 'required|email|max:255',
    //             'shipping' => 'required|array',
    //             'shipping.address' => 'required|string',
    //             'shipping.city' => 'required|string|max:255',
    //             'shipping.country' => 'required|string|max:255',
    //             'shipping.state' => 'required|string|max:255',
    //             'shipping.zip' => 'required|string|max:20',
    //             'shipping.address2' => 'nullable|string',
    //             'same_address' => 'required|boolean',
    //             'billing' => 'required_if:same_address,false|array',
    //             'billing.address' => 'required_if:same_address,false|string',
    //             'billing.city' => 'required_if:same_address,false|string|max:255',
    //             'billing.country' => 'required_if:same_address,false|string|max:255',
    //             'billing.state' => 'required_if:same_address,false|string|max:255',
    //             'billing.zip' => 'required_if:same_address,false|string|max:20',
    //             'billing.address2' => 'nullable|string',
    //             'additional_details' => 'nullable|string|max:1000',
    //             'terms_accepted' => 'required|accepted',
    //             'create_payment_session' => 'nullable|boolean', // Optional: create Stripe session
    //             'save_customer_info' => 'nullable|boolean', // Optional: save customer info for future use
    //             'attachments' => 'nullable|array',
    //             'attachments.*' => 'file|mimes:jpeg,png,jpg,gif,pdf,doc,docx|max:5120',
    //         ]);

    //         $userId = Auth::id();
    //         $product = null;
    //         $cartItem = null;
    //         $productOptions = [];
    //         $price = 0;

    //         // Get product and price from cart or direct product
    //         if ($request->has('cart_id')) {
    //             $cartItem = Cart::with('product.productType')->where('id', $request->cart_id)
    //                 ->where('user_id', $userId)
    //                 ->where('status', 'active')
    //                 ->firstOrFail();

    //             $product = $cartItem->product;
    //             $productOptions = $cartItem->product_options ?? [];
    //             $price = $cartItem->amount;
    //         } else {
    //             $product = Product::with('productType')->findOrFail($request->product_id);

    //             // Get product options from meta_data if available
    //             $metaData = is_string($product->meta_data)
    //                 ? json_decode($product->meta_data, true)
    //                 : ($product->meta_data ?? []);
    //             $productOptions = $metaData;
    //             $price = $product->getDisplayPrice();
    //         }

    //         // Validate product
    //         if (empty($product->name) || trim($product->name) === '' || trim($product->name) === '') {
    //             return response()->json([
    //                 'success' => false,
    //                 'message' => 'Product name is required before placing order'
    //             ], 422);
    //         }

    //         // Handle file uploads (attachments)
    //         $attachmentPaths = [];
    //         if ($request->hasFile('attachments')) {
    //             $s3Service = new \App\Services\S3StorageService();

    //             foreach ($request->file('attachments') as $index => $file) {
    //                 try {
    //                     $fileName = 'orders/attachments/attachment_' . uniqid() . '_' . time() . '.' . $file->getClientOriginalExtension();
    //                     $storageResult = $s3Service->storeFile($fileName, file_get_contents($file), 'public');

    //                     if ($storageResult['success']) {
    //                         $attachmentPaths[] = $storageResult['path'];
    //                     } else {
    //                         Log::error('Failed to store order attachment', [
    //                             'error' => $storageResult['error'],
    //                             'index' => $index
    //                         ]);
    //                     }
    //                 } catch (\Exception $e) {
    //                     Log::error('Order attachment storage failed', [
    //                         'error' => $e->getMessage(),
    //                         'index' => $index
    //                     ]);
    //                 }
    //             }
    //         }

    //         // Prepare customer info
    //         $customerInfo = [
    //             'firstName' => $request->input('customer.firstName'),
    //             'lastName' => $request->input('customer.lastName'),
    //             'email' => $request->input('customer.email'),
    //         ];

    //         // Prepare shipping info
    //         $shippingInfo = [
    //             'address' => $request->input('shipping.address'),
    //             'address2' => $request->input('shipping.address2'),
    //             'city' => $request->input('shipping.city'),
    //             'country' => $request->input('shipping.country'),
    //             'state' => $request->input('shipping.state'),
    //             'zip' => $request->input('shipping.zip'),
    //         ];

    //         // Prepare billing info
    //         if ($request->input('same_address')) {
    //             $billingInfo = $shippingInfo;
    //         } else {
    //             $billingInfo = [
    //                 'address' => $request->input('billing.address'),
    //                 'address2' => $request->input('billing.address2'),
    //                 'city' => $request->input('billing.city'),
    //                 'country' => $request->input('billing.country'),
    //                 'state' => $request->input('billing.state'),
    //                 'zip' => $request->input('billing.zip'),
    //             ];
    //         }

    //         // Generate unique order number
    //         $orderNumber = 'ORD' . date('Ymd') . strtoupper(uniqid());

    //         // Calculate commission and royalties from product options
    //         $commission = isset($productOptions['commission']) ? (float) $productOptions['commission'] : 0;
    //         $royalties = isset($productOptions['royalties']) ? (float) $productOptions['royalties'] : 0;

    //         // Create order
    //         $order = Order::create([
    //             'user_id' => $userId,
    //             'product_id' => $product->id,
    //             'customer_info' => $customerInfo,
    //             'order_info' => $productOptions,
    //             'shipping_address' => $shippingInfo,
    //             'billing_address' => $billingInfo,
    //             'attachments' => $attachmentPaths,
    //             'additional_details' => $request->input('additional_details'),
    //             'payment_status' => 'pending',
    //             'amount' => $price,
    //             'commission' => $commission,
    //             'royalties' => $royalties,
    //             'order_number' => $orderNumber,
    //         ]);

    //         // Mark cart item as ordered if it exists
    //         if ($cartItem) {
    //             $cartItem->update(['status' => 'ordered']);
    //         }

    //         // Save customer info if user opted in
    //         if ($request->has('save_customer_info') && $request->input('save_customer_info') == true) {
    //             // Remove old default if exists
    //             CustomerInfo::where('user_id', $userId)
    //                 ->where('is_default', true)
    //                 ->update(['is_default' => false]);

    //             // Create or update customer info
    //             CustomerInfo::updateOrCreate(
    //                 [
    //                     'user_id' => $userId,
    //                     'first_name' => $request->input('customer.firstName'),
    //                     'last_name' => $request->input('customer.lastName'),
    //                     'email' => $request->input('customer.email'),
    //                 ],
    //                 [
    //                     'shipping_address' => $request->input('shipping.address'),
    //                     'shipping_address2' => $request->input('shipping.address2'),
    //                     'shipping_city' => $request->input('shipping.city'),
    //                     'shipping_country' => $request->input('shipping.country'),
    //                     'shipping_state' => $request->input('shipping.state'),
    //                     'shipping_zip' => $request->input('shipping.zip'),
    //                     'billing_address' => $request->input('same_address') ? $request->input('shipping.address') : $request->input('billing.address'),
    //                     'billing_address2' => $request->input('same_address') ? $request->input('shipping.address2') : $request->input('billing.address2'),
    //                     'billing_city' => $request->input('same_address') ? $request->input('shipping.city') : $request->input('billing.city'),
    //                     'billing_country' => $request->input('same_address') ? $request->input('shipping.country') : $request->input('billing.country'),
    //                     'billing_state' => $request->input('same_address') ? $request->input('shipping.state') : $request->input('billing.state'),
    //                     'billing_zip' => $request->input('same_address') ? $request->input('shipping.zip') : $request->input('billing.zip'),
    //                     'same_address' => $request->input('same_address', true),
    //                     'is_default' => true,
    //                 ]
    //             );
    //         }

    //         // Create Stripe payment session if requested
    //         $paymentSession = null;
    //         if ($request->input('create_payment_session', false)) {
    //             try {
    //                 Stripe::setApiKey(Account::getStripeSecret());

    //                 $checkoutSession = StripeSession::create([
    //                     'payment_method_types' => ['card'],
    //                     'line_items' => [
    //                         [
    //                             'price_data' => [
    //                                 'currency' => 'usd',
    //                                 'unit_amount' => $price * 100,
    //                                 'product_data' => [
    //                                     'name' => $product->name,
    //                                 ],
    //                             ],
    //                             'quantity' => 1,
    //                         ]
    //                     ],
    //                     'mode' => 'payment',
    //                     'success_url' => url('/api/stripe/callback/success') . '?session_id={CHECKOUT_SESSION_ID}',
    //                     'cancel_url' => url('/api/stripe/callback/cancel') . '?session_id={CHECKOUT_SESSION_ID}',
    //                     'metadata' => [
    //                         'order_id' => $order->id,
    //                     ],
    //                     'customer_email' => $customerInfo['email'],
    //                 ]);

    //                 $paymentSession = [
    //                     'session_id' => $checkoutSession->id,
    //                     'url' => $checkoutSession->url,
    //                 ];
    //             } catch (\Exception $e) {
    //                 Log::error('Failed to create Stripe session', [
    //                     'order_id' => $order->id,
    //                     'error' => $e->getMessage()
    //                 ]);
    //             }
    //         }

    //         // Load relationships
    //         $order->load(['product.productType', 'user']);

    //         return response()->json([
    //             'success' => true,
    //             'message' => 'Order placed successfully',
    //             'data' => [
    //                 'order' => [
    //                     'id' => $order->id,
    //                     'order_number' => $order->order_number,
    //                     'product' => [
    //                         'id' => $product->id,
    //                         'name' => $product->name,
    //                         'product_type' => Product::productTypeForApi($product->productType ?? $order->product?->productType),
    //                     ],
    //                     'amount' => $order->amount,
    //                     'commission' => $order->commission,
    //                     'royalties' => $order->royalties,
    //                     'payment_status' => $order->payment_status,
    //                     'customer_info' => $customerInfo,
    //                     'shipping_address' => $shippingInfo,
    //                     'billing_address' => $billingInfo,
    //                     'created_at' => $order->created_at->format('Y-m-d H:i:s'),
    //                 ],
    //                 'payment_session' => $paymentSession,
    //             ]
    //         ], 201);

    //     } catch (\Illuminate\Validation\ValidationException $e) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Validation failed',
    //             'errors' => $e->errors()
    //         ], 422);
    //     } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Product or cart item not found'
    //         ], 404);
    //     } catch (\Exception $e) {
    //         Log::error('Order placement failed', [
    //             'error' => $e->getMessage(),
    //             'trace' => $e->getTraceAsString()
    //         ]);
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Failed to place order: ' . $e->getMessage()
    //         ], 500);
    //     }
    // });
 
Route::post('/create-checkout-session', function (Request $request) {
    try {
        $request->validate([
            'cart_ids' => 'required|array|min:1',
            'cart_ids.*' => 'exists:carts,id',
        ]);

        $user = auth()->user();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 401);
        }

        // Verify all cart_ids belong to the user
        $carts = Cart::whereIn('id', $request->cart_ids)
            ->where('user_id', $user->id)
            ->get();

        if ($carts->count() !== count($request->cart_ids)) {
            return response()->json([
                'success' => false,
                'message' => 'Some cart items not found or do not belong to you'
            ], 422);
        }

        // Mark any existing INITIATED sessions as FAILED
        \App\Models\CheckoutSession::where('user_id', $user->id)
            ->where('status', 'INITIATED')
            ->update(['status' => 'FAILED']);

        // Calculate total amount
        $totalAmount = $carts->sum('amount');
        $currency = $carts->first()->currency ?? 'USD';

        // Create checkout session
        $checkoutSession = \App\Models\CheckoutSession::create([
            'user_id' => $user->id,
            'status' => 'INITIATED',
            'total_amount' => $totalAmount,
            'currency' => $currency,
            'expires_at' => now()->addMinutes(20),
        ]);

        // Create checkout items for each cart
        foreach ($carts as $cart) {
            \App\Models\CheckoutItem::create([
                'checkout_session_id' => $checkoutSession->id,
                'cart_id' => $cart->id,
                'order_info' => [
                    'product_id' => $cart->product_id,
                    'product_options' => $cart->product_options,
                    'product_name' => $cart->product?->name ?? null,
                ],
                'quantity' => $cart->quantity,
                'item_total' => $cart->amount,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Proceeding to checkout',
            'data' => [
                'checkout_session_id' => $checkoutSession->id,
                'status' => $checkoutSession->status,
                'total_amount' => $checkoutSession->total_amount,
                'currency' => $checkoutSession->currency,
                'expires_at' => $checkoutSession->expires_at,
                'items_count' => $carts->count(),
            ]
        ], 201);

    } catch (\Illuminate\Validation\ValidationException $e) {
        return response()->json([
            'success' => false,
            'message' => 'Validation failed',
            'errors' => $e->errors()
        ], 422);
    } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
        return response()->json([
            'success' => false,
            'message' => 'Cart item not found'
        ], 404);
    } catch (\Exception $e) {
        \Log::error('Failed to create checkout session', [
            'error' => $e->getMessage(),            
            'trace' => $e->getTraceAsString()
        ]);
        return response()->json([
            'success' => false,
            'message' => 'Failed to create checkout session: ' . $e->getMessage()
        ], 500);
    }
});

Route::middleware('auth:sanctum')->prefix('order-item')->group(function () {

    Route::get('/{id}/stages',function($id){
           try {
            $item = OrderItem::with(['order', 'stages', 'submissions'])
                ->where('id', $id)
                ->whereHas('order', function ($query) {
                    $query->where('user_id', Auth::id());
                })
                ->firstOrFail();

        $imageUrlService = new ImageUrlService();

        $allStages = [
            'order_placed',
            'cad_approved',
            'diamond_sourced',
            'ring_in_production',
            'certification',
            'shipping',
            'delivered',
        ];

                $stages = $item->stages->keyBy('stage');
                $currentStage = $item->stages->where('is_active', true)->first();
                $currentStageName = $currentStage ? $currentStage->stage : null;

                $progress = [];

                foreach ($allStages as $stage) {
                    $stageData = $stages->get($stage);

                    $progress[] = [
                        'stage' => $stage,
                        'label' => ucfirst(str_replace('_', ' ', $stage)),
                        'is_completed' => $stageData && $stageData->completed_at !== null,
                        'is_current' => $currentStageName === $stage,
                        'started_at' => $stageData && $stageData->started_at
                            ? $stageData->started_at->format('Y-m-d H:i:s')
                            : null,
                        'completed_at' => $stageData && $stageData->completed_at
                            ? $stageData->completed_at->format('Y-m-d H:i:s')
                            : null,
                    ];
                }

                
            

           

        return response()->json([
            'success' => true,
            'data' => [
                'id'=>$item->id,
                'order_id'=> $item->order_id,
                'order_number' => $item->order_number,
                'stages' => $progress,
                'created_at' => $item->created_at->format('Y-m-d H:i:s'),

              
            ]
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Failed to fetch orders',
            'error' => $e->getMessage()
        ], 500);
    }
    });

    Route::get('/{id}/stages/{stage}', function ($id, $stage) {
        try {
            $validStages = [
                'order_placed',
                'cad_approved',
                'diamond_sourced',
                'ring_in_production',
                'certification',
                'shipping',
                'delivered',
            ];

            if (!in_array($stage, $validStages)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid stage name.'
                ], 422);
            }

            $orderItem = OrderItem::with(['order', 'stages', 'submissions'])
                ->where('id', $id)
                ->whereHas('order', function ($query) {
                    $query->where('user_id', Auth::id());
                })
                ->firstOrFail();

            $order = $orderItem->order;
            $imageUrlService = new ImageUrlService();
            $stageRecord = $orderItem->stages->firstWhere('stage', $stage);

            $stageData = [
                'stage' => $stage,
                'label' => ucfirst(str_replace('_', ' ', $stage)),
                'status' => $stageRecord ? ($stageRecord->is_active ? 'in_progress' : 'completed') : 'pending',
                'is_current' => (bool) ($stageRecord?->is_active),
                'started_at' => $stageRecord?->started_at?->toIso8601String(),
                'completed_at' => $stageRecord?->completed_at?->toIso8601String(),
            ];

            $formatSubmissionFiles = function ($files) use ($imageUrlService) {
                $files = is_string($files) ? (json_decode($files, true) ?? []) : ($files ?? []);
                if (!is_array($files)) {
                    return [];
                }

                return collect($files)->map(function ($file) use ($imageUrlService) {
                    if (is_string($file)) {
                        $file = ['path' => $file];
                    }

                    if (!isset($file['url']) && isset($file['path'])) {
                        $file['url'] = $imageUrlService->getImageUrl($file['path']);
                    }
                    if (!isset($file['name']) && isset($file['path'])) {
                        $file['name'] = basename($file['path']);
                    }
                    if (!isset($file['extension']) && isset($file['path'])) {
                        $file['extension'] = pathinfo($file['path'], PATHINFO_EXTENSION);
                    }

                    return $file;
                })->values()->all();
            };

            if ($stage === 'cad_approved') {
                $cadSubmissions = $orderItem->submissions()
                    ->where('type', 'cad')
                    ->orderBy('version', 'desc')
                    ->get()
                    ->map(function ($submission) use ($formatSubmissionFiles) {
                        return [
                            'id' => $submission->id,
                            'version' => $submission->version,
                            'status' => $submission->status,
                            'notes' => $submission->notes,
                            'feedback' => $submission->feedback,
                            'files' => $formatSubmissionFiles($submission->files),
                            'submitted_at' => $submission->submitted_at?->toIso8601String(),
                            'reviewed_at' => $submission->reviewed_at?->toIso8601String(),
                            'can_approve' => in_array($submission->status, ['pending', 'under_review']),
                        ];
                    })
                    ->values();

                $stageData['submissions'] = $cadSubmissions;
                $stageData['submissions_count'] = $cadSubmissions->count();
            } elseif (in_array($stage, ['diamond_sourced', 'ring_in_production', 'certification'])) {
                $submissionType = $stage === 'ring_in_production' ? 'ring_status' : $stage;
                $latestSubmission = $orderItem->submissions()
                    ->where('type', $submissionType)
                    ->orderBy('version', 'desc')
                    ->first();

                if ($latestSubmission) {
                    $stageData['submission'] = [
                        'id' => $latestSubmission->id,
                        'version' => $latestSubmission->version,
                        'notes' => $latestSubmission->notes,
                        'files' => $formatSubmissionFiles($latestSubmission->files),
                        'submitted_at' => $latestSubmission->submitted_at?->toIso8601String(),
                    ];
                }
            } elseif (in_array($stage, ['shipping', 'delivered'])) {
                $trackingInfo = is_array($orderItem->tracking_info) ? $orderItem->tracking_info : (json_decode($orderItem->tracking_info ?? '[]', true) ?: []);
                $shippingAddress = is_array($order->shipping_address) ? $order->shipping_address : (json_decode($order->shipping_address ?? '[]', true) ?: []);

                $stageData['details'] = [
                    'tracking_number' => $trackingInfo['tracking_number'] ?? null,
                    'tracking_details' => $trackingInfo['tracking_details'] ?? null,
                    'shipping_status' => $stage === 'delivered' ? 'Delivered to customer' : 'Preparing for shipment',
                    'estimated_delivery' => null,
                    'shipping_address' => $shippingAddress,
                    'delivery_notes' => null,
                ];
            } elseif ($stage === 'order_placed') {
                $stageData['details'] = [
                    'order_amount' => (float) ($orderItem->amount ?? 0),
                    'order_number' => $orderItem->order_number ?? $order->order_number,
                ];
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'order_item_id' => $orderItem->id,
                    'order_number' => $orderItem->order_number ?? $order->order_number,
                    'stage' => $stageData,
                ]
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Order item not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch stage details',
                'error' => $e->getMessage(),
            ], 500);
        }
    });

    Route::post('/{id}/submissions/{submissionId}/approve', function ($id, $submissionId) {
        try {
            $orderItem = OrderItem::with('order')
                ->where('id', $id)
                ->whereHas('order', function ($query) {
                    $query->where('user_id', Auth::id());
                })
                ->firstOrFail();

            $submission = OrderSubmission::where('id', $submissionId)
                ->where('order_item_id', $id)
                ->where('type', 'cad')
                ->whereIn('status', ['pending', 'under_review'])
                ->firstOrFail();

            $submission->update([
                'status' => 'approved',
                'reviewed_at' => now(),
            ]);

            $cadStage = $orderItem->stages()
                ->where('stage', 'cad_approved')
                ->where('id', $submission->order_stage_id)
                ->first();

            if ($cadStage) {
                $cadStage->update([
                    'status' => 'approved',
                    'is_active' => false,
                    'started_at' => $cadStage->started_at ?? now(),
                    'completed_at' => now(),
                ]);
            }

            OrderSubmission::where('order_item_id', $id)
                ->where('order_stage_id', $submission->order_stage_id)
                ->where('type', 'cad')
                ->where('id', '!=', $submissionId)
                ->whereIn('status', ['pending', 'under_review'])
                ->update(['status' => 'rejected']);

            return response()->json([
                'success' => true,
                'message' => 'CAD submission approved successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to approve submission: ' . $e->getMessage()
            ], 500);
        }
    });

    Route::post('/{id}/submissions/{submissionId}/reject', function (Request $request, $id, $submissionId) {
        $request->validate([
            'feedback' => 'required|string|max:1000',
        ]);

        try {
            $orderItem = OrderItem::with('order')
                ->where('id', $id)
                ->whereHas('order', function ($query) {
                    $query->where('user_id', Auth::id());
                })
                ->firstOrFail();

            $submission = OrderSubmission::where('id', $submissionId)
                ->where('order_item_id', $id)
                ->where('type', 'cad')
                ->whereIn('status', ['pending', 'under_review'])
                ->firstOrFail();

            $submission->update([
                'status' => 'rejected',
                'feedback' => $request->feedback,
                'reviewed_at' => now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'CAD submission rejected.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to reject submission: ' . $e->getMessage()
            ], 500);
        }
    });
});

Route::get('/checkout-session', function (Request $request) {
    try {
        $user = auth()->user();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 401);
        }

        // Get the INITIATED checkout session for the user
        $checkoutSession = \App\Models\CheckoutSession::where('user_id', $user->id)
            ->where('status', 'INITIATED')
            ->first();

        if (!$checkoutSession) {
            return response()->json([
                'success' => false,
                'message' => 'No active checkout session found'
            ], 404);
        }

        // Get checkout items with cart details
        $items = \App\Models\CheckoutItem::where('checkout_session_id', $checkoutSession->id)
            ->with(['cart.product'])
            ->get();

        $imageUrlService = new ImageUrlService();

        return response()->json([
            'success' => true,
            'message' => 'Checkout session retrieved successfully',
            'data' => [
                'checkout_session_id' => $checkoutSession->id,
                'status' => $checkoutSession->status,
                'total_amount' => $checkoutSession->total_amount,
                'currency' => $checkoutSession->currency,
                'expires_at' => $checkoutSession->expires_at,
                'items' => $items->map(function ($item) use ($imageUrlService) {
                    $product = $item->cart->product ?? null;
                    $images = [];
                    
                    if ($product) {
                        $productImages = is_string($product->images) 
                            ? json_decode($product->images, true) 
                            : ($product->images ?? []);
                        
                        if (is_array($productImages)) {
                            $images = collect($productImages)->map(function ($img) use ($imageUrlService) {
                                return $imageUrlService->getImageUrl($imageUrlService->resolveStoredPath($img));
                            })->values()->all();
                        }
                    }

                    return [
                        'id' => $item->id,
                        'cart_id' => $item->cart_id,
                        'product_id' => $item->order_info['product_id'] ?? null,
                        'product_name' => $item->order_info['product_name'] ?? null,
                        'product_options' => $item->order_info['product_options'] ?? null,
                        'quantity' => $item->quantity,
                        'item_total' => $item->item_total,
                        'images' => $images,
                    ];
                }),
                'items_count' => $items->count(),
            ]
        ], 200);

    } catch (\Exception $e) {
        \Log::error('Failed to get checkout session', [
            'error' => $e->getMessage(),            
            'trace' => $e->getTraceAsString()
        ]);
        return response()->json([
            'success' => false,
            'message' => 'Failed to get checkout session: ' . $e->getMessage()
        ], 500);
    }
});

Route::post('/place', function (Request $request) {
    try {
        $request->validate([
            'checkout_item_ids'                => 'required|array|min:1',
            'checkout_item_ids.*'              => 'exists:checkout_items,id',

            'customer'                => 'required|array',
            'customer.firstName'      => 'required|string|max:255',
            'customer.lastName'       => 'required|string|max:255',
            'customer.email'          => 'required|email|max:255',

            'shipping'                => 'required|array',
            'shipping.address'        => 'required|string',
            'shipping.city'           => 'required|string|max:255',
            'shipping.country'        => 'required|string|max:255',
            'shipping.state'          => 'required|string|max:255',
            'shipping.zip'            => 'required|string|max:20',
            'shipping.address2'       => 'nullable|string',

            'same_address'            => 'required|boolean',
            'billing'                 => 'required_if:same_address,false|array',
            'billing.address'         => 'required_if:same_address,false|string',
            'billing.city'            => 'required_if:same_address,false|string|max:255',
            'billing.country'         => 'required_if:same_address,false|string|max:255',
            'billing.state'           => 'required_if:same_address,false|string|max:255',
            'billing.zip'             => 'required_if:same_address,false|string|max:20',
            'billing.address2'        => 'nullable|string',

            'additional_details'      => 'nullable|string|max:1000',
            'terms_accepted'          => 'required|accepted',
            'create_payment_session'  => 'nullable|boolean',
            'save_customer_info'      => 'nullable|boolean',

            'attachments'             => 'nullable|array',
            'attachments.*'           => 'file|mimes:jpeg,png,jpg,gif,pdf,doc,docx|max:5120',
        ]);

        $userId = Auth::id();

        // Fetch checkout items and verify they belong to the user
        $checkoutItems = \App\Models\CheckoutItem::whereIn('id', $request->checkout_item_ids)
            ->with(['cart.product.productType', 'session'])
            ->get();

        // Make sure every requested checkout_item_id was found and is valid
        if ($checkoutItems->count() !== count($request->checkout_item_ids)) {
            return response()->json([
                'success' => false,
                'message' => 'Some checkout items are invalid or do not belong to you',
            ], 422);
        }

        // Verify all items belong to the same checkout session and session is valid
        $checkoutSession = null;
        foreach ($checkoutItems as $item) {
            if (!$item->session) {
                return response()->json([
                    'success' => false,
                    'message' => 'Checkout session not found for item: ' . $item->id,
                ], 422);
            }
            
            if ($checkoutSession === null) {
                $checkoutSession = $item->session;
            } elseif ($checkoutSession->id !== $item->checkout_session_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'All checkout items must belong to the same checkout session',
                ], 422);
            }
        }

        // Check if checkout session is expired
        if ($checkoutSession->expires_at && now()->greaterThan($checkoutSession->expires_at)) {
            // Mark session as expired
            $checkoutSession->update(['status' => 'EXPIRED']);
            
            return response()->json([
                'success' => false,
                'message' => 'Checkout session has expired. Please start a new checkout.',
            ], 422);
        }

        // Check if session is still valid
        if ($checkoutSession->status !== 'INITIATED') {
            return response()->json([
                'success' => false,
                'message' => 'Checkout session is no longer valid. Please start a new checkout.',
            ], 422);
        }

        // Validate each product has a usable name
        foreach ($checkoutItems as $checkoutItem) {
            $cartItem = $checkoutItem->cart;
            if (!$cartItem || !$cartItem->product) {
                return response()->json([
                    'success' => false,
                    'message' => "Product not found for checkout item: {$checkoutItem->id}",
                ], 422);
            }
            
            $name = $cartItem->product->name ?? '';
            if (empty($name) || trim($name) === '' || trim($name) === '') {
                return response()->json([
                    'success' => false,
                    'message' => "Product name is required before placing order (checkout item id: {$checkoutItem->id})",
                ], 422);
            }
        }

        // Handle file uploads
        $attachmentPaths = [];
        if ($request->hasFile('attachments')) {
            $s3Service = new \App\Services\S3StorageService();

            foreach ($request->file('attachments') as $index => $file) {
                try {
                    $fileName = 'orders/attachments/attachment_' . uniqid() . '_' . time()
                        . '.' . $file->getClientOriginalExtension();
                    $res = $s3Service->storeFile($fileName, file_get_contents($file), 'public');

                    if ($res['success']) {
                        $attachmentPaths[] = $res['path'];
                    } else {
                        Log::error('Failed to store order attachment', [
                            'error' => $res['error'],
                            'index' => $index,
                        ]);
                    }
                } catch (\Exception $e) {
                    Log::error('Order attachment storage failed', [
                        'error' => $e->getMessage(),
                        'index' => $index,
                    ]);
                }
            }
        }

        // Prepare customer info
        $customerInfo = [
            'firstName' => $request->input('customer.firstName'),
            'lastName'  => $request->input('customer.lastName'),
            'email'     => $request->input('customer.email'),
        ];

        // Prepare shipping info
        $shippingInfo = [
            'address'  => $request->input('shipping.address'),
            'address2' => $request->input('shipping.address2'),
            'city'     => $request->input('shipping.city'),
            'country'  => $request->input('shipping.country'),
            'state'    => $request->input('shipping.state'),
            'zip'      => $request->input('shipping.zip'),
        ];

        // Prepare billing info
        $billingInfo = $request->input('same_address') ? $shippingInfo : [
            'address'  => $request->input('billing.address'),
            'address2' => $request->input('billing.address2'),
            'city'     => $request->input('billing.city'),
            'country'  => $request->input('billing.country'),
            'state'    => $request->input('billing.state'),
            'zip'      => $request->input('billing.zip'),
        ];

        // Generate unique order number (same pattern as API 1)
        $orderNumber = 'ORD' . date('Ymd') . strtoupper(uniqid());

        DB::beginTransaction();

        // Create the parent order (no product_id — items hold that now)
        $order = Order::create([
            'user_id'            => $userId,
            'customer_info'      => $customerInfo,
            'shipping_address'   => $shippingInfo,
            'billing_address'    => $billingInfo,
            'attachments'        => $attachmentPaths,
            'additional_details' => $request->input('additional_details'),
            'payment_status'     => 'pending',
            'order_number'       => $orderNumber,
            'amount'             => 0, // updated below after summing items
        ]);

        $totalAmount  = 0;
        $firstProduct = null;
        $orderItemsData = []; // collected for the response

        // Create one order item per checkout item
        foreach ($checkoutItems as $checkoutItem) {
            $cartItem = $checkoutItem->cart;
            $product        = $cartItem->product;
            $productOptions = $cartItem->product_options ?? [];
            $price          = $cartItem->amount;

            $commission = isset($productOptions['commission']) ? (float) $productOptions['commission'] : 0;
            $royalties  = isset($productOptions['royalties'])  ? (float) $productOptions['royalties']  : 0;

            $order->items()->create([
                'product_id'    => $product->id,
                'order_number'  => $orderNumber,
                'order_info'    => $productOptions,
                'commission'    => $commission,
                'royalties'     => $royalties,
                'amount'        => $price,
                'tracking_info' => null,
            ]);

            // Mark cart item as ordered
            $cartItem->update(['status' => 'ordered']);

            $totalAmount += $price;

            if (!$firstProduct) {
                $firstProduct = $product;
            }

            $orderItemsData[] = [
                'product_id'   => $product->id,
                'product_name' => $product->name,
                'product_type' => Product::productTypeForApi($product->productType),
                'amount'       => $price,
                'commission'   => $commission,
                'royalties'    => $royalties,
            ];
        }

        // Persist the correct total on the parent order
        $order->update(['amount' => $totalAmount]);

        // Mark checkout session as completed
        $checkoutSession->update(['status' => 'COMPLETED']);

        // Optionally save customer info for future use
        if ($request->input('save_customer_info')) {
            // Clear existing default
            CustomerInfo::where('user_id', $userId)
                ->where('is_default', true)
                ->update(['is_default' => false]);

            // Mirror the full field set from API 1
            CustomerInfo::updateOrCreate(
                [
                    'user_id'    => $userId,
                    'first_name' => $customerInfo['firstName'],
                    'last_name'  => $customerInfo['lastName'],
                    'email'      => $customerInfo['email'],
                ],
                [
                    'shipping_address'  => $shippingInfo['address'],
                    'shipping_address2' => $shippingInfo['address2'],
                    'shipping_city'     => $shippingInfo['city'],
                    'shipping_country'  => $shippingInfo['country'],
                    'shipping_state'    => $shippingInfo['state'],
                    'shipping_zip'      => $shippingInfo['zip'],
                    'billing_address'   => $billingInfo['address'],
                    'billing_address2'  => $billingInfo['address2'],
                    'billing_city'      => $billingInfo['city'],
                    'billing_country'   => $billingInfo['country'],
                    'billing_state'     => $billingInfo['state'],
                    'billing_zip'       => $billingInfo['zip'],
                    'same_address'      => $request->input('same_address', true),
                    'is_default'        => true,
                ]
            );
        }

        // Create Stripe payment session if requested
        $paymentSession = null;
        if ($request->input('create_payment_session', false)) {
            try {
                Stripe::setApiKey(Account::getStripeSecret());

                $checkoutSession = StripeSession::create([
                    'payment_method_types' => ['card'],
                    'line_items' => [[
                        'price_data' => [
                            'currency'     => 'usd',
                            'unit_amount'  => $totalAmount * 100, // cents
                            'product_data' => ['name' => 'Order #' . $orderNumber],
                        ],
                        'quantity' => 1,
                    ]],
                    'mode'        => 'payment',
                    'success_url' => url('/api/stripe/callback/success') . '?session_id={CHECKOUT_SESSION_ID}',
                    'cancel_url'  => url('/api/stripe/callback/cancel')  . '?session_id={CHECKOUT_SESSION_ID}',
                    'metadata'    => ['order_id' => $order->id],
                    // 'customer_email' => $customerInfo['email'],
                ]);

                $paymentSession = [
                    'session_id' => $checkoutSession->id,
                    'url'        => $checkoutSession->url,
                ];
            } catch (\Exception $e) {
                Log::error('Failed to create Stripe session', [
                    'order_id' => $order->id,
                    'error'    => $e->getMessage(),
                ]);
                // Don't fail the whole order — session is optional
            }
        }

        DB::commit();

        return response()->json([
            'success' => true,
            'message' => 'Order placed successfully',
            'data'    => [
                'order' => [
                    'id'             => $order->id,
                    'order_number'   => $order->order_number,
                    'amount'         => $order->amount,
                    'payment_status' => $order->payment_status,
                    'customer_info'  => $customerInfo,
                    'shipping_address' => $shippingInfo,
                    'billing_address'  => $billingInfo,
                    'items'          => $orderItemsData,
                    'created_at'     => $order->created_at->format('Y-m-d H:i:s'),
                ],
                'payment_session' => $paymentSession,
            ],
        ], 201);

    } catch (\Illuminate\Validation\ValidationException $e) {
        DB::rollBack();
        return response()->json([
            'success' => false,
            'message' => 'Validation failed',
            'errors'  => $e->errors(),
        ], 422);

    } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
        DB::rollBack();
        return response()->json([
            'success' => false,
            'message' => 'Cart item or product not found',
        ], 404);

    } catch (\Exception $e) {
        DB::rollBack();
        Log::error('Order placement failed', [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString(),
        ]);
        return response()->json([
            'success' => false,
            'message' => 'Failed to place order: ' . $e->getMessage(),
        ], 500);
    }
});

    // Get order stages with detailed information
    Route::get('/{id}/stages', function ($id) {
        try {
            $order = Order::with(['orderStages', 'submissions'])
                ->where('id', $id)
                ->where('user_id', Auth::id())
                ->firstOrFail();

            $imageUrlService = new ImageUrlService();

            // Define all possible stages with their labels
            $stageDefinitions = [
                'order_placed' => 'Order Status',
                'cad_approved' => 'CAD Approved',
                'diamond_sourced' => 'Diamond Sourced',
                'ring_in_production' => 'Ring Status',
                'certification' => 'Certification',
                'shipping' => 'Shipping',
                'delivered' => 'Delivered',
            ];

            // Get existing order stages
            $existingStages = $order->orderStages->keyBy('stage');
            $currentStage = $order->orderStages()->where('is_active', true)->first();

            // Helper function to format submission files
            $formatSubmissionFiles = function ($files, $imageUrlService) {
                if (empty($files) || !is_array($files)) {
                    return [];
                }

                return array_map(function ($file) use ($imageUrlService) {
                    // Handle different file structures
                    if (is_string($file)) {
                        $file = ['path' => $file];
                    }

                    if (!is_array($file)) {
                        return $file;
                    }

                    // Ensure file has URL
                    if (isset($file['path']) && !isset($file['url'])) {
                        $file['url'] = $imageUrlService->getImageUrl($file['path']);
                    }

                    // Extract name and extension if missing
                    if (!isset($file['name']) && isset($file['path'])) {
                        $file['name'] = basename($file['path']);
                    }

                    if (!isset($file['extension']) && isset($file['path'])) {
                        $pathInfo = pathinfo($file['path']);
                        $file['extension'] = $pathInfo['extension'] ?? '';
                    }

                    return $file;
                }, $files);
            };

            // Build stages array
            $stages = [];
            foreach ($stageDefinitions as $stageKey => $stageLabel) {
                $stageRecord = $existingStages->get($stageKey);

                // Determine status
                $status = 'pending';
                $isCurrent = false;
                $startedAt = null;
                $completedAt = null;

                if ($stageRecord) {
                    if ($stageRecord->is_active) {
                        $status = 'in_progress';
                        $isCurrent = true;
                        $startedAt = $stageRecord->started_at ? $stageRecord->started_at->toIso8601String() : null;
                    } else {
                        $status = 'completed';
                        $startedAt = $stageRecord->started_at ? $stageRecord->started_at->toIso8601String() : null;
                        $completedAt = $stageRecord->completed_at ? $stageRecord->completed_at->toIso8601String() : null;
                    }
                } elseif ($currentStage && $currentStage->stage === $stageKey) {
                    $isCurrent = true;
                    $status = 'in_progress';
                }

                $stageData = [
                    'stage' => $stageKey,
                    'label' => $stageLabel,
                    'status' => $status,
                    'is_current' => $isCurrent,
                    'started_at' => $startedAt,
                    'completed_at' => $completedAt,
                ];

                // Stage-specific details
                switch ($stageKey) {
                    case 'order_placed':
                        // Order details modal data
                        $stageData['details'] = [
                            'order_amount' => (float) $order->amount,
                            'order_number' => $order->order_number,
                            'order_details_link' => url("/orders/{$order->id}/details"),
                        ];
                        break;

                    case 'cad_approved':
                        // Get all CAD submissions (for history)
                        $cadSubmissions = $order->submissions()
                            ->where('type', 'cad')
                            ->orderBy('version', 'desc')
                            ->get();

                        if ($stageRecord) {
                            $cadSubmissions = $cadSubmissions->where('order_stage_id', $stageRecord->id);
                        }

                        $formattedCadSubmissions = $cadSubmissions->map(function ($submission) use ($formatSubmissionFiles, $imageUrlService) {
                            $files = $submission->files ?? [];
                            if (is_string($files)) {
                                $files = json_decode($files, true) ?? [];
                            }

                            return [
                                'id' => $submission->id,
                                'version' => $submission->version,
                                'status' => $submission->status,
                                'notes' => $submission->notes,
                                'feedback' => $submission->feedback,
                                'files' => $formatSubmissionFiles($files, $imageUrlService),
                                'submitted_at' => $submission->submitted_at ? $submission->submitted_at->toIso8601String() : null,
                                'reviewed_at' => $submission->reviewed_at ? $submission->reviewed_at->toIso8601String() : null,
                                'can_approve' => in_array($submission->status, ['pending', 'under_review']),
                            ];
                        })->values();

                        $stageData['submissions'] = $formattedCadSubmissions;
                        $stageData['submissions_count'] = $formattedCadSubmissions->count();
                        $stageData['pending_submissions'] = $formattedCadSubmissions->whereIn('status', ['pending', 'under_review'])->count();
                        $stageData['approved_submissions'] = $formattedCadSubmissions->where('status', 'approved')->count();

                        // Special handling: show as available if there are pending submissions even if stage is not active
                        if (!$stageRecord && $stageData['pending_submissions'] > 0) {
                            $stageData['status'] = 'in_progress';
                            $stageData['is_current'] = true;
                        }
                        break;

                    case 'diamond_sourced':
                    case 'ring_in_production':
                    case 'certification':
                        // Get latest submission only
                        $submissionType = $stageKey === 'ring_in_production' ? 'ring_status' : $stageKey;
                        $latestSubmission = $order->submissions()
                            ->where('type', $submissionType)
                            ->orderBy('version', 'desc')
                            ->first();

                        if ($latestSubmission) {
                            $files = $latestSubmission->files ?? [];
                            if (is_string($files)) {
                                $files = json_decode($files, true) ?? [];
                            }

                            $stageData['submission'] = [
                                'id' => $latestSubmission->id,
                                'version' => $latestSubmission->version,
                                'notes' => $latestSubmission->notes,
                                'files' => $formatSubmissionFiles($files, $imageUrlService),
                                'submitted_at' => $latestSubmission->submitted_at ? $latestSubmission->submitted_at->toIso8601String() : null,
                            ];
                            $stageData['has_submission'] = true;
                        } else {
                            $stageData['has_submission'] = false;
                        }
                        break;

                    case 'shipping':
                    case 'delivered':
                        // Shipping/Delivery details
                        $trackingInfo = [];
                        if (is_array($order->tracking_info)) {
                            $trackingInfo = $order->tracking_info;
                        } elseif (is_string($order->tracking_info)) {
                            $decoded = json_decode($order->tracking_info, true);
                            $trackingInfo = is_array($decoded) ? $decoded : [];
                        }

                        // Handle shipping address
                        $shippingAddress = [];
                        if (is_array($order->shipping_address)) {
                            $shippingAddress = $order->shipping_address;
                        } elseif (is_string($order->shipping_address)) {
                            $decoded = json_decode($order->shipping_address, true);
                            $shippingAddress = is_array($decoded) ? $decoded : [];
                        }

                        // Handle order info for delivery notes
                        $orderInfo = $order->order_info ?? [];
                        if (is_string($orderInfo)) {
                            $orderInfo = json_decode($orderInfo, true) ?? [];
                        }

                        $trackingNumber = $trackingInfo['tracking_number'] ?? $order->tracking_number ?? null;
                        $estimatedDelivery = $order->estimated_delivery ?? $order->delivery_eta ?? $orderInfo['deliveryDate'] ?? null;

                        $stageData['details'] = [
                            'tracking_number' => $trackingNumber,
                            'tracking_details' => $trackingInfo['tracking_details'] ?? null,
                            'shipping_status' => $order->shipping_status ?? ($stageKey === 'delivered' ? 'Delivered to customer' : 'Preparing for shipment'),
                            'estimated_delivery' => $estimatedDelivery ? (is_string($estimatedDelivery) ? $estimatedDelivery : date('Y-m-d', strtotime($estimatedDelivery))) : null,
                            'shipping_address' => $shippingAddress,
                            'delivery_notes' => $orderInfo['deliveryNotes'] ?? $order->shipping_notes ?? null,
                        ];
                        break;
                }

                $stages[] = $stageData;
            }

            // Get current stage info
            $currentStageInfo = null;
            if ($currentStage) {
                $currentStageInfo = [
                    'stage' => $currentStage->stage,
                    'label' => $stageDefinitions[$currentStage->stage] ?? ucfirst(str_replace('_', ' ', $currentStage->stage)),
                    'status' => 'in_progress',
                ];
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'stages' => $stages,
                    'current_stage' => $currentStageInfo,
                ]
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found'
            ], 404);
        } catch (\Exception $e) {
            Log::error('Failed to fetch order stages', [
                'order_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch order stages',
                'error' => $e->getMessage()
            ], 500);
        }
    });

    // Get single stage data with detailed information
    Route::get('/{id}/stages/{stage}', function ($id, $stage) {
        try {
            // Validate stage name
            $validStages = [
                'order_placed',
                'cad_approved',
                'diamond_sourced',
                'ring_in_production',
                'certification',
                'shipping',
                'delivered',
            ];

            if (!in_array($stage, $validStages)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid stage name. Valid stages: ' . implode(', ', $validStages)
                ], 422);
            }

            $order = Order::with(['orderStages', 'submissions'])
                ->where('id', $id)
                ->where('user_id', Auth::id())
                ->firstOrFail();

            $imageUrlService = new ImageUrlService();

            // Define stage labels
            $stageDefinitions = [
                'order_placed' => 'Order Status',
                'cad_approved' => 'CAD Approved',
                'diamond_sourced' => 'Diamond Sourced',
                'ring_in_production' => 'Ring Status',
                'certification' => 'Certification',
                'shipping' => 'Shipping',
                'delivered' => 'Delivered',
            ];

            // Get existing order stages
            $existingStages = $order->orderStages->keyBy('stage');
            $currentStage = $order->orderStages()->where('is_active', true)->first();
            $stageRecord = $existingStages->get($stage);

            // Determine status
            $status = 'pending';
            $isCurrent = false;
            $startedAt = null;
            $completedAt = null;

            if ($stageRecord) {
                if ($stageRecord->is_active) {
                    $status = 'in_progress';
                    $isCurrent = true;
                    $startedAt = $stageRecord->started_at ? $stageRecord->started_at->toIso8601String() : null;
                } else {
                    $status = 'completed';
                    $startedAt = $stageRecord->started_at ? $stageRecord->started_at->toIso8601String() : null;
                    $completedAt = $stageRecord->completed_at ? $stageRecord->completed_at->toIso8601String() : null;
                }
            } elseif ($currentStage && $currentStage->stage === $stage) {
                $isCurrent = true;
                $status = 'in_progress';
            }

            $stageData = [
                'stage' => $stage,
                'label' => $stageDefinitions[$stage] ?? ucfirst(str_replace('_', ' ', $stage)),
                'status' => $status,
                'is_current' => $isCurrent,
                'started_at' => $startedAt,
                'completed_at' => $completedAt,
            ];

            // Helper function to format submission files
            $formatSubmissionFiles = function ($files, $imageUrlService) {
                if (empty($files) || !is_array($files)) {
                    return [];
                }

                return array_map(function ($file) use ($imageUrlService) {
                    if (is_string($file)) {
                        $file = ['path' => $file];
                    }

                    if (!is_array($file)) {
                        return $file;
                    }

                    if (isset($file['path']) && !isset($file['url'])) {
                        $file['url'] = $imageUrlService->getImageUrl($file['path']);
                    }

                    if (!isset($file['name']) && isset($file['path'])) {
                        $file['name'] = basename($file['path']);
                    }

                    if (!isset($file['extension']) && isset($file['path'])) {
                        $pathInfo = pathinfo($file['path']);
                        $file['extension'] = $pathInfo['extension'] ?? '';
                    }

                    return $file;
                }, $files);
            };

            // Stage-specific details
            switch ($stage) {
                case 'order_placed':
                    $stageData['details'] = [
                        'order_amount' => (float) $order->amount,
                        'order_number' => $order->order_number,
                        'order_details_link' => url("/orders/{$order->id}/details"),
                    ];
                    break;

                case 'cad_approved':
                    // Get all CAD submissions (for history)
                    $cadSubmissions = $order->submissions()
                        ->where('type', 'cad')
                        ->orderBy('version', 'desc')
                        ->get();

                    if ($stageRecord) {
                        $cadSubmissions = $cadSubmissions->where('order_stage_id', $stageRecord->id);
                    }

                    $formattedCadSubmissions = $cadSubmissions->map(function ($submission) use ($formatSubmissionFiles, $imageUrlService) {
                        $files = $submission->files ?? [];
                        if (is_string($files)) {
                            $files = json_decode($files, true) ?? [];
                        }

                        return [
                            'id' => $submission->id,
                            'version' => $submission->version,
                            'status' => $submission->status,
                            'notes' => $submission->notes,
                            'feedback' => $submission->feedback,
                            'files' => $formatSubmissionFiles($files, $imageUrlService),
                            'submitted_at' => $submission->submitted_at ? $submission->submitted_at->toIso8601String() : null,
                            'reviewed_at' => $submission->reviewed_at ? $submission->reviewed_at->toIso8601String() : null,
                            'can_approve' => in_array($submission->status, ['pending', 'under_review']),
                        ];
                    })->values();

                    $stageData['submissions'] = $formattedCadSubmissions;
                    $stageData['submissions_count'] = $formattedCadSubmissions->count();
                    $stageData['pending_submissions'] = $formattedCadSubmissions->whereIn('status', ['pending', 'under_review'])->count();
                    $stageData['approved_submissions'] = $formattedCadSubmissions->where('status', 'approved')->count();

                    // Special handling: show as available if there are pending submissions even if stage is not active
                    if (!$stageRecord && $stageData['pending_submissions'] > 0) {
                        $stageData['status'] = 'in_progress';
                        $stageData['is_current'] = true;
                    }
                    break;

                case 'diamond_sourced':
                case 'ring_in_production':
                case 'certification':
                    // Get latest submission only
                    $submissionType = $stage === 'ring_in_production' ? 'ring_status' : $stage;
                    $latestSubmission = $order->submissions()
                        ->where('type', $submissionType)
                        ->orderBy('version', 'desc')
                        ->first();

                    if ($latestSubmission) {
                        $files = $latestSubmission->files ?? [];
                        if (is_string($files)) {
                            $files = json_decode($files, true) ?? [];
                        }

                        $stageData['submission'] = [
                            'id' => $latestSubmission->id,
                            'version' => $latestSubmission->version,
                            'notes' => $latestSubmission->notes,
                            'files' => $formatSubmissionFiles($files, $imageUrlService),
                            'submitted_at' => $latestSubmission->submitted_at ? $latestSubmission->submitted_at->toIso8601String() : null,
                        ];
                        $stageData['has_submission'] = true;
                    } else {
                        $stageData['has_submission'] = false;
                    }
                    break;

                case 'shipping':
                case 'delivered':
                    // Shipping/Delivery details
                    $trackingInfo = [];
                    if (is_array($order->tracking_info)) {
                        $trackingInfo = $order->tracking_info;
                    } elseif (is_string($order->tracking_info)) {
                        $decoded = json_decode($order->tracking_info, true);
                        $trackingInfo = is_array($decoded) ? $decoded : [];
                    }

                    // Handle shipping address
                    $shippingAddress = [];
                    if (is_array($order->shipping_address)) {
                        $shippingAddress = $order->shipping_address;
                    } elseif (is_string($order->shipping_address)) {
                        $decoded = json_decode($order->shipping_address, true);
                        $shippingAddress = is_array($decoded) ? $decoded : [];
                    }

                    // Handle order info for delivery notes
                    $orderInfo = [];
                    if (is_array($order->order_info)) {
                        $orderInfo = $order->order_info;
                    } elseif (is_string($order->order_info)) {
                        $decoded = json_decode($order->order_info, true);
                        $orderInfo = is_array($decoded) ? $decoded : [];
                    }

                    $trackingNumber = $trackingInfo['tracking_number'] ?? $order->tracking_number ?? null;
                    $estimatedDelivery = $order->estimated_delivery ?? $order->delivery_eta ?? $orderInfo['deliveryDate'] ?? null;

                    $stageData['details'] = [
                        'tracking_number' => $trackingNumber,
                        'tracking_details' => $trackingInfo['tracking_details'] ?? null,
                        'shipping_status' => $order->shipping_status ?? ($stage === 'delivered' ? 'Delivered to customer' : 'Preparing for shipment'),
                        'estimated_delivery' => $estimatedDelivery ? (is_string($estimatedDelivery) ? $estimatedDelivery : date('Y-m-d', strtotime($estimatedDelivery))) : null,
                        'shipping_address' => $shippingAddress,
                        'delivery_notes' => $orderInfo['deliveryNotes'] ?? $order->shipping_notes ?? null,
                    ];
                    break;
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'stage' => $stageData,
                ]
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found'
            ], 404);
        } catch (\Exception $e) {
            Log::error('Failed to fetch order stage', [
                'order_id' => $id,
                'stage' => $stage,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch order stage',
                'error' => $e->getMessage()
            ], 500);
        }
    });

    // Get order details
    Route::get('/{id}', function ($id) {
        try {
            $order = Order::with([
                    'items.product.productType',
                    'items.stages'
                ])
                ->where('id', $id)
                ->where('user_id', Auth::id())
                ->firstOrFail();

            $imageUrlService = new ImageUrlService();

            // Define all order stages in sequence
            $allStages = [
                'order_placed',
                'cad_approved',
                'diamond_sourced',
                'ring_in_production',
                'certification',
                'shipping',
                'delivered',
            ];

            // Build items data with progress for each item
            $itemsData = $order->items->map(function ($item) use ($imageUrlService, $allStages) {
                $productImage = $imageUrlService->getProductImageUrl($item->product);

                // Get order item stages
                $stages = $item->stages->keyBy('stage');
                $currentStage = $item->stages()->where('is_active', true)->first();
                $currentStageName = $currentStage ? $currentStage->stage : null;

                // Build progress array for this item
                $progress = [];
                foreach ($allStages as $stage) {
                    $stageData = $stages->get($stage);
                    $isCompleted = $stageData && $stageData->completed_at !== null;
                    $isCurrent = $currentStageName === $stage;

                    $progress[] = [
                        'stage' => $stage,
                        'label' => ucfirst(str_replace('_', ' ', $stage)),
                        'is_completed' => $isCompleted,
                        'is_current' => $isCurrent,
                        'started_at' => $stageData ? ($stageData->started_at ? $stageData->started_at->format('Y-m-d H:i:s') : null) : null,
                        'completed_at' => $stageData && $stageData->completed_at ? $stageData->completed_at->format('Y-m-d H:i:s') : null,
                    ];
                }

                return [
                    'item_id' => $item->id,
                    'order_number' => $item->order_number,
                    'product' => [
                        'id' => $item->product->id,
                        'name' => $item->product->name,
                        'image' => $productImage,
                        'product_type' => Product::productTypeForApi($item->product->productType),
                    ],
                    'amount' => $item->amount,
                    'commission' => $item->commission,
                    'royalties' => $item->royalties,
                    'order_info' => $item->order_info,
                    'tracking_info' => $item->tracking_info,
                    'progress' => $progress,
                ];
            });

            return response()->json([
                'success' => true,
                'data' => [
                    'order' => [
                        'id' => $order->id,
                        'order_number' => $order->order_number,
                        'items' => $itemsData,
                        'amount' => $order->amount,
                        'commission' => $order->commission,
                        'royalties' => $order->royalties,
                        'payment_status' => $order->payment_status,
                        // Provide a URL to complete payment when the order is not paid yet
                        'complete_payment_url' => strtolower((string) $order->payment_status) !== 'paid'
                            ? url("/api/v1/renew/{$order->id}")
                            : null,
                        'customer_info' => $order->customer_info,
                        'order_info' => $order->order_info,
                        'shipping_address' => $order->shipping_address,
                        'billing_address' => $order->billing_address,
                        'attachments' => $order->attachments,
                        'additional_details' => $order->additional_details,
                        'tracking_number' => $order->tracking_number,
                        'tracking_info' => $order->tracking_info,
                        'created_at' => $order->created_at->format('Y-m-d H:i:s'),
                        'updated_at' => $order->updated_at->format('Y-m-d H:i:s'),
                    ]
                ]
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch order',
                'error' => $e->getMessage()
            ], 500);
        }
    });

    // Get all orders for authenticated user
Route::get('/', function (Request $request) {

    try {
        $statusFilter = $request->input('status', 'all');

        $query = Order::query()->with([
                'items.product.productType',
                'items.stages'
            ])
            ->where('user_id', Auth::id());

        // Filter by status if provided and not 'all'
         if($statusFilter=="delivered")   { 
            $query->whereDoesntHave('items', function ($itemQuery) {
                $itemQuery->whereDoesntHave('stages', function ($stageQuery) {
                    $stageQuery->where('stage', 'delivered')
                        ->whereNotNull('completed_at');
                });
            });
        }   
        $orders = $query->orderBy('created_at', 'desc')
            ->paginate($request->input('per_page', 15));

        $imageUrlService = new ImageUrlService();

        $allStages = [
            'order_placed',
            'cad_approved',
            'diamond_sourced',
            'ring_in_production',
            'certification',
            'shipping',
            'delivered',
        ];

        $ordersData = $orders->map(function ($order) use ($imageUrlService, $allStages) {

            $itemsData = $order->items->map(function ($item) use ($imageUrlService, $allStages) {

                $productImage = $imageUrlService->getProductImageUrl($item->product);

                $stages = $item->stages->keyBy('stage');
                $currentStage = $item->stages->where('is_active', true)->first();
                $currentStageName = $currentStage ? $currentStage->stage : null;

                $progress = [];

                foreach ($allStages as $stage) {
                    $stageData = $stages->get($stage);

                    $progress[] = [
                        'stage' => $stage,
                        'label' => ucfirst(str_replace('_', ' ', $stage)),
                        'is_completed' => $stageData && $stageData->completed_at !== null,
                        'is_current' => $currentStageName === $stage,
                        'started_at' => $stageData && $stageData->started_at
                            ? $stageData->started_at->format('Y-m-d H:i:s')
                            : null,
                        'completed_at' => $stageData && $stageData->completed_at
                            ? $stageData->completed_at->format('Y-m-d H:i:s')
                            : null,
                    ];
                }

                return [
                    'item_id' => $item->id,
                    'order_number' => $item->order_number,
                    'product' => [
                        'id' => $item->product->id,
                        'name' => $item->product->name,
                        'image' => $productImage,
                        'product_type' => Product::productTypeForApi($item->product->productType),
                    ],
                    'amount' => $item->amount,
                    'commission' => $item->commission,
                    'royalties' => $item->royalties,
                    'tracking_info' => $item->tracking_info,
                    'progress' => $progress,
                ];
            });

            $completePaymentUrl = null;
            if (strtolower($order->payment_status) !== 'paid') {
                $completePaymentUrl = url("/api/v1/renew/{$order->id}");
            }

            return [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'amount'=> $order->amount,
                'payment_status' => $order->payment_status,
                'complete_payment_url' => $completePaymentUrl,
                'created_at' => $order->created_at->format('Y-m-d H:i:s'),
                'items' => $itemsData,
            ];
        });
        return response()->json([
            'success' => true,
            'data' => [
                'orders' => $ordersData,
                'pagination' => [
                    'current_page' => $orders->currentPage(),
                    'last_page' => $orders->lastPage(),
                    'per_page' => $orders->perPage(),
                    'total' => $orders->total(),
                ]
            ]
        ]);

    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Failed to fetch orders',
            'error' => $e->getMessage()
        ], 500);
    }
});

    // Approve CAD submission
    Route::post('/{id}/submissions/{submissionId}/approve', function ($id, $submissionId) {
        try {
            $order = Order::findOrFail($id);

            // Ensure the order belongs to the authenticated user
            if ($order->user_id !== Auth::id()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized access'
                ], 403);
            }

            $submission = OrderSubmission::where('id', $submissionId)
                ->whereHas('item', function ($query) use ($id) {
                    $query->where('order_id', $id);
                })
                ->where('type', 'cad')
                ->whereIn('status', ['pending', 'under_review'])
                ->firstOrFail();

            // Update submission status
            $submission->update([
                'status' => 'approved',
                'reviewed_at' => now(),
            ]);

            // Activate the CAD approved stage
            $cadStage = $order->orderStages()
                ->where('stage', 'cad_approved')
                ->where('id', $submission->order_stage_id)
                ->first();

            if ($cadStage) {
                // Mark CAD stage as completed (no longer active once customer approves)
                $cadStage->update([
                    'status' => 'approved',
                    'is_active' => false,
                    'started_at' => $cadStage->started_at ?? now(),
                    'completed_at' => now(),
                ]);
            }

            // Mark all other pending/under_review submissions for this stage as rejected
            OrderSubmission::whereHas('item', function ($query) use ($id) {
                    $query->where('order_id', $id);
                })
                ->where('order_stage_id', $submission->order_stage_id)
                ->where('type', 'cad')
                ->where('id', '!=', $submissionId)
                ->whereIn('status', ['pending', 'under_review'])
                ->update(['status' => 'rejected']);

            return response()->json([
                'success' => true,
                'message' => 'CAD submission approved successfully',
                'data' => [
                    'submission' => [
                        'id' => $submission->id,
                        'version' => $submission->version,
                        'status' => $submission->status,
                        'reviewed_at' => $submission->reviewed_at ? $submission->reviewed_at->toIso8601String() : null,
                    ],
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                ]
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Order or submission not found'
            ], 404);
        } catch (\Exception $e) {
            Log::error('Failed to approve CAD submission', [
                'order_id' => $id,
                'submission_id' => $submissionId,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to approve submission: ' . $e->getMessage()
            ], 500);
        }
    });

    // Reject CAD submission
    Route::post('/{id}/submissions/{submissionId}/reject', function (Request $request, $id, $submissionId) {
        $request->validate([
            'feedback' => 'required|string|max:1000',
        ]);

        try {
            $order = Order::findOrFail($id);

            // Ensure the order belongs to the authenticated user
            if ($order->user_id !== Auth::id()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized access'
                ], 403);
            }

            $submission = OrderSubmission::where('id', $submissionId)
                ->whereHas('item', function ($query) use ($id) {
                    $query->where('order_id', $id);
                })
                ->where('type', 'cad')
                ->whereIn('status', ['pending', 'under_review'])
                ->firstOrFail();

            // Update submission status
            $submission->update([
                'status' => 'rejected',
                'feedback' => $request->feedback,
                'reviewed_at' => now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'CAD submission rejected. Admin can upload a new version.',
                'data' => [
                    'submission' => [
                        'id' => $submission->id,
                        'version' => $submission->version,
                        'status' => $submission->status,
                        'feedback' => $submission->feedback,
                        'reviewed_at' => $submission->reviewed_at ? $submission->reviewed_at->toIso8601String() : null,
                    ],
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                ]
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Order or submission not found'
            ], 404);
        } catch (\Exception $e) {
            Log::error('Failed to reject CAD submission', [
                'order_id' => $id,
                'submission_id' => $submissionId,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to reject submission: ' . $e->getMessage()
            ], 500);
        }
    });

    // Get customer previous checkout information
    Route::get('/checkout/customer-info', function () {
        try {
            $user = Auth::user();

            // Priority 1: Get saved customer info (is_default = true)
            $savedCustomerInfo = CustomerInfo::where('user_id', $user->id)
                ->where('is_default', true)
                ->first();

            if ($savedCustomerInfo) {
                return response()->json([
                    'success' => true,
                    'data' => [
                        'customer' => [
                            'firstName' => $savedCustomerInfo->first_name,
                            'lastName' => $savedCustomerInfo->last_name,
                            'email' => $savedCustomerInfo->email,
                        ],
                        'shipping' => [
                            'address' => $savedCustomerInfo->shipping_address ?? '',
                            'address2' => $savedCustomerInfo->shipping_address2 ?? '',
                            'city' => $savedCustomerInfo->shipping_city ?? '',
                            'country' => $savedCustomerInfo->shipping_country ?? '',
                            'state' => $savedCustomerInfo->shipping_state ?? '',
                            'zip' => $savedCustomerInfo->shipping_zip ?? '',
                        ],
                        'billing' => [
                            'address' => $savedCustomerInfo->billing_address ?? '',
                            'address2' => $savedCustomerInfo->billing_address2 ?? '',
                            'city' => $savedCustomerInfo->billing_city ?? '',
                            'country' => $savedCustomerInfo->billing_country ?? '',
                            'state' => $savedCustomerInfo->billing_state ?? '',
                            'zip' => $savedCustomerInfo->billing_zip ?? '',
                        ],
                        'same_address' => $savedCustomerInfo->same_address ?? true,
                        'source' => 'saved_customer_info',
                    ]
                ]);
            }

            // Priority 2: Get from most recent order
            $latestOrder = Order::where('user_id', $user->id)
                ->whereNotNull('customer_info')
                ->orderBy('created_at', 'desc')
                ->first();

            if ($latestOrder) {
                // Handle customer_info - can be array or JSON string
                $customerInfo = [];
                if (is_array($latestOrder->customer_info)) {
                    $customerInfo = $latestOrder->customer_info;
                } elseif (is_string($latestOrder->customer_info)) {
                    $customerInfo = json_decode($latestOrder->customer_info, true) ?? [];
                }

                // Handle shipping_address - can be array or JSON string
                $shippingAddress = [];
                if (is_array($latestOrder->shipping_address)) {
                    $shippingAddress = $latestOrder->shipping_address;
                } elseif (is_string($latestOrder->shipping_address)) {
                    $shippingAddress = json_decode($latestOrder->shipping_address, true) ?? [];
                }

                // Handle billing_address - can be array or JSON string
                $billingAddress = [];
                if (is_array($latestOrder->billing_address)) {
                    $billingAddress = $latestOrder->billing_address;
                } elseif (is_string($latestOrder->billing_address)) {
                    $billingAddress = json_decode($latestOrder->billing_address, true) ?? [];
                }

                // Determine if addresses are the same
                $sameAddress = (
                    ($shippingAddress['address'] ?? '') === ($billingAddress['address'] ?? '') &&
                    ($shippingAddress['city'] ?? '') === ($billingAddress['city'] ?? '') &&
                    ($shippingAddress['zip'] ?? '') === ($billingAddress['zip'] ?? '')
                );

                return response()->json([
                    'success' => true,
                    'data' => [
                        'customer' => [
                            'firstName' => $customerInfo['firstName'] ?? '',
                            'lastName' => $customerInfo['lastName'] ?? '',
                            'email' => $customerInfo['email'] ?? $user->email ?? '',
                        ],
                        'shipping' => [
                            'address' => $shippingAddress['address'] ?? '',
                            'address2' => $shippingAddress['address2'] ?? '',
                            'city' => $shippingAddress['city'] ?? '',
                            'country' => $shippingAddress['country'] ?? '',
                            'state' => $shippingAddress['state'] ?? '',
                            'zip' => $shippingAddress['zip'] ?? '',
                        ],
                        'billing' => [
                            'address' => $billingAddress['address'] ?? '',
                            'address2' => $billingAddress['address2'] ?? '',
                            'city' => $billingAddress['city'] ?? '',
                            'country' => $billingAddress['country'] ?? '',
                            'state' => $billingAddress['state'] ?? '',
                            'zip' => $billingAddress['zip'] ?? '',
                        ],
                        'same_address' => $sameAddress,
                        'source' => 'latest_order',
                    ]
                ]);
            }

            // Priority 3: Fallback to user's basic info
            $nameParts = explode(' ', $user->name ?? '', 2);
            $firstName = $nameParts[0] ?? '';
            $lastName = $nameParts[1] ?? '';

            return response()->json([
                'success' => true,
                'data' => [
                    'customer' => [
                        'firstName' => $firstName,
                        'lastName' => $lastName,
                        'email' => $user->email ?? '',
                    ],
                    'shipping' => [
                        'address' => '',
                        'address2' => '',
                        'city' => '',
                        'country' => '',
                        'state' => '',
                        'zip' => '',
                    ],
                    'billing' => [
                        'address' => '',
                        'address2' => '',
                        'city' => '',
                        'country' => '',
                        'state' => '',
                        'zip' => '',
                    ],
                    'same_address' => true,
                    'source' => 'user_profile',
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to fetch customer checkout info', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch customer information',
                'error' => $e->getMessage()
            ], 500);
        }
    });
});

// Stripe Payment Callback Routes (Public - called by Stripe)
Route::prefix('stripe/callback')->group(function () {

    // Payment success callback
    Route::get('/success', function (Request $request) {
        try {
            $sessionId = $request->query('session_id');

            if (!$sessionId) {
                Log::error('Stripe callback: Missing session_id');
                return redirect()->away(env('API_FRONTEND_URL', 'https://takshila.co') . '/order-failed?error=missing_session');
            }

            // Verify Stripe session
            Stripe::setApiKey(Account::getStripeSecret());
            $session = StripeSession::retrieve($sessionId);

            if (!$session || $session->mode !== 'payment') {
                Log::error('Stripe callback: Invalid session', ['session_id' => $sessionId]);
                return redirect()->away(env('API_FRONTEND_URL', 'https://takshila.co') . '/order-failed?error=invalid_session');
            }

            // Get order ID from metadata
            $orderId = $session->metadata->order_id ?? null;

            if (!$orderId) {
                Log::error('Stripe callback: Missing order_id in metadata', ['session_id' => $sessionId]);
                return redirect()->away(env('API_FRONTEND_URL', 'https://takshila.co') . '/order-failed?error=missing_order');
            }

            // Find and update order
            $order = Order::find($orderId);

            if (!$order) {
                Log::error('Stripe callback: Order not found', ['order_id' => $orderId, 'session_id' => $sessionId]);
                return redirect()->away(env('API_FRONTEND_URL', 'https://takshila.co') . '/order-failed?error=order_not_found');
            }

            // Check if payment was successful
            if ($session->payment_status === 'paid' && $order->payment_status !== 'paid') {
                // Update payment status
                $order->update([
                    'payment_status' => 'paid',
                ]);

                // Create order_placed status history
                try {
                    $order->updateOrderStatus('order_placed');
                } catch (\Exception $e) {
                    Log::error('Failed to create order status history', [
                        'order_id' => $order->id,
                        'error' => $e->getMessage()
                    ]);
                }

                // Send order confirmation email
                try {
                    $customerInfo = $order->customer_info ?? [];
                    if (is_string($customerInfo)) {
                        $customerInfo = json_decode($customerInfo, true);
                    }
                    $customerEmail = $customerInfo['email'] ?? null;

                    if ($customerEmail) {
                        \Illuminate\Support\Facades\Mail::to($customerEmail)
                            ->send(new \App\Mail\OrderMail($order, 'confirmation', $customerInfo));
                    }
                } catch (\Exception $e) {
                    Log::error('Failed to send order confirmation email', [
                        'order_id' => $order->id,
                        'error' => $e->getMessage()
                    ]);
                }

                Log::info('Stripe payment successful', [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'session_id' => $sessionId
                ]);

                // Upload product image to Pinata IPFS and mint NFT on-chain
                try {
                    $order->loadMissing('items.product.productType');
                    $firstItem = $order->items->first();

                    if ($firstItem && $firstItem->product) {
                        $product     = $firstItem->product;
                        $jewelryType = $product->productType->name
                            ?? $product->product_type
                            ?? 'Jewelry';

                        $imageUrlService = new ImageUrlService();
                        $imageUrl        = $imageUrlService->getProductImageUrl($product);

                        // Pin the product image on Pinata
                        $pinata    = new PinataService();
                        $pinResult = $pinata->uploadImageFromUrl(
                            $imageUrl,
                            'order-' . $order->order_number
                        );

                        if ($pinResult['success']) {
                            // Mint the NFT via the blockchain API
                            $nftCustomerInfo = $order->customer_info ?? [];
                            if (is_string($nftCustomerInfo)) {
                                $nftCustomerInfo = json_decode($nftCustomerInfo, true) ?? [];
                            }

                            $blockchain = new BlockchainApiService();
                            $blockchain->mintOrderNft(
                                orderId:      $order->order_number,
                                customerId:   $nftCustomerInfo['email'] ?? '',
                                customerName: trim(($nftCustomerInfo['firstName'] ?? '') . ' ' . ($nftCustomerInfo['lastName'] ?? '')),
                                jewelryType:  $jewelryType,
                                ipfsCid:      $pinResult['cid']
                            );
                        } else {
                            Log::warning('Stripe callback: Pinata upload failed, skipping NFT mint', [
                                'order_id' => $order->id,
                                'error'    => $pinResult['error'],
                            ]);
                        }
                    }
                } catch (\Exception $e) {
                    Log::error('Stripe callback: IPFS/blockchain step failed', [
                        'order_id' => $order->id,
                        'error'    => $e->getMessage(),
                    ]);
                }
            }

            // Redirect to frontend success page
            return redirect()->away(env('API_FRONTEND_URL', 'https://takshila.co') . '/order-success?order_id=' . $order->id . '&session_id=' . $sessionId);

        } catch (\Stripe\Exception\InvalidRequestException $e) {
            Log::error('Stripe callback error: Invalid request', [
                'error' => $e->getMessage(),
                'session_id' => $request->query('session_id')
            ]);
            return redirect()->away(env('API_FRONTEND_URL', 'https://takshila.co') . '/order-failed?error=stripe_error');
        } catch (\Exception $e) {
            Log::error('Stripe callback error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'session_id' => $request->query('session_id')
            ]);
            return redirect()->away(env('API_FRONTEND_URL', 'https://takshila.co') . '/order-failed?error=processing_error');
        }
    });

    // Payment cancel callback
    Route::get('/cancel', function (Request $request) {
        try {
            $sessionId = $request->query('session_id');

            if (!$sessionId) {
                Log::error('Stripe cancel callback: Missing session_id');
                return redirect()->away(env('API_FRONTEND_URL', 'https://takshila.co') . '/order-cancel?error=missing_session');
            }

            // Verify Stripe session
            Stripe::setApiKey(Account::getStripeSecret());
            $session = StripeSession::retrieve($sessionId);

            if (!$session) {
                Log::error('Stripe cancel callback: Invalid session', ['session_id' => $sessionId]);
                return redirect()->away(env('API_FRONTEND_URL', 'https://takshila.co') . '/order-cancel?error=invalid_session');
            }

            // Get order ID from metadata
            $orderId = $session->metadata->order_id ?? null;

            if ($orderId) {
                // Find and update order
                $order = Order::find($orderId);

                if ($order && $order->payment_status === 'pending') {
                    // Update payment status to cancelled
                    $order->update([
                        'payment_status' => 'cancelled',
                    ]);

                    Log::info('Stripe payment cancelled', [
                        'order_id' => $order->id,
                        'order_number' => $order->order_number,
                        'session_id' => $sessionId
                    ]);
                }
            }

            // Redirect to frontend cancel page
            $redirectUrl = env('API_FRONTEND_URL', 'https://takshila.co') . '/order-cancel';
            if ($orderId) {
                $redirectUrl .= '?order_id=' . $orderId;
            }
            if ($sessionId) {
                $redirectUrl .= ($orderId ? '&' : '?') . 'session_id=' . $sessionId;
            }

            return redirect()->away($redirectUrl);

        } catch (\Stripe\Exception\InvalidRequestException $e) {
            Log::error('Stripe cancel callback error: Invalid request', [
                'error' => $e->getMessage(),
                'session_id' => $request->query('session_id')
            ]);
            return redirect()->away(env('API_FRONTEND_URL', 'https://takshila.co') . '/order-cancel?error=stripe_error');
        } catch (\Exception $e) {
            Log::error('Stripe cancel callback error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'session_id' => $request->query('session_id')
            ]);
            return redirect()->away(env('API_FRONTEND_URL', 'https://takshila.co') . '/order-cancel?error=processing_error');
        }
    });
});

// Renew Payment API Endpoint (Authenticated)
Route::middleware('auth:sanctum')->group(function () {
    // GET - Redirect directly to Stripe checkout (for browser access)
    Route::get('/renew/{id}', function ($id) {
        try {
            $order = Order::with('product')->findOrFail($id);

            // Verify order belongs to authenticated user
            if ($order->user_id !== Auth::id()) {
                return redirect()->away(env('API_FRONTEND_URL', 'https://takshila.cloud') . '/order-failed?error=unauthorized');
            }

            // Ensure the order is not already paid
            if (strtolower($order->payment_status) === 'paid') {
                return redirect()->away(env('API_FRONTEND_URL', 'https://takshila.cloud') . '/order-failed?error=already_paid');
            }

            Stripe::setApiKey(Account::getStripeSecret());

            // Decode customer info
            $customerInfo = $order->customer_info ?? [];
            if (is_string($customerInfo)) {
                $customerInfo = json_decode($customerInfo, true) ?? [];
            }

            // Create Stripe checkout session
            $checkoutSession = StripeSession::create([
                'payment_method_types' => ['card'],
                'line_items' => [
                    [
                        'price_data' => [
                            'currency' => 'usd',
                            'unit_amount' => $order->amount * 100,
                            'product_data' => ['name' => 'Order #' . $orderNumber],
                        ],
                        'quantity' => 1,
                    ]
                ],
                'mode' => 'payment',
                'success_url' => url('/api/stripe/callback/success') . '?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => url('/api/stripe/callback/cancel') . '?session_id={CHECKOUT_SESSION_ID}',
                'metadata' => [
                    'order_id' => $order->id,
                ],
                'customer_email' => $customerInfo['email'] ?? null,
            ]);

            // Redirect to Stripe checkout
            return redirect()->away($checkoutSession->url);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return redirect()->away(env('API_FRONTEND_URL', 'https://takshila.cloud') . '/order-failed?error=order_not_found');
        } catch (\Exception $e) {
            Log::error('Failed to create payment session', [
                'order_id' => $id,
                'error' => $e->getMessage()
            ]);
            return redirect()->away(env('API_FRONTEND_URL', 'https://takshila.cloud') . '/order-failed?error=payment_session_failed');
        }
    });

    // POST - Return JSON with checkout URL (for API clients)
    Route::post('/renew/{id}', function ($id) {
        try {
            $order = Order::with('product')->findOrFail($id);

            // Verify order belongs to authenticated user
            if ($order->user_id !== Auth::id()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized access to order'
                ], 403);
            }

            // Ensure the order is not already paid
            if (strtolower($order->payment_status) === 'paid') {
                return response()->json([
                    'success' => false,
                    'message' => 'This order has already been paid'
                ], 400);
            }

            Stripe::setApiKey(Account::getStripeSecret());

            // Decode customer info
            $customerInfo = $order->customer_info ?? [];
            if (is_string($customerInfo)) {
                $customerInfo = json_decode($customerInfo, true) ?? [];
            }

            // Create Stripe checkout session
            $checkoutSession = StripeSession::create([
                'payment_method_types' => ['card'],
                'line_items' => [
                    [
                        'price_data' => [
                            'currency' => 'usd',
                            'unit_amount' => $order->amount * 100,
                            'product_data' => ['name' => 'Order #' . $order -> order_number],
                        ],
                        'quantity' => 1,
                    ]
                ],
                'mode' => 'payment',
                'success_url' => url('/api/stripe/callback/success') . '?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => url('/api/stripe/callback/cancel') . '?session_id={CHECKOUT_SESSION_ID}',
                'metadata' => [
                    'order_id' => $order->id,
                ],
                'customer_email' => $customerInfo['email'] ?? null,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Payment session created successfully',
                'data' => [
                    'checkout_url' => $checkoutSession->url,
                    'session_id' => $checkoutSession->id,
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'amount' => $order->amount,
                ]
            ], 200);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found'
            ], 404);
        } catch (\Exception $e) {
            Log::error('Failed to create payment session', [
                'order_id' => $id,
                'error' => $e->getMessage()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to create payment session',
                'error' => $e->getMessage()
            ], 500);
        }
    });
});

// Order Payment Callback Routes (Authenticated)
Route::middleware('auth:sanctum')->prefix('order')->group(function () {

    // Payment success callback
    Route::get('/{id}/payment/success', function ($id) {
        try {
            $order = Order::with('product')->findOrFail($id);

            // Verify order belongs to authenticated user
            if ($order->user_id !== Auth::id()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized access to order'
                ], 403);
            }

            // Update payment status
            $order->update([
                'payment_status' => 'paid',
            ]);

            // Create order_placed status history
            try {
                $order->updateOrderStatus('order_placed');
            } catch (\Exception $e) {
                Log::error('Failed to create order status history', [
                    'order_id' => $order->id,
                    'error' => $e->getMessage()
                ]);
            }

            // Send order confirmation email
            try {
                $customerInfo = $order->customer_info ?? [];
                if (is_string($customerInfo)) {
                    $customerInfo = json_decode($customerInfo, true);
                }
                $customerEmail = $customerInfo['email'] ?? null;

                if ($customerEmail) {
                    \Illuminate\Support\Facades\Mail::to($customerEmail)
                        ->send(new \App\Mail\OrderMail($order, 'confirmation', $customerInfo));
                }
            } catch (\Exception $e) {
                Log::error('Failed to send order confirmation email', [
                    'order_id' => $order->id,
                    'error' => $e->getMessage()
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Payment successful',
                'data' => [
                    'order' => [
                        'id' => $order->id,
                        'order_number' => $order->order_number,
                        'payment_status' => $order->payment_status,
                    ]
                ]
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to process payment success',
                'error' => $e->getMessage()
            ], 500);
        }
    });

    // Payment cancel callback
    Route::get('/{id}/payment/cancel', function ($id) {
        try {
            $order = Order::findOrFail($id);

            // Verify order belongs to authenticated user
            if ($order->user_id !== Auth::id()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized access to order'
                ], 403);
            }

            // Update payment status
            $order->update([
                'payment_status' => 'cancelled',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Payment cancelled',
                'data' => [
                    'order' => [
                        'id' => $order->id,
                        'order_number' => $order->order_number,
                        'payment_status' => $order->payment_status,
                    ]
                ]
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to process payment cancellation',
                'error' => $e->getMessage()
            ], 500);
        }
    });
});

// Wishlist API Routes (Authenticated)
Route::middleware('auth:sanctum')->prefix('wishlist')->group(function () {

    // Add product to wishlist
    Route::post('/add', function (Request $request) {
        try {
            $request->validate([
                'product_id' => ['required', Rule::exists('products', 'id')->whereNull('deleted_at')],
                'metalType' => 'nullable|string|in:gold,silver',
                'stoneType' => 'nullable|string|in:diamond,moissanite',
                'goldType' => 'nullable|string|in:rose,yellow,white',
                'goldKarat' => 'nullable|string|in:10K,14K,18K',
                'ringSize' => 'nullable|numeric|min:3|max:13.5',
                'weight' => 'nullable|numeric|min:0',
                'quality' => 'nullable|string|in:moissanites,lab_diamond_premium,lab_diamond_excellent,good,premium,excellent',
                'diamondShape' => 'nullable|string',
                'centerStoneCarat' => 'nullable|numeric|min:0',
                'sideStoneCarat' => 'nullable|numeric|min:0',
                'totalCaratWeight' => 'nullable|numeric|min:0',
                'quantity' => 'sometimes|integer|min:1|max:10',
            ]);

            $product = Product::findOrFail($request->product_id);

            // Validate that product is active
            if (!$product->is_active) {
                return response()->json([
                    'success' => false,
                    'message' => 'Product is not available'
                ], 404);
            }

            // Validate that product name is set
            if (empty($product->name) || trim($product->name) === '') {
                return response()->json([
                    'success' => false,
                    'message' => 'Please assign a name to your product before purchasing.'
                ], 422);
            }

            $user = Auth::user();

            // Prepare product options from customer selections
            $productOptions = [];
            $calculatedPrice = $product->getDisplayPrice(); // Use dynamic pricing as default

            // Get customer specifications if provided
            $customerSpecs = $request->only([
                'metalType',
                'stoneType',
                'goldType',
                'goldKarat',
                'ringSize',
                'weight',
                'quality',
                'diamondShape',
                'centerStoneCarat',
                'sideStoneCarat',
                'totalCaratWeight',
            ]);

            // Filter out empty values
            $customerSpecs = array_filter($customerSpecs, function ($value) {
                return $value !== null && $value !== '';
            });

            if (!empty($customerSpecs)) {
                // If center + side are provided, compute total carat weight for pricing
                $center = array_key_exists('centerStoneCarat', $customerSpecs)
                    ? floatval($customerSpecs['centerStoneCarat'])
                    : null;
                $side = array_key_exists('sideStoneCarat', $customerSpecs)
                    ? floatval($customerSpecs['sideStoneCarat'])
                    : null;
                if (($center !== null) || ($side !== null)) {
                    $customerSpecs['totalCaratWeight'] = floatval($center ?? 0) + floatval($side ?? 0);
                }

                // Customer provided selections, calculate price
                $calculationService = new \App\Services\JewelryCalculationService();

                $calculationData = [
                    'metalType' => $customerSpecs['metalType'] ?? 'gold',
                    'stoneType' => $customerSpecs['stoneType'] ?? 'diamond',
                    'totalCaratWeight' => floatval($customerSpecs['totalCaratWeight'] ?? 1.0),
                ];
                if (isset($customerSpecs['weight'])) {
                    $calculationData['weight'] = floatval($customerSpecs['weight']);
                }
                if (isset($customerSpecs['ringSize'])) {
                    $calculationData['ringSize'] = number_format((float) $customerSpecs['ringSize'], 1, '.', '');
                }

                // Add quality only if stone type is diamond
                if (($calculationData['stoneType'] ?? 'diamond') === 'diamond') {
                    $calculationData['quality'] = $customerSpecs['quality'] ?? 'good';
                } else {
                    $calculationData['quality'] = 'good'; // Default for moissanite (not used)
                }

                // Add gold-specific data if metal type is gold
                if ($calculationData['metalType'] === 'gold') {
                    $calculationData['goldKarat'] = $customerSpecs['goldKarat'] ?? '14K';
                    $calculationData['goldType'] = $customerSpecs['goldType'] ?? 'yellow';
                }

                $calculationResult = $calculationService->calculatePrice($calculationData);

                if ($calculationResult['success']) {
                    $calculatedPrice = $calculationResult['totalPrice'];
                    $productOptions = array_merge($customerSpecs, [
                        'calculatedPrice' => $calculatedPrice,
                        'commission' => $calculationResult['commission'],
                        'qualityCost' => $calculationResult['qualityCost'],
                        'metalCost' => $calculationResult['metalCost'],
                        'workingChargesCost' => $calculationResult['workingChargesCost'],
                        'diamondSettingCost' => $calculationResult['diamondSettingCost'],
                        'certificationCost' => $calculationResult['certificationCost'],
                        'shipmentCost' => $calculationResult['shipmentCost'],
                    ]);
                }
            } else {
                // No customer specs, use product's existing meta_data and calculate dynamically
                $metaData = json_decode($product->meta_data, true) ?? [];

                // Check if we have the required fields for calculation
                $hasRequiredFields = (isset($metaData['ringSize']) || isset($metaData['weight']))
                    && isset($metaData['metalType'])
                    && isset($metaData['stoneType'])
                    && isset($metaData['totalCaratWeight']);

                // For gold, check gold-specific fields
                if (($metaData['metalType'] ?? 'gold') === 'gold') {
                    $hasRequiredFields = $hasRequiredFields
                        && isset($metaData['goldKarat'])
                        && isset($metaData['goldType']);
                }

                // For diamond, check quality field
                if (($metaData['stoneType'] ?? 'diamond') === 'diamond') {
                    $hasRequiredFields = $hasRequiredFields && isset($metaData['quality']);
                }

                if ($hasRequiredFields) {
                    // Recalculate price to get fresh cost breakdown
                    $calculationService = new \App\Services\JewelryCalculationService();

                    $calculationData = [
                        'metalType' => $metaData['metalType'] ?? 'gold',
                        'stoneType' => $metaData['stoneType'] ?? 'diamond',
                        'totalCaratWeight' => floatval($metaData['totalCaratWeight']),
                    ];
                    if (isset($metaData['weight'])) {
                        $calculationData['weight'] = floatval($metaData['weight']);
                    }
                    if (isset($metaData['ringSize'])) {
                        $calculationData['ringSize'] = number_format((float) $metaData['ringSize'], 1, '.', '');
                    }

                    // Add quality only if stone type is diamond
                    if ($calculationData['stoneType'] === 'diamond') {
                        $calculationData['quality'] = $metaData['quality'] ?? 'good';
                    } else {
                        $calculationData['quality'] = 'good'; // Default for moissanite (not used)
                    }

                    // Add gold-specific data if metal type is gold
                    if ($calculationData['metalType'] === 'gold') {
                        $calculationData['goldKarat'] = $metaData['goldKarat'];
                        $calculationData['goldType'] = $metaData['goldType'];
                    }

                    $calculationResult = $calculationService->calculatePrice($calculationData);

                    if ($calculationResult['success']) {
                        $calculatedPrice = $calculationResult['totalPrice'];

                        // Add royalties if present
                        $royalties = $metaData['royalties'] ?? 0;
                        $calculatedPrice += $royalties;

                        // Build complete product options with all cost breakdown
                        $productOptions = array_merge($metaData, [
                            'calculatedPrice' => $calculatedPrice,
                            'commission' => $calculationResult['commission'],
                            'qualityCost' => $calculationResult['qualityCost'],
                            'metalCost' => $calculationResult['metalCost'],
                            'workingChargesCost' => $calculationResult['workingChargesCost'],
                            'diamondSettingCost' => $calculationResult['diamondSettingCost'],
                            'certificationCost' => $calculationResult['certificationCost'],
                            'shipmentCost' => $calculationResult['shipmentCost'],
                        ]);
                    } else {
                        // Calculation failed, use stored meta_data and price
                        $productOptions = $metaData;
                        $calculatedPrice = $product->price ?? 0;
                    }
                } else {
                    // Missing required fields, use stored data
                    $productOptions = $metaData;
                    $calculatedPrice = $product->price ?? 0;
                }
            }

            // Remove or update existing cart item for this product
            \App\Models\Cart::where('user_id', $user->id)
                ->where('product_id', $request->product_id)
                ->where('status', 'active')
                ->delete();

            // Create new cart item
            $cartItem = \App\Models\Cart::create([
                'user_id' => $user->id,
                'product_id' => $product->id,
                'product_options' => $productOptions,
                'quantity' => $request->quantity ?? 1,
                'amount' => $calculatedPrice,
                'status' => 'active',
            ]);

            $imageUrlService = new ImageUrlService();
            $images = json_decode($product->images, true) ?? [];

            return response()->json([
                'success' => true,
                'message' => 'Product added to wishlist successfully',
                'data' => [
                    'cart_item' => [
                        'id' => $cartItem->id,
                        'product_id' => $cartItem->product_id,
                        'quantity' => $cartItem->quantity,
                        'amount' => $cartItem->amount,
                        'status' => $cartItem->status,
                        'product_options' => $cartItem->product_options,
                        'created_at' => $cartItem->created_at->format('Y-m-d H:i:s'),
                    ],
                    'product' => [
                        'id' => $product->id,
                        'name' => $product->name,
                        'image' => $imageUrlService->getImageUrl($images['image_1'] ?? 'default.jpg'),
                         'product_type' => Product::productTypeForApi($product->loadMissing('productType')->productType),
                        'price' => $calculatedPrice,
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
            Log::error('Add to wishlist API error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to add product to wishlist',
                'error' => $e->getMessage()
            ], 500);
        }
    });

    // Remove product from wishlist
    Route::delete('/{id}', function ($id) {
        try {
            $user = Auth::user();

            // Find the cart item
            $cartItem = Cart::where('id', $id)
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->first();

            if (!$cartItem) {
                return response()->json([
                    'success' => false,
                    'message' => 'Wishlist item not found'
                ], 404);
            }

            // Get product info before deletion for response
            $product = Product::find($cartItem->product_id);
            $productName = $product ? $product->name : 'Unknown Product';

            // Delete the cart item
            $cartItem->delete();

            return response()->json([
                'success' => true,
                'message' => 'Product removed from wishlist successfully',
                'data' => [
                    'removed_item_id' => $id,
                    'product_name' => $productName
                ]
            ], 200);

        } catch (\Exception $e) {
            Log::error('Remove from wishlist API error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to remove product from wishlist',
                'error' => $e->getMessage()
            ], 500);
        }
    });

    // Get user's wishlist items
    Route::get('/', function (Request $request) {
        try {
            $user = $request->user();

            // Get all active cart items for the authenticated user
            $cartItems = \App\Models\Cart::with('product.productType')
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->latest()
                ->get();

            $imageUrlService = new ImageUrlService();

            // Format cart items data - filter out items with deleted products
            $cartData = $cartItems->filter(function ($cartItem) {
                return $cartItem->product !== null;
            })->map(function ($cartItem) use ($imageUrlService) {
                $product = $cartItem->product;

                // Double check product exists
                if (!$product) {
                    return null;
                }

                $images = json_decode($product->images ?? '{}', true) ?? [];
                $metaData = json_decode($product->meta_data ?? '{}', true) ?? [];

                return [
                    'id' => $cartItem->id,
                    'product_id' => $cartItem->product_id,
                    'quantity' => $cartItem->quantity,
                    'amount' => $cartItem->amount,
                    'status' => $cartItem->status,
                    'product_options' => $cartItem->product_options ?? [],
                    'created_at' => $cartItem->created_at->format('Y-m-d H:i:s'),
                    'updated_at' => $cartItem->updated_at->format('Y-m-d H:i:s'),
                    'product' => [
                        'id' => $product->id,
                        'name' => $product->name ?? 'Untitled',
                        'description' => $metaData['description'] ?? '',
                        'image' => $imageUrlService->getImageUrl($images['image_1'] ?? 'default.jpg'),
                        'images' => collect($images)->map(function ($img) use ($imageUrlService) {
                            return $imageUrlService->getImageUrl($imageUrlService->resolveStoredPath($img));
                        })->values()->all(),
                        'price' => $product->getDisplayPrice(),
                        'is_community_uploaded' => $product->is_community_uploaded ?? false,
                        'product_type' => Product::productTypeForApi($product->productType),
                    ]
                ];
            })->filter()->values(); // Remove null values and reindex

            // Clean up cart items with deleted products
            $deletedProductIds = $cartItems->filter(function ($cartItem) {
                return $cartItem->product === null;
            })->pluck('id');

            if ($deletedProductIds->isNotEmpty()) {
                \App\Models\Cart::whereIn('id', $deletedProductIds)->delete();
            }

            // Calculate totals from valid cart items
            $totalItems = $cartData->count();
            $totalAmount = $cartData->sum('amount');

            return response()->json([
                'success' => true,
                'data' => [
                    'wishlist_items' => $cartData,
                    'summary' => [
                        'total_items' => $totalItems,
                        'total_amount' => round($totalAmount, 2),
                        'currency' => 'USD'
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Get wishlist API error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch wishlist items',
                'error' => $e->getMessage()
            ], 500);
        }
    });
});

// My Activity API Routes (Authenticated)
Route::middleware('auth:sanctum')->prefix('my-activity')->group(function () {

    // Get all products for authenticated user
    Route::get('/', function (Request $request) {
        try {
            $user = $request->user();

            // Get pagination parameters
            $perPage = $request->get('per_page', 12);
            $page = $request->get('page', 1);

            // Get all products for the authenticated user (optional product_type_id filter)
            $products = Product::where('user_id', $user->id)
                ->where('is_active', true)
                ->when($request->filled('product_type_id'), function ($query) use ($request) {
                    $query->whereMatchesProductTypeFilter((int) $request->input('product_type_id'));
                })
                ->with('productType')
                ->withEngagementStats()
                ->latest()
                ->paginate($perPage, ['*'], 'page', $page);

            // Format products data
            $imageUrlService = new ImageUrlService();

            // Get user's liked and rated products (optimize to avoid N+1 queries)
            $userLikedProductIds = ProductEngagement::where('user_id', $user->id)
                ->where('type', 'like')
                ->pluck('product_id')
                ->toArray();
            $userRatings = ProductEngagement::where('user_id', $user->id)
                ->where('type', 'rating')
                ->pluck('rating', 'product_id')
                ->toArray();
            $userRatedProductIds = array_keys($userRatings);

            $productsData = $products->map(function ($product) use ($imageUrlService, $userLikedProductIds, $userRatedProductIds, $userRatings) {
                $metaData = json_decode($product->meta_data, true) ?? [];
                $images = json_decode($product->images, true) ?? [];

                // Extract description from meta_data
                $description = $metaData['description'] ?? '';
                $metaForApi = Product::metaDataForApiResponse($metaData);

                return [
                    'id' => $product->id,
                    'name' => $product->name ?? 'Untitled',
                    'description' => $description,
                    'image' => $imageUrlService->getProductImageUrl($product),
                    'images' => array_values($imageUrlService->getProductImageUrls($product)),
                    'price' => $product->isCustomListing()
                        ? (float) ($product->price ?? 0)
                        : $product->getDisplayPrice(),
                    'meta_data' => $metaForApi,
                    'details' => $description,
                    'is_community_uploaded' => $product->is_community_uploaded,
                    'product_category' => $product->product_category,
                    'product_type_label' => $product->product_type,
                    'product_type' => Product::productTypeForApi($product->productType),
                    'likes_count' => $product->getLikesCount(),
                    'comments_count' => $product->getCommentsCount(),
                    'ratings_count' => $product->getRatingsCount(),
                    'average_rating' => $product->getAverageRating(),
                    'is_liked' => in_array($product->id, $userLikedProductIds),
                    'is_rated' => in_array($product->id, $userRatedProductIds),
                    'user_rating' => $userRatings[$product->id] ?? null,
                    'created_at' => $product->created_at->format('Y-m-d H:i:s'),
                ];
            });

            return response()->json([
                'success' => true,
                'data' => [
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
            Log::error('My activity API error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch my activity',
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
            $rules = [
                'ringSize' => 'sometimes|numeric|min:3|max:13.5',
                'weight' => 'sometimes|numeric|min:0',
                'metalType' => 'required|string|in:gold,silver',
                'stoneType' => 'required|string|in:diamond,moissanite',
                'centerStoneCarat' => 'sometimes|numeric|min:0',
                'sideStoneCarat' => 'sometimes|numeric|min:0',
                'totalCaratWeight' => 'required|numeric|min:0',
                'royalties' => 'sometimes|numeric|min:0',
            ];

            // Gold-specific validation
            if ($request->metalType === 'gold') {
                $rules['goldKarat'] = 'required|string|in:10K,14K,18K';
                $rules['goldType'] = 'required|string|in:rose,yellow,white';
            }

            // Quality is only required for diamond stone type
            if ($request->stoneType === 'diamond') {
                $rules['quality'] = 'required|string|in:good,premium,excellent';
            } else {
                $rules['quality'] = 'sometimes|string|in:good,premium,excellent';
            }

            $request->validate($rules);
            if (!$request->has('ringSize') && !$request->has('weight')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => [
                        'ringSize' => ['ringSize or weight is required'],
                        'weight' => ['ringSize or weight is required'],
                    ],
                ], 422);
            }

            // If center+side are provided, prefer computed total
            $centerStoneCarat = $request->has('centerStoneCarat')
                ? floatval($request->centerStoneCarat)
                : null;
            $sideStoneCarat = $request->has('sideStoneCarat')
                ? floatval($request->sideStoneCarat)
                : null;
            $computedTotalCaratWeight =
                ($centerStoneCarat !== null || $sideStoneCarat !== null)
                    ? floatval($centerStoneCarat ?? 0) + floatval($sideStoneCarat ?? 0)
                    : null;
            $totalCaratWeight = $computedTotalCaratWeight !== null
                ? $computedTotalCaratWeight
                : floatval($request->totalCaratWeight);

            // Get calculation data
            $data = [
                'metalType' => $request->metalType ?? 'gold',
                'stoneType' => $request->stoneType ?? 'diamond',
                'totalCaratWeight' => $totalCaratWeight,
            ];
            if ($request->has('weight')) {
                $data['weight'] = floatval($request->weight);
            }
            if ($request->has('ringSize')) {
                $data['ringSize'] = number_format((float) $request->ringSize, 1, '.', '');
            }

            // Add quality only if stone type is diamond
            if ($data['stoneType'] === 'diamond') {
                $data['quality'] = $request->quality ?? 'good';
            } else {
                $data['quality'] = 'good'; // Default for moissanite (not used in calculation)
            }

            // Add gold-specific data if metal type is gold
            if ($data['metalType'] === 'gold') {
                $data['goldKarat'] = $request->goldKarat;
                $data['goldType'] = $request->goldType;
            }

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

            // Calculate net platform fee (markup - commission) as shown in UI
            $platformFee = $result['markupAmount'] - $result['commission'];

            return response()->json([
                'success' => true,
                'message' => 'success',
                'data' => [
                    'totalPrice' => $result['totalPrice'],
                    'totalPriceWithRoyalties' => $totalPriceWithRoyalties,
                    'royalties' => $royalties,
                    'commission' => $result['commission'],
                    'platformFee' => round($platformFee, 2),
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

    // List active image AI models (design studio picker; no secrets)
    Route::get('/ai-models', function () {
        try {
            $models = AiModel::query()
                ->where('type', AiModel::TYPE_IMAGE)
                ->where('status', true)
                ->with('provider')
                ->orderByDesc('is_default')
                ->orderBy('id')
                ->get()
                ->map(function ($m) {
                    $config = is_array($m->config) ? $m->config : [];
                    $code = strtolower(trim((string) ($m->provider->code ?? '')));

                    $serviceLabel = match ($code) {
                        Provider::CODE_OPENAI => 'OpenAI',
                        Provider::CODE_GEMINI => 'Gemini',
                        Provider::CODE_FLUX, 'bfl' => 'Flux',
                        default => $code !== ''
                            ? ucfirst(str_replace('_', ' ', $code))
                            : ($m->provider->name ?? ''),
                    };

                    // Do not expose the provider's model API name to clients.
                    $name = trim((string) $serviceLabel);
                    if ($name === '') {
                        $name = 'Model #' . $m->id;
                    }
                    if ($m->is_default) {
                        $name .= ' *';
                    }

                    return [
                        'id' => $m->id,
                        'name' => $name,
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => $models,
            ]);
        } catch (\Exception $e) {
            Log::error('AI models list error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Could not load AI models',
            ], 500);
        }
    });

    // Generate jewelry image
    Route::post('/image', function (Request $request) {
        try {
            // Validate required fields
            $request->validate([
                'metalType' => 'required|string|in:gold,silver',
                'goldType' => 'required_if:metalType,gold|nullable|string|in:rose,yellow,white',
                'goldKarat' => 'required_if:metalType,gold|nullable|string|in:10K,14K,18K',
                'stoneType' => 'required|string|in:diamond,moissanite',
                'diamondShape' => 'required|string',
                'quality' => 'required_if:stoneType,diamond|nullable|string|in:moissanites,lab_diamond_premium,lab_diamond_excellent,good,premium,excellent',
                'centerStoneCarat' => 'required|numeric|min:0',
                'totalCaratWeight' => 'required|numeric|min:0',
                'ringDesign' => 'sometimes|string',
                'ringSize' => 'sometimes|numeric',
                'price' => 'sometimes|numeric|min:0',
                'commission' => 'sometimes|numeric|min:0',
                'product_type_id' => ['nullable', 'integer', Rule::exists('product_types', 'id')->where('is_active', 1)],
                'product_type_slug' => ['nullable', 'string', 'max:64', Rule::exists('product_types', 'slug')->where('is_active', 1)],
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

            $credentialId = $request->input('credential_id', $request->input('ai_model_id'));
            if ($credentialId !== null && $credentialId !== '') {
                $valid = AiModel::query()
                    ->where('id', (int) $credentialId)
                    ->where('type', AiModel::TYPE_IMAGE)
                    ->where('status', true)
                    ->exists();
                if (!$valid) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Invalid or inactive AI model',
                    ], 422);
                }
            }

            // Prepare data array (same format as web route expects)
            $data = [
                'metalType' => $request->metalType,
                'goldType' => $request->goldType,
                'goldKarat' => $request->goldKarat,
                'stoneType' => $request->stoneType,
                'diamondShape' => $request->diamondShape,
                'quality' => $request->quality,
                'centerStoneCarat' => $request->centerStoneCarat,
                'sideStoneCarat' => $request->sideStoneCarat ?? 0,
                'totalCaratWeight' => $request->totalCaratWeight,
                'ringDesign' => $request->ringDesign ?? '',
                'ringSize' => $request->ringSize ?? null,
                'weight' => $request->weight ?? null,
                'lengthInches' => $request->lengthInches ?? null,
                'price' => $request->price ?? 0,
                'commission' => $request->commission ?? 0,
                'royalties' => $request->royalties ?? 0,
                'credential_id' => $credentialId !== null && $credentialId !== '' ? (int) $credentialId : null,
                'product_type_id' => $request->input('product_type_id'),
                'product_type_slug' => $request->input('product_type_slug'),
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
                $metaForApi = Product::metaDataForApiResponse($metaData);

                return response()->json([
                    'success' => true,
                    'message' => 'success',
                    'data' => [
                        'product' => [
                            'id' => $product->id,
                            'name' => $product->name,
                            'image' => $imageUrlService->getImageUrl($images['image_1'] ?? 'default.jpg'),
                            'images' => collect($images)->map(function ($img) use ($imageUrlService) {
                                return $imageUrlService->getImageUrl($imageUrlService->resolveStoredPath($img));
                            })->values()->all(),
                            'price' => $product->getDisplayPrice(),
                            'meta_data' => $metaForApi,
                            'is_community_uploaded' => $product->is_community_uploaded,
                            'product_type' => Product::productTypeForApi($product->loadMissing('productType')->productType),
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

// Blog API Routes (Public)
Route::prefix('blog')->group(function () {

    // Get all published blogs (paginated)
    Route::get('/', function (Request $request) {
        try {
            $perPage = $request->get('per_page', 10);
            $page = $request->get('page', 1);

            $blogs = \App\Models\Blog::where('is_published', true)
                ->latest('published_at')
                ->paginate($perPage, ['*'], 'page', $page);

            $imageUrlService = new ImageUrlService();
            $data = $blogs->map(function ($blog) use ($imageUrlService) {
                return [
                    'id' => $blog->id,
                    'title' => $blog->title,
                    'slug' => $blog->slug,
                    'content' => $blog->content,
                    'thumbnail' => $blog->thumbnail ? $imageUrlService->getImageUrl($blog->thumbnail) : null,
                    'published_at' => $blog->published_at ? $blog->published_at->format('Y-m-d H:i:s') : null,
                    'created_at' => $blog->created_at->format('Y-m-d H:i:s'),
                ];
            });

            return response()->json([
                'success' => true,
                'data' => [
                    'blogs' => $data,
                    'pagination' => [
                        'current_page' => $blogs->currentPage(),
                        'last_page' => $blogs->lastPage(),
                        'per_page' => $blogs->perPage(),
                        'total' => $blogs->total(),
                        'from' => $blogs->firstItem(),
                        'to' => $blogs->lastItem(),
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Blog API error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch blogs',
                'error' => $e->getMessage()
            ], 500);
        }
    });

    // Get single blog by slug
    Route::get('/{slug}', function ($slug) {
        try {
            $blog = \App\Models\Blog::where('slug', $slug)
                ->where('is_published', true)
                ->firstOrFail();

            $imageUrlService = new ImageUrlService();

            return response()->json([
                'success' => true,
                'data' => [
                    'blog' => [
                        'id' => $blog->id,
                        'title' => $blog->title,
                        'slug' => $blog->slug,
                        'content' => $blog->content,
                        'thumbnail' => $blog->thumbnail ? $imageUrlService->getImageUrl($blog->thumbnail) : null,
                        'published_at' => $blog->published_at ? $blog->published_at->format('Y-m-d H:i:s') : null,
                        'created_at' => $blog->created_at->format('Y-m-d H:i:s'),
                        'updated_at' => $blog->updated_at->format('Y-m-d H:i:s'),
                    ]
                ]
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Blog not found'
            ], 404);
        } catch (\Exception $e) {
            Log::error('Blog API error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch blog',
                'error' => $e->getMessage()
            ], 500);
        }
    });
});