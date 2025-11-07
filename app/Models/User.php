<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'users';
    protected $primaryKey = 'iduser_INT';

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'address',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    
    public function roles()
    {
        return $this->belongsToMany(
            Role::class,
            'users_has_roles',
            'users_iduser_INT',
            'roles_idrole_INT'
        )->withTimestamps();
    }

   
    public function carts()
    {
        return $this->hasMany(Cart::class, 'users_iduser_INT', 'iduser_INT');
    }

 
    public function orders()
    {
        return $this->hasMany(Order::class, 'users_iduser_INT', 'iduser_INT');
    }

    
    public function hasRole($roleName)
    {
        return $this->roles()->where('name', $roleName)->exists();
    }

    
    public function hasAnyRole($roles)
    {
        return $this->roles()->whereIn('name', $roles)->exists();
    }
}