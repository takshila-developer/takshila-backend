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
use App\Services\Auth\RefreshTokenService;
use App\Http\Controllers\Api\ContactController;
use App\Http\Controllers\Api\CookieConsentController;
use App\Http\Controllers\Api\TermsAcceptanceController;
use App\Http\Controllers\Api\NewsletterController;
use App\Http\Controllers\Api\HubEventController;
use App\Http\Controllers\Api\MarketingConsentController;
use App\Http\Controllers\Api\EngagementController;
use App\Http\Controllers\Api\PostController as FeedPostController;
use App\Http\Controllers\Api\UserProfileController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\WishlistController as ApiWishlistController;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Mail;
use App\Mail\WelcomeMail;

// Product API Routes
use App\Http\Controllers\Api\CommunityController as ApiCommunityController;
use App\Http\Controllers\Api\CommunityPublishController;
use App\Http\Controllers\Api\SearchController;
use App\Models\Product;
use App\Models\Engagement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderSubmission;
use App\Models\Cart;
use App\Models\CustomerInfo;
use App\Models\Tag;
use App\Services\ProductMediaStorage;
use App\Services\ImageUrlService;
use App\Services\Order\OrderCustomerTrackingPresenter;
use App\Services\Order\OrderJourneySharePresenter;
use App\Services\S3StorageService;
use App\Services\PinataService;
use App\Services\DiscountService;
use App\Http\Controllers\Api\CheckoutDiscountController;
use App\Http\Controllers\Api\AffiliateController;
use App\Http\Controllers\Api\ReferralController;
use App\Services\BlockchainApiService;
use App\Support\EngageableType;
use App\Support\UnverifiedDesignLimit;
use App\Models\AiModel;
use App\Models\Account;
use App\Models\Provider;
use Stripe\Stripe;
use Stripe\Checkout\Session as StripeSession;

// Auth endpoints are rate limited per visitor (IP) so passwords can't be brute-forced
// and sign-up / reset emails can't be sprayed.
Route::post('/register', [App\Http\Controllers\Api\Auth\RegisterController::class, 'register'])
    ->middleware('throttle:10,1,register');
Route::get('/register/availability', [App\Http\Controllers\Api\Auth\RegisterController::class, 'availability'])
    ->middleware('throttle:15,1,register-availability');
Route::post('/login', [App\Http\Controllers\Api\Auth\LoginController::class, 'login'])
    ->middleware('throttle:10,1,login');
// Cookie-based auth for first-party SPA clients (Sanctum SPA mode)
Route::post('/spa/login', [SpaAuthController::class, 'login'])
    ->middleware('throttle:10,1,spa-login');
Route::post('/spa/refresh', [SpaAuthController::class, 'refresh']);

// Public contact submissions
Route::post('/contacts', [ContactController::class, 'store'])->middleware('throttle:8,1,contacts');
Route::post('/newsletter', [NewsletterController::class, 'store'])
    ->middleware(['auth:sanctum', 'throttle:10,1,newsletter']);
Route::get('/newsletter/unsubscribe/{subscription}/{token}', [NewsletterController::class, 'unsubscribe'])
    ->whereNumber('subscription')
    ->where('token', '[A-Za-z0-9]{64}')
    ->middleware(['signed', 'throttle:30,1,newsletter-unsubscribe'])
    ->name('newsletter.unsubscribe');
// Public: visitors choose cookies before signing in
Route::post('/cookie-consents', [CookieConsentController::class, 'store'])->middleware('throttle:20,1,cookie-consents');
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/spa/user', [SpaAuthController::class, 'me']);
    Route::post('/spa/logout', [SpaAuthController::class, 'logout']);
    Route::post('/user/terms-acceptance', [TermsAcceptanceController::class, 'store'])
        ->middleware('throttle:10,1,terms-acceptance');
    Route::post('/user/marketing-consent', [MarketingConsentController::class, 'update'])
        ->middleware('throttle:10,1,marketing-consent');
    // Page events for the Takshila hub; the server signs and sends them.
    Route::post('/hub/events', [HubEventController::class, 'store'])
        ->middleware('throttle:60,1,hub-events');
});

Route::middleware('auth:sanctum')->prefix('notifications')->group(function () {
    Route::get('/', [NotificationController::class, 'index']);
    Route::get('/unread-count', [NotificationController::class, 'unreadCount']);
    Route::post('/read-all', [NotificationController::class, 'markAllRead']);
    Route::post('/{id}/read', [NotificationController::class, 'markRead'])->whereUuid('id');
});

Route::middleware(['auth:sanctum', 'permission:tags.create,web'])->prefix('tags')->group(function () {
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
            $slug = Str::slug($name, '');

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

    Route::post('/forgot', [App\Http\Controllers\Api\Auth\PasswordForgotController::class, 'forgot'])
        ->middleware('throttle:5,1,password-forgot');
    Route::post('/reset', [App\Http\Controllers\Api\Auth\PasswordResetController::class, 'reset'])
        ->middleware('throttle:10,1,password-reset');
    Route::post('/validate-token', [App\Http\Controllers\Api\Auth\ValidateTokenController::class, 'validateToken'])
        ->middleware('throttle:20,1,password-validate-token');
});


// Google OAuth routes - Frontend handles OAuth, backend verifies token
Route::prefix('auth/google')->group(function () {
    Route::post('/verify', [GoogleAuthController::class, 'verify'])
        ->middleware('throttle:20,1,google-verify');
});

// Facebook OAuth routes - Frontend handles OAuth, backend verifies token
Route::prefix('auth/facebook')->group(function () {
    Route::post('/verify', [FacebookAuthController::class, 'verify'])
        ->middleware('throttle:20,1,facebook-verify');
});

// Email Verification Routes

Route::prefix('email')->group(function () {
    // Verify email
    Route::get('/verify/{id}/{hash}', function (Request $request, $id, $hash) {
        $frontendUrl = rtrim((string) env('API_FRONTEND_URL', 'https://takshila.cloud'), '/');
        $verifiedPage = function (string $status = 'verified') use ($frontendUrl) {
            $query = $status === 'verified' ? '' : '?status='.urlencode($status);

            return redirect()->away($frontendUrl.'/email-verified'.$query);
        };

        try {
            $user = User::findOrFail($id);

            // Validate hash
            if (!hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
                return $verifiedPage('invalid');
            }

            // If already verified → redirect
            if ($user->hasVerifiedEmail()) {
                return $verifiedPage('already_verified');
            }

            // Mark email as verified
            if ($user->markEmailAsVerified()) {
                // Send welcome email after successful verification
                try {
                    Mail::to($user->email)->send(new WelcomeMail($user));
                } catch (\Exception $e) {
                    Log::error('Welcome email failed for user ID ' . $user->id . ' | Error: ' . $e->getMessage());
                }

                return $verifiedPage();
            }

            return $verifiedPage('failed');

        } catch (\Exception $e) {
            Log::error('Email verification error: ' . $e->getMessage());
            return $verifiedPage('error');
        }
    })->name('api.verification.verify')->middleware('signed:relative');


    // Resend verification email (unauthenticated - for users who just registered).
    // Same reply whether or not the address has an account, so it can't be used to look up users.
    Route::post('/verification-notification', function (Request $request) {
        try {
            $request->validate([
                'email' => 'required|email',
            ]);

            $user = User::where('email', $request->email)->first();

            if ($user && ! $user->hasVerifiedEmail()) {
                $user->notify(new \App\Notifications\Api\ApiVerifyEmailNotification());
            }

            return response()->json([
                'success' => true,
                'message' => 'If that email needs verifying, we have sent a new link. Please check your inbox.'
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
    })->middleware(['throttle:6,1,verify-email-resend']);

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
    })->middleware(['auth:sanctum', 'throttle:6,1,verify-email-resend-auth']);
});

// Public user profile by username (no auth)
Route::get('/user/profile/{username}', [UserProfileController::class, 'publicShow']);

// Public global search (Products, People, Posts, Blogs)
Route::get('/search', [SearchController::class, 'index']);
Route::get('/search/suggestions', [SearchController::class, 'suggestions']);

// Protected Routes Group
Route::middleware('auth:sanctum')->group(function () {

    // Get user profile (basic)
    Route::middleware('permission:profile.view,web')->group(function () {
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
    });

    // Update User Profile
    Route::middleware('permission:profile.update,web')->put('/user', function (Request $request) {
        try {
            $user = $request->user();

            $request->validate([
                'name' => 'sometimes|string|max:255',
                'username' => 'sometimes|string|max:255|unique:users,username,' . $user->id,
                'phone' => 'sometimes|nullable|string|max:20',
                'dob' => 'sometimes|nullable|date',
                'school' => 'sometimes|nullable|string|max:255',
                'location' => 'sometimes|nullable|string|max:255',
                'pronounce' => 'sometimes|nullable|string|max:255',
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
            if ($request->has('location')) {
                $location = trim((string) $request->input('location'));
                $updateData['location'] = $location === '' ? null : $location;
            }
            if ($request->has('pronounce')) {
                $pronounce = trim((string) $request->input('pronounce'));
                $updateData['pronounce'] = $pronounce === '' ? null : $pronounce;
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

            $refreshCookie = app(RefreshTokenService::class)->revokeFromRequest($request);

            Auth::guard('web')->logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            return response()->json([
                'success' => true,
                'message' => 'Successfully logged out'
            ])->withCookie($refreshCookie);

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
        $types = \App\Models\Category::jewelleryTypeOptions()
            ->map(fn (\App\Models\Category $c) => [
                'id' => $c->id,
                'slug' => $c->slug,
                'name' => $c->name,
                'parent_id' => $c->parent_id,
                'sort_order' => $c->sort_order,
            ]);

        return response()->json([
            'success' => true,
            'data' => [
                'product_types' => $types,
            ],
        ]);
    } catch (\Exception $e) {
        Log::error('product-types list: '.$e->getMessage());

        return response()->json([
            'success' => false,
            'message' => 'Failed to load product types',
        ], 500);
    }
});

Route::get('/categories', function (Request $request) {
    try {
        if ($request->boolean('tree')) {
            return response()->json([
                'success' => true,
                'data' => [
                    'categories' => \App\Models\Category::treeForApi(),
                ],
            ]);
        }

        if ($request->boolean('roots')) {
            return response()->json([
                'success' => true,
                'data' => [
                    'categories' => \App\Models\Category::rootsForApi(),
                ],
            ]);
        }

        if ($request->filled('parent_id')) {
            $parentId = (int) $request->input('parent_id');

            return response()->json([
                'success' => true,
                'data' => [
                    'categories' => \App\Models\Category::subtypesForApi($parentId),
                ],
            ]);
        }

        $jewelleryOnly = $request->boolean('jewellery_types');
        if ($jewelleryOnly) {
            $rootId = \App\Models\Category::jewelleryRootId();
            $categories = $rootId
                ? \App\Models\Category::subtypesForApi($rootId)
                : [];

            return response()->json([
                'success' => true,
                'data' => ['categories' => $categories],
            ]);
        }

        $categories = \App\Models\Category::query()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn (\App\Models\Category $category) => \App\Models\Category::forApi($category))
            ->values()
            ->all();

        return response()->json([
            'success' => true,
            'data' => [
                'categories' => $categories,
            ],
        ]);
    } catch (\Exception $e) {
        Log::error('categories list: '.$e->getMessage());

        return response()->json([
            'success' => false,
            'message' => 'Failed to load categories',
        ], 500);
    }
});

// Public CMS content (runtime-editable homepage/landing page sections)
Route::get('/cms/{page}', [App\Http\Controllers\Api\CmsController::class, 'show']);

// Public Product Routes
Route::prefix('product')->group(function () {

    // Facebook crawler/meta tags endpoint for products
    Route::get('/{id}/share-meta', function (Request $request, $id) {
        try {
            $product = Product::with('user')->findOrFail($id);
            if (! $product->isPubliclyListed()) {
                throw (new \Illuminate\Database\Eloquent\ModelNotFoundException())->setModel(Product::class, [$id]);
            }

            // Check if request is from Facebook/Meta crawler
            $userAgent = $request->header('User-Agent', '');
            $isFacebookCrawler = preg_match('/facebookexternalhit|Facebot|MetaBot|facebook/i', $userAgent);

            // If not a Facebook crawler, redirect to the canonical storefront URL (/product/{id}-{slug}) in one hop
            if (!$isFacebookCrawler) {
                $frontendUrl = env('API_FRONTEND_URL', 'https://takshila.co');
                $redirectUrl = rtrim($frontendUrl, '/') . '/product/' . $id . ($product->slug ? '-' . $product->slug : '');
                return redirect()->away($redirectUrl);
            }

            $imageUrlService = new ImageUrlService();
            $metaData = json_decode($product->meta_data, true) ?? [];
            $title = $product->name ?? 'Product Details';
            $description = $metaData['description'] ?? 'Check out this amazing product!';
            $imageUrl = $imageUrlService->getProductImageUrl($product);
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
    Route::get('/{id}/engagements', [EngagementController::class, 'index'])
        ->defaults('engageableType', EngageableType::PRODUCT);

    // Community feed — products + standalone posts (paginated)
    // Optional filters: min_price, max_price, metal (yellow gold|white gold|rose gold|silver|all metals), q (similar product names)
    // Optional sort: sort=asc|desc orders products by dynamically calculated display price.
    // Budget UI stops (returned as data.budget.stops): $100, $150, $200, $300, Any
    // Example up to $200: GET /api/product?min_price=0&max_price=200&page=1&per_page=12
    Route::get('/', [ApiCommunityController::class, 'index']);

    // Get single product details with reviews and likes
    Route::get('/{id}', function ($id) {
        try {
            $product = Product::with(['user', 'category', 'post', 'tags'])
                ->withEngagementStats()
                ->findOrFail($id);

            if (!$product->is_community_uploaded || !$product->is_active) {
                $hint = $product->unavailableHintForApi('unavailable');

                return response()->json([
                    'success' => false,
                    'message' => 'Product not found or not available',
                    ...($hint !== null ? ['data' => $hint] : []),
                ], 404);
            }

            // Fetch all comments (both 'comment' and 'rating' types) with user relationship
            $comments = Engagement::with('user')
                ->where('engageable_type', EngageableType::PRODUCT)
                ->where('engageable_id', $id)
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
            $feed = $product->feedContentForApi();

            // Extract description from meta_data
            $description = $metaData['description'] ?? '';

            // Build share URL pointing to meta tags endpoint
            $apiUrl = env('APP_URL', url('/'));
            $shareMetaUrl = rtrim($apiUrl, '/') . "/api/v1/product/{$product->id}/share-meta";
            $facebookShareUrl = 'https://www.facebook.com/sharer/sharer.php?u=' . urlencode($shareMetaUrl);

            $productData = [
                'id' => $product->id,
                'name' => $product->name ?? 'Untitled',
                'slug' => $product->slug,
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
                'product_category' => $product->resolvedRootCategorySlug(),
                'product_type_label' => $product->resolvedProductTypeLabel(),
                'is_custom_listing' => $product->isCustomListing(),
                ...$product->fabricationTypeForApi(),
                'product_story' => $feed['product_story'] ?? null,
                'publish_to_feed' => $feed['publish_to_feed'] ?? false,
                'content_type' => $feed['content_type'],
                'content_type_label' => $feed['content_type']
                    ? \App\Support\StoryContentType::label($feed['content_type'])
                    : null,
                'content_media' => $feed['content_media'],
                'content_media_entries' => $feed['content_media_entries'] ?? [],
                'media' => ProductMediaStorage::entriesForApi($product->getLegacyMediaMap(\App\Models\Media::COLLECTION_PRODUCT)),
                'post_id' => $product->post?->id,
                'product_type' => Product::productTypeForApi($product->category),
                'category' => Product::categoryForApi($product->category),
                'likes_count' => $product->getLikesCount(),
                'comments_count' => $product->getCommentsCount(),
                'ratings_count' => $product->getRatingsCount(),
                'average_rating' => $product->getAverageRating(),
                'is_liked' => $userLiked,
                'is_rated' => $userRated,
                'user_rating' => $userRating,
                'facebook_share_url' => $facebookShareUrl,
                'comments' => $comments,
                'tags' => $product->publicTagsForApi(),
                'created_at' => $product->created_at->format('Y-m-d H:i:s'),
                'updated_at' => $product->updated_at?->format('Y-m-d H:i:s'),
            ];

            return response()->json([
                'success' => true,
                'data' => [
                    'product' => $productData
                ]
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            $removed = Product::onlyTrashed()->with('category')->find($id);
            $hint = $removed?->unavailableHintForApi('removed');

            return response()->json([
                'success' => false,
                'message' => 'Product not found',
                ...($hint !== null ? ['data' => $hint] : []),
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

// Public post engagement routes
Route::prefix('post')->group(function () {
    Route::get('/{id}/engagements', [EngagementController::class, 'index'])
        ->defaults('engageableType', EngageableType::POST)
        ->whereNumber('id');
});

// Centralized public engagement listing
Route::get('/engagements/{engageableType}/{id}', [EngagementController::class, 'index'])
    ->whereIn('engageableType', [EngageableType::PRODUCT, EngageableType::POST])
    ->whereNumber('id');

Route::middleware('auth:sanctum')->group(function () {
    Route::prefix('posts')->group(function () {
        Route::get('/mine', [FeedPostController::class, 'mine'])
            ->middleware('permission:posts.view,web');
        Route::post('/', [FeedPostController::class, 'store'])
            ->middleware('permission:posts.create,web');
        Route::post('/{id}', [FeedPostController::class, 'update'])
            ->middleware('permission:posts.update,web')
            ->whereNumber('id');
    });

    Route::middleware('permission:engagements.create,web')->group(function () {
        Route::prefix('post')->group(function () {
            Route::post('/{id}/engage', [EngagementController::class, 'store'])
                ->defaults('engageableType', EngageableType::POST)
                ->whereNumber('id');
        });

        Route::post('/engage', [EngagementController::class, 'storeUnified']);
    });
});

// Protected Product Routes
Route::middleware('auth:sanctum')->prefix('product')->group(function () {

    // Unified engagement endpoint (like, comment, rating)
    Route::post('/{id}/engage', [EngagementController::class, 'store'])
        ->middleware('permission:engagements.create,web')
        ->defaults('engageableType', EngageableType::PRODUCT);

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
    })->middleware('permission:products.view,web');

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
    })->middleware('permission:products.update,web');

    // Upload product
    Route::post('/upload', function (Request $request) {
        try {
            $request->validate([
                'product_id' => ['required', Rule::exists('products', 'id')->whereNull('deleted_at')],
                'name' => 'sometimes|string|max:255',
            ]);

            $product = Product::with('category')->findOrFail($request->product_id);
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
                        'product_type' => Product::productTypeForApi($product->category),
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
    })->middleware('permission:products.publish,web');

    // Share it and earn — Designer Studio publish drawer
    Route::get('/earn-estimate', [CommunityPublishController::class, 'earnEstimate'])
        ->middleware('permission:products.publish,web');
    Route::post('/{id}/publish-to-community', [CommunityPublishController::class, 'publish'])
        ->middleware('permission:products.publish,web');

    // Remove product
    Route::post('/{id}/remove', function ($id) {
        try {
            $product = Product::with('category')->findOrFail($id);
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
                        'product_type' => Product::productTypeForApi($product->category),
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
    })->middleware('permission:products.unpublish,web');

    // Post new design (with image upload)
    Route::post('/post-design', function (Request $request) {
        try {
            $request->validate([
                'name' => 'required|string|max:255',
                'description' => 'required|string',
                'price' => 'required|numeric|min:0',
                'images' => 'required|array|min:1',
                'images.*' => 'image|mimes:jpeg,png,jpg,gif,webp|max:8192',
                'meta_data' => 'sometimes|array',
                'meta_data.royalties' => 'sometimes|nullable|numeric|min:0|max:100000',
                'meta_data.weight' => 'sometimes|nullable|numeric|min:0',
                'is_community_uploaded' => 'sometimes|boolean',
                'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('status', 1)],
                'category_slug' => ['nullable', 'string', 'max:64', Rule::exists('categories', 'slug')->where('status', 1)],
                'product_type_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('status', 1)],
                'product_type_slug' => ['nullable', 'string', 'max:64', Rule::exists('categories', 'slug')->where('status', 1)],
            ]);

            $user = Auth::user();
            if ($user && UnverifiedDesignLimit::blocksNewUpload($user)) {
                return UnverifiedDesignLimit::deniedResponse();
            }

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
            $categoryId = Product::resolveCategoryIdFromRequest($request, true);

            $product = Product::create([
                'name' => $request->name,
                'user_id' => Auth::id(),
                'category_id' => $categoryId,
                'meta_data' => json_encode($metaData),
                'price' => $request->price,
                'fabrication_type' => Product::FABRICATION_CO_FABRICATED,
                'is_community_uploaded' => $request->boolean('is_community_uploaded', false),
            ]);

            $legacyImages = [];
            foreach ($images as $key => $url) {
                $legacyImages[$key] = ['url' => $url, 'type' => \App\Services\ProductMediaStorage::guessMediaTypeFromPath((string) $url)];
            }
            $product->syncMediaCollection(\App\Models\Media::COLLECTION_PRODUCT, $legacyImages);

            $imageUrlService = new ImageUrlService();

            return response()->json([
                'success' => true,
                'message' => 'Design posted successfully!',
                'data' => [
                    'product' => [
                        'id' => $product->id,
                        'name' => $product->name,
                        'image' => $imageUrlService->getProductImageUrl($product),
                        'price' => $product->price,
                        'is_community_uploaded' => $product->is_community_uploaded,
                        'product_type' => Product::productTypeForApi($product->loadMissing('category')->category),
                        'category' => Product::categoryForApi($product->category),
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
    })->middleware('permission:products.create,web');

    // Update product details (name, description, meta_data, images)
    Route::post('/{id}/update', function (Request $request, $id) {
        try {
            // All fields are optional - user can update single or multiple fields
            $rules = [
                'name' => 'nullable|string|max:255',
                'description' => 'nullable|string|max:1000',
                'images.*' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:8192',
                'delete_images' => 'nullable|array',
                'delete_images.*' => 'nullable|string',
                'replace_all_images' => 'nullable|boolean',
                'ringSize' => 'nullable|numeric|min:3|max:13.5',
                'weight' => 'nullable|numeric|min:0',
                'metalType' => 'nullable|string|in:gold,silver,platinum',
                'stoneType' => 'nullable|string|in:diamond,moissanite,sapphire,none',
                'totalCaratWeight' => 'nullable|numeric|min:0',
                'diamondShape' => 'nullable|string',
                'centerStoneCarat' => 'nullable|numeric|min:0',
                'royalties' => 'nullable|numeric|min:0',
                'goldKarat' => 'nullable|string|in:10K,14K,18K',
                'goldType' => 'nullable|string|in:rose,yellow,white',
                'goldPlating' => 'nullable|string|in:none,yellow,white,rose',
                'quality' => 'nullable|string|in:good,premium,excellent',
                'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('status', 1)],
                'category_slug' => ['nullable', 'string', 'max:64', Rule::exists('categories', 'slug')->where('status', 1)],
                'product_type_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('status', 1)],
                'product_type_slug' => ['nullable', 'string', 'max:64', Rule::exists('categories', 'slug')->where('status', 1)],
            ];

            $request->validate($rules, [
                'name.string' => 'Product name must be text.',
                'name.max' => 'Product name cannot exceed 255 characters.',
                'description.string' => 'Description must be text.',
                'description.max' => 'Description cannot exceed 1000 characters.',
                'images.*.image' => 'Each image must be a valid image file.',
                'images.*.mimes' => 'Images must be jpeg, png, jpg, gif, or webp format.',
                'images.*.max' => 'Each image cannot exceed 8MB.',
                'delete_images.array' => 'Delete images must be an array.',
                'delete_images.*.string' => 'Delete images must be file names (strings).',
                'replace_all_images.boolean' => 'Replace all images must be true or false.',
                'ringSize.numeric' => 'Ring size must be a number.',
                'ringSize.min' => 'Ring size must be at least 3.',
                'ringSize.max' => 'Ring size cannot exceed 13.5.',
                'metalType.in' => 'Metal type must be gold, silver, or platinum.',
                'stoneType.in' => 'Stone type must be diamond, moissanite, sapphire, or none for metal only.',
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

            $uploads = $request->file('images', []);
            if (! is_array($uploads)) {
                $uploads = $uploads ? [$uploads] : [];
            }
            $uploadNames = [];
            foreach ($uploads as $upload) {
                if ($upload instanceof \Illuminate\Http\UploadedFile) {
                    $uploadNames[] = $upload->getClientOriginalName();
                }
            }
            $blocked = \App\Services\Design\Studio\StudioContentPolicy::refusalForProduct(
                $product,
                $request->input('name'),
                $request->input('description'),
                ...$uploadNames,
            );
            if ($blocked !== null) {
                return response()->json([
                    'success' => false,
                    'message' => \App\Services\Design\Studio\StudioPack::refusalText($blocked),
                    'code' => $blocked,
                ], 422);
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
                'goldPlating',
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
            if ($request->filled('category_slug') || $request->filled('category_id')
                || $request->filled('product_type_slug') || $request->filled('product_type_id')) {
                $categoryId = Product::resolveCategoryIdFromRequest($request, false);
                if ($categoryId !== null) {
                    $product->category_id = $categoryId;
                }
            }

            if ($request->filled('category_slug') || $request->filled('category_id')) {
                $categoryId = Product::resolveCategoryIdFromRequest($request, false);
                if ($categoryId !== null) {
                    $product->category_id = $categoryId;
                }
            }

            if ($request->has('delete_images') && is_array($request->delete_images)) {
                $product->deleteMediaByFileNames(\App\Models\Media::COLLECTION_PRODUCT, $request->delete_images);
            }

            if ($request->hasFile('images')) {
                $replaceAll = $request->has('replace_all_images') && (
                    $request->replace_all_images === true ||
                    $request->replace_all_images === 'true' ||
                    $request->replace_all_images === '1'
                );
                $product->appendUploadedMedia(
                    \App\Models\Media::COLLECTION_PRODUCT,
                    $request->file('images', []),
                    $replaceAll
                );
            }

            // Update product meta_data
            $product->meta_data = $metaData;

            // Recalculate price if meta_data fields that affect price were updated
            $priceAffectingFields = ['ringSize', 'weight', 'metalType', 'stoneType', 'goldKarat', 'goldType', 'goldPlating', 'quality', 'totalCaratWeight'];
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
                if (in_array($metaData['stoneType'] ?? '', ['diamond', 'sapphire'], true)) {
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

                    // Quality ladder for diamond + sapphire
                    if (in_array($calculationData['stoneType'], ['diamond', 'sapphire'], true)) {
                        $calculationData['quality'] = $metaData['quality'] ?? 'good';
                    } else {
                        $calculationData['quality'] = 'good'; // Default for moissanite (not used)
                    }

                    // Add gold-specific data if metal type is gold
                    if ($calculationData['metalType'] === 'gold') {
                        $calculationData['goldKarat'] = $metaData['goldKarat'];
                        $calculationData['goldType'] = $metaData['goldType'];
                    }

                    if ($calculationData['metalType'] === 'silver') {
                        $calculationData['goldPlating'] = $metaData['goldPlating'] ?? 'none';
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
            $product->loadMissing('mediaItems');
            $responseImages = $imageUrlService->getProductImageUrls($product);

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
                         'product_type' => Product::productTypeForApi($product->loadMissing('category')->category),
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
    })->middleware('permission:products.update,web');

    // Delete product (owner, or super admin for community moderation)
    Route::delete('/{id}', function ($id) {
        try {
            $product = Product::findOrFail($id);

            $isOwner = $product->user_id === Auth::id();
            $isSuperAdmin = Auth::user()?->hasRole(\App\Support\AdminPermissions::SUPER_ADMIN_ROLE, \App\Support\AdminPermissions::GUARD);

            if (! $isOwner && ! $isSuperAdmin) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have permission to delete this product'
                ], 403);
            }

            // Store product info before soft delete for response
            $productId = $product->id;
            $productName = $product->name;

            // Permanently remove S3/local media before soft-deleting the product row
            $product->deleteAllMedia(\App\Models\Media::COLLECTION_PRODUCT);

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
    })->middleware('permission:products.delete,web');
});

// Public order journey. Token is unguessable; the payload omits payment, price, and delivery details.
Route::middleware('throttle:60,1,order-journey')->prefix('order-journey')->group(function () {
    Route::get('/{token}', function (string $token) {
        $order = Order::query()->where('share_token', $token)->first();
        if (! $order) {
            return response()->json([
                'success' => false,
                'message' => 'Journey not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'order' => app(OrderJourneySharePresenter::class)->orderPayload($order),
            ],
        ]);
    })->where('token', '[A-Za-z0-9]{20,80}');

    Route::get('/{token}/items/{itemId}/stages/{stage}', function (string $token, int $itemId, string $stage) {
        $order = Order::query()->where('share_token', $token)->first();
        if (! $order) {
            return response()->json([
                'success' => false,
                'message' => 'Journey not found',
            ], 404);
        }

        $item = OrderItem::query()
            ->where('id', $itemId)
            ->where('order_id', $order->id)
            ->first();

        if (! $item) {
            return response()->json([
                'success' => false,
                'message' => 'Journey not found',
            ], 404);
        }

        try {
            $stageData = app(OrderJourneySharePresenter::class)->stagePayload($item, $stage);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Stage not available',
            ], 404);
        } catch (\Exception $e) {
            Log::error('Public order journey stage failed', [
                'item_id' => $itemId,
                'stage' => $stage,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to load this step',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'stage' => $stageData,
            ],
        ]);
    })->where(['token' => '[A-Za-z0-9]{20,80}', 'stage' => '[A-Za-z0-9_\-]+'])->whereNumber('itemId');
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
    //             $product = Product::with('category')->findOrFail($request->product_id);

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
            'promo_code' => 'nullable|string|max:64',
            'discount_code' => 'nullable|string|max:64',
            'ref' => 'nullable|string|max:64',
            'affiliate_ref' => 'nullable|string|max:64',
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

        $carts->loadMissing('product');
        foreach ($carts as $cart) {
            if (! $cart->product) {
                continue;
            }
            if (! $cart->product->isVisibleTo($user)) {
                return response()->json([
                    'success' => false,
                    'message' => 'An item in your cart is no longer available. Please remove it and try again.',
                ], 422);
            }
            $blocked = \App\Services\Design\Studio\StudioContentPolicy::refusalForProduct($cart->product);
            if ($blocked !== null) {
                return response()->json([
                    'success' => false,
                    'message' => \App\Services\Design\Studio\StudioPack::refusalText($blocked),
                    'code' => $blocked,
                ], 422);
            }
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
            'subtotal_amount' => $totalAmount,
            'total_amount' => $totalAmount,
            'discount_amount' => 0,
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

        // Auto-apply shared affiliate promo (?ref=CODE stored on the storefront) when present.
        $promoCode = trim((string) (
            $request->input('promo_code')
            ?: $request->input('discount_code')
            ?: $request->input('ref')
            ?: ''
        ));
        $affiliateRef = trim((string) ($request->input('affiliate_ref') ?: $promoCode));

        if ($promoCode !== '') {
            try {
                app(\App\Services\DiscountService::class)->applyToCheckoutSession(
                    $checkoutSession,
                    $user,
                    $promoCode,
                    $affiliateRef !== '' ? $affiliateRef : null
                );
                $checkoutSession->refresh();
            } catch (\Illuminate\Validation\ValidationException $e) {
                // Referral-only codes / invalid promos should not block checkout.
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Proceeding to checkout',
            'data' => array_merge([
                'checkout_session_id' => $checkoutSession->id,
                'status' => $checkoutSession->status,
                'currency' => $checkoutSession->currency,
                'expires_at' => $checkoutSession->expires_at,
                'items_count' => $carts->count(),
            ], app(DiscountService::class)->sessionDiscountPayload($checkoutSession, $user))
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
})->middleware('permission:checkout.create,web');

Route::middleware('auth:sanctum')->prefix('order-item')->group(function () {
    Route::get('/{id}/stages', function ($id) {
            try {
                $orderItem = OrderItem::with(['order', 'product.user', 'product.category.parent', 'stages', 'submissions'])
                    ->where('id', $id)
                    ->whereHas('order', function ($query) {
                        $query->where('user_id', Auth::id());
                    })
                    ->firstOrFail();

                $imageUrlService = new ImageUrlService();
                $trackingPresenter = new OrderCustomerTrackingPresenter();
                $product = $orderItem->product;

                return response()->json([
                    'success' => true,
                    'data' => [
                        'order_item_id' => $orderItem->id,
                        'order_id' => $orderItem->order_id,
                        'order_number' => $orderItem->order_number,
                        'product' => $product ? [
                            'id' => $product->id,
                            'name' => $product->name,
                            'image' => $imageUrlService->getProductImageUrl($product),
                            'description' => $product->description,
                            'designer_name' => $product->user?->name,
                            'product_type' => Product::productTypeForApi($product->category),
                            'category' => Product::categoryForApi($product->category),
                        ] : null,
                        'stages' => $trackingPresenter->buildProgress($orderItem),
                        'created_at' => $orderItem->created_at->format('Y-m-d H:i:s'),
                        'updated_at' => $orderItem->updated_at ? $orderItem->updated_at->format('Y-m-d H:i:s') : null,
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
                    'message' => 'Failed to fetch order item stages',
                    'error' => $e->getMessage()
                ], 500);
            }
        })->middleware('permission:orders.view,web');

        Route::get('/{id}/stages/{stage}', function ($id, $stage) {
            try {
                $orderItem = OrderItem::with(['order', 'stages', 'submissions', 'product.category.parent'])
                    ->where('id', $id)
                    ->whereHas('order', function ($query) {
                        $query->where('user_id', Auth::id());
                    })
                    ->firstOrFail();

                $presenter = new OrderCustomerTrackingPresenter;
                $stageData = $presenter->buildStageDetail($orderItem, $stage);
                $order = $orderItem->order;

                return response()->json([
                    'success' => true,
                    'data' => [
                        'order_item_id' => $orderItem->id,
                        'order_number' => $orderItem->order_number ?? $order->order_number,
                        'stage' => $stageData,
                    ]
                ]);
            } catch (\InvalidArgumentException $e) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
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
        })->middleware('permission:orders.view,web');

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
                    ->where('id', $submission->order_stage_id)
                    ->first();

                if ($cadStage) {
                    if (! $cadStage->started_at) {
                        $cadStage->update(['started_at' => now()]);
                    }
                    app(\App\Services\Order\OrderItemTrackingService::class)->completeStage($cadStage->fresh());
                }

                OrderSubmission::where('order_item_id', $id)
                    ->where('order_stage_id', $submission->order_stage_id)
                    ->where('type', 'cad')
                    ->where('id', '!=', $submissionId)
                    ->whereIn('status', ['pending', 'under_review'])
                    ->update(['status' => 'rejected']);

                app(\App\Services\PlatformNotificationDispatcher::class)
                    ->submissionDecision($submission->fresh(), $orderItem, true);

                app(\App\Services\Analytics\OrderAnalyticsService::class)
                    ->cadReviewed(request(), $orderItem->order, $submission->fresh(), $orderItem, true);

                return response()->json([
                    'success' => true,
                    'message' => 'Product approved submission approved successfully',
                ]);
            } catch (\Exception $e) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to approve submission: ' . $e->getMessage()
                ], 500);
            }
        })->middleware('permission:orders.review,web');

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

                app(\App\Services\PlatformNotificationDispatcher::class)
                    ->submissionDecision($submission->fresh(), $orderItem, false);

                app(\App\Services\Analytics\OrderAnalyticsService::class)
                    ->cadReviewed($request, $orderItem->order, $submission->fresh(), $orderItem, false);

                return response()->json([
                    'success' => true,
                    'message' => 'Product approved submission rejected.',
                ]);
            } catch (\Exception $e) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to reject submission: ' . $e->getMessage()
                ], 500);
            }
        })->middleware('permission:orders.review,web');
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

        // Get checkout items with cart details (include designer — private design-studio
        // products are not exposed via the public /product/{id} community endpoint)
        $items = \App\Models\CheckoutItem::where('checkout_session_id', $checkoutSession->id)
            ->with(['cart.product.user'])
            ->get();

        $imageUrlService = new ImageUrlService();
        $checkoutSession->loadMissing('discount');

        return response()->json([
            'success' => true,
            'message' => 'Checkout session retrieved successfully',
            'data' => array_merge([
                'checkout_session_id' => $checkoutSession->id,
                'status' => $checkoutSession->status,
                'currency' => $checkoutSession->currency,
                'expires_at' => $checkoutSession->expires_at,
                'items' => $items->map(function ($item) use ($imageUrlService) {
                    $product = $item->cart->product ?? null;
                    $designer = $product?->user;
                    $images = [];
                    
                    if ($product) {
                        $images = array_values($imageUrlService->getProductImageUrls($product));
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
                        'designer' => $designer ? [
                            'id' => $designer->id,
                            'name' => $designer->name,
                            'username' => $designer->username,
                            'avatar' => $designer->avatar,
                        ] : null,
                    ];
                }),
                'items_count' => $items->count(),
            ], app(DiscountService::class)->sessionDiscountPayload($checkoutSession, $user))
        ], 200);

    } catch (\Throwable $e) {
        \Log::error('Failed to get checkout session', [
            'error' => $e->getMessage(),            
            'trace' => $e->getTraceAsString()
        ]);
        return response()->json([
            'success' => false,
            'message' => 'Failed to get checkout session: ' . $e->getMessage()
        ], 500);
    }
})->middleware(['auth:sanctum', 'permission:checkout.view,web']);

Route::post('/apply-discount', [CheckoutDiscountController::class, 'apply'])
    ->middleware(['permission:checkout.create,web', 'throttle:discount-codes']);
Route::post('/remove-discount', [CheckoutDiscountController::class, 'remove'])
    ->middleware('permission:checkout.create,web');
Route::post('/preview-discount', [CheckoutDiscountController::class, 'preview'])
    ->middleware(['permission:checkout.view,web', 'throttle:discount-codes']);

Route::post('/place', function (Request $request) {
    try {
        $request->validate([
            'checkout_item_ids'                => 'required|array|min:1',
            'checkout_item_ids.*'              => 'exists:checkout_items,id',

            'customer'                => 'required|array',
            'customer.firstName'      => 'required|string|max:255',
            'customer.lastName'       => 'required|string|max:255',
            'customer.email'          => 'required|email|max:255',
            'customer.phone'          => 'required|string|max:20',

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
            'marketing_consent'       => 'nullable|boolean',

            'gift'                    => 'nullable|array',
            'gift.enabled'            => 'nullable|boolean',
            'gift.packaging'          => 'nullable|required_if:gift.enabled,true,1|in:signature,velvet,heirloom',
            'gift.to'                 => 'nullable|string|max:120',
            'gift.from'               => 'nullable|string|max:120',
            'gift.message'            => 'nullable|string|max:200',
            'gift.receipt'            => 'nullable|boolean',
            'gift.notify'             => 'nullable|boolean',
            'gift.email'              => [
                'nullable',
                'email',
                'max:255',
                function ($attribute, $value, $fail) use ($request) {
                    $enabled = filter_var($request->input('gift.enabled'), FILTER_VALIDATE_BOOLEAN);
                    $notify = filter_var($request->input('gift.notify'), FILTER_VALIDATE_BOOLEAN);
                    if ($enabled && $notify && empty(trim((string) $value))) {
                        $fail('Recipient email is required when delivery updates are enabled.');
                    }
                },
            ],

            'attachments'             => 'nullable|array',
            'attachments.*'           => 'file|mimes:jpeg,png,jpg,gif,pdf,doc,docx|max:5120',
        ]);

        $giftPackagingCatalog = [
            'signature' => [
                'id' => 'signature',
                'name' => 'Signature gift box',
                'price' => 0.0,
            ],
            'velvet' => [
                'id' => 'velvet',
                'name' => 'Velvet pouch & wax seal',
                'price' => 15.0,
            ],
            'heirloom' => [
                'id' => 'heirloom',
                'name' => 'Heirloom keepsake box',
                'price' => 45.0,
            ],
        ];

        $giftInput = $request->input('gift', []);
        $giftEnabled = (bool) ($giftInput['enabled'] ?? false);
        $giftPackagingFee = 0.0;
        $giftOptions = null;

        if ($giftEnabled) {
            $packagingId = (string) ($giftInput['packaging'] ?? 'signature');
            $packaging = $giftPackagingCatalog[$packagingId] ?? $giftPackagingCatalog['signature'];
            $giftPackagingFee = (float) $packaging['price'];
            $notifyRecipient = (bool) ($giftInput['notify'] ?? false);

            $giftOptions = [
                'enabled' => true,
                'packaging' => $packaging['id'],
                'packaging_name' => $packaging['name'],
                'packaging_fee' => $giftPackagingFee,
                'to' => trim((string) ($giftInput['to'] ?? '')),
                'from' => trim((string) ($giftInput['from'] ?? '')),
                'message' => trim((string) ($giftInput['message'] ?? '')),
                'hide_prices' => (bool) ($giftInput['receipt'] ?? true),
                'notify_recipient' => $notifyRecipient,
                'recipient_email' => $notifyRecipient
                    ? trim((string) ($giftInput['email'] ?? ''))
                    : null,
            ];
        }

        $userId = Auth::id();

        // Fetch checkout items and verify they belong to the user
        $checkoutItems = \App\Models\CheckoutItem::whereIn('id', $request->checkout_item_ids)
            ->whereHas('session', fn ($query) => $query->where('user_id', $userId))
            ->with(['cart.product.category', 'session'])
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
            'phone'     => $request->input('customer.phone'),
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
            'gift_options'       => $giftOptions,
            'gift_packaging_fee' => $giftPackagingFee,
            'payment_status'     => 'pending',
            'order_number'       => $orderNumber,
            'amount'             => 0, // updated below after summing items
            // Validated by CaptureAmplitudeDevice; lets the Stripe redirect send order events.
            'amplitude_device_id' => $request->header('X-Amplitude-Device-Id') ?: null,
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
                'product_type' => Product::productTypeForApi($product->category),
                'amount'       => $price,
                'commission'   => $commission,
                'royalties'    => $royalties,
            ];
        }

        // Persist the correct total on the parent order (with discount if applied)
        $user = Auth::user();
        $discountService = app(DiscountService::class);
        $pricing = $discountService->resolveForCheckoutSession(
            $checkoutSession,
            $user,
            (float) $totalAmount
        );

        $orderTotal = round((float) $pricing['total'] + $giftPackagingFee, 2);

        $order->update([
            'subtotal_amount' => $pricing['subtotal'],
            'discount_id' => $pricing['discount']?->id,
            'discount_code' => $pricing['discount']?->code,
            'discount_amount' => $pricing['discount_amount'],
            'affiliate_user_id' => $pricing['affiliate_user_id']
                ?: (config('affiliate.referral_lifetime_commission', true)
                    ? $user->referred_by_user_id
                    : null),
            'gift_packaging_fee' => $giftPackagingFee,
            'amount' => $orderTotal,
        ]);

        if ($pricing['discount']) {
            $discountService->reserveRedemption(
                $pricing['discount'],
                $user,
                $order,
                $checkoutSession,
                $pricing['subtotal'],
                $pricing['discount_amount']
            );
        }

        $totalAmount = $orderTotal;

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
                    'phone'             => $customerInfo['phone'],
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

        // Create Stripe payment session when client requests checkout payment
        $paymentSession = null;
        if ($request->boolean('create_payment_session')) {
            $stripeSecret = Account::getStripeSecret();
            if (empty($stripeSecret)) {
                DB::rollBack();

                return response()->json([
                    'success' => false,
                    'message' => 'Payment is not configured. Please add a Stripe account in admin settings.',
                ], 503);
            }

            if ($totalAmount <= 0) {
                DB::rollBack();

                return response()->json([
                    'success' => false,
                    'message' => 'Order total must be greater than zero before payment.',
                ], 422);
            }

            try {
                Stripe::setApiKey($stripeSecret);

                $apiBase = rtrim((string) config('app.url'), '/');

                $currency = 'usd';
                // UPI/BLIK only work when the session currency matches (inr/pln); apple_pay/google_pay ride along with 'card' automatically
                $paymentMethodTypes = ['card', 'klarna', 'amazon_pay', 'afterpay_clearpay'];
                // Countries supported by Klarna (US, PR) and Afterpay (US, CA, GB, AU, NZ); IN/PL added when UPI/BLIK are active
                $shippingCountries = ['US', 'PR', 'CA', 'GB', 'AU', 'NZ'];
                if ($currency === 'inr') {
                    $paymentMethodTypes[] = 'upi';
                    $shippingCountries[] = 'IN';
                }
                if ($currency === 'pln') {
                    $paymentMethodTypes[] = 'blik';
                    $shippingCountries[] = 'PL';
                }

                $stripeCheckout = StripeSession::create([
                    'payment_method_types' => $paymentMethodTypes,
                    'line_items' => [[
                        'price_data' => [
                            'currency'     => $currency,
                            'unit_amount'  => (int) round($totalAmount * 100),
                            'product_data' => ['name' => 'Order #' . $orderNumber],
                        ],
                        'quantity' => 1,
                    ]],
                    'mode'        => 'payment',
                    // Klarna/Amazon Pay/Afterpay require the customer's shipping address and phone for risk checks
                    'shipping_address_collection' => ['allowed_countries' => $shippingCountries],
                    'phone_number_collection' => ['enabled' => true],
                    'success_url' => $apiBase . '/api/stripe/callback/success?session_id={CHECKOUT_SESSION_ID}',
                    'cancel_url'  => $apiBase . '/api/stripe/callback/cancel?session_id={CHECKOUT_SESSION_ID}',
                    'metadata'    => ['order_id' => (string) $order->id],
                    'customer_email' => $customerInfo['email'] ?? null,
                ]);

                $paymentSession = [
                    'session_id' => $stripeCheckout->id,
                    'url'        => $stripeCheckout->url,
                ];
            } catch (\Exception $e) {
                DB::rollBack();
                Log::error('Failed to create Stripe session', [
                    'order_id' => $order->id,
                    'error'    => $e->getMessage(),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Could not start payment: ' . $e->getMessage(),
                ], 500);
            }
        }

        DB::commit();

        // Initialize per-item tracking pipelines after order is committed
        $order->load('items.product.category.parent');
        foreach ($order->items as $orderItem) {
            try {
                app(\App\Services\Order\OrderItemTrackingService::class)->initialize($orderItem);
            } catch (\Exception $e) {
                Log::warning('Order item tracking init failed', [
                    'order_item_id' => $orderItem->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // Only a ticked box is recorded: leaving it unticked doesn't withdraw an earlier yes.
        if ($request->boolean('marketing_consent')) {
            try {
                app(\App\Hub\MarketingConsent::class)->record($user, true, 'checkout', $request);
            } catch (\Throwable $e) {
                Log::warning('Checkout marketing consent not saved', ['user_id' => $user->id, 'error' => $e->getMessage()]);
            }
        }
        if ($paymentSession !== null) {
            app(\App\Hub\HubEvents::class)->send('payment_started', $user, [
                'order_id' => (string) $order->order_number,
                'cart_value' => round((float) $order->amount, 2),
            ], $request);
        }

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
                    'gift_options'   => $order->gift_options,
                    'gift_packaging_fee' => $order->gift_packaging_fee,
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
})->middleware('permission:checkout.create,web');

    // Get order stages with detailed information
    Route::middleware('permission:orders.view,web')->group(function () {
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
                'cad_approved' => 'Product Approval',
                'product_approval' => 'Product Approval',
                'product_approved' => 'Product Approval',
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
                            'subtotal_amount' => $order->subtotal_amount !== null
                                ? (float) $order->subtotal_amount
                                : (float) $order->amount,
                            'discount_code' => $order->discount_code,
                            'discount_amount' => (float) ($order->discount_amount ?? 0),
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
                'cad_approved' => 'Product Approval',
                'product_approval' => 'Product Approval',
                'product_approved' => 'Product Approval',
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
                        'subtotal_amount' => $order->subtotal_amount !== null
                            ? (float) $order->subtotal_amount
                            : (float) $order->amount,
                        'discount_code' => $order->discount_code,
                        'discount_amount' => (float) ($order->discount_amount ?? 0),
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
                    'items.product.user',
                    'items.product.category.parent',
                    'items.stages',
                    'items.submissions',
                ])
                ->where('id', $id)
                ->where('user_id', Auth::id())
                ->firstOrFail();

            $imageUrlService = new ImageUrlService();
            $trackingPresenter = new OrderCustomerTrackingPresenter;

            // Build items data with progress for each item
            $itemsData = $order->items->map(function ($item) use ($imageUrlService, $trackingPresenter) {
                $productImage = $imageUrlService->getProductImageUrl($item->product);
                $progress = $trackingPresenter->buildProgress($item);

                return [
                    'item_id' => $item->id,
                    'order_number' => $item->order_number,
                    'product' => [
                        'id' => $item->product->id,
                        'name' => $item->product->name,
                        'image' => $productImage,
                        'description' => $item->product->description,
                        'designer_name' => $item->product->user?->name,
                        'product_type' => Product::productTypeForApi($item->product->category),
                        'category' => Product::categoryForApi($item->product->category),
                        'product_category' => $item->product->resolvedRootCategorySlug(),
                        'is_custom_listing' => $item->product->isCustomListing(),
                        ...$item->product->fabricationTypeForApi(),
                        'is_certification' => $item->product->certificationIsRequired(),
                        'meta_data' => Product::metaDataForApiResponse(
                            is_array($item->product->meta_data)
                                ? $item->product->meta_data
                                : (json_decode($item->product->meta_data ?? '[]', true) ?: [])
                        ),
                    ],
                    'amount' => $item->amount,
                    'commission' => $item->commission,
                    'royalties' => $item->royalties,
                    'order_info' => $item->order_info,
                    'tracking_info' => $item->tracking_info,
                    'requires_certification' => $item->product->certificationIsRequired(),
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
                        'subtotal_amount' => $order->subtotal_amount !== null
                            ? (float) $order->subtotal_amount
                            : (float) $order->amount,
                        'discount_id' => $order->discount_id,
                        'discount_code' => $order->discount_code,
                        'discount_amount' => (float) ($order->discount_amount ?? 0),
                        'affiliate_user_id' => $order->affiliate_user_id,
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
                        'gift_options' => $order->gift_options,
                        'gift_packaging_fee' => $order->gift_packaging_fee,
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

    Route::get('/{id}/verify-blockchain', function ($id) {
        try {
            $order = Order::with(['items.product.category.parent'])
                ->where('id', $id)
                ->where('user_id', Auth::id())
                ->firstOrFail();

            $customerInfo = $order->customer_info ?? [];
            if (is_string($customerInfo)) {
                $customerInfo = json_decode($customerInfo, true) ?? [];
            }

            $verification = (new BlockchainApiService())->verifyOrder($order->order_number);

            if (! $verification['success']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to verify order on blockchain',
                    'error' => $verification['error'],
                ], 502);
            }

            // Order exists locally but has not been written to the blockchain yet.
            if (! empty($verification['not_found'])) {
                return response()->json([
                    'success' => true,
                    'data' => [
                        'verified' => false,
                        'onChain' => false,
                        'trustState' => 'not_on_chain',
                        'trustSummary' => 'This order has not been recorded on the blockchain yet. On-chain provenance becomes available once the order is confirmed and minted.',
                        'orderId' => $order->id,
                        'orderNumber' => $order->order_number,
                    ],
                ]);
            }

            $payload = $verification['data'] ?? [];
            $chainData = $payload['data'] ?? $payload;

            $customerIdentifier = (string) ($customerInfo['email'] ?? '');
            $expectedCustomerHash = $customerIdentifier !== ''
                ? '0x' . hash('sha256', $customerIdentifier)
                : null;
            $onChainCustomerHash = $chainData['customerHash'] ?? null;
            $customerHashMatches = $expectedCustomerHash !== null
                && $onChainCustomerHash !== null
                && strtolower($expectedCustomerHash) === strtolower($onChainCustomerHash);

            $trustState = $customerHashMatches ? 'verified_match' : 'verified_on_chain';
            $trustSummary = $customerHashMatches
                ? 'This order matches the blockchain record and the customer fingerprint stored on-chain.'
                : 'This order exists on the blockchain. The immutable chain record can be independently reviewed in the explorer.';

            // The gateway's live event scan is time-boxed and may return without a
            // tx hash for older orders. Fall back to the provenance we persisted at
            // mint time so the explorer link is always available and exact.
            $txHash = $chainData['txHash'] ?? $order->chain_tx_hash;
            $blockNumber = $chainData['blockNumber'] ?? $order->chain_block_number;
            $explorer = $chainData['explorer'] ?? null;
            $explorerBaseUrl = $explorer['explorerBaseUrl'] ?? null;

            if ($explorerBaseUrl && $txHash && empty($explorer['transactionUrl'])) {
                $explorer['transactionUrl'] = rtrim($explorerBaseUrl, '/') . '/tx/' . $txHash;
            }

            // Certificate of authenticity / digital twin NFT. Prefer live chain
            // data, falling back to the provenance persisted when the NFT was
            // minted at delivery so the certificate is always shown once issued.
            $nftMinted = (bool) ($chainData['nftMinted'] ?? $order->nft_minted);
            $nftTokenId = $chainData['nftTokenId'] ?? $order->nft_token_id;
            $nft = null;

            if ($nftMinted || $order->nft_minted) {
                $ipfsGateway = rtrim(env('PINATA_GATEWAY', 'https://gateway.pinata.cloud/ipfs/'), '/');
                $nftTxHash = $order->nft_tx_hash;
                $nftContract = $order->nft_contract_address ?? ($chainData['contractAddress'] ?? null);

                $nft = [
                    'tokenId' => $nftTokenId,
                    'tokenURI' => $order->nft_token_uri,
                    'imageUrl' => $order->nft_image_cid ? $ipfsGateway . '/' . $order->nft_image_cid : null,
                    'metadataUrl' => $order->nft_metadata_cid ? $ipfsGateway . '/' . $order->nft_metadata_cid : null,
                    'contractAddress' => $nftContract,
                    'txHash' => $nftTxHash,
                    'mintedAt' => $order->nft_minted_at,
                    'certificateType' => 'Certificate of Authenticity / Digital Twin',
                    'explorer' => [
                        'transactionUrl' => ($explorerBaseUrl && $nftTxHash)
                            ? rtrim($explorerBaseUrl, '/') . '/tx/' . $nftTxHash
                            : null,
                        'contractUrl' => ($explorerBaseUrl && $nftContract)
                            ? rtrim($explorerBaseUrl, '/') . '/address/' . $nftContract
                            : null,
                    ],
                ];
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'verified' => (bool) ($chainData['verified'] ?? true),
                    'onChain' => true,
                    'trustState' => $trustState,
                    'trustSummary' => $trustSummary,
                    'orderId' => $order->id,
                    'orderNumber' => $order->order_number,
                    'chainOrderId' => $chainData['orderId'] ?? $order->order_number,
                    'status' => $chainData['status'] ?? $order->chain_status,
                    'orderDate' => $chainData['orderDate'] ?? null,
                    'nftMinted' => $nftMinted,
                    'nftTokenId' => $nftTokenId,
                    'nft' => $nft,
                    'txHash' => $txHash,
                    'blockNumber' => $blockNumber,
                    'contractAddress' => $chainData['contractAddress'] ?? null,
                    'chain' => $chainData['chain'] ?? config('blockchain.chain'),
                    'explorer' => $explorer,
                    'integrity' => [
                        'customerHashMatches' => $customerHashMatches,
                        'customerHashAvailable' => $expectedCustomerHash !== null,
                        'expectedCustomerHash' => $expectedCustomerHash,
                        'onChainCustomerHash' => $onChainCustomerHash,
                        'orderDataHash' => $chainData['orderDataHash'] ?? null,
                    ],
                ],
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found',
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to verify blockchain provenance',
                'error' => $e->getMessage(),
            ], 500);
        }
    });

    Route::post('/{id}/share', function ($id) {
        $order = Order::query()->where('id', $id)->where('user_id', Auth::id())->first();
        if (! $order) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found',
            ], 404);
        }

        $token = $order->ensureShareToken();

        return response()->json([
            'success' => true,
            'data' => [
                'token' => $token,
                'path' => '/order-journey/'.$token,
            ],
        ]);
    })->whereNumber('id');

    // Get all orders for authenticated user
Route::get('/', function (Request $request) {

    try {
        $statusFilter = $request->input('status', 'all');

        $query = Order::query()->with([
                'items.product.user',
                'items.product.category.parent',
                'items.stages',
                'items.submissions',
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
            ->paginate(min(100, max(1, (int) $request->input('per_page', 15))));

        $imageUrlService = new ImageUrlService();
        $trackingPresenter = new OrderCustomerTrackingPresenter;

        $ordersData = $orders->map(function ($order) use ($imageUrlService, $trackingPresenter) {

            $itemsData = $order->items->map(function ($item) use ($imageUrlService, $trackingPresenter) {

                $productImage = $imageUrlService->getProductImageUrl($item->product);
                $progress = $trackingPresenter->buildProgress($item);

                return [
                    'item_id' => $item->id,
                    'order_number' => $item->order_number,
                    'product' => [
                        'id' => $item->product->id,
                        'name' => $item->product->name,
                        'image' => $productImage,
                        'description' => $item->product->description,
                        'designer_name' => $item->product->user?->name,
                        'product_type' => Product::productTypeForApi($item->product->category),
                        'category' => Product::categoryForApi($item->product->category),
                        'product_category' => $item->product->resolvedRootCategorySlug(),
                        'is_custom_listing' => $item->product->isCustomListing(),
                        ...$item->product->fabricationTypeForApi(),
                        'is_certification' => $item->product->certificationIsRequired(),
                        'meta_data' => Product::metaDataForApiResponse(
                            is_array($item->product->meta_data)
                                ? $item->product->meta_data
                                : (json_decode($item->product->meta_data ?? '[]', true) ?: [])
                        ),
                    ],
                    'amount' => $item->amount,
                    'commission' => $item->commission,
                    'royalties' => $item->royalties,
                    'order_info' => $item->order_info,
                    'tracking_info' => $item->tracking_info,
                    'requires_certification' => $item->product->certificationIsRequired(),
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
                'subtotal_amount' => $order->subtotal_amount !== null
                    ? (float) $order->subtotal_amount
                    : (float) $order->amount,
                'discount_code' => $order->discount_code,
                'discount_amount' => (float) ($order->discount_amount ?? 0),
                'affiliate_user_id' => $order->affiliate_user_id,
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

    } catch (\Throwable $e) {
        Log::error('Orders list API failed', [
            'user_id' => Auth::id(),
            'error' => $e->getMessage(),
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Failed to fetch orders',
            'error' => $e->getMessage()
        ], 500);
    }
});
    }); // end permission:orders.view

    // Approve CAD submission
    Route::middleware('permission:orders.review,web')->group(function () {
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
                $cadStage->update([
                    'started_at' => $cadStage->started_at ?? now(),
                ]);
                app(\App\Services\Order\OrderItemTrackingService::class)->completeStage($cadStage->fresh());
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

            $orderItem = $submission->item()->with(['order.user', 'product.user'])->first()
                ?? OrderItem::with(['order.user', 'product.user'])->find($submission->order_item_id);

            if ($orderItem) {
                app(\App\Services\PlatformNotificationDispatcher::class)
                    ->submissionDecision($submission->fresh(), $orderItem, true);
            }

            app(\App\Services\Analytics\OrderAnalyticsService::class)
                ->cadReviewed(request(), $order, $submission->fresh(), $orderItem, true);

            return response()->json([
                'success' => true,
                'message' => 'Product approved submission approved successfully',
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

            $orderItem = $submission->item()->with(['order.user', 'product.user'])->first()
                ?? OrderItem::with(['order.user', 'product.user'])->find($submission->order_item_id);

            if ($orderItem) {
                app(\App\Services\PlatformNotificationDispatcher::class)
                    ->submissionDecision($submission->fresh(), $orderItem, false);
            }

            app(\App\Services\Analytics\OrderAnalyticsService::class)
                ->cadReviewed($request, $order, $submission->fresh(), $orderItem, false);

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
    }); // end permission:orders.review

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
                            'phone' => $savedCustomerInfo->phone ?? '',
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
                            'phone' => $customerInfo['phone'] ?? $user->phone ?? '',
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
                        'phone' => $user->phone ?? '',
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

        } catch (\Throwable $e) {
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
    })->middleware('permission:checkout.view,web');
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
            if ($session->payment_status === 'paid'
                && abs((int) $session->amount_total - (int) round((float) $order->amount * 100)) > 1) {
                Log::critical('Stripe callback: paid amount does not match order total', [
                    'order_id' => $order->id,
                    'session_id' => $sessionId,
                    'amount_total' => $session->amount_total,
                    'currency' => $session->currency,
                    'order_amount' => $order->amount,
                ]);

                return redirect()->away(env('API_FRONTEND_URL', 'https://takshila.co') . '/order-failed?error=payment_review');
            }

            // Flip to paid atomically so a repeated or concurrent callback can't run the follow-up work twice.
            $markedPaid = $session->payment_status === 'paid'
                && Order::whereKey($order->id)
                    ->where(fn ($query) => $query->whereNull('payment_status')->orWhere('payment_status', '!=', 'paid'))
                    ->update(['payment_status' => 'paid', 'updated_at' => now()]) === 1;

            if ($markedPaid) {
                $order->refresh();

                try {
                    app(\App\Services\PlatformNotificationDispatcher::class)
                        ->orderBecamePaid($order->fresh(['user', 'items.product.user']));
                } catch (\Exception $e) {
                    Log::error('Failed to send order paid notifications', [
                        'order_id' => $order->id,
                        'error' => $e->getMessage(),
                    ]);
                }

                try {
                    app(DiscountService::class)->finalizePaidOrder($order);
                } catch (\Exception $e) {
                    Log::error('Failed to finalize discount / affiliate commission', [
                        'order_id' => $order->id,
                        'error' => $e->getMessage(),
                    ]);
                }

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

                app(\App\Services\Analytics\OrderAnalyticsService::class)->orderPaid(
                    $order,
                    $session->currency ?? null,
                    (array) ($session->payment_method_types ?? []),
                );

                // Upload product image to Pinata IPFS and mint NFT on-chain
                try {
                    $order->loadMissing('items.product.category.parent');
                    $firstItem = $order->items->first();

                    if ($firstItem && $firstItem->product) {
                        $product     = $firstItem->product;
                        $jewelryType = $product->resolvedProductTypeLabel() ?? 'Jewelry';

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
                            $mintResult = $blockchain->mintOrderNft(
                                orderId:      $order->order_number,
                                customerId:   $nftCustomerInfo['email'] ?? '',
                                customerName: trim(($nftCustomerInfo['firstName'] ?? '') . ' ' . ($nftCustomerInfo['lastName'] ?? '')),
                                jewelryType:  $jewelryType,
                                ipfsCid:      $pinResult['cid']
                            );

                            // Persist the on-chain provenance so verification can
                            // read the exact tx hash/block instantly, without
                            // scanning event logs later.
                            if ($mintResult['success'] && ! empty($mintResult['data'])) {
                                $chain = $mintResult['data'];
                                $order->forceFill([
                                    'chain_network'         => $chain['chain'] ?? config('blockchain.chain'),
                                    'chain_tx_hash'         => $chain['transactionHash'] ?? null,
                                    'chain_block_number'    => $chain['blockNumber'] ?? null,
                                    'chain_customer_hash'   => $chain['customerHash'] ?? null,
                                    'chain_order_data_hash' => $chain['orderDataHash'] ?? null,
                                    'chain_recorded_at'     => now(),
                                ])->save();
                            }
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

                    app(\App\Services\Analytics\OrderAnalyticsService::class)
                        ->paymentCancelled($order, $session->currency ?? null);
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
Route::middleware(['auth:sanctum', 'permission:orders.pay,web'])->group(function () {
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

            $currency = 'usd';
            // UPI/BLIK only work when the session currency matches (inr/pln); apple_pay/google_pay ride along with 'card' automatically
            $paymentMethodTypes = ['card', 'klarna', 'amazon_pay', 'afterpay_clearpay'];
            // Countries supported by Klarna (US, PR) and Afterpay (US, CA, GB, AU, NZ); IN/PL added when UPI/BLIK are active
            $shippingCountries = ['US', 'PR', 'CA', 'GB', 'AU', 'NZ'];
            if ($currency === 'inr') {
                $paymentMethodTypes[] = 'upi';
                $shippingCountries[] = 'IN';
            }
            if ($currency === 'pln') {
                $paymentMethodTypes[] = 'blik';
                $shippingCountries[] = 'PL';
            }

            // Create Stripe checkout session
            $checkoutSession = StripeSession::create([
                'payment_method_types' => $paymentMethodTypes,
                'line_items' => [
                    [
                        'price_data' => [
                            'currency' => $currency,
                            'unit_amount' => $order->amount * 100,
                            'product_data' => ['name' => 'Order #' . $orderNumber],
                        ],
                        'quantity' => 1,
                    ]
                ],
                'mode' => 'payment',
                // Klarna/Amazon Pay/Afterpay require the customer's shipping address and phone for risk checks
                'shipping_address_collection' => ['allowed_countries' => $shippingCountries],
                'phone_number_collection' => ['enabled' => true],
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

            $currency = 'usd';
            // UPI/BLIK only work when the session currency matches (inr/pln); apple_pay/google_pay ride along with 'card' automatically
            $paymentMethodTypes = ['card', 'klarna', 'amazon_pay', 'afterpay_clearpay'];
            // Countries supported by Klarna (US, PR) and Afterpay (US, CA, GB, AU, NZ); IN/PL added when UPI/BLIK are active
            $shippingCountries = ['US', 'PR', 'CA', 'GB', 'AU', 'NZ'];
            if ($currency === 'inr') {
                $paymentMethodTypes[] = 'upi';
                $shippingCountries[] = 'IN';
            }
            if ($currency === 'pln') {
                $paymentMethodTypes[] = 'blik';
                $shippingCountries[] = 'PL';
            }

            // Create Stripe checkout session
            $checkoutSession = StripeSession::create([
                'payment_method_types' => $paymentMethodTypes,
                'line_items' => [
                    [
                        'price_data' => [
                            'currency' => $currency,
                            'unit_amount' => $order->amount * 100,
                            'product_data' => ['name' => 'Order #' . $order -> order_number],
                        ],
                        'quantity' => 1,
                    ]
                ],
                'mode' => 'payment',
                // Klarna/Amazon Pay/Afterpay require the customer's shipping address and phone for risk checks
                'shipping_address_collection' => ['allowed_countries' => $shippingCountries],
                'phone_number_collection' => ['enabled' => true],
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

// Cart API Routes (Authenticated)
Route::middleware('auth:sanctum')->prefix('cart')->group(function () {
    Route::get('/', [CartController::class, 'index'])
        ->middleware('permission:cart.view,web');
    Route::post('/add', [CartController::class, 'store'])
        ->middleware('permission:cart.update,web');
    Route::delete('/{id}', [CartController::class, 'destroy'])
        ->middleware('permission:cart.update,web');
});

Route::middleware('auth:sanctum')->prefix('affiliate')->group(function () {
    Route::get('/signup', [AffiliateController::class, 'signupStatus']);
    Route::post('/signup', [AffiliateController::class, 'signup']);
    Route::get('/account', [AffiliateController::class, 'account'])
        ->middleware('permission:affiliate.account.view,web');
    Route::get('/earnings', [AffiliateController::class, 'earnings'])
        ->middleware('permission:affiliate.earnings.view,web');
});

Route::middleware('auth:sanctum')->prefix('designer')->group(function () {
    Route::get('/earnings', [\App\Http\Controllers\Api\DesignerEarningsController::class, 'earnings']);
});

Route::middleware('auth:sanctum')->get('/referrals', [ReferralController::class, 'index']);

// Wishlist API Routes (Authenticated)
Route::middleware('auth:sanctum')->prefix('wishlist')->group(function () {
    Route::get('/', [ApiWishlistController::class, 'index'])
        ->middleware('permission:wishlist.view,web');
    Route::post('/add', [ApiWishlistController::class, 'store'])
        ->middleware('permission:wishlist.update,web');
    Route::delete('/{id}', [ApiWishlistController::class, 'destroy'])
        ->middleware('permission:wishlist.update,web');
});

// Legacy inline wishlist routes removed — see CartController and WishlistController.

// My Activity API Routes (Authenticated)
Route::middleware(['auth:sanctum', 'permission:products.view,web'])->prefix('my-activity')->group(function () {

    // Get all products for authenticated user
    Route::get('/', function (Request $request) {
        try {
            $user = $request->user();

            // Get pagination parameters
            $perPage = min(100, max(1, (int) $request->get('per_page', 12)));
            $page = $request->get('page', 1);

            $categoryIds = Product::categoryIdsFromRequest($request);

            // Get all products for the authenticated user (optional product_type_id filter)
            $products = Product::where('user_id', $user->id)
                ->where('is_active', true)
                ->when(
                    $categoryIds !== [],
                    fn ($query) => $query->whereMatchesCategoryIdsFilter($categoryIds)
                )
                ->when(
                    $request->filled('root_category_id') && $categoryIds === [],
                    function ($query) use ($request) {
                        $query->whereMatchesRootCategoryFilter((int) $request->input('root_category_id'));
                    }
                )
                ->with(['category', 'post.mediaItems', 'designSession:design_sessions.id,design_sessions.product_id,design_sessions.public_id'])
                ->withEngagementStats()
                ->latest()
                ->paginate($perPage, ['*'], 'page', $page);

            // Format products data
            $imageUrlService = new ImageUrlService();

            // Get user's liked and rated products (optimize to avoid N+1 queries)
            $userLikedProductIds = Engagement::likedIdsForUser($user->id, EngageableType::PRODUCT);
            $userRatings = Engagement::ratingsMapForUser($user->id, EngageableType::PRODUCT);
            $userRatedProductIds = array_keys($userRatings);

            $productsData = $products->map(function ($product) use ($imageUrlService, $userLikedProductIds, $userRatedProductIds, $userRatings) {
                $metaData = json_decode($product->meta_data, true) ?? [];

                // Extract description from meta_data
                $description = $metaData['description'] ?? '';
                $metaForApi = Product::metaDataForApiResponse($metaData);
                $story = $product->storyFieldsForApi();

                return [
                    'id' => $product->id,
                    'design_id' => $product->analyticsDesignId(),
                    'name' => $product->name ?? 'Untitled',
                    'description' => $description,
                    'image' => $imageUrlService->getProductImageUrl($product),
                    'images' => array_values($imageUrlService->getProductImageUrls($product)),
                    'price' => $product->isCustomListing()
                        ? (float) ($product->price ?? 0)
                        : $product->getDisplayPrice(),
                    'meta_data' => $metaForApi,
                    'product_story' => $story['product_story'],
                    'content_type' => $story['content_type'] ?? null,
                    'content_type_label' => $story['content_type_label'] ?? null,
                    'content_media' => $story['content_media'],
                    'content_media_entries' => $story['content_media_entries'],
                    'details' => $description,
                    'is_community_uploaded' => $product->is_community_uploaded,
                    'product_category' => $product->resolvedRootCategorySlug(),
                    'product_type_label' => $product->resolvedProductTypeLabel(),
                    'is_custom_listing' => $product->isCustomListing(),
                    ...$product->fabricationTypeForApi(),
                    'product_type' => Product::productTypeForApi($product->category),
                    'category' => Product::categoryForApi($product->category),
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

// Uptime check for the Takshila hub (Product health). Signed callers also get the studio's AI state.
Route::get('/health', [\App\Http\Controllers\Api\HealthController::class, 'show'])->middleware('throttle:60,1,health');

// Calculation API Routes
Route::prefix('calculate')->group(function () {

    // Many quotes in one request (the studio's "from" prices for every stone type). Up to 12
    // items, each priced exactly like /price; one bad item does not fail the others.
    Route::post('/prices', function (Request $request) {
        $request->validate([
            'items' => 'required|array|min:1|max:12',
            'items.*' => 'array',
        ]);
        $quotes = app(\App\Services\PriceQuoteService::class);
        $results = [];
        foreach ($request->input('items') as $item) {
            try {
                $results[] = ['success' => true, 'data' => $quotes->quote((array) $item)];
            } catch (ValidationException $e) {
                $results[] = ['success' => false, 'message' => 'Validation failed', 'errors' => $e->errors()];
            } catch (\Throwable $e) {
                Log::error('Calculation API error (batch): '.$e->getMessage());
                $results[] = ['success' => false, 'message' => 'Calculation failed'];
            }
        }

        return response()->json(['success' => true, 'message' => 'success', 'data' => ['quotes' => $results]]);
    })->middleware('throttle:60,1,calculate-prices');

    // Calculate jewelry price. Keep in step with App\Services\PriceQuoteService (used by /prices).
    Route::post('/price', function (Request $request) {
        try {
            // Validate request
            $rules = [
                'ringSize' => 'sometimes|numeric|min:3|max:13.5',
                'weight' => 'sometimes|numeric|min:0',
                'metalType' => 'required|string|in:gold,silver,platinum',
                'stoneType' => 'required|string|in:diamond,moissanite,sapphire,none',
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

            // Silver-only optional gold plating
            if ($request->metalType === 'silver') {
                $rules['goldPlating'] = 'nullable|string|in:none,yellow,white,rose';
            }

            // Platinum is sold as a diamond piece or as plain metal. Other stones are not offered.
            if ($request->metalType === 'platinum' && ! in_array($request->stoneType, ['diamond', 'none'], true)) {
                $rules['stoneType'] = 'required|string|in:diamond,none';
            }

            // Quality required for diamond + sapphire (shared pricing ladder). Metal-only needs none.
            if (
                in_array($request->stoneType, ['diamond', 'sapphire'], true)
                || ($request->metalType === 'platinum' && $request->stoneType !== 'none')
            ) {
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

            if ($data['metalType'] === 'platinum' && $data['stoneType'] !== 'none') {
                $data['stoneType'] = 'diamond';
            }

            // Quality ladder for diamond + sapphire; moissanite ignores quality tiers
            if (in_array($data['stoneType'], ['diamond', 'sapphire'], true)) {
                $data['quality'] = $request->quality ?? 'good';
            } else {
                $data['quality'] = 'good'; // Default for moissanite (not used in calculation)
            }

            // Add gold-specific data if metal type is gold
            if ($data['metalType'] === 'gold') {
                $data['goldKarat'] = $request->goldKarat;
                $data['goldType'] = $request->goldType;
            }

            if ($data['metalType'] === 'silver') {
                $data['goldPlating'] = $request->input('goldPlating', 'none');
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

            // Platform fee is the full markup on piece cost; commission is a separate % of piece cost
            $platformFee = $result['markupAmount'];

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
            $rows = AiModel::query()
                ->where('type', AiModel::TYPE_IMAGE)
                ->where('status', true)
                ->with('provider')
                ->orderByDesc('is_default')
                ->orderBy('id')
                ->get();

            $defaultId = $rows->firstWhere('is_default', true)?->id
                ?? $rows->first()?->id;

            $models = $rows->map(function ($m) {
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
                        'is_default' => (bool) $m->is_default,
                    ];
                });

            return response()->json([
                'success' => true,
                'auto_select' => true,
                'message' => 'The server uses the default image model automatically and falls back to other active models if needed.',
                'data' => $models,
                'default_id' => $defaultId,
            ]);
        } catch (\Exception $e) {
            Log::error('AI models list error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Could not load AI models',
            ], 500);
        }
    })->middleware('permission:ai.models.view,web');

    // Generate jewelry image
    Route::post('/image', function (Request $request) {
        try {
            // Validate required fields
            $request->validate([
                'metalType' => 'required|string|in:gold,silver,platinum',
                'goldType' => 'required_if:metalType,gold|nullable|string|in:rose,yellow,white',
                'goldKarat' => 'required_if:metalType,gold|nullable|string|in:10K,14K,18K',
                'goldPlating' => 'nullable|string|in:none,yellow,white,rose',
                'stoneType' => 'required|string|in:diamond,moissanite,sapphire,none',
                'diamondShape' => 'required|string',
                'quality' => 'required_if:stoneType,diamond,sapphire|nullable|string|in:moissanites,lab_diamond_premium,lab_diamond_excellent,good,premium,excellent',
                'centerStoneCarat' => 'required|numeric|min:0',
                'totalCaratWeight' => 'required|numeric|min:0',
                'ringDesign' => 'sometimes|string',
                'ringSize' => 'sometimes|numeric',
                'weight' => 'sometimes|nullable|numeric|min:0',
                'sideStoneCarat' => 'sometimes|nullable|numeric|min:0',
                'lengthInches' => 'sometimes|nullable|numeric|min:0',
                'price' => 'sometimes|numeric|min:0',
                'commission' => 'sometimes|numeric|min:0',
                'royalties' => 'sometimes|nullable|numeric|min:0|max:100000',
                'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('status', 1)],
                'category_slug' => ['nullable', 'string', 'max:64', Rule::exists('categories', 'slug')->where('status', 1)],
                'product_type_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('status', 1)],
                'product_type_slug' => ['nullable', 'string', 'max:64', Rule::exists('categories', 'slug')->where('status', 1)],
                'variantCount' => 'sometimes|integer|min:1|max:3',
                'editPrompt' => 'sometimes|nullable|string|max:2000',
                'referenceImageUrl' => 'sometimes|nullable|string|max:2048',
            ]);

            if ($request->metalType === 'platinum' && ! in_array($request->stoneType, ['diamond', 'none'], true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Platinum is only available with diamond or with no stone.',
                    'errors' => [
                        'stoneType' => ['Platinum is only available with diamond or with no stone.'],
                    ],
                ], 422);
            }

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
                'metalType' => $request->metalType,
                'goldType' => $request->goldType,
                'goldKarat' => $request->goldKarat,
                'goldPlating' => $request->input('goldPlating', 'none'),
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
                'price' => 0,
                'commission' => $request->commission ?? 0,
                'royalties' => (float) ($request->royalties ?? 0),
                'category_id' => $request->input('product_type_id') ?? $request->input('category_id'),
                'category_slug' => $request->input('product_type_slug') ?? $request->input('category_slug'),
                'product_type_id' => $request->input('product_type_id'),
                'product_type_slug' => $request->input('product_type_slug'),
                'variantCount' => $request->input('variantCount', 1),
                'editPrompt' => $request->input('editPrompt'),
                'referenceImageUrl' => $request->input('referenceImageUrl'),
                ];

            // The stored price is what the shop shows when it cannot price the design itself, so never take it from the client.
            $calculationInput = Product::priceCalculationInput($data);
            if ($calculationInput !== null) {
                $calculated = (new \App\Services\JewelryCalculationService())->calculatePrice($calculationInput);
                if ($calculated['success']) {
                    $data['price'] = round((float) $calculated['totalPrice'] + $data['royalties'], 2);
                }
            }

            // Create a request with JSON content (as controller expects)
            $jsonRequest = Request::create('/generate-image', 'POST', [], [], [], [], json_encode($data));
            $jsonRequest->headers->set('Content-Type', 'application/json');

            // Call the controller method
            $controller = new \App\Http\Controllers\ImageGenerationController();
            $response = $controller->generateImage($jsonRequest);
            $responseData = json_decode($response->getContent(), true);

            if ($response->getStatusCode() !== 200 || !($responseData['success'] ?? false)) {
                $payload = [
                    'success' => false,
                    'message' => $responseData['message'] ?? 'Image generation failed',
                    'error' => $responseData['error'] ?? 'Unknown error',
                ];
                if (!empty($responseData['code'])) {
                    $payload['code'] = $responseData['code'];
                }

                return response()->json(
                    $payload,
                    $response->getStatusCode() !== 200 ? $response->getStatusCode() : 500
                );
            }

            // Get the created product(s) — variants[] holds every divergent-batch candidate (Stage 4/5),
            // falling back to a single item_id for plain single-image requests and refinement edits (Stage 6).
            $variantRows = $responseData['variants'] ?? [[
                'item_id' => $responseData['item_id'] ?? null,
                'prompt' => $responseData['prompt'] ?? null,
                'ai_model_id' => $responseData['ai_model_id'] ?? null,
                'provider_code' => $responseData['provider_code'] ?? null,
                'model_name' => $responseData['model_name'] ?? null,
            ]];

            $imageUrlService = new ImageUrlService();
            $buildSummary = function (array $row) use ($imageUrlService) {
                $product = Product::find($row['item_id'] ?? null);
                if (!$product) {
                    return null;
                }

                $metaData = json_decode($product->meta_data, true) ?? [];
                $generationUsage = $product->imageGenerationUsage()->with('aiModel.provider')->first();

                return [
                    'product' => [
                        'id' => $product->id,
                        'name' => $product->name,
                        'image' => $imageUrlService->getProductImageUrl($product),
                        'images' => array_values($imageUrlService->getProductImageUrls($product)),
                        'price' => $product->getDisplayPrice(),
                        'meta_data' => Product::metaDataForApiResponse($metaData),
                        'is_community_uploaded' => $product->is_community_uploaded,
                        'product_type' => Product::productTypeForApi($product->loadMissing('category')->category),
                        'created_at' => $product->created_at->format('Y-m-d H:i:s'),
                    ],
                    'prompt' => $row['prompt'] ?? null,
                    'generation' => [
                        'ai_model_id' => $generationUsage?->ai_model_id ?? ($row['ai_model_id'] ?? null),
                        'provider_code' => $generationUsage?->provider_code ?? ($row['provider_code'] ?? null),
                        'model_name' => $generationUsage?->model_name ?? ($row['model_name'] ?? null),
                    ],
                ];
            };

            $variants = array_values(array_filter(array_map($buildSummary, $variantRows)));

            if (!empty($variants)) {
                return response()->json([
                    'success' => true,
                    'message' => 'success',
                    'data' => [
                        'product' => $variants[0]['product'],
                        'prompt' => $variants[0]['prompt'],
                        'image_url' => $variants[0]['product']['image'] ?? null,
                        'generation' => $variants[0]['generation'],
                        'variants' => $variants,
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
    })->middleware(['throttle:ai-image', 'permission:ai.image.generate,web']);
});

// Design Studio chat: understand a message (one text-model call), make three directions,
// make a new version, choose, finalize. Every paid call is throttled per person.
Route::middleware('auth:sanctum')->prefix('studio')->group(function () {
    // {id} = 8-char public code (e.g. K7M2N9PX) or legacy numeric id
    $sessionId = '[A-Za-z0-9]{8}|[0-9]+';
    $studio = \App\Http\Controllers\Api\StudioController::class;

    Route::get('/pack', [$studio, 'pack']);
    Route::get('/sessions', [$studio, 'index']);
    Route::post('/sessions', [$studio, 'store'])->middleware('throttle:20,1,studio-sessions');
    Route::get('/sessions/{id}', [$studio, 'show'])->where('id', $sessionId);
    Route::put('/sessions/{id}', [$studio, 'update'])->where('id', $sessionId);
    Route::delete('/sessions/{id}', [$studio, 'destroy'])->where('id', $sessionId);
    Route::post('/sessions/{id}/select', [$studio, 'select'])->where('id', $sessionId)->middleware('throttle:30,1,studio-select');

    Route::post('/understand', [$studio, 'understand'])->middleware('throttle:30,1,studio-understand');
    Route::post('/directions', [$studio, 'directions'])->middleware(['throttle:10,1,studio-directions', 'permission:ai.image.generate,web']);
    Route::post('/versions', [$studio, 'versions'])->middleware(['throttle:10,1,studio-versions', 'permission:ai.image.generate,web']);
});

// Blog API Routes (Public)
Route::prefix('blog')->group(function () {

    // Get all published blogs (paginated)
    Route::get('/', function (Request $request) {
        try {
            $perPage = min(100, max(1, (int) $request->get('per_page', 10)));
            $page = $request->get('page', 1);

            $blogs = \App\Models\Blog::where('is_published', true)
                ->latest('published_at')
                ->paginate($perPage, ['*'], 'page', $page);

            $imageUrlService = new ImageUrlService();
            $data = $blogs->map(function ($blog) use ($imageUrlService) {
                return [
                    'id' => $blog->id,
                    'title' => $blog->title,
                    'author_name' => $blog->author_name,
                    'author_about' => $blog->author_about,
                    'author_image' => $blog->author_image ? $imageUrlService->getImageUrl($blog->author_image) : null,
                    'meta_title' => $blog->meta_title,
                    'meta_description' => $blog->meta_description,
                    'canonical_url' => $blog->canonical_url,
                    'slug' => $blog->slug,
                    'content' => $blog->content,
                    'left_cta_section' => $blog->left_cta_section,
                    'sources' => $blog->sources ?? [],
                    'citation_text' => $blog->citation_text,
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
                        'author_name' => $blog->author_name,
                        'author_about' => $blog->author_about,
                        'author_image' => $blog->author_image ? $imageUrlService->getImageUrl($blog->author_image) : null,
                        'meta_title' => $blog->meta_title,
                        'meta_description' => $blog->meta_description,
                        'canonical_url' => $blog->canonical_url,
                        'slug' => $blog->slug,
                        'content' => $blog->content,
                        'sections' => $blog->sections ?? [],
                        'left_cta_section' => $blog->left_cta_section,
                        'sources' => $blog->sources ?? [],
                        'citation_text' => $blog->citation_text,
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