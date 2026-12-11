<?php

namespace Tests\Feature;

use App\Models\Division;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HrTest extends TestCase
{
    use RefreshDatabase;

    public function test_workspace_flow(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/')->assertOk()->assertSee('directory is empty');
        $data = ['name' => 'Sam Lee', 'position' => 'Engineer', 'division_id' => Division::create(['user_id' => auth()->id(), 'name' => 'Product'])->id, 'salary' => '20000.25', 'active' => 1];
        $this->post('/employees', $data)->assertRedirect('/Employees');
        $id = Employee::sole()->id;
        $day = now(config('hr.timezone'))->toDateString();
        $this->post("/attendance/$id", ['day' => $day, 'status' => 'Present', 'arrival' => '09:00', 'departure' => '08:00'])->assertSessionHasErrors('departure');
        $this->post("/attendance/$id", ['day' => $day, 'status' => 'Leave'])->assertSessionHasNoErrors();
        $this->post("/attendance/$id", ['day' => $day, 'status' => 'Present', 'arrival' => '09:00', 'departure' => '17:00'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('attendances', 1);
        $this->assertDatabaseHas('attendances', ['status' => 'Present']);
        $pay = ['period' => substr($day, 0, 7), 'bonus' => '500.20', 'deduction' => 100];
        $this->post("/payroll/$id", $pay)->assertSessionHasNoErrors();
        $this->post("/employees/$id", ['salary' => 30000] + $data)->assertSessionHasNoErrors();
        $this->post("/payroll/$id", ['bonus' => 250] + $pay)->assertSessionHasNoErrors();
        $this->post("/payroll/$id", ['deduction' => 50000] + $pay)->assertSessionHasErrors('deduction');
        $this->assertDatabaseCount('payslips', 1);
        foreach (['/', '/Employees', '/Attendance', '/Payroll'] as $url) {
            $this->get($url)->assertOk()->assertSee('Sam Lee');
        }
        $this->get('/Payroll')->assertSee('20.150,25');
        $this->actingAs(User::factory()->create());
        $this->get('/Payroll')->assertDontSee('Sam Lee');
        foreach (['employees', 'payroll', 'attendance'] as $route) {
            $this->post("/$route/$id", $data)->assertNotFound();
        }
    }
}
