<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\CampaignPreview;
use App\Services\CampaignProvider;
use App\Support\Api\ApiResponse;
use App\Support\IsolatedSimulation;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CampaignEventController extends Controller
{
    public function __invoke(Request $request, CampaignProvider $provider): JsonResponse
    {
        IsolatedSimulation::ensure();
        abort_unless($request->isJson() && $provider->authenticate($request->getContent(), (string) $request->header('X-Simulation-Signature')), 403);
        $body = json_decode($request->getContent(), true);
        abort_unless(is_array($body), 422);
        $event = Validator::make($body, [
            'event_key' => 'required|uuid', 'delivery_key' => 'required|string|max:100',
            'outcome' => 'required|in:delivered,transient,permanent_bounce,complaint',
        ])->validate();
        try {
            DB::transaction(function () use ($event): void {
                $receipt = DB::table('campaign_simulation_receipts as r')
                    ->join('notice_deliveries as d', 'd.id', '=', 'r.delivery_id')
                    ->where('d.channel', CampaignPreview::CHANNEL)->where('d.marketing', true)
                    ->where('r.delivery_key', $event['delivery_key'])->lockForUpdate()->firstOrFail(['r.id', 'd.user_id']);
                DB::table('campaign_provider_events')->insert([
                    'receipt_id' => $receipt->id, 'event_key' => strtolower($event['event_key']),
                    'outcome' => $event['outcome'], 'created_at' => now(),
                ]);
                if (in_array($event['outcome'], ['permanent_bounce', 'complaint'], true)) {
                    DB::table('notification_preferences')->updateOrInsert(['user_id' => $receipt->user_id],
                        ['marketing' => false, 'marketing_suppressed_at' => now(), 'updated_at' => now()]);
                }
            });
        } catch (UniqueConstraintViolationException) {
            abort(409, 'Simulation event already recorded.');
        }

        return ApiResponse::success(['recorded' => true], 201);
    }
}
