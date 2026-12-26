<?php

namespace App\Models;

use App\Services\NoticeEmail;
use App\Services\OrderNotices;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'mobile', 'password'])]
#[Hidden(['password', 'remember_token', 'admin_session_version', 'suspended_at'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public const ADMIN_ROLES = [
        'super_admin', 'operations_admin', 'finance_admin',
        'support_agent', 'warehouse_fulfilment', 'auditor_analyst',
    ];

    public function sendPasswordResetNotification(#[\SensitiveParameter] mixed $token): void
    {
        $url = NoticeEmail::resetUrl($this, $token);
        if (! NoticeEmail::securityLink($this, 'reset', $url)) {
            parent::sendPasswordResetNotification($token);
        }
    }

    public function markEmailAsVerified(): bool
    {
        $first = ! $this->hasVerifiedEmail();
        $saved = parent::markEmailAsVerified();
        if ($first && $saved && $this->hasRole('customer')) {
            app(OrderNotices::class)->queue($this->id, 'welcome-'.$this->id, 'registration', [':name' => $this->name]);
        }

        return $saved;
    }

    public function hasAdminPermission(string $permission): bool
    {
        return $this->roles()->whereIn('roles.name', self::ADMIN_ROLES)
            ->whereHas('permissions', fn ($query) => $query->where('permissions.name', $permission))->exists();
    }

    public function canEnterAdministration(): bool
    {
        return $this->suspended_at === null && $this->hasVerifiedEmail()
            && $this->roles()->whereIn('roles.name', self::ADMIN_ROLES)->exists();
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public static function customerAccounts(): Builder
    {
        return self::whereHas('roles', fn (Builder $roles) => $roles->where('roles.name', 'customer'))
            ->whereDoesntHave('roles', fn (Builder $roles) => $roles->where('roles.name', '!=', 'customer'))
            ->doesntHave('sellerAccounts');
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles')
            ->withPivot('assigned_by')
            ->withTimestamps();
    }

    public function sellerAccounts(): BelongsToMany
    {
        return $this->belongsToMany(SellerAccount::class, 'seller_users')
            ->withPivot(['membership_role', 'status', 'assigned_by', 'permissions'])
            ->withTimestamps();
    }

    public function customerProfile(): HasOne
    {
        return $this->hasOne(CustomerProfile::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function hasRole(string $role): bool
    {
        return $this->roles()
            ->where('roles.name', $role)
            ->exists();
    }

    public function canForSeller(int $seller, string $permission): bool
    {
        $account = $this->sellerAccounts()->whereKey($seller)->wherePivot('status', 'active')->first();
        if (! $account || $account->status !== 'approved' || ! $this->hasVerifiedEmail()) {
            return false;
        }
        if ($account->pivot->membership_role === 'owner') {
            return $this->hasPermissionTo($permission);
        }
        if ($account->pivot->membership_role !== 'staff') {
            return false;
        }
        $permissions = json_decode($account->pivot->permissions ?? '[]', true, flags: JSON_THROW_ON_ERROR);

        return in_array($permission, $permissions, true);
    }

    public function managedOrderAccounts(): array
    {
        if (! $this->hasVerifiedEmail()) {
            return [];
        }
        $owner = $this->hasPermissionTo('orders.manage');

        return $this->sellerAccounts()->wherePivot('status', 'active')->where('seller_accounts.status', 'approved')->get()
            ->filter(fn (SellerAccount $seller): bool => $seller->pivot->membership_role === 'owner' ? $owner : $seller->pivot->membership_role === 'staff' && in_array('orders.manage', json_decode($seller->pivot->permissions ?? '[]', true), true))
            ->modelKeys();
    }

    public function hasPermissionTo(string $permission): bool
    {
        return $this->roles()
            ->whereHas('permissions', function ($query) use ($permission) {
                $query->where('permissions.name', $permission);
            })
            ->exists();
    }
}
