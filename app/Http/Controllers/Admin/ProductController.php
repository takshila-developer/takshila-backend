<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Product;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use App\Services\S3StorageService;
use App\Services\ImageUrlService;
use Illuminate\Support\Facades\Log;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $products = Product::select(['id', 'name', 'user_id', 'meta_data', 'images', 'price', 'is_active', 'is_community_uploaded', 'created_at'])
                ->with('user:id,name')
                ->latest('created_at');
            $imageUrlService = new ImageUrlService();

            return DataTables::of($products)
                ->addColumn('checkbox', function ($product) {
                    return '<input type="checkbox" class="product-checkbox" value="' . $product->id . '">';
                })
                ->addColumn('images', function ($product) use ($imageUrlService) {
                    $images = json_decode($product->images, true);
                    if (isset($images['image_1'])) {
                        $imageUrl = $imageUrlService->getImageUrl($images['image_1']);
                    } else {
                        $imageUrl = env('ASSET_URL') . '/assets/images/no-image.jpeg';
                    }
                    return '<img src="' . $imageUrl . '" alt="Product Image" class="rounded" width="50">';
                })
                ->editColumn('price', function ($product) {
                    $dynamicPrice = $product->getDisplayPrice();
                    return '$' . number_format($dynamicPrice, 2);
                })
                ->addColumn('creator_name', function ($product) {
                    return $product->user ? $product->user->name : 'N/A';
                })
                ->addColumn('is_active', function ($product) {
                    $btnClass = $product->is_active ? 'btn-success' : 'btn-danger';
                    $statusText = $product->is_active ? 'Active' : 'Inactive';
                    return '<button class="btn btn-sm toggle-active ' . $btnClass . '" data-id="' . $product->id . '">' . $statusText . '</button>';
                })
                ->addColumn('is_community_uploaded', function ($product) {
                    $btnClass = $product->is_community_uploaded ? 'btn-primary' : 'btn-secondary';
                    $statusText = $product->is_community_uploaded ? 'Yes' : 'No';
                    return '<button class="btn btn-sm toggle-community ' . $btnClass . '" data-id="' . $product->id . '">' . $statusText . '</button>';
                })
                ->addColumn('action', function ($product) {
                    return '
                    <div class="dropdown">
                        <button type="button" class="btn p-0 dropdown-toggle hide-arrow" data-bs-toggle="dropdown">
                            <i class="bx bx-dots-vertical-rounded"></i>
                        </button>
                        <div class="dropdown-menu">
                            <a class="dropdown-item view-details" href="javascript:void(0);" data-id="' . $product->id . '">
                                <i class="bx bx-show me-1"></i> View
                            </a>
                            <a class="dropdown-item delete-product" href="javascript:void(0);" data-id="' . $product->id . '">
                                <i class="bx bx-trash me-1"></i> Delete
                            </a>
                        </div>
                    </div>';
                })
                ->rawColumns(['checkbox', 'images', 'price', 'is_active', 'is_community_uploaded', 'action'])
                ->make(true);
        }
        return view('admin.pages.products.index');
    }

    public function create(Request $request)
    {
        return view('admin.pages.products.create');

    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'meta_data' => 'array',
            'images' => 'nullable|array',
            'price' => 'nullable|numeric',
            'is_active' => 'boolean',
            'is_community_uploaded' => 'boolean',
        ]);

        if ($validator->fails()) {
            toastr()->error(
                $validator->errors()->first(),
                ['title' => 'Validation Error!']
            );
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $images = [];
        if ($request->hasFile('images')) {
            $s3Service = new S3StorageService();

            foreach ($request->file('images') as $index => $image) {
                try {
                    // Generate unique filename
                    $fileName = 'designs/product/product_' . uniqid() . '.' . $image->getClientOriginalExtension();

                    // Get image content
                    $imageContent = file_get_contents($image->getRealPath());

                    // Store using S3 service with fallback
                    $storageResult = $s3Service->storeFile($fileName, $imageContent, 'public');

                    if ($storageResult['success']) {
                        $images["image_" . ($index + 1)] = $storageResult['path'];
                    } else {
                        Log::error('Failed to store admin product image', [
                            'error' => $storageResult['error'],
                            'index' => $index
                        ]);
                        throw new \Exception('Failed to store image: ' . $storageResult['error']);
                    }
                } catch (\Exception $e) {
                    Log::error('Admin product image storage failed', [
                        'error' => $e->getMessage(),
                        'index' => $index
                    ]);

                    toastr()->error('Failed to upload image: ' . $e->getMessage());
                    return redirect()->back()->withInput();
                }
            }
        }

        Product::create([
            'name' => $request->name,
            'user_id' => Auth::id(),
            'meta_data' => json_encode($request->meta_data),
            'images' => json_encode($images),
            'price' => $request->price,
            'is_active' => $request->has('is_active'),
            'is_community_uploaded' => $request->has('is_community_uploaded'),
        ]);

        toastr()->success('Product created successfully!');
        return redirect()->route('admin.products.index');
    }


    public function productToggleActive(Request $request)
    {
        $product = Product::findOrFail($request->id);
        $product->is_active = !$product->is_active;
        $product->save();
        return response()->json(['status' => $product->is_active]);
    }

    public function productToggleCommunity(Request $request)
    {
        $product = Product::findOrFail($request->id);
        $product->is_community_uploaded = !$product->is_community_uploaded;
        $product->save();
        return response()->json(['status' => $product->is_community_uploaded]);
    }

    public function productDetails($id)
    {
        $product = Product::findOrFail($id);
        $imageUrlService = new ImageUrlService();

        // Convert image paths to full URLs
        $images = json_decode($product->images, true) ?? [];
        $imageUrls = [];
        foreach ($images as $key => $imagePath) {
            $imageUrls[$key] = $imageUrlService->getImageUrl($imagePath);
        }

        // Return product with converted image URLs
        $productData = $product->toArray();
        $productData['image_urls'] = $imageUrls;

        return response()->json($productData);
    }

    public function destroy($id)
    {
        Product::destroy($id);
        return response()->json(['success' => true]);
    }

    public function bulkDelete(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:products,id'
        ]);

        $ids = $request->ids;
        $deletedCount = Product::whereIn('id', $ids)->delete();

        return response()->json([
            'success' => true,
            'message' => $deletedCount . ' product(s) deleted successfully.',
            'deleted_count' => $deletedCount
        ]);
    }



}
