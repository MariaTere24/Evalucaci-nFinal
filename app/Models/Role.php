<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    use HasFactory;

    protected $table = 'roles';
    protected $primaryKey = 'idrol_INT';

    protected $fillable = [
        'name',
    ];

    // Relación muchos a muchos con Users
    public function users()
    {
        return $this->belongsToMany(
            User::class,
            'roles_users',
            'roles_idrol_INT',
            'user_iduser_INT'
        );
    }
}