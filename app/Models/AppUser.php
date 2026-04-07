<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Notifications\Notifiable;

class AppUser extends Authenticatable
{
    use HasFactory, HasApiTokens, Notifiable;

    protected $table = 'app_users';

    protected $fillable = [
        'name',
        'email',
        'password',
        'contact',
        'country',
        'province',
        'city',
        'token',
        'device',
        'status',
    ];

    // Add any other necessary methods or relationships here
}

?>