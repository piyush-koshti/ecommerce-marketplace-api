<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Models\CustomerProfile;
use App\Services\CustomerFields;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerProfileController extends Controller
{
    public function fields(Request $request, string $context, ?int $address = null): JsonResponse
    {
        if ($context === 'registration') {
            return ApiResponse::success(CustomerFields::definitions('registration'));
        }
        if ($address !== null) {
            abort_unless($context === 'address', 404);
            $request->user()->addresses()->findOrFail($address);
        }

        return ApiResponse::success(CustomerFields::definitions($context, $request->user()->id, $address ?? 0))->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request): JsonResponse
    {
        return ApiResponse::success(
            $request->user()->customerProfile
        );
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
        ]);

        $profile = DB::transaction(function () use ($request, $validated): CustomerProfile {
            CustomerFields::save($request, 'profile', $request->user()->id);

            return $request->user()->customerProfile()->updateOrCreate(
                ['user_id' => $request->user()->id],
                $validated
            );

        });

        return ApiResponse::success($profile, 200);
    }
}
