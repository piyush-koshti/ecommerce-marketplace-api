<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Services\OrderNotices;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    public function preferences(Request $request): JsonResponse
    {
        $flags = $request->validate(array_fill_keys(array_keys(OrderNotices::DEFAULTS), ['required', 'boolean']));
        DB::table('notification_preferences')->updateOrInsert(['user_id' => $request->user()->id], $flags + ['updated_at' => now()]);

        return ApiResponse::success($flags);
    }

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::success([
            'preferences' => app(OrderNotices::class)->preferences($request->user()->id),
            'deliveries' => DB::table('notice_deliveries')->where('user_id', $request->user()->id)->latest('id')->limit(20)->get(['message', 'status', 'channel', 'created_at']),
            'items' => $request->user()->notifications()->latest()->paginate(20),
            'unread_count' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    public function markRead(Request $request, string $notification): JsonResponse
    {
        $record = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $record->markAsRead();

        return ApiResponse::success(['id' => $record->id, 'read_at' => $record->read_at]);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return ApiResponse::success(['message' => 'All notifications marked as read.']);
    }
}
