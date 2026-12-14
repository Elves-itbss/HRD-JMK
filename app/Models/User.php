<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'otp_secret'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed', 'otp_secret' => 'encrypted', 'hr_settings' => 'array',
        ];
    }

    public function staff(): HasOne
    {
        return $this->hasOne(Employee::class, 'account_id');
    }

    public function managedDivisions(): Builder
    {
        $staff = $this->staff;

        return Division::where('user_id', $staff?->user_id)->where('manager_id', $staff?->id);
    }

    public function managedEmployees(): Builder
    {
        $staff = $this->staff;

        return Employee::where('user_id', $staff?->user_id ?? $this->id)
            ->when($staff, fn ($query) => $query->whereKeyNot($staff->id)->whereIn('division_id', $this->managedDivisions()->select('id')));
    }

    public function canManagePayroll(): bool
    {
        return ! $this->staff || $this->managedDivisions()->where('finance_access', true)->exists();
    }

    public function workspaceOwner(): self
    {
        return $this->staff ? self::findOrFail($this->staff->user_id) : $this;
    }
}
