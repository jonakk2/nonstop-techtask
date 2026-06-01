<?php

namespace App\Http\Controllers;

use App\Http\Resources\ContactResource;
use App\Models\Contact;
use App\Services\Ai\ProfileExtractionException;
use App\Services\Ai\ProfileExtractor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContactProfileController extends Controller
{
    /**
     * "Extract profil": run the contact's free-text description through the
     * configured LLM, store the structured result, and return the contact.
     */
    public function store(Request $request, Contact $contact, ProfileExtractor $extractor): ContactResource|JsonResponse
    {
        $this->authorize('update', $contact);

        if (blank($contact->description)) {
            return response()->json([
                'message' => 'Contact has no description to extract a profile from.',
            ], 422);
        }

        try {
            $profile = $extractor->extract($contact->description);
        } catch (ProfileExtractionException $e) {
            report($e);

            return response()->json([
                'message' => 'Profile extraction failed. Please try again later.',
            ], 502);
        }

        $contact->update(['profile' => $profile->toArray()]);

        return new ContactResource($contact);
    }
}
