<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MetaConnectionSetting extends Model
{
    protected $fillable = ['name', 'app_id', 'app_secret', 'access_token', 'updated_by'];

    protected function casts(): array
    {
        return ['app_secret' => 'encrypted', 'access_token' => 'encrypted'];
    }
}
