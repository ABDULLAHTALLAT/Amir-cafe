<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

/** A person who orders from the phone menu. */
class Customer extends Authenticatable
{
    protected $fillable = ['name', 'phone', 'password', 'address', 'lat', 'lng'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'lat' => 'float', 'lng' => 'float'];
    }

    public function orders()
    {
        return $this->hasMany(OnlineOrder::class);
    }
}
