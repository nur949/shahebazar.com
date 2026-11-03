<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Mailbox extends Model
{
    protected $fillable = ['address', 'name', 'password'];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return ['password' => 'encrypted'];
    }

    public function getLabelAttribute(): string
    {
        return Str::ucfirst(Str::before($this->address, '@'));
    }
}
