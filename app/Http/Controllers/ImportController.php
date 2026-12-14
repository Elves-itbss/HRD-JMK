<?php

namespace App\Http\Controllers;

use App\Models\Division;
use App\Models\Employee;
use DateTimeInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Exception\SpoutException;
use OpenSpout\Reader;
use OpenSpout\Writer;

class ImportController extends Controller
{
    private const HEADERS = [
        'employees' => ['employee_code', 'name', 'division', 'position', 'salary', 'contract', 'joined', 'expires', 'contract_review', 'shift_start', 'shift_end'],
        'attendance' => ['employee_code', 'day', 'arrival', 'departure'],
    ];

    public function template(Request $request, string $type, string $format)
    {
        $division = Division::where('user_id', $request->user()->id)->orderBy('name')->value('name') ?? 'Operations';
        $example = $type === 'employees' ? ['EMP-001', 'Nama Karyawan', $division, 'Staff', 7500000, 'Permanent', now()->toDateString(), '', '', '09:00', '17:00'] : ['EMP-001', now(config('hr.timezone'))->toDateString(), '09:05', '18:00'];
        $file = tempnam(sys_get_temp_dir(), 'hr-template');
        $writer = $format === 'xlsx' ? new Writer\XLSX\Writer : new Writer\CSV\Writer;
        $writer->openToFile($file);
        $writer->addRow(Row::fromValues(self::HEADERS[$type]));
        $writer->addRow(Row::fromValues($example));
        $writer->close();

        return response()->download($file, "$type-template.$format")->deleteFileAfterSend();
    }

    public function upload(Request $request, string $type): RedirectResponse
    {
        $request->validate(['file' => 'required|file|extensions:csv,xlsx|max:4096']);
        $file = $request->file('file');
        $reader = strtolower($file->getClientOriginalExtension()) === 'xlsx' ? new Reader\XLSX\Reader : new Reader\CSV\Reader;
        $owner = $request->user()->id;
        $headers = self::HEADERS[$type];
        $count = 0;
        try {
            $reader->open($file->getRealPath());
            DB::transaction(function () use ($owner, $reader, $type, $headers, &$count) {
                $seen = [];
                foreach ($reader->getSheetIterator() as $sheet) {
                    foreach ($sheet->getRowIterator() as $line => $row) {
                        $cells = $row->toArray();
                        if ($line === 1) {
                            if ($cells !== $headers) {
                                throw ValidationException::withMessages(['file' => 'Column names must match the template.']);
                            }

                            continue;
                        }
                        if (++$count > 5000 || count($cells) > count($headers)) {
                            throw ValidationException::withMessages(['file' => "Row $line exceeds the template limits."]);
                        }
                        $values = [];
                        foreach ($headers as $index => $key) {
                            $value = $cells[$index] ?? null;
                            if ($value instanceof DateTimeInterface) {
                                $value = $value->format(in_array($key, ['shift_start', 'shift_end', 'arrival', 'departure']) ? 'H:i' : 'Y-m-d');
                            }
                            $values[$key] = is_scalar($value) && trim((string) $value) !== '' ? trim((string) $value) : null;
                        }
                        try {
                            $identity = $values['employee_code'].'|'.($values['day'] ?? '');
                            if (isset($seen[$identity])) {
                                throw ValidationException::withMessages(['file' => 'Duplicate employee or attendance row.']);
                            }
                            $seen[$identity] = true;
                            if ($type === 'employees') {
                                $this->employee($owner, $values);
                            } else {
                                $this->attendance($owner, $values);
                            }
                        } catch (ValidationException $error) {
                            throw ValidationException::withMessages(['file' => "Row $line — ".collect($error->errors())->flatten()->first()]);
                        }
                    }
                    break;
                }
                if (! $count) {
                    throw ValidationException::withMessages(['file' => 'The first sheet must include at least one data row.']);
                }
            });
        } catch (SpoutException|\ValueError $error) {
            throw ValidationException::withMessages(['file' => 'The file could not be read. Use the CSV or XLSX template.']);
        } finally {
            $reader->close();
        }

        return back()->with('status', "$count records imported.");
    }

    private function employee(int $owner, array $values): void
    {
        $data = Validator::make($values, [
            'employee_code' => 'required|string|max:64', 'name' => 'required|string|max:120', 'division' => 'required|string|max:100',
            'position' => 'required|string|max:100', 'salary' => 'required|numeric|decimal:0,2|min:0|max:9999999999.99',
            'contract' => 'required|in:Permanent,Intern,Contract', 'joined' => 'nullable|required_if:contract,Intern,Contract|date_format:Y-m-d',
            'expires' => 'nullable|required_if:contract,Intern,Contract|date_format:Y-m-d|after_or_equal:joined',
            'contract_review' => 'nullable|date_format:Y-m-d|after_or_equal:joined',
            'shift_start' => 'required|date_format:H:i', 'shift_end' => 'required|date_format:H:i|after:shift_start',
        ])->validate();
        $division = Division::where('user_id', $owner)->whereName($data['division'])->first();
        if (! $division) {
            throw ValidationException::withMessages(['division' => 'Create the division in Employees first.']);
        }
        unset($data['division']);
        $employee = Employee::where('user_id', $owner)->where('employee_code', $data['employee_code'])->first() ?? new Employee;
        $employee->user_id = $owner;
        $employee->fill($data + ['division_id' => $division->id])->save();
    }

    private function attendance(int $owner, array $values): void
    {
        $data = Validator::make($values, ['employee_code' => 'required|string|max:64', 'day' => 'required|date_format:Y-m-d|before_or_equal:'.now(config('hr.timezone'))->toDateString(), 'arrival' => 'required|date_format:H:i', 'departure' => 'nullable|date_format:H:i|after:arrival'])->validate();
        $person = Employee::where('user_id', $owner)->where('employee_code', $data['employee_code'])->first();
        if (! $person) {
            throw ValidationException::withMessages(['employee_code' => 'Unknown employee code.']);
        }
        $person->attendances()->updateOrCreate(['day' => $data['day']], [
            'arrival' => $data['arrival'], 'departure' => $data['departure'], 'status' => $data['arrival'] > $person->shift_start ? 'Late' : 'Present', 'overtime' => $person->extraMinutes($data['departure'], $data['arrival']),
        ]);
    }
}
