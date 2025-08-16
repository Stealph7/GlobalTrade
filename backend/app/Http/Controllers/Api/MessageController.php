<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class MessageController extends Controller
{
    /**
     * Display a listing of messages.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Message::with(['sender', 'receiver', 'product'])
            ->forUser($user->id);

        if ($request->has('unread')) {
            $query->unread();
        }

        $messages = $query->orderBy('created_at', 'desc')
            ->paginate($request->get('per_page', 50));

        return response()->json([
            'success' => true,
            'data' => $messages
        ]);
    }

    /**
     * Store a newly created message.
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'receiver_id' => 'required|exists:users,id',
            'content' => 'required|string',
            'product_id' => 'nullable|exists:products,id',
            'type' => 'sometimes|in:chat,negotiation,support',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        if ($user->id === $request->receiver_id) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot send message to yourself'
            ], 400);
        }

        $message = Message::create([
            'sender_id' => $user->id,
            'receiver_id' => $request->receiver_id,
            'product_id' => $request->product_id,
            'content' => $request->content,
            'type' => $request->type ?? 'chat',
            'original_language' => $user->language ?? 'en',
        ]);

        // TODO: Implement real-time messaging with Pusher
        // TODO: Implement automatic translation

        return response()->json([
            'success' => true,
            'message' => 'Message sent successfully',
            'data' => $message->load(['sender', 'receiver', 'product'])
        ], 201);
    }

    /**
     * Display the specified message.
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $user = $request->user();
        $message = Message::with(['sender', 'receiver', 'product'])
            ->forUser($user->id)
            ->findOrFail($id);

        // Mark as read if receiver is viewing
        if ($message->receiver_id === $user->id && !$message->is_read) {
            $message->markAsRead();
        }

        return response()->json([
            'success' => true,
            'data' => $message
        ]);
    }

    /**
     * Update the specified message.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $user = $request->user();
        $message = Message::findOrFail($id);

        if ($message->sender_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'content' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $message->update([
            'content' => $request->content,
            'original_language' => $user->language ?? 'en',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Message updated successfully',
            'data' => $message->load(['sender', 'receiver', 'product'])
        ]);
    }

    /**
     * Remove the specified message.
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $user = $request->user();
        $message = Message::findOrFail($id);

        if ($message->sender_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }

        $message->delete();

        return response()->json([
            'success' => true,
            'message' => 'Message deleted successfully'
        ]);
    }

    /**
     * Get user conversations.
     */
    public function conversations(Request $request): JsonResponse
    {
        $user = $request->user();
        
        $conversations = Message::select('sender_id', 'receiver_id')
            ->forUser($user->id)
            ->groupBy('sender_id', 'receiver_id')
            ->get()
            ->map(function ($message) use ($user) {
                $otherUserId = $message->sender_id === $user->id 
                    ? $message->receiver_id 
                    : $message->sender_id;
                
                $otherUser = User::find($otherUserId);
                $lastMessage = Message::betweenUsers($user->id, $otherUserId)
                    ->orderBy('created_at', 'desc')
                    ->first();
                
                $unreadCount = Message::betweenUsers($user->id, $otherUserId)
                    ->where('receiver_id', $user->id)
                    ->unread()
                    ->count();

                return [
                    'user' => $otherUser,
                    'last_message' => $lastMessage,
                    'unread_count' => $unreadCount,
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $conversations
        ]);
    }

    /**
     * Get conversation with specific user.
     */
    public function conversation(Request $request, string $userId): JsonResponse
    {
        $user = $request->user();
        $otherUser = User::findOrFail($userId);

        $messages = Message::betweenUsers($user->id, $userId)
            ->with(['sender', 'receiver', 'product'])
            ->orderBy('created_at', 'asc')
            ->get();

        // Mark messages as read
        Message::betweenUsers($user->id, $userId)
            ->where('receiver_id', $user->id)
            ->unread()
            ->update(['is_read' => true, 'read_at' => now()]);

        return response()->json([
            'success' => true,
            'data' => [
                'user' => $otherUser,
                'messages' => $messages
            ]
        ]);
    }

    /**
     * Mark message as read.
     */
    public function markAsRead(Request $request, Message $message): JsonResponse
    {
        $user = $request->user();

        if ($message->receiver_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }

        $message->markAsRead();

        return response()->json([
            'success' => true,
            'message' => 'Message marked as read'
        ]);
    }
}
