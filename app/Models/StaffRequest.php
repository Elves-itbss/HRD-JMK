<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffRequest extends Model
{
    protected $fillable = ['employee_id', 'kind', 'reason', 'starts', 'ends', 'amount', 'days'];

    protected $casts = ['reason' => 'encrypted'];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
