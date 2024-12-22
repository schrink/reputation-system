<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegistrationLink extends Model
{
    protected $fillable = ['token', 'max_uses', 'uses'];

    public function isAvailable()
    {
        return $this->uses < $this->max_uses;
    }
}
