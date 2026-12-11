<?php

namespace Tests\Feature;

use App\Models\Bulletin;
use App\Models\Employee;
use App\Models\StaffRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class PortalTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $manager;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 12, 11)->setTime(8, 30));
        $this->seed();
        $this->admin = User::whereEmail('test@example.com')->sole();
        $this->manager = User::whereEmail('manager@example.com')->sole();
        $this->staff = User::whereEmail('employee@example.com')->sole();
    }

    public function test_role_pages_and_exports(): void
    {
        foreach ([$this->admin, $this->manager, $this->staff] as $user) {
            $this->actingAs($user);
            foreach (['/portal', '/portal/requests', '/portal/company', '/portal/security', '/updates'] as $url) {
                $this->get($url)->assertOk();
            }
        }
        $this->get('/')->assertRedirect('/portal');
        $this->get('/portal/profile')->assertOk()->assertSee('Download payslip');
        $this->get('/Employees')->assertForbidden();
        $this->post('/payroll/1')->assertForbidden();
        $this->get('/portal/reports')->assertForbidden();
        $this->get('/slips/'.$this->manager->staff->payslips()->first()->id)->assertNotFound();
        $this->get('/slips/'.$this->staff->staff->payslips()->first()->id)->assertDownload();
        $this->actingAs($this->admin)->get('/portal/reports')->assertOk();
        $this->get('/export/2026-12')->assertDownload();
        $this->get('/Employees')->assertOk();
        $this->get('/Payroll')->assertOk();
    }

    public function test_clock_and_private_contacts(): void
    {
        $this->actingAs($this->staff)->post('/profile', ['phone' => '081234567'])->assertSessionHasNoErrors();
        $person = $this->staff->staff->fresh();
        $this->assertSame('081234567', $person->contact['phone']);
        $this->assertStringNotContainsString('081234567', $person->getRawOriginal('contact'));
        $this->post('/clock', ['action' => 'in', 'latitude' => -6, 'longitude' => 106])->assertSessionHasNoErrors();
        $this->post('/clock', ['action' => 'in'])->assertSessionHasErrors('action');
        $this->travel(9)->hours();
        $this->post('/clock', ['action' => 'out'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('attendances', ['employee_id' => $person->id, 'overtime' => 30, 'day' => '2026-12-11']);
        $person->update(['active' => false]);
        $this->actingAs($this->staff->fresh())->get('/portal')->assertForbidden();
    }

    public function test_approval_scope_and_balance(): void
    {
        $data = ['kind' => 'Leave', 'starts' => '2026-12-14', 'ends' => '2026-12-15', 'reason' => 'Family'];
        $this->actingAs($this->staff)->post('/requests', $data)->assertSessionHasNoErrors();
        $this->post('/requests', $data)->assertSessionHasErrors('starts');
        $this->assertSame(10, $this->staff->staff->balance(2026));
        $id = StaffRequest::whereKind('Leave')->where('employee_id', $this->staff->staff->id)->sole()->id;
        $this->post("/review/$id", ['status' => 'Approved'])->assertNotFound();
        $this->actingAs(User::factory()->create())->post("/review/$id", ['status' => 'Approved'])->assertNotFound();
        $this->actingAs($this->manager)->post("/review/$id", ['status' => 'Approved'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('attendances', ['employee_id' => $this->staff->staff->id, 'day' => '2026-12-15', 'status' => 'Leave']);
        $this->post("/review/$id", ['status' => 'Rejected'])->assertNotFound();
        $this->actingAs($this->staff)->get('/calendar')->assertDownload();
        $this->post('/requests', ['kind' => 'Expense', 'amount' => 5000, 'reason' => 'Taxi'])->assertSessionHasNoErrors();
        $expense = StaffRequest::latest('id')->first();
        $this->actingAs($this->manager)->post('/review/'.$expense->id, ['status' => 'Rejected'])->assertSessionHasNoErrors();
        $this->assertSame('Rejected', $expense->fresh()->status);
    }

    public function test_tasks_and_setup(): void
    {
        $this->actingAs($this->admin)->post('/posts', ['kind' => 'Training', 'body' => 'Complete orientation', 'employee_id' => $this->staff->staff->id])->assertSessionHasNoErrors();
        $task = Bulletin::latest('id')->first();
        $this->actingAs($this->manager)->post('/tasks/'.$task->id)->assertNotFound();
        $this->actingAs($this->staff)->post('/tasks/'.$task->id)->assertSessionHasNoErrors();
        $this->assertTrue((bool) $task->fresh()->done);
        $this->post('/posts', ['kind' => 'Policy', 'body' => 'Invalid'])->assertSessionHasErrors('kind');
        $person = Employee::whereNull('account_id')->first();
        $this->actingAs($this->admin)->post('/accounts/'.$person->id, ['email' => 'staff2@example.com', 'password' => 'initial-secret'])->assertSessionHasNoErrors();
        $this->assertNotNull($person->fresh()->account_id);
    }

    public function test_letters_and_survey_responses_are_private(): void
    {
        $this->actingAs($this->admin)->post('/posts', ['kind' => 'Letter', 'employee_id' => $this->staff->staff->id, 'body' => 'Confirmation of employment'])->assertSessionHasNoErrors();
        $id = Bulletin::latest('id')->first()->id;
        $this->post('/posts', ['kind' => 'Pulse survey', 'body' => 'How was your week?'])->assertSessionHasNoErrors();
        $survey = Bulletin::latest('id')->first();
        $this->actingAs($this->staff)->get("/letters/$id")->assertDownload();
        $this->post("/surveys/$survey->id", ['rating' => 4, 'body' => 'Good week'])->assertSessionHasNoErrors();
        $this->get('/portal/company')->assertSee('Good week');
        $this->actingAs($this->manager)->get('/portal/company')->assertDontSee('Good week');
        $this->get("/letters/$id")->assertNotFound();
        $this->actingAs($this->admin)->get('/portal/company')->assertSee('Good week');
    }

    public function test_mfa_challenge_and_replay(): void
    {
        $this->actingAs($this->admin)->get('/portal/security')->assertOk();
        $key = decrypt(session('pending_key'));
        $otp = new Google2FA;
        $code = $otp->getCurrentOtp($key);
        $this->post('/security/enable', ['password' => 'password', 'code' => $code])->assertRedirect('/');
        $this->flushSession();
        $this->actingAs($this->admin->fresh())->get('/Payroll')->assertRedirect('/challenge');
        $this->post('/challenge', ['code' => $code])->assertSessionHasErrors('code');
        $this->post('/challenge', ['code' => $otp->oathTotp($key, $otp->getTimestamp() + 1)])->assertRedirect('/');
        $this->get('/Payroll')->assertOk();
    }
}
