<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Models\ContactMessage;
use App\Models\SocialLink;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ContactController extends Controller
{
    public function getInfo(): JsonResponse
    {
        $contact = Contact::first();
        $socials = SocialLink::where('is_active', true)->get();

        return response()->json([
            'success' => true,
            'message' => 'Contact info retrieved successfully',
            'data' => [
                'contact' => $contact,
                'social_links' => $socials,
            ]
        ]);
    }

    public function storeMessage(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:50',
            'subject' => 'required|string|max:255',
            'message' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $message = ContactMessage::create($validator->validated());

        return response()->json([
            'success' => true,
            'message' => 'Message sent successfully. We will get back to you soon!',
            'data' => $message
        ], 201);
    }
}