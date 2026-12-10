@extends('layouts.admin')
@section('title', 'Profile')
@section('content')
@php
    $perms = $user->isSuperAdmin()
        ? ['Full access to every module']
        : collect(\App\Enums\Permission::cases())->filter(fn ($perm) => $user->hasPermission($perm))->map(fn ($perm) => \Illuminate\Support\Str::before($perm->label(), ' ('))->values()->all();
    $activity = \App\Models\ActivityLog::where('user_id', $user->id)->where('action', 'not like', 'auth.%')->latest('id')->take(6)->get();
    $pwError = $errors->hasAny(['current_password', 'password']);
@endphp

<x-admin.page-header title="My profile" subtitle="Your account, password and email notifications." />

<div class="grid items-start gap-6 xl:grid-cols-[22rem_minmax(0,1fr)]">

    {{-- Identity --}}
    <aside class="space-y-6 xl:sticky xl:top-24">
        <section class="a-card overflow-hidden" x-data="{ preview: null, busy: false }">
            <div class="relative h-24 bg-gradient-to-br from-lagoon-600 via-lagoon-700 to-lagoon-900">
                <img src="{{ asset('images/logo-mark-white.png') }}" alt="" aria-hidden="true" class="absolute -right-4 -top-3 h-28 opacity-10">
            </div>
            <div class="-mt-12 px-6 pb-6 text-center">
                <form method="POST" action="{{ route('admin.profile.avatar') }}" enctype="multipart/form-data" x-ref="form" class="inline-block">
                    @csrf
                    <label class="group relative inline-block cursor-pointer" title="Change photo">
                        <template x-if="preview"><img :src="preview" alt="" class="size-24 rounded-full object-cover ring-4 ring-white"></template>
                        <span x-show="!preview"><x-admin.avatar :user="$user" size="size-24 text-2xl ring-4 ring-white" /></span>
                        <span class="absolute inset-0 flex items-center justify-center rounded-full bg-slate-900/50 text-white opacity-0 transition-opacity group-hover:opacity-100" :class="busy && 'opacity-100'">
                            <span x-show="!busy"><x-icon name="image" class="size-6" /></span><span x-show="busy" class="a-spinner"></span>
                        </span>
                        <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="sr-only"
                               @change="if ($event.target.files[0]) { preview = URL.createObjectURL($event.target.files[0]); busy = true; await window.shrinkFileInput($event.target); $refs.form.requestSubmit(); }">
                    </label>
                </form>
                <h2 class="mt-3 text-lg font-semibold text-slate-900">{{ $user->name }}</h2>
                <p class="truncate text-sm text-muted">{{ $user->email }}</p>
                <div class="mt-3 flex justify-center"><x-admin.badge :color="$user->isSuperAdmin() ? 'violet' : 'lagoon'">{{ $user->roleLabel() }}</x-admin.badge></div>
                <div class="mt-4 flex justify-center gap-2 text-xs">
                    <span class="text-muted">Click the photo to change it</span>
                    @if ($user->avatar_path)
                        <span class="text-line-strong">·</span>
                        <form method="POST" action="{{ route('admin.profile.avatar.destroy') }}" data-confirm="Remove your profile photo?">@csrf @method('DELETE')<button class="font-medium text-rose-600 hover:underline">Remove</button></form>
                    @endif
                </div>
                @error('avatar')<p class="a-error">{{ $message }}</p>@enderror
            </div>
            <dl class="grid grid-cols-2 divide-x divide-line border-t border-line text-center">
                <div class="px-3 py-4"><dt class="text-[0.7rem] font-medium text-muted">Member since</dt><dd class="mt-0.5 text-sm font-semibold text-slate-800">{{ $user->created_at?->format('M Y') ?? '—' }}</dd></div>
                <div class="px-3 py-4"><dt class="text-[0.7rem] font-medium text-muted">Last login</dt><dd class="mt-0.5 text-sm font-semibold text-slate-800">{{ $user->last_login_at?->format('d/m/Y H:i') ?? '—' }}</dd></div>
            </dl>
        </section>

        <section class="a-card a-card-pad">
            <h2 class="a-section-title flex items-center gap-2"><x-icon name="shield" class="size-4 text-lagoon-600" /> What you can manage</h2>
            <ul class="mt-3 space-y-2 text-sm">
                @forelse ($perms as $perm)
                    <li class="flex items-center gap-2 text-slate-700"><x-icon name="check" class="size-4 text-emerald-600" />{{ $perm }}</li>
                @empty
                    <li class="text-muted">Dashboard only. Ask the Super Admin for more access.</li>
                @endforelse
            </ul>
        </section>

        @if ($activity->isNotEmpty())
            <section class="a-card a-card-pad">
                <h2 class="a-section-title">Your recent activity</h2>
                <ol class="mt-4">
                    @foreach ($activity as $log)
                        <li class="relative flex gap-3 pb-4 last:pb-0">
                            @unless ($loop->last)<span class="absolute left-[0.3125rem] top-4 h-full w-px bg-line" aria-hidden="true"></span>@endunless
                            <span class="relative mt-1.5 size-2.5 shrink-0 rounded-full border-2 border-white bg-lagoon-500 ring-1 ring-lagoon-200"></span>
                            <div class="min-w-0"><p class="text-sm leading-snug text-slate-800">{{ $log->description }}</p><p class="mt-0.5 text-xs text-muted">{{ $log->created_at->diffForHumans() }}</p></div>
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif
    </aside>

    {{-- Settings --}}
    <div class="min-w-0 space-y-6">
        <section class="a-card">
            <div class="a-card-head">
                <div>
                    <h2 class="a-section-title flex items-center gap-2"><x-icon name="user" class="size-4 text-lagoon-600" /> Account details</h2>
                    <p class="text-xs text-muted">Your name is shown in the admin and in the activity log.</p>
                </div>
            </div>
            <form method="POST" action="{{ route('admin.profile.update') }}" class="a-card-pad space-y-4">
                @csrf @method('PUT')
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-admin.input name="name" label="Name" :value="$user->name" required autocomplete="name" />
                    <x-admin.input name="email" type="email" label="Login email" :value="$user->email" required autocomplete="email" />
                </div>
                <div class="flex justify-end"><button class="a-btn a-btn-primary">Save details</button></div>
            </form>
        </section>

        <section class="a-card" x-data="{ open: @js($pwError), show: false, pw: '' }">
            <div class="a-card-head">
                <div>
                    <h2 class="a-section-title flex items-center gap-2"><x-icon name="shield" class="size-4 text-lagoon-600" /> Password</h2>
                    <p class="text-xs text-muted">Use at least 10 characters with upper and lower case letters and numbers.</p>
                </div>
                <button type="button" class="a-btn a-btn-secondary a-btn-sm" x-show="!open" @click="open = true; $nextTick(() => $refs.current.focus())">Change password</button>
            </div>
            <form method="POST" action="{{ route('admin.profile.update') }}" class="a-card-pad space-y-4" x-show="open" x-collapse x-cloak>
                @csrf @method('PUT')
                <input type="hidden" name="name" value="{{ $user->name }}">
                <input type="hidden" name="email" value="{{ $user->email }}">
                <div>
                    <label for="current_password" class="a-label">Current password</label>
                    <input id="current_password" x-ref="current" :type="show ? 'text' : 'password'" name="current_password" class="a-input" autocomplete="current-password">
                    @error('current_password')<p class="a-error">{{ $message }}</p>@enderror
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="password" class="a-label">New password</label>
                        <input id="password" :type="show ? 'text' : 'password'" name="password" x-model="pw" class="a-input" autocomplete="new-password">
                        @php $rules = "[pw.length >= 10, /[a-z]/.test(pw) && /[A-Z]/.test(pw), /\\d/.test(pw)]"; @endphp
                        <div class="mt-2 flex gap-1" aria-hidden="true">
                            <template x-for="i in 3"><span class="h-1 flex-1 rounded-full transition-colors" :class="{{ $rules }}.filter(Boolean).length >= i ? ({{ $rules }}.filter(Boolean).length === 3 ? 'bg-emerald-500' : 'bg-amber-400') : 'bg-line'"></span></template>
                        </div>
                        <ul class="mt-2 space-y-0.5 text-xs">
                            @foreach (['10+ characters', 'Upper and lower case', 'A number'] as $i => $rule)
                                <li class="flex items-center gap-1.5" :class="{{ $rules }}[{{ $i }}] ? 'text-emerald-700' : 'text-muted'"><x-icon name="check" class="size-3.5" /> {{ $rule }}</li>
                            @endforeach
                        </ul>
                        @error('password')<p class="a-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="password_confirmation" class="a-label">Repeat new password</label>
                        <input id="password_confirmation" :type="show ? 'text' : 'password'" name="password_confirmation" class="a-input" autocomplete="new-password">
                    </div>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" x-model="show" class="accent-lagoon-600"> Show passwords</label>
                    <div class="flex gap-2">
                        <button type="button" class="a-btn a-btn-ghost" @click="open = false; pw = ''">Cancel</button>
                        <button class="a-btn a-btn-primary">Update password</button>
                    </div>
                </div>
            </form>
        </section>

@php
    $canB = $user->hasPermission('bookings');
    $canI = $user->hasPermission('inquiries');
@endphp
@if ($canB || $canI)
<section id="notifiche" class="a-card a-card-pad scroll-mt-24">
    <h2 class="a-section-title flex items-center gap-2"><x-icon name="bell" class="size-4 text-lagoon-600" /> Email notifications</h2>
    <p class="mt-1 text-sm text-muted">Choose what you want to receive by email as soon as it arrives from the website.</p>
    <form method="POST" action="{{ route('admin.profile.notifications') }}" class="mt-5 space-y-4" x-data="{ b: @js((bool) old('notify_bookings', $user->notify_bookings)), i: @js((bool) old('notify_inquiries', $user->notify_inquiries)) }">
        @csrf @method('PUT')
        @foreach (array_filter([
            $canB ? ['notify_bookings', 'b', 'New booking requests', 'An email with the booking details every time someone books from the website.', 'ticket'] : null,
            $canI ? ['notify_inquiries', 'i', 'New inquiries and quote requests', 'An email every time someone writes from the contact form or asks for a quote.', 'inbox'] : null,
        ]) as [$field, $var, $title, $text, $icon])
            <label class="flex cursor-pointer items-start gap-4 rounded-xl border p-4 transition-colors" :class="{{ $var }} ? 'border-lagoon-300 bg-lagoon-50/60' : 'border-line hover:bg-canvas'">
                <input type="hidden" name="{{ $field }}" value="0">
                <input type="checkbox" name="{{ $field }}" value="1" x-model="{{ $var }}" class="sr-only">
                <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-lg bg-white text-lagoon-600 ring-1 ring-line"><x-icon :name="$icon" class="size-5" /></span>
                <span class="flex-1"><span class="block text-sm font-semibold text-slate-900">{{ $title }}</span><span class="mt-0.5 block text-sm text-muted">{{ $text }}</span></span>
                <span class="relative mt-1 inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors" :class="{{ $var }} ? 'bg-lagoon-600' : 'bg-slate-300'" aria-hidden="true">
                    <span class="inline-block size-4 rounded-full bg-white shadow transition-transform" :class="{{ $var }} ? 'translate-x-6' : 'translate-x-1'"></span>
                </span>
            </label>
        @endforeach
        <div x-show="b || i" x-transition.opacity>
            <x-admin.input name="notification_email" type="email" label="Send them to" :value="$user->notification_email" :placeholder="$user->email"
                help="Leave empty to use your login email ({{ $user->email }}). You can enter another address, e.g. a shared bookings mailbox." />
        </div>
        <button class="a-btn a-btn-primary">Save notifications</button>
    </form>
</section>
@endif
    </div>
</div>
@endsection
