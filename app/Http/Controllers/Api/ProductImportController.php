<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ProductImport\StudioProductImporter;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Bulk jewellery import (scripts/jewellery-import). Guarded by the product.import middleware;
 * products belong to the user named by `email`, who does not need to be an artisan.
 */
class ProductImportController extends Controller
{
    public function __construct(private readonly StudioProductImporter $importer) {}

    public function user(Request $request): JsonResponse
    {
        try {
            $user = $this->importUser($request);

            return response()->json([
                'success' => true,
                'data' => ['user' => $this->userPayload($user)],
            ]);
        } catch (ValidationException $e) {
            return $this->validationFailed($e);
        } catch (HttpResponseException $e) {
            return $e->getResponse();
        }
    }

    public function storeJewellery(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'email' => ['required', 'email'],
                'name' => ['required', 'string', 'max:255'],
                'description' => ['required', 'string', 'max:5000'],
                'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('status', 1)],
                'metalType' => ['required', 'string', 'in:gold,silver,platinum'],
                'stoneType' => ['required', 'string', 'in:diamond,moissanite,sapphire,none'],
                'goldKarat' => ['nullable', 'required_if:metalType,gold', 'string', 'in:10K,14K,18K'],
                'goldType' => ['nullable', 'required_if:metalType,gold', 'string', 'in:rose,yellow,white'],
                'quality' => ['nullable', 'required_if:stoneType,diamond,sapphire', 'string', 'in:good,premium,excellent'],
                'centerStoneCarat' => ['nullable', 'numeric', 'min:0', 'max:10'],
                'ringSize' => ['nullable', 'required_without:weight', 'numeric', 'min:3', 'max:13.5'],
                'weight' => ['nullable', 'required_without:ringSize', 'numeric', 'gt:0'],
                'lengthInches' => ['nullable', 'numeric', 'gt:0'],
                'tag_ids' => ['nullable', 'array', 'max:20'],
                'tag_ids.*' => ['integer', 'exists:tags,id'],
                'product_media' => ['required', 'array', 'min:1', 'max:10'],
                'product_media.*' => ['file', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:10240'],
            ]);

            if ($validated['metalType'] === 'platinum' && ! in_array($validated['stoneType'], ['diamond', 'none'], true)) {
                throw ValidationException::withMessages([
                    'stoneType' => ['Platinum is only available with diamond or with no stone.'],
                ]);
            }

            $user = $this->importUser($request);
            $product = $this->importer->create(
                $user,
                $validated,
                $request->file('product_media', []),
                array_values(array_unique(array_map('intval', $validated['tag_ids'] ?? []))),
            );

            return response()->json([
                'success' => true,
                'message' => 'Product imported.',
                'data' => [
                    'product' => [
                        'id' => $product->id,
                        'name' => $product->name,
                        'slug' => $product->slug,
                        'price' => (float) $product->price,
                        'fabrication_type' => $product->fabrication_type,
                        'user_id' => $product->user_id,
                    ],
                ],
            ], 201);
        } catch (ValidationException $e) {
            return $this->validationFailed($e);
        } catch (HttpResponseException $e) {
            return $e->getResponse();
        } catch (\Exception $e) {
            Log::error('Bulk product import failed', ['error' => $e->getMessage(), 'email' => $request->input('email')]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to import product: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * @throws ValidationException
     * @throws HttpResponseException
     */
    private function importUser(Request $request): User
    {
        $email = $request->validate(['email' => ['required', 'email']])['email'];
        $user = User::where('email', $email)->first();

        if (! $user) {
            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => "No user found with email {$email}.",
            ], 404));
        }
        if (! $user->active) {
            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => "The account {$email} is deactivated.",
            ], 403));
        }

        return $user;
    }

    /**
     * @return array{id: int, name: ?string, email: string}
     */
    private function userPayload(User $user): array
    {
        return ['id' => $user->id, 'name' => $user->name, 'email' => $user->email];
    }

    private function validationFailed(ValidationException $e): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Validation failed',
            'errors' => $e->errors(),
        ], 422);
    }
}
