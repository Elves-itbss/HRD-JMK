<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Division;
use App\Models\Employee;
use App\Models\StaffRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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
        $this->assertDatabaseCount('employees', 18);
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

    public function test_each_manager_can_review_both_demo_requests_without_reseeding_decisions(): void
    {
        $this->seed();
        foreach (Division::all() as $division) {
            $manager = Employee::findOrFail($division->manager_id)->account;
            $login = User::whereEmail(strtolower($division->name).'.employee@example.com')->sole();
            $person = $login->staff;
            $this->assertSame($division->id, $person->division_id);
            $this->assertTrue(Hash::check('password', $login->password));
            $items = StaffRequest::where('employee_id', $person->id)->where('status', 'Pending')->get();
            $this->assertEqualsCanonicalizing(['Leave', 'Expense'], $items->pluck('kind')->all());
            $this->actingAs($manager)->get('/portal/requests')->assertOk()->assertSee($person->name);
            foreach ($items as $item) {
                $this->post('/review/'.$item->id, ['status' => $item->kind === 'Leave' ? 'Approved' : 'Rejected'])->assertSessionHasNoErrors();
            }
        }
        $this->seed();
        $this->assertDatabaseCount('staff_requests', 13);
        $this->assertSame(6, StaffRequest::whereStatus('Approved')->count());
        $this->assertSame(6, StaffRequest::whereStatus('Rejected')->count());
    }
}
