<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Services\ActivityLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContactMessageController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = ContactMessage::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('subject', 'like', "%{$search}%");
            });
        }

        if ($request->filled('is_read')) {
            $query->where('is_read', $request->boolean('is_read'));
        }

        $messages = $query->latest()->paginate($request->get('per_page', 10));

        return response()->json([
            'success' => true,
            'data' => $messages,
            'unread_count' => ContactMessage::where('is_read', false)->count(),
        ]);
    }

    public function show(int $id): JsonResponse
    {
        return response()->json(['success' => true, 'data' => ContactMessage::findOrFail($id)]);
    }

    /** Dipakai untuk menandai pesan sudah / belum dibaca. */
    public function update(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate(['is_read' => 'required|boolean']);

        $message = ContactMessage::findOrFail($id);
        $message->is_read = $validated['is_read'];
        $message->save();

        return response()->json(['success' => true, 'data' => $message]);
    }

    public function destroy(int $id): JsonResponse
    {
        $message = ContactMessage::findOrFail($id);
        $subject = $message->subject;
        $message->delete();

        ActivityLogService::log('DELETE_MESSAGE', "Menghapus pesan: {$subject}");

        return response()->json(['success' => true, 'message' => 'Pesan berhasil dihapus']);
    }
}
