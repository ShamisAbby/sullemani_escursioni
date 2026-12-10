<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AvatarService;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function edit()
    {
        return view('admin.profile', ['user' => auth()->user()]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users')->ignore($user->id)],
            'current_password' => ['required_with:password', 'nullable', 'current_password'],
            'password' => ['nullable', 'confirmed', Password::min(10)->mixedCase()->numbers()],
        ]);

        $user->name = $data['name'];
        $user->email = $data['email'];
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }
        $user->save();

        ActivityLogger::log('profile.updated', 'Profile updated', $user);

        return back()->with('success', 'Profile updated.');
    }

    public function updateNotifications(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'notification_email' => ['nullable', 'email:rfc', 'max:190'],
        ], ['notification_email.email' => 'Enter a valid email address.']);

        $user->notify_bookings = $user->hasPermission('bookings') && $request->boolean('notify_bookings');
        $user->notify_inquiries = $user->hasPermission('inquiries') && $request->boolean('notify_inquiries');
        $email = trim((string) ($data['notification_email'] ?? ''));
        $user->notification_email = $email !== '' && mb_strtolower($email) !== mb_strtolower($user->email) ? $email : null;
        $user->save();

        ActivityLogger::log('profile.notifications', 'Email notification preferences updated', $user);

        return back()->with('success', 'Notification preferences saved.');
    }

    public function updateAvatar(Request $request, AvatarService $avatars)
    {
        $request->validate([
            'avatar' => ['required', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:8192', 'dimensions:min_width=100,min_height=100'],
        ], [
            'avatar.mimetypes' => 'Use a JPG, PNG or WebP image.',
            'avatar.max' => 'The image can be at most 8 MB.',
            'avatar.dimensions' => 'The image is too small (minimum 100 × 100 px).',
            'avatar.uploaded' => 'The server refused this file because it is too large ('.ini_get('upload_max_filesize').' max).',
        ]);

        $avatars->store($request->user(), $request->file('avatar'));
        ActivityLogger::log('profile.avatar', 'Profile photo updated', $request->user());

        return back()->with('success', 'Profile photo updated.');
    }

    public function destroyAvatar(Request $request, AvatarService $avatars)
    {
        $avatars->delete($request->user());

        return back()->with('success', 'Profile photo removed.');
    }
}
