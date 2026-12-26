<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Services\CampaignPreview;
use App\Services\GiftVouchers;
use App\Services\OrderNotices;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class NotificationController extends Controller
{
    public function unsubscribe(Request $request): JsonResponse
    {
        DB::transaction(function () use ($request): void {
            $id = $request->user()->id;
            DB::table('users')->where('id', $id)->lockForUpdate()->firstOrFail();
            $changed = DB::table('notification_preferences')->where('user_id', $id)->where('marketing', true)->update(['marketing' => false, 'updated_at' => now()]);
            if ($changed) {
                $this->recordConsent($request, false);
            }
        });

        return ApiResponse::success(['marketing' => false]);
    }

    public function preferences(Request $request): JsonResponse
    {
        $flags = $request->validate(array_fill_keys(array_keys(OrderNotices::DEFAULTS), ['required', 'boolean']));
        DB::transaction(function () use ($request, $flags): void {
            $id = $request->user()->id;
            DB::table('users')->where('id', $id)->lockForUpdate()->firstOrFail();
            $row = DB::table('notification_preferences')->where('user_id', $id)->lockForUpdate()->first();
            if ($flags['marketing'] && $row?->marketing_suppressed_at) {
                throw ValidationException::withMessages(['marketing' => 'Marketing messages are suppressed for this account.']);
            }
            DB::table('notification_preferences')->updateOrInsert(['user_id' => $id], $flags + ['updated_at' => now()]);
            if ((bool) $row?->marketing !== (bool) $flags['marketing']) {
                $this->recordConsent($request, (bool) $flags['marketing']);
            }
        });

        return ApiResponse::success($flags);
    }

    private function recordConsent(Request $request, bool $enabled): void
    {
        $id = $request->user()->id;
        DB::table('marketplace_audits')->insert([
            'actor_id' => $id,
            'action' => $enabled ? 'marketing.consent.granted' : 'marketing.consent.withdrawn',
            'method' => $request->method(),
            'entities' => json_encode(['customer_id' => $id], JSON_THROW_ON_ERROR),
            'response_status' => 200,
            'created_at' => now(),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::success([
            'preferences' => app(OrderNotices::class)->preferences($request->user()->id),
            'deliveries' => DB::table('notice_deliveries')->whereNotIn('channel', [CampaignPreview::CHANNEL, GiftVouchers::PREVIEW])->where('user_id', $request->user()->id)->latest('id')->limit(20)->get(['message', 'status', 'channel', 'created_at']),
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
