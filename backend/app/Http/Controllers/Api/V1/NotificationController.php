<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\NotificationResource;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = $request->boolean('unread')
            ? $user->unreadNotifications()
            : $user->notifications();

        $limit = min((int) $request->query('limit', 20), 100);

        return response()->json([
            'data' => NotificationResource::collection(
                $query->orderByDesc('created_at')->limit($limit)->get()
            ),
            'meta' => [
                'unread_count' => $user->unreadNotifications()->count(),
            ],
        ]);
    }

    public function markRead(string $id, Request $request)
    {
        $user = $request->user();
        $n = $user->notifications()->where('id', $id)->firstOrFail();
        $n->markAsRead();
        return response()->noContent();
    }

    public function markAllRead(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();
        return response()->noContent();
    }
}
