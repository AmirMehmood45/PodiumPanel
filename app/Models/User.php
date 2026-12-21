<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use OwenIt\Auditing\Contracts\Auditable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable([
    'name',
    'email',
    'password',
    'phone',
    'company',
    'country',
    'address1',
    'address2',
    'city',
    'state',
    'postal_code',
    'status',
    'referred_by',
    'github_id',
    'google_id',
])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable implements Auditable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, HasRoles, \OwenIt\Auditing\Auditable;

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
            'opt_in_marketing' => 'boolean',
            'notification_preferences' => 'array',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    public function services()
    {
        return $this->hasMany(ClientService::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function paymentMethods()
    {
        return $this->hasMany(PaymentMethod::class);
    }

    public function activityLogs()
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function parent()
    {
        return $this->belongsTo(User::class, 'parent_id');
    }

    public function subAccounts()
    {
        return $this->hasMany(User::class, 'parent_id');
    }

    public function subAccountPermissions()
    {
        return $this->hasOne(SubAccountPermission::class);
    }

    public function isSubAccount()
    {
        return !is_null($this->parent_id);
    }

    public function getOwnerId()
    {
        return $this->parent_id ?? $this->id;
    }

    public function domains()
    {
        return $this->hasMany(Domain::class);
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }

    public function getCurrencyAttribute($value)
    {
        return \App\Models\Setting::where('key', 'currency_code')->value('value') ?? $value;
    }
}
