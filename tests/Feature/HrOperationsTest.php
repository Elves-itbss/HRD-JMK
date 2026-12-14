<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\StaffRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class HrOperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_templates_round_trip_and_a_bad_row_rolls_back(): void
    {
        $this->seed();
        $this->actingAs(User::whereEmail('test@example.com')->sole());
        foreach (['xlsx', 'csv'] as $format) {
            foreach (['employees', 'attendance'] as $type) {
                $response = $this->get("/import/$type/template/$format")->assertDownload();
                $path = $response->baseResponse->getFile()->getPathname();
                try {
                    $file = new UploadedFile($path, "sample.$format", null, null, true);
                    $this->post("/import/$type", ['file' => $file])->assertSessionHasNoErrors();
                } finally {
                    if (file_exists($path)) {
                        unlink($path);
                    }
                }
            }
        }
        $person = Employee::where('employee_code', 'EMP-001')->sole();
        $this->assertDatabaseHas('attendances', ['employee_id' => $person->id, 'status' => 'Late', 'overtime' => 60]);
        $csv = "employee_code,day,arrival,departure\nEMP-001,2020-01-01,09:00,18:00\nUNKNOWN,2020-01-02,09:00,18:00";
        $this->post('/import/attendance', ['file' => UploadedFile::fake()->createWithContent('times.csv', $csv)])->assertSessionHasErrors('file');
        $this->assertDatabaseMissing('attendances', ['employee_id' => $person->id, 'day' => '2020-01-01']);
    }

    public function test_office_radius_and_finance_settings(): void
    {
        $this->seed();
        $admin = User::whereEmail('test@example.com')->sole();
        $staff = User::whereEmail('engineering.employee@example.com')->sole();
        $finance = User::whereEmail('manager@example.com')->sole();
        $this->actingAs($admin)->post('/office-settings', ['geofence' => 1, 'latitude' => -6.2, 'longitude' => 106.8, 'radius' => 200])->assertSessionHasNoErrors();
        $this->actingAs($staff)->post('/clock', ['action' => 'in'])->assertSessionHasErrors('latitude');
        $this->post('/clock', ['action' => 'in', 'latitude' => -6.3, 'longitude' => 106.8, 'accuracy' => 10])->assertSessionHasErrors('location');
        $this->post('/clock', ['action' => 'in', 'latitude' => -6.2, 'longitude' => 106.8, 'accuracy' => 10])->assertSessionHasNoErrors();
        $this->post('/payroll-settings', [])->assertForbidden();
        $this->actingAs($finance)->post('/payroll-settings', ['bonus' => 150, 'tax' => 30, 'deduction' => 70, 'overtime_rate' => 12000])->assertSessionHasNoErrors();
        $person = $staff->staff;
        $this->post("/salary/$person->id", ['salary' => 1000000])->assertSessionHasNoErrors();
        $this->post('/salary/'.$finance->staff->id, ['salary' => 2000000])->assertForbidden();
        $this->actingAs($admin)->post("/attendance/$person->id", ['day' => '2020-02-03', 'status' => 'Present', 'arrival' => '09:05', 'departure' => '18:30'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('attendances', ['employee_id' => $person->id, 'day' => '2020-02-03', 'status' => 'Late', 'overtime' => 90]);
        $this->actingAs($finance)->post("/payroll/$person->id", ['period' => '2020-02'])->assertSessionHasNoErrors();
        $slip = $person->payslips()->wherePeriod('2020-02')->sole();
        $this->assertEquals(18000, $slip->overtime_pay);
        $this->assertEquals(101805000, $slip->netCents());
        $item = StaffRequest::where('employee_id', $person->id)->whereKind('Expense')->sole();
        $this->postJson("/review/$item->id", ['status' => 'Approved'])->assertOk()->assertJson(['status' => 'Approved']);
    }
}
