<?php

namespace App\Models;

use App\Enums\RoleCode;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'divisi_id',
        'role_id',
        'kode_pegawai',
        'name',
        'email',
        'phone',
        'password',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function divisi(): BelongsTo
    {
        return $this->belongsTo(Divisi::class, 'divisi_id');
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function roleCode(): ?RoleCode
    {
        return $this->role?->kode;
    }

    public function hasRole(RoleCode|string ...$roles): bool
    {
        $current = $this->roleCode();
        if ($current === null) {
            return false;
        }

        foreach ($roles as $role) {
            $expected = $role instanceof RoleCode ? $role->value : $role;
            if ($current->value === $expected) {
                return true;
            }
        }

        return false;
    }

    public function dashboardRouteName(): string
    {
        return $this->role?->dashboard_route
            ?? $this->roleCode()?->dashboardRoute()
            ?? 'login';
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'user_id');
    }

    public function penugasanOperator(): HasMany
    {
        return $this->hasMany(PenugasanOperator::class, 'operator_id');
    }
}
