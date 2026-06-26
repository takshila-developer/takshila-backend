<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Product;
use App\Models\Order;
use App\Models\Cart;
use App\Models\ProductEngagement;
use App\Models\OrderStage;
use App\Models\ApiUsage;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $now = Carbon::now();
        $startOfToday = $now->copy()->startOfDay();
        $startOfWeek = $now->copy()->startOfWeek();
        $startOfMonth = $now->copy()->startOfMonth();
        $startOfYear = $now->copy()->startOfYear();

        // User Statistics
        $totalUsers = User::count();
        $activeUsers = User::where('active', true)->count();
        $newUsersToday = User::where('created_at', '>=', $startOfToday)->count();
        $newUsersThisWeek = User::where('created_at', '>=', $startOfWeek)->count();
        $newUsersThisMonth = User::where('created_at', '>=', $startOfMonth)->count();
        $googleUsers = User::whereNotNull('google_id')->count();
        $facebookUsers = User::whereNotNull('facebook_id')->count();
        $verifiedUsers = User::whereNotNull('email_verified_at')->count();

        // Product Statistics
        $totalProducts = Product::count();
        $activeProducts = Product::where('is_active', true)->count();
        $communityProducts = Product::where('is_community_uploaded', true)->count();
        $productsToday = Product::where('created_at', '>=', $startOfToday)->count();
        $productsThisWeek = Product::where('created_at', '>=', $startOfWeek)->count();
        $productsThisMonth = Product::where('created_at', '>=', $startOfMonth)->count();

        // Order Statistics
        $totalOrders = Order::count();
        $pendingOrders = Order::where('payment_status', 'pending')->count();
        $processingOrders = Order::where('payment_status', 'processing')->count();
        $shippedOrders = Order::where('payment_status', 'shipped')->count();
        $completedOrders = Order::where('payment_status', 'completed')->count();
        $cancelledOrders = Order::where('payment_status', 'cancelled')->count();
        
        // User Traffic & Activity Statistics
        $usersWithProducts = User::whereHas('products')->count();
        $usersWithOrders = User::whereHas('orders')->count();
        $usersWithReviews = User::whereHas('reviews')->count();
        $usersWithLikes = User::whereHas('likes')->count();
        
        // Active users this week (users who registered or had activity)
        $activeUsersThisWeek = User::where(function($q) use ($startOfWeek) {
            $q->where('created_at', '>=', $startOfWeek)
              ->orWhereHas('products', function($query) use ($startOfWeek) {
                  $query->where('created_at', '>=', $startOfWeek);
              })
              ->orWhereHas('orders', function($query) use ($startOfWeek) {
                  $query->where('created_at', '>=', $startOfWeek);
              });
        })->distinct()->count();
        
        // User Engagement Rate
        $engagedUsers = User::where(function($q) {
            $q->whereHas('products')
              ->orWhereHas('orders')
              ->orWhereHas('reviews')
              ->orWhereHas('likes');
        })->count();
        $engagementRate = $totalUsers > 0 ? round(($engagedUsers / $totalUsers) * 100, 2) : 0;
        
        // Product Creation by Users
        $usersCreatedProductsToday = User::whereHas('products', function($q) use ($startOfToday) {
            $q->where('created_at', '>=', $startOfToday);
        })->count();
        $usersCreatedProductsThisWeek = User::whereHas('products', function($q) use ($startOfWeek) {
            $q->where('created_at', '>=', $startOfWeek);
        })->count();
        
        // Community Engagement
        $communityEngagedUsers = User::whereHas('products', function($q) {
            $q->where('is_community_uploaded', true);
        })->count();
        $productsWithLikes = Product::whereHas('likes')->count();
        $productsWithReviews = Product::whereHas('reviews')->count();
        $mostLikedProduct = Product::withCount('likes')->orderBy('likes_count', 'desc')->first();
        $mostReviewedProduct = Product::withCount('reviews')->orderBy('reviews_count', 'desc')->first();

        // Engagement Statistics
        $totalReviews = ProductEngagement::where('type', 'rating')->count();
        $totalLikes = ProductEngagement::where('type', 'like')->count();
        $totalComments = ProductEngagement::where('type', 'comment')->count();
        $averageRating = ProductEngagement::where('type', 'rating')->avg('rating') ?? 0;
        $activeCartItems = Cart::where('status', 'active')->count();
        $abandonedCarts = Cart::where('status', 'abandoned')->count();
        $orderedCarts = Cart::where('status', 'ordered')->count();

        // Orders by status for chart
        $ordersByStatus = Order::select('payment_status', DB::raw('count(*) as count'))
            ->groupBy('payment_status')
            ->pluck('count', 'payment_status')
            ->toArray();

        // Recent Activity
        $recentOrders = Order::with(['user', 'product'])
            ->latest()
            ->limit(10)
            ->get();
        
        $recentUsers = User::latest()
            ->limit(10)
            ->get();
        
        $recentProducts = Product::with('user')
            ->latest()
            ->limit(10)
            ->get();

        // User Growth Trend (last 6 months)
        $monthlyUserGrowth = [];
        for ($i = 5; $i >= 0; $i--) {
            $monthStart = $now->copy()->subMonths($i)->startOfMonth();
            $monthEnd = $now->copy()->subMonths($i)->endOfMonth();
            $monthUsers = User::whereBetween('created_at', [$monthStart, $monthEnd])->count();
            $monthlyUserGrowth[$monthStart->format('M Y')] = $monthUsers;
        }

        // Daily User Registrations (last 7 days)
        $dailyUserRegistrations = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = $now->copy()->subDays($i)->startOfDay();
            $dayEnd = $now->copy()->subDays($i)->endOfDay();
            $dayUsers = User::whereBetween('created_at', [$day, $dayEnd])->count();
            $dailyUserRegistrations[$day->format('M d')] = $dayUsers;
        }

        // Daily Product Creation (last 7 days)
        $dailyProductCreation = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = $now->copy()->subDays($i)->startOfDay();
            $dayEnd = $now->copy()->subDays($i)->endOfDay();
            $dayProducts = Product::whereBetween('created_at', [$day, $dayEnd])->count();
            $dailyProductCreation[$day->format('M d')] = $dayProducts;
        }

        // User Activity by Day of Week (this month)
        $userActivityByDay = User::select(DB::raw('DAYNAME(created_at) as day'), DB::raw('count(*) as count'))
            ->where('created_at', '>=', $startOfMonth)
            ->groupBy('day')
            ->pluck('count', 'day')
            ->toArray();

        // Top Active Users (by product creation)
        $topActiveUsers = User::withCount('products')
            ->orderBy('products_count', 'desc')
            ->limit(5)
            ->get();

        // Most Engaged Users (by total activity)
        $mostEngagedUsers = User::withCount(['products', 'orders', 'reviews', 'likes'])
            ->get()
            ->map(function($user) {
                $user->total_activity = ($user->products_count ?? 0) + ($user->orders_count ?? 0) + ($user->reviews_count ?? 0) + ($user->likes_count ?? 0);
                return $user;
            })
            ->filter(function($user) {
                return $user->total_activity > 0;
            })
            ->sortByDesc('total_activity')
            ->take(5)
            ->values();

        // Top Products by Engagement (likes + reviews)
        $topEngagedProducts = Product::withCount(['likes', 'reviews'])
            ->get()
            ->map(function($product) {
                $product->engagement_score = ($product->likes_count ?? 0) + (($product->reviews_count ?? 0) * 2); // Reviews weighted more
                return $product;
            })
            ->filter(function($product) {
                return $product->engagement_score > 0;
            })
            ->sortByDesc('engagement_score')
            ->take(5)
            ->values();

        // Revenue metrics
        $totalRevenue = Order::whereIn('payment_status', ['paid', 'completed', 'shipped'])->sum('amount');
        $revenueThisMonth = Order::whereIn('payment_status', ['paid', 'completed', 'shipped'])
            ->where('created_at', '>=', $startOfMonth)
            ->sum('amount');
        $revenueLast7Days = Order::whereIn('payment_status', ['paid', 'completed', 'shipped'])
            ->where('created_at', '>=', $now->copy()->subDays(7))
            ->sum('amount');

        // AI Image Generation Usage
        $imageUsage = ApiUsage::query()->where('kind', 'image_generation')->where('success', true);
        $totalImageGenerations = (clone $imageUsage)->count();
        $imageGenerationsToday = (clone $imageUsage)->where('created_at', '>=', $startOfToday)->count();
        $imageGenerationsThisWeek = (clone $imageUsage)->where('created_at', '>=', $startOfWeek)->count();
        $imageGenerationsThisMonth = (clone $imageUsage)->where('created_at', '>=', $startOfMonth)->count();
        $imageGenerationsByProvider = (clone $imageUsage)->select('provider_code', DB::raw('count(*) as count'))
            ->groupBy('provider_code')
            ->orderByDesc('count')
            ->pluck('count', 'provider_code')
            ->toArray();

        // Daily revenue for chart (last 7 days)
        $dailyRevenue = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = $now->copy()->subDays($i)->startOfDay();
            $dayEnd = $now->copy()->subDays($i)->endOfDay();
            $dayTotal = Order::whereIn('payment_status', ['paid', 'completed', 'shipped'])
                ->whereBetween('created_at', [$day, $dayEnd])
                ->sum('amount');
            $dailyRevenue[$day->format('M d')] = round($dayTotal, 2);
        }

        return view('admin.dashboard', compact(
            // User stats
            'totalUsers', 'activeUsers', 'newUsersToday', 'newUsersThisWeek', 'newUsersThisMonth',
            'googleUsers', 'facebookUsers', 'verifiedUsers',
            // User Traffic & Activity
            'usersWithProducts', 'usersWithOrders', 'usersWithReviews', 'usersWithLikes',
            'activeUsersThisWeek', 'engagedUsers', 'engagementRate',
            'usersCreatedProductsToday', 'usersCreatedProductsThisWeek',
            // Product stats
            'totalProducts', 'activeProducts', 'communityProducts',
            'productsToday', 'productsThisWeek', 'productsThisMonth',
            // Order stats
            'totalOrders', 'pendingOrders', 'processingOrders', 'shippedOrders', 
            'completedOrders', 'cancelledOrders',
            // Engagement stats
            'totalReviews', 'totalLikes', 'averageRating',
            'activeCartItems', 'abandonedCarts', 'orderedCarts',
            'communityEngagedUsers', 'productsWithLikes', 'productsWithReviews',
            'mostLikedProduct', 'mostReviewedProduct',
            // Charts data
            'ordersByStatus', 'monthlyUserGrowth', 'dailyUserRegistrations', 
            'dailyProductCreation', 'userActivityByDay',
            // Recent activity
            'recentOrders', 'recentUsers', 'recentProducts',
            // Top lists
            'topActiveUsers', 'mostEngagedUsers', 'topEngagedProducts',
            // Revenue
            'totalRevenue', 'revenueThisMonth', 'revenueLast7Days', 'dailyRevenue',
            // AI usage
            'totalImageGenerations', 'imageGenerationsToday', 'imageGenerationsThisWeek',
            'imageGenerationsThisMonth', 'imageGenerationsByProvider'
        ));
    }
}
