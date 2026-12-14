<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payslip extends Model
{
    protected $fillable = ['period', 'base', 'bonus', 'deduction', 'tax', 'overtime_pay'];

    public function netCents(): int
    {
        return (int) round($this->overtime_pay * 100) - (int) round($this->tax * 100) + (int) round($this->base * 100) + (int) round($this->bonus * 100) - (int) round($this->deduction * 100);
    }
}
