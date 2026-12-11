<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    protected $fillable = ['day', 'status', 'arrival', 'departure', 'location', 'overtime'];

    protected $casts = ['location' => 'encrypted'];
}
