<?php

namespace App\Models;

use App\Notifications\ResetPasswordPt;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

#[Fillable(['name', 'email', 'password', 'merchant_name', 'merchant_city', 'merchant_logo', 'pix_key', 'webhook_token', 'webhook_secret'])]
#[Hidden(['password', 'remember_token', 'webhook_secret'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'webhook_secret' => 'encrypted',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            $user->webhook_token ??= Str::random(32);
            $user->webhook_secret ??= Str::random(48);
            $user->merchant_name ??= mb_substr($user->name, 0, 25);
            $user->merchant_city ??= 'SAO PAULO';
        });
    }

    /** @return HasMany<Charge, $this> */
    public function charges(): HasMany
    {
        return $this->hasMany(Charge::class);
    }

    /** @return HasMany<PaymentEvent, $this> */
    public function paymentEvents(): HasMany
    {
        return $this->hasMany(PaymentEvent::class);
    }

    public function effectivePixKey(): string
    {
        return ($this->pix_key !== null && $this->pix_key !== '') ? $this->pix_key : (string) config('nulva.pix_key');
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordPt($token));
    }
}
