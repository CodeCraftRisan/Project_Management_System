<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    protected $fillable = ['code', 'name', 'email', 'position', 'department', 'joined_on', 'active'];
    protected $casts = ['active' => 'boolean'];
}
