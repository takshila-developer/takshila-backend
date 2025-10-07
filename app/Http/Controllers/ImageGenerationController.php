<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Models\GeneratedImage;
use App\Models\Product;
use Illuminate\Support\Facades\Mail;
use App\Mail\OrderMail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use App\Services\S3StorageService;


class ImageGenerationController extends Controller
{
    public function generateImage(Request $request)
    {
        try {
            // Decode the JSON request content into an array
            $data = json_decode($request->getContent(), true);

            // Design the prompt
            $prompt = $this->designPrompt($data);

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
            Log::error('Image generation failed: ' . $e->getMessage(), ['trace' => $e->getTrace()]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }



    /**
     * Construct the prompt from request data.
     */
    private function designPrompt(array $data): string
    {
        // $prompt = 'Create a beautifully designed ring';
        // Map quality values to display names
        $qualityMap = [
            'moissanites' => 'Moissanites',
            'lab_diamond_premium' => 'Lab Diamond (Premium)',
            'lab_diamond_excellent' => 'Lab Diamond (Excellent)'
        ];

        $qualityDisplay = $qualityMap[$data['quality']] ?? 'Moissanites';

        $prompt = "Create an image of a ring with physical attributes and design elements provided below:\n\n" .
            "Gold Type: " . ucfirst($data['goldType']) . " " . $data['goldKarat'] . "\n" .
            "Diamond Shape: " . $data['diamondShape'] . "\n" .
            "Quality: " . $qualityDisplay . "\n" .
            "Center Stone Carat: " . $data['centerStoneCarat'] . " carats\n\n" .
            "Design Details:\n\n" .
            (!empty($data['ringDesign']) ? $data['ringDesign'] . "\n\n" : '') .
            "Generate an image of a ring with these design and physical attributes. Keep the copyright free, " .
            "and generate the image with a soft and subtle background, using beige tones. Emphasize the ring in the center of the image, " .
            "with a top-left perspective showcasing the center stone and some details of the band.";

        Log::info($prompt);
        // Define keys to exclude from the prompt
        $excludeKeys = ['ringSize', 'goldKarat', 'centerStoneCarat', 'totalCaratWeight', 'goldType', 'diamondShape', 'quality'];

        // foreach ($data as $key => $value) {
        //     if (!empty($value) && !in_array($key, $excludeKeys)) {
        //         if ($key === 'customPrompt') {
        //             $prompt .= "\n" . $value; // Add custom prompt directly
        //         } else {
        //             $prompt .= "\n- " . ucfirst(str_replace('_', ' ', $key)) . ": $value."; // Format other keys
        //         }
        //     }
        // }

        // Adjust phrasing to meet guidelines
        // $prompt .= "\nThe ring should have an elegant and intricate design.";

        // Add explicit instruction to avoid text and measurement lines
        // $prompt .= "\nEnsure the image does not contain text, annotations, or measurement lines.";

        return $prompt;
    }




    /**
     * Generate the image using the OpenAI API and save the result in the database.
     */
    private function generateImageAndSave(array $data, $meta_data): array
    {
        $apiKey = env('OPENAI_API_KEY');
        $apiUrl = "https://api.openai.com/v1/images/generations";

        // Send POST request to OpenAI API
        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'Authorization' => "Bearer {$apiKey}",
        ])->post($apiUrl, [
                    'model' => 'dall-e-3',
                    'prompt' => $data['prompt'],
                    'size' => '1024x1024',
                    'quality' => 'hd',
                    'n' => 1,
                ]);

        $data = json_decode($response, true);


        if (isset($data['data'][0]['url'])) {
            $imageUrl = $data['data'][0]['url'];
        }


        // Handle unsuccessful responses
        if ($response->failed()) {
            $errorMessage = $response->json('error.message', 'Unknown error');
            throw new \Exception("OpenAI API error: {$errorMessage}");
        }

        // Parse the response data
        if (!$imageUrl) {
            throw new \Exception('Failed to retrieve image URL from the API response.');
        }

        // Fetch the image content
        $imageContent = Http::get($imageUrl)->body();

        // Use S3 storage service with fallback
        $s3Service = new S3StorageService();
        $fileName = 'designs/generated/generated_' . uniqid() . '.png';

        $storageResult = $s3Service->storeFile($fileName, $imageContent, 'public');

        if (!$storageResult['success']) {
            Log::error('Failed to store generated image', [
                'error' => $storageResult['error'],
                'storage_type' => $storageResult['storage_type'] ?? 'unknown'
            ]);
            throw new \Exception('Failed to store generated image: ' . $storageResult['error']);
        }

        $images = [
            'image_1' => $storageResult['path'], // Store the path returned by storage service
        ];

        $item = Product::create([
            'name' => 'N/A',
            'user_id' => Auth::id(),
            'meta_data' => json_encode($meta_data), // Only store description
            'images' => json_encode($images),
            'price' => $meta_data['price'],
            'is_community_uploaded' => false,
        ]);

        return [
            'image_path' => $storageResult['url'],
            'item_id' => $item->id,
            'storage_type' => $storageResult['storage_type']
        ];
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
