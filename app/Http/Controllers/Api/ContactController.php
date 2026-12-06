<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Hub\HubEvents;
use App\Mail\ContactMessageMail;
use App\Models\Contact;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ContactController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255'],
                'topic' => ['required', 'string', Rule::in(Contact::TOPICS)],
                'order' => ['nullable', 'string', 'max:64'],
                'order_id' => ['nullable', 'string', 'max:64'],
                'order_number' => ['nullable', 'string', 'max:64'],
                'message' => ['required', 'string', 'min:10', 'max:'.Contact::MESSAGE_MAX],
                'page' => ['nullable', 'string', 'max:2048'],
            ]);

            $orderNumber = $this->orderNumber($validated);
            $contact = Contact::create([
                'name' => trim($validated['name']),
                'email' => trim($validated['email']),
                'topic' => $validated['topic'],
                'order_number' => $orderNumber,
                'subject' => $validated['topic'].($orderNumber ? ' · Order '.$orderNumber : ''),
                'message' => trim($validated['message']),
                'page_url' => $this->pageUrl($validated['page'] ?? null),
            ]);

            $this->notifyInbox($contact);
            $this->sendToHub($request, $contact);

            return response()->json([
                'success' => true,
                'message' => 'Contact submitted successfully',
                'data' => [
                    'contact' => $contact->forApi(),
                ],
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Contact store API error: '.$e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to submit contact',
            ], 500);
        }
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function orderNumber(array $validated): ?string
    {
        foreach (['order_number', 'order_id', 'order'] as $key) {
            $value = trim((string) ($validated[$key] ?? ''));
            if ($value !== '') {
                return $value;
            }
        }

        return null;
    }

    private function pageUrl(?string $page): ?string
    {
        $page = trim((string) $page);
        if ($page === '' || strlen($page) > 2048) {
            return null;
        }

        if (! preg_match('#^https?://#i', $page)) {
            return null;
        }

        return $page;
    }

    private function notifyInbox(Contact $contact): void
    {
        $inbox = config('mail.contact_inbox');
        if (! is_string($inbox) || trim($inbox) === '') {
            return;
        }

        try {
            Mail::to($inbox)->send(new ContactMessageMail($contact));
        } catch (\Throwable $e) {
            Log::error('Contact notification email failed: '.$e->getMessage(), [
                'contact_id' => $contact->id,
            ]);
        }
    }

    /**
     * The hub shows Sales what people wrote. "Message the studio" and an order's message link open
     * this form with ?thread=studio or ?order_number=, which makes it message_sent.
     */
    private function sendToHub(Request $request, Contact $contact): void
    {
        if (! HubEvents::enabled()) {
            return;
        }

        parse_str((string) parse_url((string) $contact->page_url, PHP_URL_QUERY), $query);
        $fromThread = ! empty($query['order_number']) || ($query['thread'] ?? null) === 'studio';
        $event = $fromThread ? 'message_sent' : 'contact_form_submitted';
        $properties = ['message' => $contact->message, 'order_id' => $contact->order_number];

        $user = $request->user('sanctum');
        if ($user !== null) {
            app(HubEvents::class)->send($event, $user, $properties, $request);

            return;
        }

        app(HubEvents::class)->sendForEmail($event, $contact->email, $contact->name, $properties, $request);
    }
}
