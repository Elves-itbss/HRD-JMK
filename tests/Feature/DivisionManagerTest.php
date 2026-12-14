<?php

namespace Tests\Feature;

use App\Models\Division;
use App\Models\Employee;
use App\Models\StaffRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DivisionManagerTest extends TestCase
{
    use RefreshDatabase;

    public function test_managers_are_limited_to_assigned_divisions(): void
    {
        $this->seed();
        $this->assertSame(6, Division::whereNotNull('manager_id')->count());
        $manager = User::whereEmail('manager@example.com')->sole();
        $person = Employee::whereName('Citra Lestari')->sole();
        $other = Employee::whereName('Farhan Hadi')->sole();
        $other->update(['manager_id' => $manager->staff->id]);
        $this->actingAs($manager)->get('/portal/attendance')->assertOk()->assertSee($person->name)->assertDontSee($other->name);
        $data = ['day' => today()->toDateString(), 'status' => 'Present', 'arrival' => '09:00', 'departure' => '18:00'];
        $this->post("/attendance/$person->id", $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('attendances', ['employee_id' => $person->id, 'day' => $data['day'], 'overtime' => 60]);
        foreach ([$other, $manager->staff] as $blocked) {
            $this->post("/attendance/$blocked->id", $data)->assertNotFound();
            foreach (['Leave', 'Expense'] as $kind) {
                $item = StaffRequest::create(['employee_id' => $blocked->id, 'kind' => $kind, 'reason' => 'Private reason']);
                $response = $this->post("/review/$item->id", ['status' => 'Rejected']);
                if ($kind === 'Expense' && $blocked->id !== $manager->staff->id) {
                    $response->assertSessionHasNoErrors();
                    $this->assertSame('Rejected', $item->fresh()->status);
                } else {
                    $response->assertNotFound();
                }
            }
        }
        $this->get('/portal/requests')->assertOk()->assertSee('Client visit');
        $this->get('/Payroll')->assertOk();
        $this->actingAs(User::whereEmail('employee@example.com')->sole())->get('/portal/attendance')->assertForbidden();
    }

    public function test_hr_can_replace_or_clear_a_manager(): void
    {
        $this->seed();
        $division = Division::whereName('Finance')->sole();
        $admin = User::whereEmail('test@example.com')->sole();
        $new = User::whereEmail('people.manager@example.com')->sole();
        $old = User::whereEmail('manager@example.com')->sole();
        $url = "/divisions/$division->id";
        $this->actingAs($admin)->post($url, ['name' => 'Finance', 'manager_id' => Employee::whereNull('account_id')->first()->id])->assertSessionHasErrors('manager_id');
        $this->post($url, ['name' => 'Finance', 'manager_id' => $new->staff->id])->assertSessionHasNoErrors();
        $this->actingAs($old)->get('/portal/attendance')->assertForbidden();
        $this->get('/portal/requests')->assertDontSee('Client visit');
        $this->actingAs($new)->get('/portal/attendance')->assertOk()->assertSee('Kartika Dewi')->assertDontSee($new->staff->position);
        $this->get('/portal/requests')->assertSee('Client visit');
        $this->actingAs($admin)->post($url, ['name' => 'Finance', 'manager_id' => null])->assertSessionHasNoErrors();
        $this->actingAs($new)->get('/portal/requests')->assertDontSee('Client visit');
    }
}
