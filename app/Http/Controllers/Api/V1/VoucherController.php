<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\GiftVouchers;
use App\Support\Api\ApiResponse;
use App\Support\IsolatedSimulation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class VoucherController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        IsolatedSimulation::ensure();
        $user = $request->user();
        abort_unless($user->hasVerifiedEmail() && ! $user->suspended_at, 403);
        $today = today()->toDateString();
        $records = DB::table('voucher_funding_references as f')->join('gift_vouchers as v', 'v.id', '=', 'f.voucher_id')
            ->where('f.recipient_id', $user->id)->where('f.synthetic', true)->where('v.synthetic', true)
            ->where('v.enabled', true)->whereNull('f.cancelled_at')->whereNull('f.claimed_at')
            ->where('v.issue_on', '<=', $today)->where('v.expires_on', '>=', $today)
            ->orderBy('v.expires_on')->get(['v.id', 'v.value_minor', 'v.currency', 'v.expires_on', 'v.recipient'])
            ->filter(fn (object $row): bool => Crypt::decryptString($row->recipient) === $user->email)
            ->map(fn (object $row): array => ['id' => $row->id, 'amount' => $row->value_minor, 'currency' => $row->currency, 'expires_on' => $row->expires_on])->values();

        return ApiResponse::success($records)->header('Cache-Control', 'private, no-store');
    }

    public function claim(Request $request, int $voucher, GiftVouchers $service): JsonResponse
    {
        return ApiResponse::success(['code' => $service->claimSynthetic($request->user(), $voucher)])->header('Cache-Control', 'private, no-store');
    }
}
