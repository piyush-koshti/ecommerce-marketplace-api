<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AccountSecurityController extends Controller
{
    public function password(Request $request)
    {
        $data = $request->validate(['current_password' => ['required', 'current_password:sanctum'], 'password' => ['required', 'confirmed', Password::min(8)]]);
        DB::transaction(function () use ($request, $data) {
            $request->user()->forceFill(['password' => $data['password'], 'remember_token' => null])->save();
            $request->user()->tokens()->delete();
        });

        return ApiResponse::success(['message' => 'Password changed. Please sign in again.']);
    }

    public function email(Request $request)
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate(['current_password' => ['required', 'current_password:sanctum'], 'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($request->user()->id)]]);
        $user = $request->user();
        if ($user->email !== $data['email']) {
            DB::transaction(function () use ($user, $data) {
                $user->forceFill(['email' => $data['email'], 'email_verified_at' => null, 'remember_token' => null])->save();
                $user->tokens()->delete();
            });
        }

        return ApiResponse::success(['message' => 'Sign in with your email and request verification.']);
    }
}
