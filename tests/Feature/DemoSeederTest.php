<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_workspace_can_be_reseeded_without_losing_edits(): void
    {
        $other = User::factory()->create();
        $this->seed();
        $user = User::whereEmail('test@example.com')->sole();
        $this->assertTrue(auth()->attempt(['email' => $user->email, 'password' => 'password']));
        $today = now(config('hr.timezone'))->toDateString();
        $this->assertEqualsCanonicalizing(['Present', 'Late', 'Leave', 'Absent'], Attendance::where('day', $today)->distinct()->pluck('status')->all());
        $count = Attendance::count();
        $person = Employee::where('name', 'Ayu Pratama')->sole();
        $person->update(['name' => 'Edited']);
        $person->attendances()->where('day', $today)->update(['departure' => '18:00']);
        $person->payslips()->update(['bonus' => 123]);
        $this->seed();
        $this->assertDatabaseCount('employees', 12);
        $this->assertDatabaseCount('attendances', $count);
        $this->assertDatabaseCount('payslips', 34);
        $this->assertSame('Edited', $person->refresh()->name);
        $this->assertEquals(123, $person->payslips()->first()->bonus);
        $this->assertSame('18:00', $person->attendances()->where('day', $today)->sole()->departure);
        foreach (['/', '/Employees', '/Attendance', '/Payroll'] as $path) {
            $this->actingAs($user)->get($path)->assertOk()->assertSee('Edited');
            $this->actingAs($other)->get($path)->assertOk()->assertDontSee('Edited');
        }
    }
}
