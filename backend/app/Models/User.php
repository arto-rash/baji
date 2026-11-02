<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements FilamentUser, HasName
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory;

    protected $guarded = ['id', 'role', 'plan', 'plan_renews_at'];

    protected $attributes = ['role' => 'member', 'plan' => 'free'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'plan_renews_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->role === 'admin';
    }

    public function getFilamentName(): string
    {
        return $this->nickname;
    }

    public function isAdult(): bool
    {
        return $this->age_group === 'adult';
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    public function periodLogs(): HasMany
    {
        return $this->hasMany(PeriodLog::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function consultant(): HasOne
    {
        return $this->hasOne(Consultant::class);
    }
}
