<?php

namespace Database\Seeders;

use App\Models\Division;
use App\Models\Employee;
use App\Models\StaffRequest;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ApprovalDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $owner = User::whereEmail('test@example.com')->firstOrFail();
        $examples = [
            'Design' => ['Nadia Utami', 'Visual Designer', 'Design workshop materials', 185000],
            'Engineering' => ['Rizky Anwar', 'Software Engineer', 'USB-C adapter', 195000],
            'Finance' => ['Sinta Rahayu', 'Finance Assistant', 'Document courier', 65000],
            'Operations' => ['Agus Setiawan', 'Operations Coordinator', 'Warehouse visit transport', 145000],
            'People' => ['Maya Kusuma', 'HR Assistant', 'Recruitment event supplies', 230000],
            'Sales' => ['Rani Wulandari', 'Sales Associate', 'Customer meeting lunch', 175000],
        ];

        DB::transaction(function () use ($owner, $examples) {
            $today = now(config('hr.timezone'))->toImmutable()->startOfDay();
            $offset = 3;
            foreach ($examples as $divisionName => [$name, $position, $reason, $amount]) {
                $division = Division::where('user_id', $owner->id)->whereName($divisionName)->whereNotNull('manager_id')->first();
                $key = strtolower($divisionName).'.employee';
                $email = $key.'@example.com';

                // Only provision new demo identities. Never attach an existing login or reset a decision.
                if (! $division || User::whereEmail($email)->exists() ||
                    Employee::where('user_id', $owner->id)->where('demo_key', $key)->exists()) {
                    continue;
                }

                $login = User::create(['name' => $name, 'email' => $email, 'password' => 'password']);
                $employee = new Employee([
                    'name' => $name, 'position' => $position, 'division_id' => $division->id,
                    'manager_id' => $division->manager_id, 'salary' => 7500000,
                    'joined' => $today->subMonthsNoOverflow(6)->toDateString(), 'active' => true,
                ]);
                $employee->demo_key = $key;
                $employee->user_id = $owner->id;
                $employee->account_id = $login->id;
                $employee->save();

                $day = $today->addWeekdays($offset++)->toDateString();
                StaffRequest::create([
                    'employee_id' => $employee->id, 'kind' => 'Leave', 'reason' => 'Personal day',
                    'starts' => $day, 'ends' => $day, 'days' => 1,
                ]);
                StaffRequest::create([
                    'employee_id' => $employee->id, 'kind' => 'Expense', 'reason' => $reason, 'amount' => $amount,
                ]);
            }
        });
    }
}
