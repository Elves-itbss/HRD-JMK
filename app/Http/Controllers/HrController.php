<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class HrController extends Controller
{
    private const MONEY = 'required|numeric|decimal:0,2|min:0|max:9999999999.99';

    public function index(Request $request, string $page = 'Overview'): View
    {
        $request->validate(['date' => 'nullable|date_format:Y-m-d', 'month' => 'nullable|date_format:Y-m']);
        $today = now(config('hr.timezone'))->toDateString();
        $date = $request->date ?: $today;
        $month = $request->month ?: substr($date, 0, 7);
        $employees = Employee::where('user_id', $request->user()->id)->with([
            'attendances' => fn ($query) => $query->where('day', $date),
            'payslips' => fn ($query) => $query->where('period', $month),
        ])->orderByDesc('active')->orderBy('name')->get();
        $active = $employees->where('active', true);
        $counts = $active->countBy(fn ($person) => $person->attendances->first()?->status ?? 'Unmarked');
        $total = $employees->sum(fn ($person) => $person->payslips->first()?->netCents() ?? 0);

        return view('home', compact('employees', 'page', 'today', 'date', 'month', 'counts', 'active', 'total'));
    }

    private function owned(Request $request, int $id): Employee
    {
        return Employee::where('user_id', $request->user()->id)->findOrFail($id);
    }

    public function employee(Request $request, ?int $id = null): RedirectResponse
    {
        $person = $id === null ? new Employee : $this->owned($request, $id);
        $data = $request->validate(['name' => 'required|string|max:120', 'position' => 'required|string|max:100', 'department' => 'required|string|max:100', 'salary' => self::MONEY, 'active' => 'required|boolean']);
        $data += $request->validate([
            'manager_id' => ['nullable', 'integer', Rule::exists('employees', 'id')->where('user_id', $request->user()->id)],
            'contract' => 'nullable|string|max:150', 'expires' => 'nullable|date', 'joined' => 'nullable|date', 'exited' => 'nullable|date|after_or_equal:joined',
            'allowance' => 'sometimes|required|integer|min:0|max:366', 'shift_start' => 'sometimes|required|date_format:H:i', 'shift_end' => 'required_with:shift_start|date_format:H:i|after:shift_start',
        ]);
        $manager = $data['manager_id'] ?? null;
        while ($manager) {
            if ((int) $manager === $id) {
                throw ValidationException::withMessages(['manager_id' => 'Reporting lines cannot form a cycle.']);
            }
            $manager = $this->owned($request, $manager)->manager_id;
        }
        $person->user_id = $request->user()->id;
        $person->fill($data)->save();

        return redirect('/Employees')->with('status', 'Employee saved.');
    }

    public function attendance(Request $request, int $id): RedirectResponse
    {
        $person = $this->owned($request, $id);
        $data = $request->validate(['day' => 'required|date_format:Y-m-d|before_or_equal:'.now(config('hr.timezone'))->toDateString(), 'status' => 'required|in:Present,Late,Absent,Leave', 'arrival' => 'nullable|required_if:status,Present,Late|date_format:H:i', 'departure' => 'nullable|date_format:H:i|after:arrival']);
        if (in_array($data['status'], ['Absent', 'Leave'])) {
            $data['arrival'] = $data['departure'] = null;
        }
        $data['overtime'] = $person->extraMinutes($data['departure'] ?? null);
        $person->attendances()->updateOrCreate(['day' => $data['day']], $data);

        return back()->with('status', 'Attendance saved.');
    }

    public function payroll(Request $request, int $id): RedirectResponse
    {
        $person = $this->owned($request, $id);
        $data = $request->validate(['period' => 'required|date_format:Y-m', 'bonus' => self::MONEY, 'tax' => 'sometimes|'.self::MONEY, 'deduction' => self::MONEY]);
        $slip = $person->payslips()->firstOrNew(['period' => $data['period']]);
        $slip->base ??= $person->salary;
        $slip->fill($data);
        if ($slip->netCents() < 0) {
            throw ValidationException::withMessages(['deduction' => 'Deductions exceed gross pay.']);
        }
        $slip->save();

        return back()->with('status', 'Monthly salary saved.');
    }
}
