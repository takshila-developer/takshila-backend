<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ImageGenerationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\FacebookController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Artisan;
use App\Http\Controllers\ProductInteractionController;
use App\Http\Controllers\MyActivityController;
use App\Models\GeneratedImage;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;
use App\Models\JewelrySetting;
// use Flasher\Laravel\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Http\Controllers\CheckoutController;

Route::get('/community', [CommunityController::class, 'index'])->name('community');
Route::get('/product-data/{productId}', [ProductInteractionController::class, 'fetchProductData'])->name('product.data');
Route::get('/community/{id}', [CommunityController::class, 'show'])->name('community.product.show');

Route::get('/api-docs-v1', function () {
    return view('pages.api-docs-v1');
})->name('api.docs.v1');

// Terms and Privacy pages
Route::get('/terms', function () {
    return view('pages.terms');
})->name('terms');

Route::get('/privacy', function () {
    return view('pages.privacy');
})->name('privacy');


// New Order Page
Route::get('/neworder', function () {
    return view('pages.neworder');
})->name('neworder');


Route::get('/run-migration/commissions', function () {
    $exitCode = Artisan::call('migrate', [
        '--path' => 'database/migrations/2025_08_03_000001_add_commission_royalties_to_orders_table.php',
    ]);

    return Artisan::output(); // Returns migration output as HTTP response
});

Route::middleware('auth')->group(function () {

    Route::get('/', function () {
        // Ensure the user is authenticated before querying
        if (!Auth::check()) {
            return redirect()->route('login'); // Redirect to login if not authenticated
        }

        // Check if user needs onboarding - will be handled by modal on page load
        $user = Auth::user();

        // Fetch images for the authenticated user
        $generatedImages = Product::where('user_id', Auth::id())->latest()->paginate(12);

        // Transform data into an array
        $imageUrlService = new \App\Services\ImageUrlService();
        $data = $generatedImages->map(function ($item) use ($imageUrlService) {
            $metaData = json_decode($item->meta_data, true) ?? [];
            $images = json_decode($item->images, true) ?? [];

            return [
                'id' => $item->id,
                'user_id' => $item->user_id,
                'customPrompt' => $metaData['customPrompt'] ?? 'Not provided',
                'image_1' => $imageUrlService->getImageUrl($images['image_1'] ?? 'default.jpg'),
                'meta_data' => $metaData,
                'images' => $images,
                'created_at' => $item->created_at->format('Y-m-d H:i:s'),
            ];
        })->toArray();

        return view('pages.home', compact('data'));
    })->name('home');

    // Onboarding routes
    Route::get('/onboarding', [App\Http\Controllers\OnboardingController::class, 'index'])->name('onboarding.index');
    Route::get('/onboarding/products', [App\Http\Controllers\OnboardingController::class, 'getProducts'])->name('onboarding.products');
    Route::post('/onboarding/selections', [App\Http\Controllers\OnboardingController::class, 'saveSelections'])->name('onboarding.selections.save');
    Route::get('/onboarding/selections', [App\Http\Controllers\OnboardingController::class, 'getSelections'])->name('onboarding.selections.get');
    Route::get('/onboarding/tags', [App\Http\Controllers\OnboardingController::class, 'getTags'])->name('onboarding.tags.get');
    Route::post('/onboarding/tags', [App\Http\Controllers\OnboardingController::class, 'saveTagSelections'])->name('onboarding.tags.save');
    Route::get('/onboarding/selected-tags', [App\Http\Controllers\OnboardingController::class, 'getSelectedTags'])->name('onboarding.selected-tags.get');
    Route::post('/onboarding/complete', [App\Http\Controllers\OnboardingController::class, 'complete'])->name('onboarding.complete');

    Route::get('/my-activity', [MyActivityController::class, 'index']);

    // Profile Settings
    Route::get('/profile-settings', [App\Http\Controllers\ProfileController::class, 'index'])->name('profile.settings');
    Route::put('/profile-settings', [App\Http\Controllers\ProfileController::class, 'update'])->name('profile.update');

    Route::get('/checkout', function (Request $request) {
        $user = Auth::user();

        // Get active cart items for the user
        $cartItems = \App\Models\Cart::with('product.user')
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->get();

        if ($cartItems->isEmpty()) {
            return redirect('/community')->with('error', 'No items in cart');
        }

        // Clean up: Remove any older cart items for the same product, keep only the most recent
        $productGroups = $cartItems->groupBy('product_id');
        $needCleanup = false;
        foreach ($productGroups as $productId => $productCartItems) {
            if ($productCartItems->count() > 1) {
                // Mark older items as inactive, keep only the newest
                $oldItems = $productCartItems->sortByDesc('created_at')->skip(1);
                foreach ($oldItems as $oldItem) {
                    $oldItem->update(['status' => 'inactive']);
                }
                $needCleanup = true;
            }
        }

        // Reload cart items if cleanup was performed
        if ($needCleanup) {
            $cartItems = \App\Models\Cart::with('product.user')
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->get();
        }

        // Now get the most recent active cart item
        $cartItem = $cartItems->sortByDesc('created_at')->first();
        $product = $cartItem->product;

        // Get product options from cart (ensure proper JSON handling)
        $productOptionsRaw = $cartItem->product_options;
        $productOptions = is_string($productOptionsRaw) ? json_decode($productOptionsRaw, true) : ($productOptionsRaw ?? []);

        // Ensure productOptions is an array
        if (!is_array($productOptions)) {
            $productOptions = [];
        }

        // Get original product meta_data for fallback
        $originalMetaData = json_decode($product->meta_data, true) ?? [];

        // Merge cart options with original meta_data
        // Cart options override original, but keep original fields not in cart
        $product->meta_data = array_merge($originalMetaData, $productOptions);

        // Decode JSON fields
        $product->images = json_decode($product->images, true) ?? [];

        // Generate proper image URL using ImageUrlService
        $imageUrlService = new \App\Services\ImageUrlService();
        $product->image = $imageUrlService->getProductImageUrl($product);

        // Load saved customer info if available
        $savedCustomerInfo = \App\Models\CustomerInfo::where('user_id', $user->id)
            ->where('is_default', true)
            ->first();

        return view('pages.checkout', compact('product', 'cartItem', 'productOptions', 'savedCustomerInfo', 'user'));
    })->name('checkout');

    Route::post('/product/update-name', function (Request $request) {
        try {
            $request->validate([
                'id' => 'required|exists:products,id',
                'name' => 'required|string|max:255',
            ], [
                'id.required' => 'Product ID is required.',
                'id.exists' => 'Product not found.',
                'name.required' => 'Jewelry name is required.',
                'name.string' => 'Jewelry name must be text.',
                'name.max' => 'Jewelry name cannot exceed 255 characters.',
            ]);

            $product = Product::findOrFail($request->id);

            $status = ($product->name == 'N/A') ? 'saved' : 'updated';

            $product->name = $request->name;
            $product->save();

            return response()->json(['status' => $status]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'error' => true,
                'message' => $e->validator->errors()->first()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'message' => 'An unexpected error occurred. Please try again.'
            ], 500);
        }
    })->name('product.update.name');

    Route::post('/product/update-details', function (Request $request) {
        try {
            $request->validate([
                'id' => 'required|exists:products,id',
                'details' => 'nullable|string|max:1000',
            ], [
                'id.required' => 'Product ID is required.',
                'id.exists' => 'Product not found.',
                'details.string' => 'Details must be text.',
                'details.max' => 'Details cannot exceed 1000 characters.',
            ]);

            $product = Product::findOrFail($request->id);

            // Update description in meta_data instead of details column
            $metaData = json_decode($product->meta_data, true) ?? [];
            $metaData['description'] = $request->details;
            $product->meta_data = $metaData;
            $product->save();

            return response()->json(['status' => 'success']);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'error' => true,
                'message' => $e->validator->errors()->first()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'message' => 'An unexpected error occurred. Please try again.'
            ], 500);
        }
    })->name('product.update.details');

    // Test route to manually add details to a product (updates meta_data description)
    Route::get('/test-add-details/{productId}', function ($productId) {
        try {
            $product = App\Models\Product::findOrFail($productId);

            // Update description in meta_data instead of details column
            $metaData = json_decode($product->meta_data, true) ?? [];
            $metaData['description'] = 'This is a test description field added manually for testing purposes.';
            $product->meta_data = $metaData;
            $product->save();

            $updatedMetaData = json_decode($product->meta_data, true) ?? [];
            $updatedDescription = $updatedMetaData['description'] ?? null;

            return response()->json([
                'success' => true,
                'message' => 'Test description added successfully to meta_data',
                'product_id' => $productId,
                'details' => $updatedDescription
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    })->name('test.add.details');

    Route::post('/upload-to-community', [CommunityController::class, 'uploadToCommunity'])->name('upload.community');
    Route::post('/remove-from-community', [CommunityController::class, 'removeFromCommunity'])->name('remove.community');
    Route::post('/post-design', [CommunityController::class, 'postDesign'])->name('post.design');

    // Tag routes
    Route::get('/tags/search', [App\Http\Controllers\TagController::class, 'search'])->name('tags.search');
    Route::post('/tags/create', [App\Http\Controllers\TagController::class, 'createOrGet'])->name('tags.create');

    Route::post('/generate-image', [ImageGenerationController::class, 'generateImage'])->name('generate.image');
    Route::post('/order-store', [OrderController::class, 'checkout'])->name('order.store');
    Route::post('/send-email', [ImageGenerationController::class, 'sendEmail'])->name('send.email');

    // Unified engagement endpoint
    Route::post('/product/{productId}/engage', [ProductInteractionController::class, 'engage']);
    Route::get('/engagements/{productId}', [ProductInteractionController::class, 'getEngagements']);

    Route::get('/my-activity-product/{id}', [MyActivityController::class, 'fetchProductData']);

});

//Auth
Route::get('login', [AuthController::class, 'showLoginForm']);
Route::post('login', [AuthController::class, 'login'])->name('login');
Route::get('register', [AuthController::class, 'showRegistrationForm'])->name('register');
Route::post('register', [AuthController::class, 'register']);
Route::post('logout', [AuthController::class, 'logout'])->name('logout');

// Email Verification Routes
Route::get('/email/verify', [App\Http\Controllers\EmailVerificationController::class, 'show'])
    ->name('verification.notice')
    ->middleware('auth');
Route::get('/email/verify/{id}/{hash}', [App\Http\Controllers\EmailVerificationController::class, 'verify'])
    ->name('verification.verify')
    ->middleware('signed');
Route::post('/email/verification-notification', [App\Http\Controllers\EmailVerificationController::class, 'resend'])
    ->name('verification.resend')
    ->middleware(['auth', 'throttle:6,1']);
Route::get('/email/verification-success', function () {
    return view('auth.verification-success');
})->name('verification.success')->middleware('auth');

// Password Reset Routes
Route::get('/forgot-password', [AuthController::class, 'showForgotPasswordForm'])
    ->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'sendResetLinkEmail'])
    ->name('password.email');
Route::get('/reset-password/{token}', [AuthController::class, 'showResetPasswordForm'])
    ->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])
    ->name('password.update');

// Terms and Privacy Routes
Route::get('/terms-and-conditions', function () {
    return view('pages.terms-and-conditions');
})->name('terms.and.conditions');

Route::get('/privacy-policy', function () {
    return view('pages.privacy-policy');
})->name('privacy.policy');


Route::get('auth/google', [GoogleController::class, 'redirectToGoogle'])->name('google.login');
Route::get('auth/google/callback', [GoogleController::class, 'handleGoogleCallback']);

Route::get('auth/facebook', [FacebookController::class, 'redirectToFacebook'])->name('facebook.login');
Route::get('auth/facebook/callback', [FacebookController::class, 'handleFacebookCallback']);
Route::get('facebook/user/deletion', [FacebookController::class, 'userDeletion']);
Route::get('terms/service', [FacebookController::class, 'termsCondition']);
Route::get('privacy/policy', [FacebookController::class, 'privacyPolicy']);
Route::get('facebook/user/deletion', [FacebookController::class, 'userDeletion']);


Route::get('/test', function () {
    $url = 'https://t3.ftcdn.net/jpg/03/31/84/68/360_F_331846862_LJm1ACBot9jLHyRfqKylpaoYdFhFGElS.jpg';
    $imageContents = Http::get($url)->body();

    $fileName = 'images/downloaded_image.jpg'; // You can modify the path and filename as needed

    // Use S3 storage service with fallback
    $s3Service = new \App\Services\S3StorageService();
    $storageResult = $s3Service->storeFile($fileName, $imageContents, 'public');

    if ($storageResult['success']) {
        return 'Image downloaded and saved successfully to ' . $storageResult['storage_type'] . '! URL: ' . $storageResult['url'];
    } else {
        return 'Failed to save image: ' . $storageResult['error'];
    }
});

Route::get('/run-storage-link', function () {
    try {
        Artisan::call('storage:link');
        return 'The storage link has been created successfully.';
    } catch (\Exception $e) {
        return 'Failed to create storage link: ' . $e->getMessage();
    }
});

// S3 Configuration Test Route
Route::get('/test-s3-config', function () {
    try {
        $s3Service = new \App\Services\S3StorageService();
        $status = $s3Service->getStorageStatus();

        $result = [
            's3_configured' => $status['s3_configured'],
            's3_available' => $status['s3_available'],
            'fallback_enabled' => $status['fallback_enabled'],
            'aws_key' => !empty(config('filesystems.disks.s3.key')),
            'aws_secret' => !empty(config('filesystems.disks.s3.secret')),
            'aws_region' => config('filesystems.disks.s3.region'),
            'aws_bucket' => config('filesystems.disks.s3.bucket'),
        ];

        return response()->json($result);
    } catch (\Exception $e) {
        return response()->json([
            'error' => $e->getMessage(),
            's3_configured' => false,
            's3_available' => false
        ], 500);
    }
});


Route::get('/calculate-price', function (\Illuminate\Http\Request $request) {
    $data = $request->all();

    $calculationService = new \App\Services\JewelryCalculationService();
    $result = $calculationService->calculatePrice($data);

    if ($result['success']) {
        return response()->json([
            'totalPrice' => $result['totalPrice'],
            'commission' => $result['commission'],
            'qualityCost' => $result['qualityCost'],
            'quality' => $result['quality'],
            'qualityPrice' => $result['qualityPrice']
        ]);
    } else {
        return response()->json([
            'error' => $result['error'],
            'totalPrice' => 0,
            'commission' => 0
        ], 500);
    }
});

Route::post('/calculate-price', function (\Illuminate\Http\Request $request) {
    $data = $request->all();

    $calculationService = new \App\Services\JewelryCalculationService();
    $result = $calculationService->calculatePrice($data);

    if ($result['success']) {
        // Get royalties from request or product
        $royalties = 0;
        if ($request->has('royalties')) {
            $royalties = floatval($request->input('royalties'));
        } elseif ($request->has('product_id')) {
            $product = \App\Models\Product::find($request->input('product_id'));
            if ($product) {
                $metaData = json_decode($product->meta_data, true) ?? [];
                $royalties = $metaData['royalties'] ?? 0;
            }
        }

        // Calculate total price including royalties
        $totalPriceWithRoyalties = $result['totalPrice'] + $royalties;

        return response()->json([
            'success' => true,
            'totalPrice' => $result['totalPrice'], // Base calculated price
            'royalties' => $royalties,
            'totalPriceWithRoyalties' => $totalPriceWithRoyalties, // Final price with royalties
            'commission' => $result['commission'],
            'qualityCost' => $result['qualityCost'],
            'metalCost' => $result['metalCost'],
            'rodiumCost' => $result['rodiumCost'],
            'workingChargesCost' => $result['workingChargesCost'],
            'diamondSettingCost' => $result['diamondSettingCost'],
            'certificationCost' => $result['certificationCost'],
            'shipmentCost' => $result['shipmentCost'],
            'baseSubtotal' => $result['baseSubtotal'],
            'markupAmount' => $result['markupAmount'],
            'quality' => $result['quality'],
            'qualityPrice' => $result['qualityPrice']
        ]);
    } else {
        return response()->json([
            'success' => false,
            'error' => $result['error'],
            'totalPrice' => 0,
            'commission' => 0
        ], 500);
    }
});

Route::get('/api/jewelry-settings', function () {
    $calculationService = new \App\Services\JewelryCalculationService();
    return response()->json($calculationService->getSettingsForFrontend());
});

Route::get('/api/quality-options', function () {
    $calculationService = new \App\Services\JewelryCalculationService();
    return response()->json($calculationService->getQualityOptions());
});

// Test route to verify quality options are loaded from database
Route::get('/test-quality-options', function () {
    $calculationService = new \App\Services\JewelryCalculationService();
    $options = $calculationService->getQualityOptions();

    echo "<h2>Quality Options from Database:</h2>";
    echo "<pre>";
    print_r($options);
    echo "</pre>";

    echo "<h2>Raw Database Query:</h2>";
    $settings = DB::table('jewelry_settings')->where('category', 'quality')->get();
    echo "<pre>";
    print_r($settings->toArray());
    echo "</pre>";
});


Route::post('/store-custom-design', function (Request $request) {
    // Custom validator
    $validator = Validator::make($request->all(), [
        'images' => 'required|array',
        'images.*' => 'image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        'centerStoneCarat' => 'required|numeric|min:0.01',
        'totalCaratWeight' => 'required|numeric|min:0.01',
    ], [
        'centerStoneCarat.required' => 'Center stone carat weight is required.',
        'centerStoneCarat.numeric' => 'Center stone carat weight must be a number.',
        'centerStoneCarat.min' => 'Center stone carat weight must be at least 0.01.',
        'totalCaratWeight.required' => 'Total carat weight is required.',
        'totalCaratWeight.numeric' => 'Total carat weight must be a number.',
        'totalCaratWeight.min' => 'Total carat weight must be at least 0.01.',
    ]);

    // Add custom validation for carat weight relationship
    $validator->after(function ($validator) use ($request) {
        $centerStoneCarat = $request->input('centerStoneCarat');
        $totalCaratWeight = $request->input('totalCaratWeight');

        if ($centerStoneCarat && $totalCaratWeight && $totalCaratWeight < $centerStoneCarat) {
            $validator->errors()->add(
                'totalCaratWeight',
                'Total carat weight cannot be smaller than the center stone weight, because it already counts the center stone.'
            );
        }
    });

    if ($validator->fails()) {
        return redirect()->back()
            ->with('error', 'Validation failed. Please check your inputs.')
            ->withErrors($validator)
            ->withInput();
    }

    $calculationService = new \App\Services\JewelryCalculationService();

    // Ensure ring size is in decimal format (e.g., "3.0", "7.5")
    $ringSize = number_format((float) $request->input('ringSize', 1.0), 1, '.', '');

    $calculationData = [
        'ringSize' => $ringSize,
        'goldKarat' => $request->input('goldKarat'),
        'goldType' => $request->input('goldType'),
        'totalCaratWeight' => $request->input('totalCaratWeight'),
        'quality' => $request->input('quality', 'moissanites')
    ];

    $calculationResult = $calculationService->calculatePrice($calculationData);

    if (!$calculationResult['success']) {
        return redirect()->back()
            ->with('error', 'Price calculation failed: ' . $calculationResult['error'])
            ->withInput();
    }

    $calculatedPrice = $calculationResult['totalPrice'];
    $commission = $calculationResult['commission'];

    $finalPrice = $calculatedPrice +
            // $commission + 
        ($request->input('price') ?? 0);

    // == Store metadata ==
    $metaData = [
        'goldType' => $request->input('goldType'),
        'goldKarat' => $request->input('goldKarat'),
        'ringSize' => $ringSize, // Use formatted ring size
        'diamondShape' => $request->input('diamondShape'),
        'centerStoneCarat' => $request->input('centerStoneCarat'),
        'quality' => $request->input('quality', 'moissanites'),
        'royalties' => $request->input('price'),
        'totalCaratWeight' => $request->input('totalCaratWeight'),
        'calculatedPrice' => round($calculatedPrice, 2),
        'commission' => round($commission, 2),
        'total' => round($finalPrice, 2),
    ];
    $metaDataJson = json_encode($metaData);

    // == Handle images with S3 fallback ==
    $imagePaths = [];
    if ($request->hasFile('images')) {
        $s3Service = new \App\Services\S3StorageService();

        foreach ($request->file('images') as $index => $image) {
            try {
                $fileName = 'uploaded_' . uniqid() . '.' . $image->getClientOriginalExtension();
                $filePath = "uploads/uploaded/{$fileName}";

                $storageResult = $s3Service->storeFile($filePath, file_get_contents($image), 'public');

                if ($storageResult['success']) {
                    $key = 'image_' . ($index + 1);
                    $imagePaths[$key] = $storageResult['path'];
                } else {
                    Log::error('Failed to store custom design image', [
                        'error' => $storageResult['error'],
                        'index' => $index
                    ]);
                    throw new \Exception('Failed to store image: ' . $storageResult['error']);
                }
            } catch (\Exception $e) {
                Log::error('Custom design image storage failed', [
                    'error' => $e->getMessage(),
                    'index' => $index
                ]);

                return redirect()->back()
                    ->with('error', 'Image upload failed: ' . $e->getMessage())
                    ->withInput();
            }
        }
    }

    $action = $request->input('action_type');
    $productName = $request->input('name');

    // Validate product name for buy_now and post actions
    if (in_array($action, ['buy_now', 'post'])) {
        if (empty($productName) || trim($productName) === '' || trim($productName) === 'N/A') {
            return redirect()->back()
                ->with('error', 'Please assign a name to your product before ' . ($action == 'buy_now' ? 'purchasing' : 'posting to community') . '.')
                ->withInput();
        }
    }

    // == Store product ==
    $product = Product::create([
        'name' => $productName,
        'user_id' => auth()->id() ?? 1,
        'meta_data' => $metaDataJson,
        'images' => json_encode($imagePaths),
        'price' => round($finalPrice, 2), // set full computed price here
        'is_active' => true,
        'is_community_uploaded' => $action == 'post' ? true : false,
    ]);

    if ($request->input('action_type') == 'buy_now') {
        // Add product to cart first, then redirect to checkout
        $user = auth()->user();

        // Remove existing cart items for this user to ensure clean cart
        \App\Models\Cart::where('user_id', $user->id)
            ->where('product_id', $product->id)
            ->delete();

        // Create cart item with product's meta_data
        $metaDataForCart = is_string($product->meta_data)
            ? json_decode($product->meta_data, true)
            : $product->meta_data;

        $cartItem = \App\Models\Cart::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'product_options' => $metaDataForCart,
            'quantity' => 1,
            'amount' => $product->price,
            'status' => 'active',
        ]);

        return redirect('/checkout');
    }

    return redirect()->back()->with('success', 'Product posted successfully!');
});

Route::post('/checkout/stripe-session', [CheckoutController::class, 'createStripeSession'])->name('checkout.stripe');
Route::get('/checkout/success/{order}', [CheckoutController::class, 'success'])->name('checkout.success');
Route::get('/checkout/cancel/{order}', [CheckoutController::class, 'cancel'])->name('checkout.cancel');

// Cart routes - Protected by authentication
Route::middleware('auth')->group(function () {
    Route::post('/cart/add', [App\Http\Controllers\CartController::class, 'add'])->name('cart.add');
    Route::get('/cart/{user_id}', [App\Http\Controllers\CartController::class, 'get'])->name('cart.get');
    Route::delete('/cart/remove', [App\Http\Controllers\CartController::class, 'remove'])->name('cart.remove');
});


Route::get('/order/confirmation', function () {
    return view('pages/order-confirmation', [
        'orderId' => 'ORD-123456',
        'customerName' => 'Muhammad Saad',
        'items' => [
            ['name' => 'Silver Necklace', 'quantity' => 1, 'price' => 12000],
            ['name' => 'Gold Ring', 'quantity' => 2, 'price' => 4500],
        ],
        'paymentMethod' => 'Credit Card',
        'totalAmount' => 21000,
    ]);
});
use App\Http\Controllers\UserOrderController;
Route::get('/orders', [UserOrderController::class, 'index'])->middleware('auth');
Route::get('/orders/{order}', [UserOrderController::class, 'show'])->middleware('auth');

// Order Submission Routes (Customer)
Route::post('/orders/{orderId}/submissions/{submissionId}/approve', [App\Http\Controllers\OrderSubmissionController::class, 'approve'])->middleware('auth')->name('orders.submissions.approve');
Route::post('/orders/{orderId}/submissions/{submissionId}/reject', [App\Http\Controllers\OrderSubmissionController::class, 'reject'])->middleware('auth')->name('orders.submissions.reject');
Route::get('/orders/{orderId}/submissions/{stageType?}', [App\Http\Controllers\OrderSubmissionController::class, 'getSubmissions'])->middleware('auth')->name('orders.submissions.get');
Route::get('/orders/{order}/details', [UserOrderController::class, 'viewDetails'])->middleware('auth')->name('orders.details');
Route::get('/track-order/{orderNumber}', [UserOrderController::class, 'trackByOrderNumber'])->middleware('auth');

// Payment completion route
Route::get('/checkout/renew/{order}', [CheckoutController::class, 'renewPayment'])->middleware('auth');


Route::get('/test-upload', function () {
    return view('s3-upload');
})->name('test.upload.form');

Route::post('/test-upload', function (Request $request) {
    $request->validate([
        'image' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
    ]);

    // Get file
    $file = $request->file('image');
    // Store on S3
    $path = $file->store('uploads', 's3'); // uploads/filename.jpg

    // Make file public (optional)
    Storage::disk('s3')->setVisibility($path, 'public');

    // Get URL
    $filePath = Storage::disk('s3')->url($path);
    $url = Storage::disk('s3')->temporaryUrl(
        $filePath,
        now()->addMinutes(5)
    );

    return response()->json([
        'message' => 'Image uploaded successfully!',
        'url' => $url
    ]);
})->name('test.upload');