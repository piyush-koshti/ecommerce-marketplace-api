<?php

namespace App\Http\Controllers\Api\V1\Seller;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\SellerAccount;
use App\Models\User;
use App\Services\OrderNotices;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SellerAccountController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $accounts = $request->user()->sellerAccounts()
            ->withPivot(['membership_role', 'status'])
            ->orderBy('seller_accounts.created_at', 'desc')
            ->get();

        $accounts->each(function (SellerAccount $account) use ($request): void {
            if (! $request->user()->hasVerifiedEmail() || $account->status === 'suspended' || $account->pivot->membership_role !== 'owner' || $account->pivot->status !== 'active') {
                $account->setVisible(['id', 'display_name', 'legal_business_name', 'status', 'pivot']);
            }
        });

        return ApiResponse::success($accounts);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasVerifiedEmail(), 403, 'Verify your email before opening a seller account.');
        $validated = $request->validate([
            'legal_business_name' => ['required', 'string', 'max:200'],
            'display_name' => ['nullable', 'string', 'max:200'],
            'business_type' => ['nullable', 'string', 'max:80'],
            'contact_email' => ['nullable', 'email:rfc', 'max:255'],
            'contact_mobile' => ['nullable', 'string', 'max:20'],
        ]);

        $account = DB::transaction(function () use ($request, $validated): SellerAccount {
            $owner = User::lockForUpdate()->findOrFail($request->user()->id);
            abort_unless($owner->hasVerifiedEmail(), 403);
            $name = Str::lower(Str::squish($validated['legal_business_name']));
            $duplicate = $owner->sellerAccounts()->wherePivot('membership_role', 'owner')
                ->pluck('legal_business_name')
                ->contains(fn (string $existing): bool => Str::lower(Str::squish($existing)) === $name);
            if ($duplicate) {
                throw ValidationException::withMessages([
                    'legal_business_name' => 'You have already registered this business. Select it in your workspace.',
                ]);
            }

            $slug = Str::slug(($validated['display_name'] ?? null) ?: $validated['legal_business_name']);
            $slug = $slug.'-'.Str::lower(Str::random(8));

            $account = SellerAccount::create([
                ...$validated,
                'slug' => $slug,
                'status' => 'pending_review',
                'submitted_at' => now(),
            ]);

            $account->users()->attach($request->user()->id, [
                'membership_role' => 'owner',
                'status' => 'active',
                'assigned_by' => $request->user()->id,
            ]);

            $role = Role::where('name', 'seller_owner')->firstOrFail();
            $request->user()->roles()->syncWithoutDetaching([$role->id]);

            app(OrderNotices::class)->queue($request->user()->id, 'seller-registration-'.$account->id, 'seller_registration', [
                ':seller' => $account->display_name ?: $account->legal_business_name,
            ]);

            return $account;
        });

        return ApiResponse::success($account->load('users:id,name,email'), 201);
    }

    public function show(Request $request, SellerAccount $sellerAccount): JsonResponse
    {
        $this->ensureMembership($request->user(), $sellerAccount);
        $this->ensureOwner($request->user(), $sellerAccount);

        return ApiResponse::success($sellerAccount->load([
            'users' => fn ($query) => $query->select('users.id', 'users.name', 'users.email')
                ->withPivot(['membership_role', 'status']),
        ]));
    }

    public function addStaff(Request $request, SellerAccount $sellerAccount): JsonResponse
    {
        $this->ensureOwner($request->user(), $sellerAccount);

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $staff = User::findOrFail($validated['user_id']);

        if ($staff->is($request->user())) {
            return ApiResponse::error('INVALID_STAFF_MEMBER', 'The seller owner cannot be added as staff.', 422);
        }

        DB::transaction(function () use ($request, $sellerAccount, $staff): void {
            $sellerAccount = SellerAccount::lockForUpdate()->findOrFail($sellerAccount->id);
            $this->ensureOwner($request->user(), $sellerAccount);
            $existingMembership = $sellerAccount->users()
                ->whereKey($staff->id)
                ->first();

            if ($existingMembership?->pivot->membership_role === 'owner') {
                abort(422, 'A seller owner cannot be converted into staff.');
            }

            abort_if($existingMembership?->pivot->status === 'invited', 409, 'The invited member must accept the invitation.');
            if ($existingMembership) {
                $sellerAccount->users()->updateExistingPivot($staff->id, [
                    'membership_role' => 'staff',
                    'status' => 'active',
                    'assigned_by' => $request->user()->id,
                ]);
            } else {
                $sellerAccount->users()->attach($staff->id, [
                    'membership_role' => 'staff',
                    'status' => 'active',
                    'assigned_by' => $request->user()->id,
                ]);
            }

            $staffRole = Role::where('name', 'seller_staff')->firstOrFail();
            $staff->roles()->syncWithoutDetaching([$staffRole->id]);
        });

        return ApiResponse::success([
            'seller_account_id' => $sellerAccount->id,
            'user_id' => $staff->id,
            'membership_role' => 'staff',
            'status' => 'active',
        ], 201);
    }

    public function invite(Request $request, SellerAccount $sellerAccount): JsonResponse
    {
        $this->ensureOwner($request->user(), $sellerAccount);
        abort_unless($sellerAccount->status === 'approved' && $request->user()->hasVerifiedEmail(), 403);
        $email = $request->validate(['email' => ['required', 'email:rfc', 'max:255']])['email'];
        $user = User::where('email', strtolower($email))->first();
        if ($user && $user->hasVerifiedEmail()) {
            DB::transaction(function () use ($user, $sellerAccount, $request): void {
                $seller = SellerAccount::lockForUpdate()->findOrFail($sellerAccount->id);
                if ($seller->users()->whereKey($user->id)->exists()) {
                    return;
                }
                $seller->users()->attach($user->id, ['membership_role' => 'staff', 'status' => 'invited', 'assigned_by' => $request->user()->id]);
                app(OrderNotices::class)->queue($user->id, 'invitation-'.Str::uuid(), 'invitation', [':seller' => $seller->display_name ?? $seller->legal_business_name], true);
            });
        }

        return ApiResponse::success(['message' => 'Eligible registered users receive an invitation in their inbox.']);
    }

    public function accept(Request $request, SellerAccount $sellerAccount): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->hasVerifiedEmail() && $sellerAccount->status === 'approved', 403);
        DB::transaction(function () use ($sellerAccount, $user): void {
            $changed = DB::table('seller_users')->where('seller_account_id', $sellerAccount->id)->where('user_id', $user->id)
                ->where('membership_role', 'staff')->where('status', 'invited')->update(['status' => 'active', 'updated_at' => now()]);
            abort_unless($changed, 404);
            $user->roles()->syncWithoutDetaching([Role::where('name', 'seller_staff')->firstOrFail()->id]);
        });

        return ApiResponse::success(['accepted' => true]);
    }

    public function permissions(Request $request, SellerAccount $sellerAccount, User $user): JsonResponse
    {
        $this->ensureOwner($request->user(), $sellerAccount);
        abort_unless($sellerAccount->status === 'approved' && $request->user()->hasVerifiedEmail(), 403);
        $data = $request->validate(['status' => ['required', 'in:active,inactive'], 'permissions' => ['present', 'array', 'list'],
            'permissions.*' => ['distinct', 'in:orders.view,orders.manage,inventory.view,inventory.manage,products.view,products.create,products.update']]);
        DB::transaction(function () use ($sellerAccount, $user, $data): void {
            $membership = DB::table('seller_users')->where('seller_account_id', $sellerAccount->id)->where('user_id', $user->id)->where('membership_role', 'staff')->whereIn('status', ['active', 'inactive'])->lockForUpdate()->firstOrFail();
            DB::table('seller_users')->where('id', $membership->id)->update(['status' => $data['status'], 'permissions' => json_encode($data['permissions'], JSON_THROW_ON_ERROR), 'updated_at' => now()]);
        });

        return ApiResponse::success($data);
    }

    public function removeStaff(Request $request, SellerAccount $sellerAccount, User $user): JsonResponse
    {
        $this->ensureOwner($request->user(), $sellerAccount);

        $membership = $sellerAccount->users()
            ->whereKey($user->id)
            ->wherePivot('membership_role', 'staff')
            ->first();

        if (! $membership) {
            abort(404);
        }

        $sellerAccount->users()->detach($user->id);

        // Do not remove the global seller_staff role: the user may belong to another seller.
        return ApiResponse::success(['message' => 'Seller staff membership removed.']);
    }

    private function ensureMembership(User $user, SellerAccount $sellerAccount): void
    {
        abort_unless(
            $sellerAccount->users()
                ->whereKey($user->id)
                ->wherePivot('status', 'active')
                ->exists(),
            404
        );
    }

    private function ensureOwner(User $user, SellerAccount $sellerAccount): void
    {
        abort_unless($user->hasVerifiedEmail() && ! in_array($sellerAccount->status, ['rejected', 'suspended'], true), 403);
        abort_unless(
            $sellerAccount->users()
                ->whereKey($user->id)
                ->wherePivot('membership_role', 'owner')
                ->wherePivot('status', 'active')
                ->exists(),
            403
        );
    }
}
