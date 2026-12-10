<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Administrator accounts. Reserved to the Super Admin (route middleware "can:super-admin").
 * Accounts created here are always regular administrators: the Super Admin role can never be assigned from the UI.
 */
class UserController extends Controller
{
    public function index()
    {
        $users = User::orderByRaw("CASE WHEN role = 'super_admin' THEN 0 ELSE 1 END")->orderBy('name')->get();

        return view('admin.users.index', compact('users'));
    }

    public function create()
    {
        return view('admin.users.form', ['user' => new User, 'permissions' => Permission::cases()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(10)->mixedCase()->numbers()],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [Rule::in(Permission::values())],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $user = new User(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password']]);
        $user->role = Role::Admin;
        $user->permissions = array_values($data['permissions'] ?? []);
        $user->is_active = $request->boolean('is_active');
        $user->save();

        ActivityLogger::log('user.created', "Administrator created: {$user->email}", $user, ['permissions' => $user->permissions]);

        return redirect()->route('admin.users.index')->with('success', 'Administrator created.');
    }

    public function edit(User $user)
    {
        if ($user->isSuperAdmin()) {
            return redirect()->route('admin.profile.edit')->with('info', 'The Super Admin details are edited from the profile page.');
        }

        return view('admin.users.form', ['user' => $user, 'permissions' => Permission::cases()]);
    }

    public function update(Request $request, User $user)
    {
        abort_if($user->isSuperAdmin(), 403, 'The Super Admin cannot be edited here.');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users')->ignore($user->id)],
            'password' => ['nullable', 'confirmed', Password::min(10)->mixedCase()->numbers()],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [Rule::in(Permission::values())],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $user->name = $data['name'];
        $user->email = $data['email'];
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }
        $user->permissions = array_values($data['permissions'] ?? []);
        $user->is_active = $request->boolean('is_active');
        $user->save();

        ActivityLogger::log('user.updated', "Administrator updated: {$user->email}", $user, [
            'permissions' => $user->permissions, 'is_active' => $user->is_active,
        ]);

        return redirect()->route('admin.users.index')->with('success', 'Administrator updated.');
    }

    /** Email another administrator a link to choose a new password (the Super Admin never sees it). */
    public function sendPasswordReset(Request $request, User $user)
    {
        abort_if($user->is($request->user()), 403, 'Change your own password in My profile.');
        if (! $user->is_active) {
            return back()->with('error', 'This account is deactivated: activate it first, then send the reset email.');
        }

        $status = PasswordBroker::sendResetLink(['email' => $user->email]);
        if ($status !== PasswordBroker::RESET_LINK_SENT) {
            return back()->with('error', $status === PasswordBroker::RESET_THROTTLED
                ? 'A reset email was sent to '.$user->name.' a moment ago. Please wait a minute before sending another.'
                : 'The reset email could not be sent ('.__($status).').');
        }

        ActivityLogger::log('users.password_reset_sent', 'Password reset email sent to '.$user->name, $user);

        return back()->with('success', 'A password reset email was sent to '.$user->email.'. The link is valid for '.config('auth.passwords.users.expire', 60).' minutes.');
    }

    public function destroy(Request $request, User $user)
    {
        abort_if($user->isSuperAdmin() || $user->is($request->user()), 403, 'This account cannot be deleted.');

        $email = $user->email;
        $user->delete();
        ActivityLogger::log('user.deleted', "Administrator deleted: {$email}");

        return redirect()->route('admin.users.index')->with('success', 'Administrator deleted.');
    }
}
