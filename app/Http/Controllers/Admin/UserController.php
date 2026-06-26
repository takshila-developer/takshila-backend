<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Product;
use App\Models\ProductEngagement;
use App\Services\ImageUrlService;
use Yajra\DataTables\Facades\DataTables;

class UserController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $users = User::select(['id', 'name', 'email', 'avatar', 'google_id', 'facebook_id', 'active', 'email_verified_at', 'created_at'])
                ->withCount('products')
                ->latest('created_at');
            return DataTables::of($users)
                ->editColumn('name', function ($user) {
                    return '<a href="' . route('admin.users.show', $user) . '" class="text-primary fw-medium">' . e($user->name) . '</a>';
                })
                ->addColumn('avatar', function ($user) {
                    if ($user->avatar) {
                        return '<img src="' . e($user->avatar) . '" alt="Avatar" class="rounded-circle" width="40" height="40" style="object-fit: cover;">';
                    }
                    $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="currentColor"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>';
                    return '<div class="rounded-circle d-inline-flex align-items-center justify-content-center bg-light text-muted" style="width:40px;height:40px;overflow:hidden">' . $svg . '</div>';
                })
                ->addColumn('total_products', function ($user) {
                    return '<span class="badge bg-info">' . ($user->products_count ?? 0) . '</span>';
                })
                ->addColumn('email_verified', function ($user) {
                    if ($user->email_verified_at) {
                        return '<span class="badge bg-success">
                            <i class="bx bx-check-circle me-1"></i>Verified
                        </span>';
                    } else {
                        return '<span class="badge bg-warning">
                            <i class="bx bx-x-circle me-1"></i>Not Verified
                        </span>';
                    }
                })
                ->addColumn('status', function ($user) {
                    $btnClass = $user->active ? 'btn-success' : 'btn-danger';
                    $statusText = $user->active ? 'Active' : 'Inactive';
                    return '<button class="btn btn-sm toggle-status ' . $btnClass . '" data-id="' . $user->id . '">' . $statusText . '</button>';
                })
                ->addColumn('action', function ($user) {
                    return '
                    <div class="dropdown">
                        <button type="button" class="btn p-0 dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                            <i class="bx bx-dots-vertical-rounded"></i>
                        </button>
                        <div class="dropdown-menu">
                            <a class="dropdown-item" href="' . route('admin.users.show', $user) . '">
                                <i class="bx bx-user me-1"></i> View Profile
                            </a>
                            <a class="dropdown-item delete-user" href="javascript:void(0);" data-id="' . $user->id . '">
                                <i class="bx bx-trash me-1"></i> Delete
                            </a>
                        </div>
                    </div>';
                })
                ->rawColumns(['name', 'avatar', 'total_products', 'email_verified', 'status', 'action'])
                ->make(true);
        }
        return view('admin.pages.users.index');
    }

    public function show(User $user)
    {
        $user->loadCount(['products', 'orders', 'engagements', 'likes', 'comments', 'reviews']);

        $engagements = ProductEngagement::where('user_id', $user->id)
            ->with('product')
            ->latest('created_at')
            ->limit(50)
            ->get();

        $orders = $user->orders()
            ->with('product')
            ->latest('created_at')
            ->limit(20)
            ->get();

        $products = $user->products()
            ->latest('created_at')
            ->limit(24)
            ->get();

        $imageUrlService = new ImageUrlService();

        return view('admin.pages.users.show', compact('user', 'engagements', 'orders', 'products', 'imageUrlService'));
    }

    public function userToggleStatus(Request $request)
    {
        $user = User::findOrFail($request->id);
        $user->active = !$user->active;
        $user->save();
        return response()->json(['status' => $user->active]);
    }

    public function destroy($id)
    {
        User::destroy($id);
        return response()->json(['success' => true]);
    }
}
