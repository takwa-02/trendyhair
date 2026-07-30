<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Permission\Traits\HasRoles;
use Laravel\Passport\HasApiTokens;

class Admin extends Model implements Authenticatable
{
    use HasFactory, HasRoles, SoftDeletes, HasApiTokens;

    protected $guarded = [];
    protected $guard = 'admin';
    protected $hidden = [
        'password',
    ];
    // Automatically casts 'created_at' and 'updated_at' to Carbon instances
    protected $casts = [
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    public function getCreatedAtAttribute($value)
    {
        return \Carbon\Carbon::parse($value)->format('Y-m-d H:i:s');
    }

    public function getUpdatedAtAttribute($value)
    {
        return \Carbon\Carbon::parse($value)->format('Y-m-d H:i:s');
    }

    public function getAuthIdentifierName()
    {
        return 'id';
    }

    // fixme why is this needed, maybe replace with actual model column $this->{column}
    public function getAuthIdentifier()
    {
        return $this->id;
    }

    // fixme why is this needed, maybe replace with actual model column $this->{column}
    public function getAuthPassword()
    {
        return $this->password;
    }

    // fixme why is this needed, maybe replace with actual model column $this->{column}
    public function getRememberToken()
    {
        return $this->remember_token;
    }

    // fixme why is this needed, maybe replace with actual model column $this->{column}
    public function setRememberToken($value)
    {
        $this->remember_token = $value;
    }

    // fixme why is this needed, maybe replace with actual model column $this->{column}
    public function getRememberTokenName()
    {
        return 'remember_token';
    }

    public function getAuthPasswordName()
    {
        // TODO: Implement getAuthPasswordName() method.
        return 'password';
    }

    public function scopeAdmin()
    {
        return $this->where('type', 'admin');
    }

    function getPhotoAttribute($value)
    {
        if (isset($value)) {
            return storageUrl($value);
        }

        return url('assets/img/unknown.svg');
    }

    public function findForPassport($username)
    {
        return static::query()
            ->where('phone', $username)
            ->orWhere('username', $username)
            ->orWhere('email', $username)
            ->first();
    }
}
