<?php

namespace Database\Seeders;

use App\Models\Bulletin;
use App\Models\Division;
use App\Models\Employee;
use App\Models\StaffRequest;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        DB::transaction(function () {
            $user = User::firstOrCreate(['email' => 'test@example.com'], ['name' => 'Test User', 'password' => 'password']);
            $newDemo = ! Employee::where('user_id', $user->id)->whereNotNull('demo_key')->exists();
            $today = now(config('hr.timezone'))->toImmutable()->startOfDay();

            $team = [
                ['Ayu Pratama', 'People', 'HR Manager', 12500000],
                ['Bima Santoso', 'Engineering', 'Backend Engineer', 11000000],
                ['Citra Lestari', 'Finance', 'Accountant', 8500000],
                ['Dimas Wijaya', 'Operations', 'Warehouse Coordinator', 6500000],
                ['Eka Putri', 'Sales', 'Account Executive', 7750000],
                ['Farhan Hadi', 'Engineering', 'QA Analyst', 9000000],
                ['Gita Maharani', 'People', 'Recruiter', 7250000],
                ['Hendra Kusuma', 'Operations', 'Shift Supervisor', 8250000],
                ['Intan Sari', 'Design', 'Product Designer', 10500000],
                ['Joko Nugroho', 'Sales', 'Sales Manager', 13500000],
                ['Kartika Dewi', 'Finance', 'Payroll Officer', 8000000],
                ['Lukman Arif', 'Operations', 'Logistics Assistant', 6000000],
            ];

            foreach ($team as $index => [$name,$department,$position,$salary]) {
                $division = Division::firstOrCreate(['user_id' => $user->id, 'name' => $department], ['finance_access' => $department === 'Finance']);
                $person = Employee::firstOrCreate(
                    ['user_id' => $user->id, 'demo_key' => $name],
                    compact('name', 'position', 'salary') + ['division_id' => $division->id, 'active' => $index !== 11]
                );

                if ($index === 0 || $index === 10) {
                    $email = $index === 0 ? 'manager@example.com' : 'employee@example.com';
                    if (! $person->account_id && ! User::where('email', $email)->exists()) {
                        $person->account_id = User::create(['name' => $name, 'email' => $email, 'password' => 'password'])->id;
                        $person->manager_id = $index === 0 ? null : $manager->id;
                        $person->contract = 'Permanent';
                        $person->joined = $today->subYear()->toDateString();
                        $person->save();
                        if ($index === 10) {
                            Bulletin::create(['user_id' => $user->id, 'kind' => 'Pulse survey', 'body' => 'How manageable was your workload this week?']);
                            Bulletin::create(['user_id' => $user->id, 'employee_id' => $person->id, 'kind' => 'Letter', 'body' => 'Sample employment confirmation for the payroll team. Demo only.']);
                            StaffRequest::create(['employee_id' => $person->id, 'kind' => 'Expense', 'reason' => 'Client visit · train fare', 'amount' => 125000]);
                            Bulletin::create(['user_id' => $user->id, 'employee_id' => $person->id, 'kind' => 'Onboarding', 'body' => 'Review the leave policy and update your emergency contact.']);
                            Bulletin::create(['user_id' => $user->id, 'kind' => 'Policy', 'body' => 'Submit annual leave in Requests. Pending days are reserved until a decision is made.']);

                        }
                    }
                    if ($index === 0) {
                        $manager = $person;
                    }
                }

                for ($offset = 0; $offset < 30; $offset++) {
                    $day = $today->subDays($offset);
                    if (($offset > 0 && $day->isWeekend()) || (! $person->active && $day->isSameMonth($today)) || ($offset === 0 && $index === 10)) {
                        continue;
                    }
                    $status = match (($index + 3 * $offset) % 13) {
                        1,5 => 'Late',
                        2 => 'Leave',
                        3 => 'Absent',
                        default => 'Present',
                    };
                    $arrival = match ($status) {
                        'Present' => sprintf('08:%02d', 35 + ($index + $offset) % 25),
                        'Late' => sprintf('09:%02d', 10 + ($index + $offset) % 35),
                        default => null,
                    };
                    $departure = $arrival && ($offset > 0 || $index !== 0) ? sprintf('17:%02d', ($index + $offset) % 45) : null;
                    $person->attendances()->firstOrCreate(['day' => $day->toDateString()], [
                        'status' => $status,
                        'arrival' => $arrival,
                        'departure' => $departure, 'overtime' => $person->extraMinutes($departure),
                    ]);
                }

                for ($month = 0; $month < 3; $month++) {
                    if ($month === 0 && (! $person->active || $index === 10)) {
                        continue;
                    }
                    $person->payslips()->firstOrCreate(['period' => $today->subMonthsNoOverflow($month)->format('Y-m')], [
                        'base' => $person->salary, 'tax' => $index === 10 ? 150000 : 0,
                        'bonus' => (($index + $month) % 4) * 250000,
                        'deduction' => (($index + $month) % 3) * 100000,
                    ]);
                }
            }
            if ($newDemo) {
                $this->call(DivisionManagerSeeder::class);
            }
            $this->call(ApprovalDemoSeeder::class);
        });
    }
}
