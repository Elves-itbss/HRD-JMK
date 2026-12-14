<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Division extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'name', 'manager_id', 'finance_access'];

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }
}
