<?php

namespace App\Models;

//use Illuminate\Contracts\Auth\MustVerifyEmail;

use App\Models\System\Tenant;
use App\Utils\GlobalConstant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles, SoftDeletes;

    public $guard_name = 'web'; // Used for role and permissions

    // System constants
    const SYSTEM_USER = 'system_user';
    const SYSTEM_ADMIN = 'system_admin';
    const TENANT_ADMIN = 'tenant_admin';
    const SYSTEM_FILE_PATH = 'system/users';

    // Tenant constants
    const ADMIN = 'admin';
    const USER = 'user';
    const CUSTOMER = 'customer';
    const TENANT_FILE_PATH = 'users';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $guarded = ['id'];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    /*********************** Relations *************************/


    /**
     * User tenant
     *
     * @return HasOne
     */
    public function tenant(): HasOne
    {
        return $this->hasOne(Tenant::class, 'user_id');
    }

    /**
     * User other info
     *
     * @return HasOne
     */
    public function user_info(): HasOne
    {
        return $this->hasOne(UserInfo::class, 'user_id');
    }

    //addressable relation
    /**
     * Get the addressable model for the user.
     *
     * @return \Illuminate\Database\Eloquent\Relations\MorphTo
     */
    public function addresses()
    {
        return $this->morphMany(Address::class, 'addressable');
    }


    /*********************** Scopes *************************/
    /**
     * Scope a query to only include popular users.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeCustomer($query)
    {
        return $query->where('user_type', self::CUSTOMER);
    }

    /**
     * Scope a query to only include popular users.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeActive($query)
    {
        return $query->where('status', GlobalConstant::STATUS_ACTIVE);
    }

    /**
     * Scope a query to only include popular users.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeInactive($query)
    {
        return $query->where('status', GlobalConstant::STATUS_INACTIVE);
    }

}
