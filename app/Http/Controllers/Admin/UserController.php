<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(): View
    {
        return view('admin.users.index', [
            'users' => User::with('roles')->orderBy('name')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('admin.users.form', ['account' => new User]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
            ]);
            $user->assignRole($data['role']);
        });

        return redirect()->route('admin.users.index')->with('status', __('User created.'));
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', ['account' => $user]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validated($request, $user);
        DB::transaction(function () use ($request, $user, $data) {
            Role::where('name', 'admin')->where('guard_name', 'web')->lockForUpdate()->firstOrFail();
            $account = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if ($account->hasRole('admin') && $data['role'] !== 'admin'
                && ($account->is($request->user()) || User::role('admin')->count() <= 1)) {
                throw ValidationException::withMessages(['role' => __('You cannot remove your own administrator role or the last administrator.')]);
            }
            $account->fill(['name' => $data['name'], 'email' => $data['email']]);
            if ($account->isDirty('email')) {
                $account->email_verified_at = null;
            }
            if (! empty($data['password'])) {
                $account->password = Hash::make($data['password']);
            }
            $account->save();
            $account->syncRoles([$data['role']]);
        });

        return redirect()->route('admin.users.index')->with('status', __('User updated.'));
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        DB::transaction(function () use ($request, $user) {
            Role::where('name', 'admin')->where('guard_name', 'web')->lockForUpdate()->firstOrFail();
            $account = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if ($account->is($request->user()) || ($account->hasRole('admin') && User::role('admin')->count() <= 1)) {
                throw ValidationException::withMessages(['user' => __('You cannot delete your own account or the last administrator.')]);
            }
            if ($account->decks()->exists() || $account->gameSessions()->exists()
                || Assignment::where('player_id', $account->id)->orWhere('instructor_id', $account->id)->exists()) {
                throw ValidationException::withMessages(['user' => __('This user has decks, saved games, or assignments and cannot be deleted.')]);
            }
            $account->delete();
        });

        return redirect()->route('admin.users.index')->with('status', __('User deleted.'));
    }

    private function validated(Request $request, ?User $account = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($account?->id)],
            'password' => [$account ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::in(['admin', 'player'])],
        ]);
    }
}
