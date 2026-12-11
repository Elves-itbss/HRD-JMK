<?php

namespace Database\Seeders;

use App\Models\Division;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DivisionManagerSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }
        $owner = User::whereEmail('test@example.com')->firstOrFail();
        DB::transaction(function () use ($owner) {
            foreach (['Finance' => 'Ayu Pratama', 'People' => 'Gita Maharani', 'Engineering' => 'Bima Santoso', 'Operations' => 'Hendra Kusuma', 'Sales' => 'Joko Nugroho', 'Design' => 'Intan Sari'] as $name => $key) {
                $division = Division::where('user_id', $owner->id)->whereName($name)->whereNull('manager_id')->first();
                $person = Employee::where('user_id', $owner->id)->where('demo_key', $key)->where('active', true)->first();
                if (! $division || ! $person) {
                    continue;
                }
                $email = $name === 'Finance' ? 'manager@example.com' : strtolower($name).'.manager@example.com';
                if (! $person->account_id) {
                    if (User::whereEmail($email)->exists()) {
                        continue;
                    }
                    $person->account_id = User::create(['name' => $person->name, 'email' => $email, 'password' => 'password'])->id;
                    $person->save();
                }
                if ($person->account->email === $email) {
                    $division->update(['manager_id' => $person->id]);
                }
            }
        });
    }
}
