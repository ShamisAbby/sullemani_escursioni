<?php

namespace App\Models;

use App\Enums\Permission;
use App\Enums\Role;
use App\Exceptions\SuperAdminProtectionException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Note: "role", "permissions", "is_active" and "super_admin_slot" are deliberately
     * NOT mass assignable. They are only changed through explicit, authorised code paths.
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Set by the "admin:recover-super-admin" console command only.
     */
    public static bool $allowSuperAdminTransfer = false;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'permissions' => 'array',
            'is_active' => 'boolean',
            'notify_bookings' => 'boolean',
            'notify_inquiries' => 'boolean',
            'role' => Role::class,
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (User $user) {
            $isSuper = $user->role === Role::SuperAdmin;

            // The slot column mirrors the role; its unique index enforces a single Super Admin.
            $user->super_admin_slot = $isSuper ? 1 : null;

            if ($isSuper) {
                $user->is_active = true;
            }

            if ($user->exists && $user->isDirty('role') && ! static::$allowSuperAdminTransfer) {
                $original = $user->getOriginal('role');
                $originalValue = $original instanceof Role ? $original : Role::tryFrom((string) $original);

                if ($originalValue === Role::SuperAdmin || $isSuper) {
                    throw new SuperAdminProtectionException('The Super Admin role cannot be assigned or removed here.');
                }
            }

            if (! $user->exists && $isSuper && ! static::$allowSuperAdminTransfer
                && static::query()->where('role', Role::SuperAdmin->value)->exists()) {
                throw new SuperAdminProtectionException('A Super Admin already exists.');
            }
        });

        static::deleting(function (User $user) {
            // Check the stored record, not only the (possibly modified) in-memory model
            $stored = static::query()->whereKey($user->getKey())->value('role');
            $stored = $stored instanceof Role ? $stored : Role::tryFrom((string) $stored);
            if ($user->isSuperAdmin() || $stored === Role::SuperAdmin) {
                throw new SuperAdminProtectionException('The Super Admin cannot be deleted.');
            }
        });
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === Role::SuperAdmin;
    }

    public function hasPermission(Permission|string $permission): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->isSuperAdmin()) {
            return true;
        }

        $key = $permission instanceof Permission ? $permission->value : $permission;

        return in_array($key, $this->permissions ?? [], true);
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\AdminResetPassword($token));
    }

    public function roleLabel(): string
    {
        return $this->role?->label() ?? '—';
    }

    public function avatarUrl(): ?string
    {
        return $this->avatar_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($this->avatar_path) : null;
    }

    public function initials(): string
    {
        return collect(preg_split('/\s+/', trim((string) $this->name)))->filter()->take(2)
            ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') ?: '?';
    }

    /** Address used for booking / inquiry notifications (defaults to the login email). */
    public function notificationAddress(): string
    {
        return $this->notification_email ?: $this->email;
    }
}
