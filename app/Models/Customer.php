<?php

namespace App\Models;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/** Storefront shopper account (separate from admin users). */
class Customer extends Authenticatable
{
    use Notifiable;

    protected $fillable = ['name', 'phone', 'email', 'password', 'address', 'city', 'area', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Accounts added from the admin panel get a random password; the shopper resets it.
        static::creating(function (Customer $c) {
            if (! $c->password) {
                $c->password = \Illuminate\Support\Str::random(32);
            }
            $c->phone = bd_phone($c->phone) ?? $c->phone;
        });
    }

    public function orders()
    {
        return $this->hasMany(Order::class)->latest();
    }

    public function sendPasswordResetNotification($token): void
    {
        ResetPassword::createUrlUsing(fn ($user, string $token) => route('account.reset', ['token' => $token, 'email' => $user->email]));
        $this->notify(new ResetPassword($token));
    }
}
