<?php

namespace App\Http\Controllers\Api\Careers;

use App\Http\Controllers\Controller;
use App\Models\JobApplication;
use App\Models\JobPosting;
use App\Services\S3StorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class ApplicationController extends Controller
{
    public function store(Request $request, string $slug): JsonResponse
    {
        try {
            $job = JobPosting::query()
                ->published()
                ->where('slug', $slug)
                ->firstOrFail();

            $validated = $request->validate([
                'first_name' => 'required|string|max:255',
                'last_name' => 'required|string|max:255',
                'email' => 'required|email|max:255',
                'phone' => 'nullable|string|max:20',
                'mobile' => 'nullable|string|max:20',
                'current_location' => 'required|string|max:255',
                'experience' => 'required|string|max:255',
                'current_ctc' => 'required|string|max:255',
                'expected_ctc' => 'required|string|max:255',
                'notice_period' => 'required|string|max:255',
                'portfolio_links' => 'nullable|string|max:2000',
                'resume' => 'required|file|mimes:pdf,doc,docx|max:10240',
                'cover_letter' => 'nullable|file|mimes:pdf,doc,docx|max:10240',
            ]);

            $resumePath = $this->storeDocument($request->file('resume'), 'job-applications/resumes');
            if (! $resumePath) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to upload resume.',
                ], 500);
            }

            $coverLetterPath = null;
            if ($request->hasFile('cover_letter')) {
                $coverLetterPath = $this->storeDocument($request->file('cover_letter'), 'job-applications/cover-letters');
                if (! $coverLetterPath) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Failed to upload cover letter.',
                    ], 500);
                }
            }

            $application = JobApplication::create([
                'job_posting_id' => $job->id,
                'application_number' => JobApplication::generateApplicationNumber(),
                'status' => JobApplication::STATUS_SUBMITTED,
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'mobile' => $validated['mobile'] ?? null,
                'current_location' => $validated['current_location'],
                'experience' => $validated['experience'],
                'current_ctc' => $validated['current_ctc'],
                'expected_ctc' => $validated['expected_ctc'],
                'notice_period' => $validated['notice_period'],
                'portfolio_links' => $validated['portfolio_links'] ?? null,
                'resume_path' => $resumePath,
                'cover_letter_path' => $coverLetterPath,
                'submitted_at' => now(),
            ]);

            $application->load('jobPosting');

            return response()->json([
                'success' => true,
                'message' => 'Application submitted successfully',
                'data' => [
                    'application' => $application->forApi(),
                ],
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            return response()->json([
                'success' => false,
                'message' => 'Job not found',
            ], 404);
        } catch (\Exception $e) {
            Log::error('Careers application store API error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to submit application',
            ], 500);
        }
    }

    private function storeDocument($file, string $directory): ?string
    {
        try {
            $s3Service = new S3StorageService();
            $fileName = $directory . '/' . uniqid() . '.' . $file->getClientOriginalExtension();
            $content = file_get_contents($file->getRealPath());

            // AWS S3 primary, local fallback
            $result = $s3Service->storeFile($fileName, $content, 'public');

            if (! ($result['success'] ?? false)) {
                Log::error('Careers document upload failed', [
                    'result' => $result,
                    'path' => $fileName,
                ]);

                return null;
            }

            Log::info('Careers document stored', [
                'path' => $result['path'],
                'storage_type' => $result['storage_type'] ?? null,
            ]);

            return $result['path'];
        } catch (\Exception $e) {
            Log::error('Careers document upload failed: ' . $e->getMessage());

            return null;
        }
    }
}
