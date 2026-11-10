<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiModel;
use App\Models\Category;
use App\Models\Media;
use App\Models\Product;
use App\Models\Tag;
use App\Services\Admin\ProductService;
use App\Services\Artisan\PostService;
use App\Support\StoryContentType;
use App\Services\ImageUrlService;
use App\Services\ProductMediaStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductService $products,
        private readonly PostService $postService,
    ) {}

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $imageUrlService = new ImageUrlService();

            $query = Product::query()
                ->select([
                    'id', 'name', 'user_id', 'category_id',
                    'meta_data', 'price', 'is_active', 'is_community_uploaded', 'is_certification', 'created_at',
                ])
                ->with(['user:id,name', 'category.parent', 'mediaItems', 'imageGenerationUsage.aiModel.provider'])
                ->latest('created_at');

            $this->applyProductFilters($query, $request);

            return DataTables::of($query)
                ->addColumn('checkbox', fn ($product) => '<input type="checkbox" class="product-checkbox" value="'.$product->id.'">')
                ->addColumn('images', function ($product) use ($imageUrlService) {
                    $url = $imageUrlService->getProductImageUrl($product);

                    return '<img src="'.$url.'" alt="" class="rounded" width="50">';
                })
                ->addColumn('category_label', fn (Product $product) => e($this->products->categoryLabel($product)))
                ->addColumn('generation_model', function (Product $product) {
                    $label = $this->products->imageGenerationModelLabel($product);

                    return $label
                        ? e($label)
                        : '<span class="text-muted">—</span>';
                })
                ->editColumn('price', fn ($product) => '$'.number_format($product->getDisplayPrice(), 2))
                ->addColumn('designer_commission', function ($product) {
                    $pay = $this->products->designerPayBreakdown($product);

                    return '$'.number_format($pay['commission'], 2);
                })
                ->addColumn('creator_name', fn ($product) => $product->user?->name ?? 'N/A')
                ->filterColumn('creator_name', function ($query, $keyword) {
                    $query->whereHas('user', function ($q) use ($keyword) {
                        $q->where('name', 'like', '%'.$keyword.'%');
                    });
                })
                ->addColumn('is_community_uploaded', function ($product) {
                    return $product->is_community_uploaded
                        ? '<span class="badge bg-primary">Yes</span>'
                        : '<span class="badge bg-secondary">No</span>';
                })
                ->addColumn('is_certification', function ($product) {
                    return $product->is_certification
                        ? '<span class="badge bg-warning">Yes</span>'
                        : '<span class="badge bg-secondary">No</span>';
                })
                ->addColumn('status', function ($product) {
                    $checked = $product->is_active ? ' checked' : '';
                    $switchId = 'product-status-'.$product->id;

                    return '
                    <div class="custom-control custom-switch">
                        <input type="checkbox" class="custom-control-input toggle-active" id="'.$switchId.'" data-id="'.$product->id.'"'.$checked.'>
                        <label class="custom-control-label" for="'.$switchId.'"></label>
                    </div>';
                })
                ->addColumn('action', function ($product) {
                    $communityLabel = $product->is_community_uploaded ? 'Remove from Community' : 'Upload to Community';
                    $communityIcon = $product->is_community_uploaded ? 'mdi-check-circle' : 'mdi-upload';

                    return '
                    <div class="dropdown">
                        <button type="button" class="btn btn-sm btn-light dropdown-toggle" data-toggle="dropdown">
                            <i class="mdi mdi-dots-vertical"></i>
                        </button>
                        <div class="dropdown-menu dropdown-menu-right">
                            <a class="dropdown-item" href="'.route('admin.products.show', $product->id).'"><i class="mdi mdi-eye-outline mr-1"></i> Product Detail</a>
                            <a class="dropdown-item" href="'.route('admin.products.edit', $product->id).'"><i class="mdi mdi-pencil-outline mr-1"></i> Edit</a>
                            <a class="dropdown-item toggle-community" href="javascript:void(0);" data-id="'.$product->id.'"><i class="mdi '.$communityIcon.' mr-1"></i> '.$communityLabel.'</a>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item delete-product text-danger" href="javascript:void(0);" data-id="'.$product->id.'"><i class="mdi mdi-delete-outline mr-1"></i> Delete</a>
                        </div>
                    </div>';
                })
                ->rawColumns(['checkbox', 'images', 'generation_model', 'price', 'status', 'is_community_uploaded', 'is_certification', 'action'])
                ->make(true);
        }

        return view('admin.pages.products.index', [
            'stats' => [
                'total' => Product::count(),
                'active' => Product::where('is_active', true)->count(),
                'community' => Product::where('is_community_uploaded', true)->count(),
                'certification' => Product::where('is_certification', true)->count(),
                'new_this_month' => Product::where('created_at', '>=', now()->startOfMonth())->count(),
            ],
            'categories' => Category::query()->roots()->orderBy('name')->get(['id', 'name']),
            'aiModels' => AiModel::query()
                ->with('provider:id,name,code')
                ->where('type', AiModel::TYPE_IMAGE)
                ->orderBy('name')
                ->get(['id', 'name', 'provider_id']),
        ]);
    }

    private function applyProductFilters($query, Request $request): void
    {
        if ($request->filled('is_active') && in_array($request->input('is_active'), ['0', '1'], true)) {
            $query->where('is_active', $request->input('is_active') === '1');
        }

        if ($request->filled('is_community') && in_array($request->input('is_community'), ['0', '1'], true)) {
            $query->where('is_community_uploaded', $request->input('is_community') === '1');
        }

        if ($request->filled('is_certification') && in_array($request->input('is_certification'), ['0', '1'], true)) {
            $query->where('is_certification', $request->input('is_certification') === '1');
        }

        if ($request->filled('category_id')) {
            $categoryId = (int) $request->input('category_id');
            if ($categoryId > 0) {
                $query->whereMatchesCategoryFilter($categoryId);
            }
        }

        if ($request->filled('ai_model_id')) {
            $aiModelId = (string) $request->input('ai_model_id');
            if ($aiModelId === 'none') {
                $query->whereDoesntHave('imageGenerationUsage');
            } elseif (ctype_digit($aiModelId) && (int) $aiModelId > 0) {
                $query->whereHas('imageGenerationUsage', function ($q) use ($aiModelId) {
                    $q->where('ai_model_id', (int) $aiModelId);
                });
            }
        }

        if ($request->filled('designer')) {
            $designer = trim((string) $request->input('designer'));
            if ($designer !== '') {
                $query->whereHas('user', function ($uq) use ($designer) {
                    $uq->where('name', 'like', '%'.$designer.'%')
                        ->orWhere('email', 'like', '%'.$designer.'%')
                        ->orWhere('username', 'like', '%'.$designer.'%');
                });
            }
        }

        if ($request->filled('date_from')) {
            try {
                $query->where('created_at', '>=', \Illuminate\Support\Carbon::parse($request->input('date_from'))->startOfDay());
            } catch (\Exception $e) {
            }
        }

        if ($request->filled('date_to')) {
            try {
                $query->where('created_at', '<=', \Illuminate\Support\Carbon::parse($request->input('date_to'))->endOfDay());
            } catch (\Exception $e) {
            }
        }
    }

    public function create(): View
    {
        return view('admin.pages.products.create', $this->products->formViewData(null));
    }

    public function store(Request $request): RedirectResponse
    {
        if ($errors = $this->products->applyCategoryPicker($request)) {
            return back()->withInput()->withErrors($errors);
        }

        return $this->storeListing($request);
    }

    public function edit(int $id): View
    {
        $product = Product::with('category.parent')->findOrFail($id);

        return view('admin.pages.products.edit', $this->products->formViewData($product));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $product = Product::with('category.parent')->findOrFail($id);

        if ($errors = $this->products->applyCategoryPicker($request)) {
            return back()->withInput()->withErrors($errors);
        }

        return $this->updateListing($request, $product);
    }

    public function productToggleActive(Request $request)
    {
        $product = Product::findOrFail($request->id);
        $product->is_active = ! $product->is_active;
        $product->save();

        return response()->json(['status' => $product->is_active]);
    }

    public function productToggleCommunity(Request $request)
    {
        $product = Product::findOrFail($request->id);
        $product->is_community_uploaded = ! $product->is_community_uploaded;
        $product->save();

        return response()->json(['status' => $product->is_community_uploaded]);
    }

    public function show($id)
    {
        $product = Product::with(['user', 'category.parent', 'post', 'imageGenerationUsage.aiModel.provider', 'tags'])->findOrFail($id);
        $product->loadCount(['likes', 'comments', 'reviews', 'orders']);
        $product->loadMissing('mediaItems');

        $listingMedia = ProductMediaStorage::entriesForApi(
            $product->getLegacyMediaMap(Media::COLLECTION_PRODUCT)
        );

        $rawMeta = is_string($product->meta_data)
            ? json_decode($product->meta_data, true)
            : $product->meta_data;

        $feed = $product->feedContentForApi();

        $meta = is_array($rawMeta) ? $rawMeta : [];
        $designerPay = $this->products->designerPayBreakdown($product, $meta);

        $assignedTagIds = $product->tags->pluck('id');
        $allTags = Tag::query()
            ->whereRaw('LOWER(category) = ?', ['platform'])
            ->where(function ($q) use ($assignedTagIds) {
                $q->where('is_active', true)->orWhereIn('id', $assignedTagIds);
            })
            ->orderBy('name')
            ->get(['id', 'name', 'category']);

        return view('admin.pages.products.show', [
            'product' => $product,
            'listingMedia' => $listingMedia,
            'metaData' => $this->products->metaDataForDisplay($meta),
            'productDescription' => trim((string) ($meta['description'] ?? '')),
            'productStory' => $feed['product_story'],
            'contentMediaEntries' => $feed['content_media_entries'] ?? [],
            'contentTypeLabel' => isset($feed['content_type'])
                ? StoryContentType::label($feed['content_type'])
                : null,
            'categoryLabel' => $this->products->categoryLabel($product),
            'listingType' => $product->resolvedListingType(),
            'generationModelLabel' => $this->products->imageGenerationModelLabel($product),
            'designerPay' => $designerPay,
            'allTags' => $allTags,
        ]);
    }

    public function productDetails($id)
    {
        $product = Product::with(['category.parent', 'imageGenerationUsage.aiModel.provider'])->findOrFail($id);
        $product->loadMissing('mediaItems');
        $listing = ProductMediaStorage::entriesForApi($product->getLegacyMediaMap(Media::COLLECTION_PRODUCT));
        $imageUrls = [];
        foreach ($listing as $index => $entry) {
            $imageUrls['media_'.($index + 1)] = $entry['url'];
        }

        $productData = $product->toArray();
        $productData['image_urls'] = $imageUrls;
        $productData['category_label'] = $this->products->categoryLabel($product);
        $productData['listing_type'] = $product->resolvedListingType();
        $productData = array_merge($productData, $product->fabricationTypeForApi());
        $productData['generation_model_label'] = $this->products->imageGenerationModelLabel($product);
        $productData['price'] = $product->getDisplayPrice();
        $productData['designer_pay'] = $this->products->designerPayBreakdown($product);

        return response()->json($productData);
    }

    public function destroy($id)
    {
        Product::destroy($id);

        return response()->json(['success' => true]);
    }

    public function syncTags(Request $request, $id)
    {
        $request->validate([
            'tag_ids' => ['present', 'array'],
            'tag_ids.*' => ['integer', 'exists:tags,id'],
        ]);

        $product = Product::findOrFail($id);

        $tagIds = array_values(array_unique(array_map('intval', $request->input('tag_ids', []))));

        $syncData = [];
        foreach ($tagIds as $tagId) {
            $syncData[$tagId] = ['source' => 'admin'];
        }

        $product->tags()->sync($syncData);
        $product->load('tags');

        return response()->json([
            'success' => true,
            'tags' => $product->tags->map(fn (Tag $tag) => [
                'id' => $tag->id,
                'name' => $tag->name,
                'category' => $tag->category,
            ]),
        ]);
    }

    public function bulkDelete(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:products,id',
        ]);

        $deletedCount = Product::whereIn('id', $request->ids)->delete();

        return response()->json([
            'success' => true,
            'message' => $deletedCount.' product(s) deleted successfully.',
            'deleted_count' => $deletedCount,
        ]);
    }

    public function bulkRemoveFromCommunity(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:products,id',
        ]);

        $updatedCount = Product::whereIn('id', $request->ids)->update(['is_community_uploaded' => false]);

        return response()->json([
            'success' => true,
            'message' => $updatedCount.' product(s) removed from community.',
            'updated_count' => $updatedCount,
        ]);
    }

    private function warnOnDuplicateTitle(Product $product): void
    {
        $duplicates = $this->products->duplicateTitleCount((string) $product->name, (int) $product->id);
        if ($duplicates > 0) {
            toastr()->warning(
                sprintf(
                    '%d other listing(s) already use the title "%s". Make it unique per seller, e.g. "%s by %s".',
                    $duplicates,
                    $product->name,
                    $product->name,
                    $product->user?->name ?? 'Designer name'
                ),
                ['title' => 'Duplicate title']
            );
        }
    }

    private function storeListing(Request $request): RedirectResponse
    {
        try {
            $validated = $this->validateListing($request, requireProductMedia: true);

            $mediaStorage = new ProductMediaStorage;
            $productMedia = $this->storeProductMedia($request, $mediaStorage, $validated);
            $storyMedia = $this->postService->storeStoryMedia($request, $validated);

            $product = Product::create([
                'name' => $validated['name'],
                'user_id' => Auth::id(),
                'category_id' => (int) $validated['category_id'],
                'meta_data' => json_encode($this->listingMetaFromValidated($validated)),
                'price' => $validated['price'],
                'fabrication_type' => Product::FABRICATION_PRE_FABRICATED,
                'is_active' => $request->has('is_active'),
                'is_community_uploaded' => $request->has('is_community_uploaded'),
            ]);

            $product->syncMediaCollection(Media::COLLECTION_PRODUCT, $productMedia);
            $this->postService->persistProductStory($product, $request, $validated, $storyMedia);

            toastr()->success('Product created successfully!');
            $this->warnOnDuplicateTitle($product);

            return redirect()->route('admin.products.index');
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        } catch (\Exception $e) {
            toastr()->error('Failed to create product: '.$e->getMessage(), ['title' => 'Error']);

            return back()->withInput();
        }
    }

    private function updateListing(Request $request, Product $product): RedirectResponse
    {
        try {
            $validated = $this->validateListing($request, requireProductMedia: false);
            $mediaStorage = new ProductMediaStorage;
            $product->loadMissing(['post.mediaItems', 'mediaItems']);

            if ($request->hasFile('product_media')) {
                $product->syncMediaCollection(
                    Media::COLLECTION_PRODUCT,
                    $this->storeProductMedia($request, $mediaStorage, $validated)
                );
            }

            $storyMedia = $this->postService->storeStoryMedia($request, $validated);

            $existingMeta = is_string($product->meta_data)
                ? (json_decode($product->meta_data, true) ?? [])
                : ($product->meta_data ?? []);

            $listingMeta = $this->listingMetaFromValidated($validated);
            $metaData = array_merge(is_array($existingMeta) ? $existingMeta : [], $listingMeta);
            $metaData['listing_format'] = 'appendable';
            $metaData['description'] = $listingMeta['description'];
            $metaData['custom_fields'] = $listingMeta['custom_fields'];

            $product->fill([
                'name' => $validated['name'],
                'category_id' => (int) $validated['category_id'],
                'meta_data' => json_encode($metaData),
                'price' => $validated['price'],
                'fabrication_type' => Product::FABRICATION_PRE_FABRICATED,
                'is_active' => $request->has('is_active'),
                'is_community_uploaded' => $request->has('is_community_uploaded'),
            ]);
            $product->save();

            $this->postService->persistProductStory($product, $request, $validated, $storyMedia);

            toastr()->success('Product updated successfully!');
            $this->warnOnDuplicateTitle($product);

            return redirect()->route('admin.products.show', $product->id);
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        } catch (\Exception $e) {
            toastr()->error('Failed to update product: '.$e->getMessage(), ['title' => 'Error']);

            return back()->withInput();
        }
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, array{url: string, type: string}>
     */
    private function storeProductMedia(Request $request, ProductMediaStorage $mediaStorage, array $validated): array
    {
        if (! $request->hasFile('product_media')) {
            return [];
        }

        $type = $validated['product_media_input'] ?? 'auto';

        return $mediaStorage->storeMany($request->file('product_media', []), $type);
    }

    private function applyProductMediaFileRules(array &$rules, Request $request, string $field, string $inputKey): void
    {
        $imageMimes = 'jpeg,png,jpg,gif,webp';
        $videoMimes = 'mp4,mov,quicktime,webm,avi';
        $input = $request->input($inputKey, 'image');

        // Match frontend pre-fabricated listing: 10MB for image and video.
        if ($input === 'video') {
            $rules[$field.'.*'] = ['file', 'mimes:'.$videoMimes, 'max:10240'];
        } else {
            $rules[$field.'.*'] = ['file', 'image', 'mimes:'.$imageMimes, 'max:10240'];
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function validateListing(Request $request, bool $requireProductMedia): array
    {
        $rules = [
            'listing_type' => ['required', 'in:jewellery,custom'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('status', 1)],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'min:0'],
            'custom_fields' => ['nullable', 'array', 'max:50'],
            'custom_fields.*.label' => ['nullable', 'string', 'max:120'],
            'custom_fields.*.value' => ['nullable', 'string', 'max:500'],
            'product_story' => ['nullable', 'string', 'max:5000'],
            'story_content_type' => ['nullable', 'string', Rule::in(StoryContentType::keys())],
            'product_media_input' => ['required', Rule::in(['image', 'video'])],
            'story_media_input' => ['nullable', Rule::in(['image', 'video'])],
            'story_media' => ['nullable', 'array'],
        ];

        $rules['product_media'] = $requireProductMedia
            ? ['required', 'array', 'min:1']
            : ['nullable', 'array'];

        $this->applyProductMediaFileRules($rules, $request, 'product_media', 'product_media_input');
        $this->applyProductMediaFileRules($rules, $request, 'story_media', 'story_media_input');

        $validated = $request->validate($rules);
        $validated['custom_fields'] = $this->normalizeCustomFields($validated['custom_fields'] ?? []);

        return $validated;
    }

    /**
     * @param  array<int, mixed>  $fields
     * @return list<array{label: string, value: string}>
     */
    private function normalizeCustomFields(array $fields): array
    {
        $normalized = [];

        foreach ($fields as $field) {
            if (! is_array($field)) {
                continue;
            }

            $label = trim((string) ($field['label'] ?? ''));
            $value = trim((string) ($field['value'] ?? ''));

            if ($label === '' || $value === '') {
                continue;
            }

            $normalized[] = [
                'label' => mb_substr($label, 0, 120),
                'value' => mb_substr($value, 0, 500),
            ];
        }

        return $normalized;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function listingMetaFromValidated(array $validated): array
    {
        return [
            'listing_format' => 'appendable',
            'description' => $validated['description'] ?? '',
            'custom_fields' => $validated['custom_fields'] ?? [],
        ];
    }
}
