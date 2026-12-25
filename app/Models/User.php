<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'session_revision', 'partner_suspension_reason', 'profile_photo_path'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** @return HasMany<Destination, $this> */
    public function createdDestinations(): HasMany
    {
        return $this->hasMany(Destination::class, 'created_by');
    }

    /** @return HasMany<Umkm, $this> */
    public function umkms(): HasMany
    {
        return $this->hasMany(Umkm::class, 'owner_id');
    }

    /** @return HasMany<PartnerApplication, $this> */
    public function partnerApplications(): HasMany
    {
        return $this->hasMany(PartnerApplication::class);
    }

    public function hasPendingPartnerApplication(): bool
    {
        return $this->partnerApplications()->where('status', PartnerApplication::STATUS_PENDING)->exists();
    }

    public function isSuspendedPartner(): bool
    {
        return $this->role === 'mitra' && $this->partner_suspended_at !== null;
    }

    public function revokeSessions(): void
    {
        $this->session_revision = (int) $this->session_revision + 1;
        $this->setRememberToken(Str::random(60));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'session_revision' => 'integer',
            'partner_suspended_at' => 'datetime',
        ];
    }
}
