<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Product;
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
                ->addColumn('avatar', function ($user) {
                    $avatar = $user->avatar ?? asset('dashboard/assets/img/avatars/default.png');
                    return '<img src="' . $avatar . '" alt="Avatar" class="rounded-circle" width="40">';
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
                            <a class="dropdown-item delete-user" href="javascript:void(0);" data-id="' . $user->id . '">
                                <i class="bx bx-trash me-1"></i> Delete
                            </a>
                        </div>
                    </div>';
                })
                ->rawColumns(['avatar', 'total_products', 'email_verified', 'status', 'action'])
                ->make(true);
        }
        return view('admin.pages.users.index');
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
