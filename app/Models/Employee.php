<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    protected $fillable = ['name', 'division_id', 'position', 'salary', 'active', 'manager_id', 'contract', 'expires', 'joined', 'exited', 'shift_start', 'shift_end', 'allowance', 'employee_code', 'contract_review'];

    protected $casts = ['contact' => 'encrypted:array'];

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(User::class, 'account_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function payslips(): HasMany
    {
        return $this->hasMany(Payslip::class);
    }

    public function balance(int $year): int
    {
        return $this->allowance - StaffRequest::where('employee_id', $this->id)->where('kind', 'Leave')->whereYear('starts', $year)->whereIn('status', ['Pending', 'Approved'])->sum('days');
    }

    public function extraMinutes(?string $out, ?string $arrival = null): int
    {
        return $out ? max(0, (int) ((strtotime($out) - max(strtotime($this->shift_end), strtotime($arrival ?? $this->shift_end))) / 60)) : 0;
    }
}
