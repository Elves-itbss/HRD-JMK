<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bulletin extends Model
{
    protected $fillable = ['user_id', 'employee_id', 'kind', 'body', 'survey_id', 'rating'];

    protected $casts = ['body' => 'encrypted'];
}
