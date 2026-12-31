<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use App\Models\Order;
use Illuminate\Contracts\Translation\HasLocalePreference;

#[Fillable(['name', 'phone', 'password', 'address'])]
#[Hidden(['password', 'remember_token', 'fcm_token'])]
class User extends Authenticatable implements HasLocalePreference
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'phone_verified_at' => 'datetime',
        ];
    }
    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function favorites()
    {
        return $this->belongsToMany(Book::class, 'favorites');
    }

    public function isOwner(): bool
    {
        return $this->role === 'owner';
    }

    public function claimFcmToken(string $token): void
    {
        // a device token belongs to one account: remove it from anyone else
        static::where('fcm_token', $token)->where('id', '!=', $this->id)->update(['fcm_token' => null]);

        $this->forceFill(['fcm_token' => $token])->save();
    }

    public function clearFcmToken(): void
    {
        $this->forceFill(['fcm_token' => null])->save();
    }

    public function hasVerifiedPhone(): bool
    {
        return $this->phone_verified_at !== null;
    }

    public function markPhoneAsVerified(): void
    {
        $this->forceFill(['phone_verified_at' => now()])->save();
    }
    public function preferredLocale(): string
    {
        return $this->locale ?? 'ar';
    }

    public function updateLocale(string $locale): void
    {
        $this->forceFill(['locale' => $locale])->save();
    }
}
