<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Models\GeneratedImage;
use App\Models\Product;
use App\Models\Tag;
use Illuminate\Support\Facades\Mail;
use App\Mail\OrderMail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use App\Services\S3StorageService;
use Illuminate\Support\Str;


class ImageGenerationController extends Controller
{
    private function buildAutoTagsFromAttributes(array $metaData): array
    {
        $tags = [];

        $metalType = strtolower((string)($metaData['metalType'] ?? ''));
        if ($metalType === 'gold') {
            $tags[] = ['name' => 'Gold', 'category' => 'Metal'];
            $goldType = strtolower((string)($metaData['goldType'] ?? ''));
            if (in_array($goldType, ['rose', 'yellow', 'white'], true)) {
                $tags[] = ['name' => ucfirst($goldType) . ' Gold', 'category' => 'Gold Type'];
            }

            $goldKarat = (string)($metaData['goldKarat'] ?? '');
            if (!empty($goldKarat)) {
                $tags[] = ['name' => $goldKarat, 'category' => 'Gold Karat'];
            }
        }

        if ($metalType === 'silver') {
            $tags[] = ['name' => 'Silver', 'category' => 'Metal'];
        }

        $stoneType = strtolower((string)($metaData['stoneType'] ?? ''));
        if (in_array($stoneType, ['diamond', 'moissanite'], true)) {
            $tags[] = ['name' => ucfirst($stoneType), 'category' => 'Stone'];
        }

        $diamondShape = trim((string)($metaData['diamondShape'] ?? ''));
        if (!empty($diamondShape)) {
            $tags[] = ['name' => $diamondShape, 'category' => 'Shape'];
        }

        return $tags;
    }

    private function assignAiTagsToProduct(Product $product, array $metaData): void
    {
        $tagDefs = $this->buildAutoTagsFromAttributes($metaData);
        if (empty($tagDefs)) {
            return;
        }

        $syncData = [];
        foreach ($tagDefs as $def) {
            $name = trim((string)($def['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $slug = Str::slug($name);
            if ($slug === '') {
                continue;
            }

            $tag = Tag::firstOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'slug' => $slug,
                    'category' => $def['category'] ?? null,
                    'is_active' => true,
                ]
            );

            $syncData[$tag->id] = ['source' => 'ai'];
        }

        if (!empty($syncData)) {
            $product->tags()->syncWithoutDetaching($syncData);
        }
    }

    public function generateImage(Request $request)
    {
        try {
            // Decode the JSON request content into an array
            $data = json_decode($request->getContent(), true);

            // Validate required fields
            if (empty($data)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid request data. Please try again.',
                ], 400);
            }

            // Check for required fields
            $requiredFields = ['metalType', 'stoneType', 'diamondShape', 'centerStoneCarat', 'totalCaratWeight'];
            $missingFields = [];

            foreach ($requiredFields as $field) {
                if (!isset($data[$field]) || $data[$field] === '' || $data[$field] === null) {
                    $missingFields[] = $field;
                }
            }

            // Conditional validation based on metalType
            if (isset($data['metalType']) && $data['metalType'] === 'gold') {
                if (!isset($data['goldType']) || $data['goldType'] === '' || $data['goldType'] === null) {
                    $missingFields[] = 'goldType';
                }
                if (!isset($data['goldKarat']) || $data['goldKarat'] === '' || $data['goldKarat'] === null) {
                    $missingFields[] = 'goldKarat';
                }
            }

            // Conditional validation based on stoneType
            if (isset($data['stoneType']) && $data['stoneType'] === 'diamond') {
                if (!isset($data['quality']) || $data['quality'] === '' || $data['quality'] === null) {
                    $missingFields[] = 'quality';
                }
            }

            if (!empty($missingFields)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Missing required fields: ' . implode(', ', $missingFields),
                ], 400);
            }

            // Design the prompt
            try {
                $prompt = $this->designPrompt($data);
            } catch (\Exception $e) {
                Log::error('Failed to design prompt', ['error' => $e->getMessage(), 'data' => $data]);
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to create prompt: ' . $e->getMessage(),
                ], 400);
            }

            if (empty($prompt)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Prompt is required.',
                ], 400);
            }

            // Append the prompt to the data array
            $data['prompt'] = $prompt;

            // Generate image and save data
            $result = $this->generateImageAndSave($data, $data);

            return response()->json([
                'success' => true,
                'message' => 'Image generated and saved successfully.',
                'image_path' => $result['image_path'],
                'item_id' => $result['item_id'],
                'prompt' => $prompt,
            ]);
        } catch (\Exception $e) {
            Log::error('Image generation failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);

            // Provide user-friendly error message (hide technical details)
            $errorMessage = $e->getMessage();

            // Hide technical error messages and replace with user-friendly ones
            if (
                empty($errorMessage) ||
                strpos($errorMessage, 'SQLSTATE') !== false ||
                strpos($errorMessage, 'cURL error') !== false ||
                strpos($errorMessage, 'Operation timed out') !== false ||
                strpos($errorMessage, 'Connection') !== false ||
                strpos($errorMessage, 'OpenAI API') !== false
            ) {

                // Check if it's already a user-friendly message
                if (
                    strpos($errorMessage, 'Please try') !== false ||
                    strpos($errorMessage, 'Unable to') !== false ||
                    strpos($errorMessage, 'Image generation') !== false
                ) {
                    // Keep the user-friendly message
                } else {
                    $errorMessage = 'An error occurred while generating the image. Please try again.';
                }
            }

            return response()->json([
                'success' => false,
                'message' => $errorMessage,
            ], 500);
        }
    }



    /**
     * Construct the prompt from request data.
     */
    private function designPrompt(array $data): string
    {
        try {
            // Map quality values to display names
            $qualityMap = [
                'moissanites' => 'Moissanites',
                'lab_diamond_premium' => 'Lab Diamond (Premium)',
                'lab_diamond_excellent' => 'Lab Diamond (Excellent)',
                'good' => 'Good',
                'premium' => 'Premium',
                'excellent' => 'Excellent'
            ];

            // Build prompt with safe access to array keys
            $metalType = ucfirst($data['metalType'] ?? 'gold');
            $goldType = ucfirst($data['goldType'] ?? 'rose');
            $goldKarat = $data['goldKarat'] ?? '14K';
            $stoneType = ucfirst($data['stoneType'] ?? 'diamond');
            $diamondShape = $data['diamondShape'] ?? 'Round';
            $centerStoneCarat = $data['centerStoneCarat'] ?? '1';
            $ringDesign = !empty($data['ringDesign']) ? $data['ringDesign'] : '';

            // Build metal description based on metal type
            $metalDescription = strtolower($metalType) === 'gold'
                ? $goldType . ' ' . $goldKarat . ' Gold'
                : 'Sterling Silver';

            // Build quality description (only if provided - for diamonds)
            $qualityLine = '';
            if (!empty($data['quality'])) {
                $qualityDisplay = $qualityMap[$data['quality']] ?? ucfirst($data['quality']);
                $qualityLine = "Quality: " . $qualityDisplay . "\n";
            }

            $prompt = "Create an image of a ring with physical attributes and design elements provided below:\n\n" .
                "Metal: " . $metalDescription . "\n" .
                "Stone Type: " . $stoneType . "\n" .
                "Stone Shape: " . $diamondShape . "\n" .
                $qualityLine .
                "Center Stone Carat: " . $centerStoneCarat . " carats\n\n" .
                "Design Details:\n\n" .
                (!empty($ringDesign) ? $ringDesign . "\n\n" : '') .
                "Generate an image of a ring with these design and physical attributes. Keep the copyright free, " .
                "and generate the image with a soft and subtle background, using beige tones. Emphasize the ring in the center of the image, " .
                "with a top-left perspective showcasing the center stone and some details of the band.";

            return $prompt;
        } catch (\Exception $e) {
            Log::error('Failed to design prompt', [
                'error' => $e->getMessage(),
                'data_keys' => array_keys($data)
            ]);
            throw new \Exception('Failed to create design prompt: ' . $e->getMessage());
        }
    }




    /**
     * Generate the image using the OpenAI API and save the result in the database.
     */
    private function generateImageAndSave(array $data, $meta_data): array
    {
        try {
            $apiKey = env('OPENAI_API_KEY');

            if (empty($apiKey)) {
                throw new \Exception('OpenAI API key is not configured. Please contact support.');
            }

            $apiUrl = "https://api.openai.com/v1/images/generations";

            // Retry logic for OpenAI API call (up to 3 attempts)
            $maxRetries = 3;
            $imageUrl = null;
            $lastException = null;

            for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
                try {
                    $response = Http::timeout(90)->withHeaders([
                        'Content-Type' => 'application/json',
                        'Authorization' => "Bearer {$apiKey}",
                    ])->post($apiUrl, [
                                'model' => 'dall-e-3',
                                'prompt' => $data['prompt'],
                                'size' => '1024x1024',
                                'style' => 'natural',
                                'quality' => 'hd',
                                'n' => 1,
                            ]);

                    // Handle unsuccessful responses
                    if ($response->failed()) {
                        $errorData = $response->json();
                        $technicalError = $errorData['error']['message'] ?? $errorData['error']['code'] ?? 'Unknown error from OpenAI API';

                        // If this is the last attempt, throw user-friendly error
                        if ($attempt === $maxRetries) {
                            throw new \Exception("Image generation service is currently unavailable. Please try again in a few moments.");
                        }

                        // Wait before retrying (exponential backoff: 2s, 4s)
                        sleep(min(2 * $attempt, 5));
                        continue;
                    }

                    $responseData = $response->json();

                    // Parse the response data
                    if (!isset($responseData['data'][0]['url'])) {
                        // If this is the last attempt, throw user-friendly error
                        if ($attempt === $maxRetries) {
                            throw new \Exception("Failed to generate image. Please try again.");
                        }

                        // Wait before retrying
                        sleep(min(2 * $attempt, 5));
                        continue;
                    }

                    $imageUrl = $responseData['data'][0]['url'];
                    break; // Success, exit retry loop

                } catch (\Illuminate\Http\Client\ConnectionException $e) {
                    $lastException = $e;

                    // If this is the last attempt, throw user-friendly error
                    if ($attempt === $maxRetries) {
                        throw new \Exception("Unable to connect to image generation service. Please check your internet connection and try again.");
                    }

                    // Wait before retrying (exponential backoff)
                    sleep(min(2 * $attempt, 5));
                    continue;

                } catch (\Exception $e) {
                    $lastException = $e;

                    // If error message contains user-friendly message (from our custom exceptions), handle it
                    if (
                        strpos($e->getMessage(), 'Image generation service') !== false ||
                        strpos($e->getMessage(), 'Unable to connect') !== false ||
                        strpos($e->getMessage(), 'Failed to generate') !== false
                    ) {

                        // If this is the last attempt, throw the user-friendly error
                        if ($attempt === $maxRetries) {
                            throw $e;
                        }

                        // Wait before retrying
                        sleep(min(2 * $attempt, 5));
                        continue;
                    }

                    // For other exceptions (timeout, cURL errors, etc.)
                    // If this is the last attempt, throw user-friendly error
                    if ($attempt === $maxRetries) {
                        // Check if it's a timeout error
                        if (strpos($e->getMessage(), 'timeout') !== false || strpos($e->getMessage(), 'timed out') !== false || strpos($e->getMessage(), 'cURL error 28') !== false) {
                            throw new \Exception("Image generation is taking longer than expected. Please try again.");
                        }
                        throw new \Exception("Unable to generate image at this time. Please try again later.");
                    }

                    // Wait before retrying (exponential backoff)
                    sleep(min(2 * $attempt, 5));
                    continue;
                }
            }

            // If we exhausted all retries and still don't have an image URL
            if (empty($imageUrl)) {
                Log::error('Failed to generate image after all retries', [
                    'attempts' => $maxRetries,
                    'last_error' => $lastException ? $lastException->getMessage() : 'Unknown error'
                ]);
                throw new \Exception("Unable to generate image after multiple attempts. Please try again in a few moments.");
            }

            // Fetch the image content with retry logic
            $imageContent = null;
            $maxDownloadRetries = 3;

            for ($attempt = 1; $attempt <= $maxDownloadRetries; $attempt++) {
                try {
                    $imageContent = Http::timeout(60)->get($imageUrl)->body();

                    if (empty($imageContent)) {
                        throw new \Exception('Empty image content received');
                    }

                    break; // Success, exit retry loop

                } catch (\Exception $e) {
                    // If this is the last attempt, throw user-friendly error
                    if ($attempt === $maxDownloadRetries) {
                        // Check if it's a timeout error
                        if (strpos($e->getMessage(), 'timeout') !== false || strpos($e->getMessage(), 'timed out') !== false || strpos($e->getMessage(), 'cURL error 28') !== false) {
                            throw new \Exception("Image download is taking longer than expected. Please try generating again.");
                        }
                        throw new \Exception("Failed to retrieve the generated image. Please try again.");
                    }

                    // Wait before retrying
                    sleep(min(2 * $attempt, 5));
                }
            }

            if (empty($imageContent)) {
                Log::error('Failed to download image after all retries', [
                    'attempts' => $maxDownloadRetries
                ]);
                throw new \Exception("Unable to download the generated image. Please try generating again.");
            }

            // Use S3 storage service with fallback
            try {
                $s3Service = new S3StorageService();
                $fileName = 'designs/generated/generated_' . uniqid() . '.png';

                $storageResult = $s3Service->storeFile($fileName, $imageContent, 'public');

                if (!$storageResult['success']) {
                    Log::error('Failed to store generated image', [
                        'error' => $storageResult['error'] ?? 'Unknown error',
                        'storage_type' => $storageResult['storage_type'] ?? 'unknown'
                    ]);
                    throw new \Exception('Failed to save generated image: ' . ($storageResult['error'] ?? 'Storage service error'));
                }
            } catch (\Exception $e) {
                // Re-throw if it's already our custom exception
                if (strpos($e->getMessage(), 'Failed to save') !== false) {
                    throw $e;
                }
                Log::error('Storage exception', ['error' => $e->getMessage()]);
                throw new \Exception('Failed to save generated image. Please try again.');
            }

            $images = [
                'image_1' => $storageResult['url'], // Store full URL (S3 or local) including base path
            ];

            try {
                $item = Product::create([
                    'name' => 'N/A',
                    'user_id' => Auth::id(),
                    'meta_data' => json_encode($meta_data), // Only store description
                    'images' => json_encode($images),
                    'price' => $meta_data['price'] ?? 0,
                    'is_community_uploaded' => false,
                ]);

                try {
                    $this->assignAiTagsToProduct($item, (array) $meta_data);
                } catch (\Exception $e) {
                    Log::error('Failed to auto-assign AI tags to generated product', [
                        'product_id' => $item->id,
                        'user_id' => Auth::id(),
                        'error' => $e->getMessage(),
                    ]);
                }

                return [
                    'image_path' => $storageResult['url'],
                    'item_id' => $item->id,
                    'storage_type' => $storageResult['storage_type']
                ];
            } catch (\Exception $e) {
                Log::error('Failed to save product to database', ['error' => $e->getMessage()]);
                throw new \Exception('Failed to save product information. Please try again.');
            }

        } catch (\Exception $e) {
            // Log and re-throw to be caught by the main try-catch
            Log::error('Image generation failed in generateImageAndSave', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }




    public function sendEmail(Request $request)
    {
        // Validate the request
        $request->validate([
            'email' => 'required|email',
            'goldType' => 'required|string',
            'goldKarat' => 'required|string',
            'ringSize' => 'required|string',
            'diamondShape' => 'required|string',
            'generatedImageUrl' => 'required|string',
            'quality' => 'required|string',
            'centerStoneCarat' => 'nullable|string',
            'totalCaratWeight' => 'nullable|string',
            'ringDesign' => 'nullable|string',
        ]);

        try {
            // Extract order from the request
            $email = $request->input('email');
            $order = $request->except(['email']);

            // Prepare email details
            // Mail::send('emails.order', ['order' => $order], function ($message) use ($email) {
            //     $message->to($email)
            //         ->subject('Your Ring Design Details');
            // });

            $mail = Mail::to('hasnat.kbsolutions@gmail.com')->cc($email)->send(new OrderMail($order, 'design'));


            return response()->json(['success' => true, 'message' => 'Email sent successfully!']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
