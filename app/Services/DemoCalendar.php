<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\StaffRequest;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DemoCalendar
{
    public function refresh(User $owner): void
    {
        if (! app()->environment('local') || $owner->email !== 'test@example.com') {
            return;
        }
        $now = now(config('hr.timezone'))->toImmutable();
        $key = 'demo-calendar-'.$owner->id.'-'.$now->toDateString().'-'.$now->hour;
        Cache::remember($key, $now->addHour(), function () use ($owner, $now) {
            DB::transaction(function () use ($owner, $now) {
                foreach (Employee::where('user_id', $owner->id)->whereNotNull('demo_key')->where('active', true)->get() as $person) {
                    if (! $person->employee_code) {
                        $code = 'DEMO-'.str_pad((string) $person->id, 4, '0', STR_PAD_LEFT);
                        if (! Employee::where('user_id', $owner->id)->where('employee_code', $code)->exists()) {
                            $person->update(['employee_code' => $code]);
                        }
                    }
                    for ($offset = 6; $offset >= 0; $offset--) {
                        $day = $now->subDays($offset);
                        if (($person->joined && $day->toDateString() < $person->joined) || $day->isWeekend() || (! $offset && ($person->account_id || $now->format('H:i') < $person->shift_end))) {
                            continue;
                        }
                        $late = ($day->day + $person->id) % 5 === 0;
                        $arrival = $day->setTimeFromTimeString($person->shift_start)->addMinutes($late ? 8 : 0)->format('H:i');
                        $person->attendances()->firstOrCreate(['day' => $day->toDateString()], ['arrival' => $arrival, 'departure' => $person->shift_end, 'status' => $late ? 'Late' : 'Present', 'overtime' => 0]);
                    }
                    if (str_ends_with($person->demo_key, '.employee')) {
                        $monthly = StaffRequest::where('employee_id', $person->id)->where('created_at', '>=', $now->startOfMonth())->pluck('kind');
                        if (! $monthly->contains('Expense')) {
                            StaffRequest::create(['employee_id' => $person->id, 'kind' => 'Expense', 'reason' => 'Demo · Monthly transport', 'amount' => 125000]);
                        }
                        $day = $now->addWeekdays(3);
                        $busy = StaffRequest::where('employee_id', $person->id)->where('kind', 'Leave')->whereIn('status', ['Approved', 'Pending'])->where('starts', '<=', $day->toDateString())->where('ends', '>=', $day->toDateString())->exists();
                        if (! $monthly->contains('Leave') && ! $busy && $person->balance($day->year) > 0) {
                            StaffRequest::create(['employee_id' => $person->id, 'kind' => 'Leave', 'reason' => 'Demo · Personal day', 'starts' => $day->toDateString(), 'ends' => $day->toDateString(), 'days' => 1]);
                        }
                    }
                    $period = $now->subMonthNoOverflow()->format('Y-m');
                    if (! $person->joined || substr($person->joined, 0, 7) <= $period) {
                        $defaults = $owner->hr_settings ?? [];
                        $minutes = $person->attendances()->where('day', 'like', $period.'-%')->sum('overtime');
                        $pay = ['base' => $person->salary, 'bonus' => $defaults['bonus'] ?? 0, 'tax' => $defaults['tax'] ?? 0, 'deduction' => $defaults['deduction'] ?? 0, 'overtime_pay' => round($minutes * ($defaults['overtime_rate'] ?? 0) / 60, 2)];
                        if ($pay['base'] + $pay['bonus'] + $pay['overtime_pay'] >= $pay['tax'] + $pay['deduction']) {
                            $person->payslips()->firstOrCreate(['period' => $period], $pay);
                        }
                    }
                }
            });

            return true;
        });
    }
}
