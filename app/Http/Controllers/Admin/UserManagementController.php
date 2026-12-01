<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct()
    {
        $this->middleware(['auth', 'admin']);
    }

    /**
     * Display the student and administrator user directory.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $roleFilter = (string) $request->query('role', 'all');

        $query = User::query()->orderByRaw("CASE WHEN role = 'admin' THEN 0 ELSE 1 END")->latest('id');

        if (in_array($roleFilter, User::ROLES, true)) {
            $query->where('role', $roleFilter);
        } else {
            $roleFilter = 'all';
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->paginate(12)->withQueryString();

        $counts = [
            'total' => User::query()->count(),
            'admins' => User::query()->where('role', User::ROLE_ADMIN)->count(),
            'students' => User::query()->where('role', User::ROLE_STUDENT)->count(),
        ];

        return view('admin.users.index', [
            'users' => $users,
            'counts' => $counts,
            'search' => $search,
            'roleFilter' => $roleFilter,
        ]);
    }

    /**
     * Create a new student or administrator account.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(User::ROLES)],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'password' => $validated['password'],
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('status', "Created {$user->roleLabel()} account for {$user->name} ({$user->email}).");
    }

    /**
     * Show the edit form for a specific user account.
     */
    public function edit(User $user): View
    {
        return view('admin.users.edit', [
            'managedUser' => $user,
        ]);
    }

    /**
     * Update a user's profile details, role, or password.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(User::ROLES)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        if ($error = $this->guardAdminDemotion($request, $user, $validated['role'])) {
            return back()->withInput()->with('user_error', $error);
        }

        $attributes = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
        ];

        if (! empty($validated['password'])) {
            $attributes['password'] = $validated['password'];
        }

        $user->update($attributes);

        return redirect()
            ->route('admin.users.index')
            ->with('status', "Updated {$user->name} ({$user->roleLabel()}).");
    }

    /**
     * Quickly update a user's role between student and admin.
     */
    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', Rule::in(User::ROLES)],
        ]);

        if ($error = $this->guardAdminDemotion($request, $user, $validated['role'])) {
            return redirect()->route('admin.users.index')->with('user_error', $error);
        }

        $user->update(['role' => $validated['role']]);

        return redirect()
            ->route('admin.users.index')
            ->with('status', "Changed {$user->name}'s role to {$user->roleLabel()}.");
    }

    /**
     * Delete a user account.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return redirect()
                ->route('admin.users.index')
                ->with('user_error', 'You cannot delete your own active administrator account.');
        }

        if ($user->isAdmin() && User::query()->where('role', User::ROLE_ADMIN)->count() <= 1) {
            return redirect()
                ->route('admin.users.index')
                ->with('user_error', 'At least one administrator account must remain in the system.');
        }

        $name = $user->name;
        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('status', "Removed user account [{$name}].");
    }

    /**
     * Prevent self-demotion or removing the last remaining administrator.
     */
    private function guardAdminDemotion(Request $request, User $targetUser, string $newRole): ?string
    {
        if ($newRole === User::ROLE_ADMIN) {
            return null;
        }

        if ($targetUser->is($request->user())) {
            return 'You cannot change your own role from Admin to Student while signed in.';
        }

        if ($targetUser->isAdmin() && User::query()->where('role', User::ROLE_ADMIN)->count() <= 1) {
            return 'At least one administrator account must remain in the system.';
        }

        return null;
    }
}
