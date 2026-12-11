<?php

namespace Tests\Feature;

use App\Models\Division;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_is_closed(): void
    {
        $this->get('/login')->assertOk()->assertDontSee('Sign up');
        $this->get('/register')->assertNotFound();
        $this->post('/register', ['email' => 'any@example.com', 'name' => 'Any', 'password' => 'password', 'password_confirmation' => 'password'])->assertNotFound();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_divisions_and_employee_logins_are_scoped(): void
    {
        $this->seed();
        $owner = User::whereEmail('test@example.com')->sole();
        $this->actingAs($owner)->post('/divisions', ['name' => 'Support'])->assertSessionHasNoErrors();
        $division = Division::whereName('Support')->sole();
        $this->post('/divisions', ['name' => 'Support'])->assertSessionHasErrors('name');
        $this->post("/divisions/$division->id", ['name' => 'Service'])->assertSessionHasNoErrors();
        $this->get('/Employees')->assertSee('Service')->assertSee('Create employee login');
        $employee = Employee::whereNull('account_id')->where('active', true)->first();
        $payload = ['email' => 'new@example.com', 'password' => 'sample-password'];
        $this->post("/accounts/$employee->id", $payload)->assertSessionHasNoErrors();
        $this->delete("/divisions/$employee->division_id")->assertSessionHasErrors('division');
        $this->actingAs(User::whereEmail('new@example.com')->sole())->get('/')->assertRedirect('/portal');
        $this->post('/divisions', ['name' => 'Other'])->assertForbidden();
        $this->post('/accounts/1', $payload)->assertForbidden();
        $this->actingAs(User::factory()->create())->post("/divisions/$division->id", ['name' => 'Invalid'])->assertNotFound();
        $this->post('/employees', ['name' => 'Name', 'position' => 'Role', 'active' => 1, 'salary' => 500, 'division_id' => $division->id])->assertSessionHasErrors('division_id');
        $this->actingAs($owner)->delete("/divisions/$division->id")->assertSessionHasNoErrors();
        $this->assertModelMissing($division);
    }
}
