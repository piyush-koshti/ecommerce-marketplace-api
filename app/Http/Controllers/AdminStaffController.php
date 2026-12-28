<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use App\Support\AdminPagination;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminStaffController extends Controller
{
    public function index(Request $request): View
    {
        $roles = Role::whereIn('name', User::ADMIN_ROLES)->with('permissions')->orderBy('name')->get();
        $search = $request->validate(['search' => 'nullable|string|max:255'])['search'] ?? '';
        $query = $this->staff();
        if ($search !== '') {
            $query->where(fn (Builder $matches) => $matches->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%'));
        }
        $accounts = AdminPagination::listing($query->latest('id'));

        return view('admin.staff', ['roles' => $roles, 'accounts' => $accounts, 'canManage' => $request->user()->hasAdminPermission('roles.manage')]);
    }

    private function staff(): Builder
    {
        return User::whereHas('roles', fn (Builder $query) => $query->whereIn('roles.name', User::ADMIN_ROLES))->with('roles');
    }

    public function form(Request $request, ?int $account = null): View
    {
        $account = $account === null ? null : $this->staff()->findOrFail($account);
        abort_if($account && ($account->is($request->user()) || $account->roles->count() !== 1), 403);
        $roles = Role::whereIn('name', User::ADMIN_ROLES)->orderBy('name')->get();

        return view('admin.staff-form', compact('roles', 'account'));
    }

    public function save(Request $request, ?int $account = null): RedirectResponse
    {
        $rules = ['current_password' => 'required|current_password:web', 'role' => ['required', Rule::in(User::ADMIN_ROLES)], 'status' => 'required|in:active,suspended'];
        if ($account === null) {
            $rules += ['name' => 'required|string|max:255', 'email' => 'required|string|email|max:255|unique:users,email'];
        } else {
            $rules['version'] = 'required|integer|min:0';
        }
        $data = $request->validate($rules);
        DB::transaction(function () use ($request, $account, $data): void {
            $roles = Role::whereIn('name', User::ADMIN_ROLES)->orderBy('id')->lockForUpdate()->get()->keyBy('name');
            $actor = User::lockForUpdate()->findOrFail($request->user()->id);
            abort_unless($actor->canEnterAdministration() && $actor->hasRole('super_admin') && $actor->hasAdminPermission('roles.manage') && (int) $actor->admin_session_version === (int) $request->user()->admin_session_version, 403);
            abort_if($account === $actor->id, 403);
            $role = $roles->get($data['role']);
            abort_unless($role, 409);
            $references = ['role_id' => $role->id];
            if ($account === null) {
                $user = User::create(['name' => $data['name'], 'email' => strtolower($data['email']), 'password' => Str::random(60)]);
            } else {
                $user = User::lockForUpdate()->findOrFail($account);
                abort_unless((int) $user->admin_session_version === (int) $data['version'], 409);
                $existing = $user->roles()->get();
                abort_unless($existing->count() === 1 && $roles->has($existing->first()->name) && ! $user->sellerAccounts()->exists(), 409);
                $references['previous_role_id'] = $existing->first()->id;
            }
            $user->roles()->sync([$role->id => ['assigned_by' => $actor->id]]);
            $user->forceFill(['suspended_at' => $data['status'] === 'suspended' ? now() : null, 'remember_token' => null, 'admin_session_version' => (int) $user->admin_session_version + 1])->save();
            $user->tokens()->delete();
            $references['user_id'] = $user->id;
            DB::table('marketplace_audits')->insert(['actor_id' => $actor->id, 'method' => 'POST', 'action' => $account === null ? 'admin.staff.created' : 'admin.staff.updated', 'entities' => json_encode($references, JSON_THROW_ON_ERROR), 'transition' => $data['status'], 'response_status' => 302, 'created_at' => now()]);
        });

        return to_route('admin.staff')->with('status', $account === null ? 'Staff account created. Password recovery and email verification are required.' : 'Staff access updated.');
    }
}
