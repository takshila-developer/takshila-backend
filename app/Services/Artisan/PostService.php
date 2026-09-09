<?php

namespace App\Services\Artisan;

use App\Models\Media;
use App\Models\Post;
use App\Models\Product;
use App\Support\StoryContentType;
use App\Services\ImageUrlService;
use App\Services\ProductMediaStorage;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PostService
{
    public function __construct(
        private readonly ProductMediaStorage $mediaStorage = new ProductMediaStorage,
    ) {}

    /**
     * Store product story on the post (feed) or in product meta_data.
     *
     * @param  array<string, mixed>  $validated
     */
    public function persistProductStory(Product $product, Request $request, array $validated, array $newStoryMedia): void
    {
        $publishToFeed = $this->publishToFeed($request);
        $story = trim((string) ($validated['product_story'] ?? ''));
        $contentType = StoryContentType::normalize(
            $validated['story_content_type'] ?? $validated['content_type'] ?? null
        );

        $meta = is_string($product->meta_data)
            ? (json_decode($product->meta_data, true) ?? [])
            : (is_array($product->meta_data) ? $product->meta_data : []);

        $deleteStoryMediaIds = array_values(array_filter(array_map(
            'intval',
            (array) ($validated['delete_story_media_ids'] ?? $request->input('delete_story_media_ids', []))
        )));
        $deleteStoryImages = array_values(array_filter(array_map(
            'strval',
            (array) ($validated['delete_story_images'] ?? $request->input('delete_story_images', []))
        )));

        $product->loadMissing('post.mediaItems');
        if ($product->post) {
            if ($deleteStoryMediaIds !== []) {
                $product->post->deleteMediaByIds(Media::COLLECTION_CONTENT, $deleteStoryMediaIds);
            }
            if ($deleteStoryImages !== []) {
                $product->post->deleteMediaByFileNames(Media::COLLECTION_CONTENT, $deleteStoryImages);
            }
            $product->unsetRelation('post');
            $product->load('post.mediaItems');
        }

        $existingMetaMedia = is_array($meta['story_media'] ?? null) ? $meta['story_media'] : [];
        if ($deleteStoryImages !== [] && $existingMetaMedia !== []) {
            $existingMetaMedia = array_values(array_filter(
                $existingMetaMedia,
                function ($entry) use ($deleteStoryImages) {
                    $path = ProductMediaStorage::entryUrl($entry);
                    foreach ($deleteStoryImages as $fileName) {
                        if ($fileName !== '' && str_contains($path, $fileName)) {
                            return false;
                        }
                    }

                    return true;
                }
            ));
        }

        $existingStoryMedia = $this->existingStoryMediaFromPost($product);
        if ($existingStoryMedia === []) {
            $existingStoryMedia = $existingMetaMedia;
        }

        // Append new uploads onto remaining media (do not wipe gallery on add).
        if ($newStoryMedia !== []) {
            $storyMedia = array_values(array_merge(
                array_values($existingStoryMedia),
                array_values($newStoryMedia)
            ));
        } else {
            $storyMedia = array_values($existingStoryMedia);
        }

        if ($story !== '') {
            $meta['story'] = $story;
        } else {
            unset($meta['story']);
        }

        if ($story !== '' || $storyMedia !== []) {
            $meta['content_type'] = $contentType;
        } else {
            unset($meta['content_type']);
        }

        if ($storyMedia !== []) {
            $meta['story_media'] = $storyMedia;
            $input = $validated['story_media_input'] ?? $validated['content_media_input'] ?? null;
            if ($input) {
                $meta['story_media_input'] = $input;
            }
        } else {
            unset($meta['story_media'], $meta['story_media_input']);
        }

        if ($publishToFeed) {
            if (! $this->hasStoryContent($story, $storyMedia)) {
                Post::unpublishForProduct($product);
            } else {
                Post::syncFromProduct($product, [
                    'caption' => $story !== '' ? $story : null,
                    'content_media' => $storyMedia,
                    'content_type' => $contentType,
                ]);
            }
        } else {
            Post::unpublishForProduct($product);
        }

        $product->meta_data = json_encode($meta);
        $product->save();
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function storeStandalone(Request $request, array $validated): Post
    {
        $contentMedia = $this->storeStoryMedia($request, $validated);
        $isPublished = (bool) ($validated['is_published'] ?? $request->boolean('is_published', true));

        if ($isPublished && $contentMedia === []) {
            throw ValidationException::withMessages([
                'story_media' => ['Media is required to publish a feed post.'],
            ]);
        }

        $contentType = filled($validated['content_type'] ?? null)
            ? $validated['content_type']
            : ($validated['content_media_input'] ?? null);

        $post = Post::create([
            'user_id' => $request->user()->id,
            'product_id' => null,
            'category_id' => $validated['category_id'] ?? null,
            'source' => Post::SOURCE_STANDALONE,
            'title' => $validated['title'],
            'caption' => $validated['caption'] ?? null,
            'content_type' => $contentType,
            'is_published' => $isPublished,
            'is_active' => true,
        ]);

        if ($contentMedia !== []) {
            $post->syncMediaCollection(Media::COLLECTION_CONTENT, $contentMedia);
        }

        return $post;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function updateStandalone(Post $post, Request $request, array $validated): Post
    {
        if ($post->source !== Post::SOURCE_STANDALONE || $post->product_id !== null) {
            throw ValidationException::withMessages([
                'id' => ['Product-linked posts are managed from the product form.'],
            ]);
        }

        $contentMedia = $post->getLegacyMediaMap(Media::COLLECTION_CONTENT);

        if ($request->hasFile('story_media') || $request->hasFile('content_media')) {
            $contentMedia = $this->storeStoryMedia($request, $validated);
        }

        $post->fill([
            'title' => $validated['title'],
            'caption' => $validated['caption'] ?? null,
            'content_type' => filled($validated['content_type'] ?? null)
                ? $validated['content_type']
                : ($validated['content_media_input'] ?? $post->content_type),
            'category_id' => $validated['category_id'] ?? $post->category_id,
            'is_published' => array_key_exists('is_published', $validated)
                ? (bool) $validated['is_published']
                : $request->boolean('is_published', $post->is_published),
        ]);
        $post->save();

        if ($request->hasFile('story_media') || $request->hasFile('content_media')) {
            $post->syncMediaCollection(Media::COLLECTION_CONTENT, $contentMedia);
        }

        return $post;
    }

    /**
     * @deprecated Use persistProductStory()
     *
     * @param  array<string, mixed>  $validated
     */
    public function syncForProduct(Product $product, Request $request, array $validated, array $contentMedia): ?Post
    {
        $this->persistProductStory($product, $request, $validated, $contentMedia);

        return $product->fresh('post')?->post;
    }

    public function assertProductPostMediaOnCreate(Request $request, array $contentMedia): void
    {
        // Story is always optional.
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{content_type: ?string, content_media: array<string, mixed>, caption?: ?string}
     */
    public function feedContentPayload(array $validated, array $contentMedia): array
    {
        return [
            'caption' => filled($validated['product_story'] ?? null) ? $validated['product_story'] : null,
            'content_type' => null,
            'content_media' => $contentMedia,
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, array{url: string, type: string}>
     */
    public function storeStoryMedia(Request $request, array $validated): array
    {
        $files = $request->file('story_media', $request->file('content_media', []));

        if ($files === [] || $files === null) {
            return [];
        }

        $type = $validated['story_media_input'] ?? $validated['content_media_input'] ?? 'auto';

        return $this->mediaStorage->storeManyWithPrefix(
            is_array($files) ? $files : [$files],
            $type === 'auto' ? null : $type,
            'content'
        );
    }

    /** @alias storeStoryMedia */
    public function storeContentMedia(Request $request, array $validated): array
    {
        return $this->storeStoryMedia($request, $validated);
    }

    /**
     * @return array{product_story: string, story_media: list<string>, story_media_input: string, publish_to_feed: bool}
     */
    public static function storyFieldsForForm(Product $product): array
    {
        $product->loadMissing(['post.mediaItems']);

        $meta = is_string($product->meta_data)
            ? (json_decode($product->meta_data, true) ?? [])
            : ($product->meta_data ?? []);

        $post = $product->post;
        $publishToFeed = (bool) ($post?->is_published);

        $contentType = StoryContentType::normalize(
            $post?->content_type ?? $meta['content_type'] ?? null
        );

        if ($publishToFeed && $post) {
            $raw = $post->getLegacyMediaMap(Media::COLLECTION_CONTENT);
            $entries = ProductMediaStorage::entriesForApi($raw);

            return [
                'product_story' => (string) ($post->caption ?? ''),
                'story_content_type' => $contentType,
                'story_content_type_label' => StoryContentType::label($contentType),
                'story_media' => array_column($entries, 'url'),
                'story_media_input' => $entries[0]['type'] ?? 'image',
                'publish_to_feed' => true,
            ];
        }

        $raw = is_array($meta['story_media'] ?? null) ? $meta['story_media'] : [];
        $entries = ProductMediaStorage::entriesForApi($raw);

        return [
            'product_story' => (string) ($meta['story'] ?? ''),
            'story_content_type' => $contentType,
            'story_content_type_label' => StoryContentType::label($contentType),
            'story_media' => array_column($entries, 'url'),
            'story_media_input' => (string) ($meta['story_media_input'] ?? $entries[0]['type'] ?? 'image'),
            'publish_to_feed' => false,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function postPayload(Post $post): array
    {
        $imageUrlService = new ImageUrlService;
        $post->loadMissing(['mediaItems', 'product.mediaItems', 'category']);

        $entries = ProductMediaStorage::entriesForApi(
            $post->getLegacyMediaMap(Media::COLLECTION_CONTENT)
        );
        $thumbnail = $entries[0]['url'] ?? null;
        if ($thumbnail === null && $post->product) {
            $thumbnail = $imageUrlService->getProductImageUrl($post->product);
        }

        return [
            'id' => $post->id,
            'source' => $post->source,
            'product_id' => $post->product_id,
            'title' => $post->title,
            'caption' => $post->caption,
            'product_story' => $post->caption,
            'name' => $post->title,
            'content_type' => $post->content_type,
            'content_media' => array_column($entries, 'url'),
            'content_media_entries' => $entries,
            'content_media_input' => $entries[0]['type'] ?? 'image',
            'image' => $thumbnail,
            'category_id' => $post->category_id,
            'is_published' => $post->is_published,
            'is_draft' => ! $post->is_published,
            'is_active' => $post->is_active,
            'likes_count' => $post->getLikesCount(),
            'comments_count' => $post->getCommentsCount(),
            'ratings_count' => $post->getRatingsCount(),
            'average_rating' => $post->getAverageRating(),
            'created_at' => $post->created_at?->format('Y-m-d H:i:s'),
            'product' => $post->product ? [
                'id' => $post->product->id,
                'name' => $post->product->name,
            ] : null,
        ];
    }

    public function applyPostMediaFileRules(array &$rules, Request $request, bool $requireFiles = false): void
    {
        $this->applyStoryMediaFileRules($rules, $request, 'story_media', 'story_media_input', $requireFiles);
    }

    public function applyStoryMediaFileRules(
        array &$rules,
        Request $request,
        string $field = 'story_media',
        string $inputKey = 'story_media_input',
        bool $requireFiles = false,
        int $maxKilobytes = 102400,
    ): void {
        $imageMimes = 'jpeg,png,jpg,gif,webp';
        $videoMimes = 'mp4,mov,quicktime,webm,avi';
        $input = $request->input($inputKey, $request->input('content_media_input', 'auto'));
        $imageMax = min($maxKilobytes, 10240);

        $rules[$field] = $requireFiles
            ? ['required', 'array', 'min:1']
            : ['nullable', 'array'];

        if ($input === 'video') {
            $rules[$field.'.*'] = ['file', 'mimes:'.$videoMimes, 'max:'.$maxKilobytes];
        } elseif ($input === 'image') {
            $rules[$field.'.*'] = ['file', 'image', 'mimes:'.$imageMimes, 'max:'.$imageMax];
        } else {
            $rules[$field.'.*'] = ['file', 'mimes:'.$imageMimes.','.$videoMimes, 'max:'.$maxKilobytes];
        }
    }

    /**
     * Profile feed is tied to "Publish to community" (is_community_uploaded).
     */
    private function publishToFeed(Request $request): bool
    {
        if ($request->boolean('is_community_uploaded', false)) {
            return true;
        }

        return $request->boolean('publish_to_feed', $request->boolean('create_post', false));
    }

    /**
     * @return array<string, mixed>
     */
    private function existingStoryMediaFromPost(Product $product): array
    {
        $product->loadMissing('post.mediaItems');
        if (! $product->post) {
            return [];
        }

        return $product->post->getLegacyMediaMap(Media::COLLECTION_CONTENT);
    }

    /**
     * @param  array<string, mixed>  $storyMedia
     */
    private function hasStoryContent(string $story, array $storyMedia): bool
    {
        return $story !== '' || $storyMedia !== [];
    }
}
