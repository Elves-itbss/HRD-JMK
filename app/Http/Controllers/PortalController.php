<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Bulletin;
use App\Models\Employee;
use App\Models\StaffRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use PragmaRX\Google2FA\Google2FA;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PortalController extends Controller
{
    private function queue(User $user): Builder
    {
        return StaffRequest::where(function ($query) use ($user) {
            $query->whereIn('employee_id', $user->managedEmployees()->select('id'));
            if ($user->staff && $user->canManagePayroll()) {
                $query->orWhere(function ($expenses) use ($user) {
                    $expenses->where('kind', 'Expense')->whereIn('employee_id', Employee::where('user_id', $user->staff->user_id)->whereKeyNot($user->staff->id)->select('id'));
                });
            }
        });
    }

    public function index(Request $request, ?string $tab = null): View
    {
        $user = $request->user();
        $me = $user->staff;
        $tab ??= $me ? 'work' : 'requests';
        abort_if(($me && $tab === 'reports') || (! $me && in_array($tab, ['work', 'profile'])), 403);
        $managed = $user->managedDivisions()->orderBy('name')->get();
        $team = $user->managedEmployees()->orderBy('name');
        $date = now(config('hr.timezone'))->toDateString();
        if ($tab === 'attendance') {
            abort_unless($me && $managed->isNotEmpty(), 403);
            $date = $request->validate(['date' => 'nullable|date_format:Y-m-d|before_or_equal:'.$date])['date'] ?? $date;
            $team->with(['division', 'attendances' => fn ($q) => $q->where('day', $date)]);
        }
        $team = $team->get();
        $today = now(config('hr.timezone'))->toImmutable();
        $queue = $tab === 'requests' ? $this->queue($user)->with('employee')->latest('id')->get() : collect();
        $pending = $tab === 'requests' ? $queue->where('status', 'Pending')->count() : $this->queue($user)->where('status', 'Pending')->count();
        $own = $me && $tab === 'requests' ? StaffRequest::where('employee_id', $me->id)->latest('id')->get() : collect();
        $posts = in_array($tab, ['work', 'company']) ? Bulletin::where('user_id', $me?->user_id ?? $user->id)
            ->when($me, fn ($q) => $q->where(fn ($q) => $q->whereNull('employee_id')->orWhere('employee_id', $me->id)))->latest('id')->get() : collect();
        $key = null;
        if ($tab === 'security' && ! $user->otp_secret) {
            $key = decrypt($request->session()->remember('pending_key', fn () => encrypt((new Google2FA)->generateSecretKey(32))));
        }
        $summary = [];
        if ($tab === 'reports') {
            $month = $request->validate(['month' => 'nullable|date_format:Y-m'])['month'] ?? $today->format('Y-m');
            $start = CarbonImmutable::parse($month.'-01');
            $end = $start->endOfMonth()->toDateString();
            $rows = Attendance::whereIn('employee_id', $team->modelKeys())->whereBetween('day', [$start->toDateString(), $end])->get();
            $exits = $team->filter(fn ($p) => $p->exited && str_starts_with($p->exited, $month))->count();
            $headcount = fn ($day) => $team->filter(fn ($p) => (! $p->joined || $p->joined <= $day) && ($p->exited ? $p->exited > $day : $p->active))->count();
            $closing = $headcount($end);
            $average = ($headcount($start->subDay()->toDateString()) + $closing) / 2;
            $summary = ['Closing headcount' => $closing, 'Exits' => $exits, 'Turnover' => $average ? round(100 * $exits / $average, 1).'%' : '—', 'Overtime (min)' => $rows->sum('overtime')] + $rows->countBy('status')->all();
        }

        return view('portal', compact('pending', 'managed', 'date', 'tab', 'user', 'me', 'team', 'today', 'queue', 'own', 'posts', 'key', 'summary') + ['month' => $month ?? null]);
    }

    public function account(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate(['email' => 'required|email|max:255|unique:users', 'password' => 'required|string|min:12']);
        DB::transaction(function () use ($request, $id, $data) {
            $person = $request->user()->managedEmployees()->where('active', true)->whereNull('account_id')->lockForUpdate()->findOrFail($id);
            $person->account_id = User::create($data + ['name' => $person->name])->id;
            $person->save();
        });

        return back()->with('status', 'Staff login created. Share the initial password privately.');
    }

    public function profile(Request $request): RedirectResponse
    {
        $person = $request->user()->staff;
        $person->contact = array_replace($person->contact ?? [], $request->validate(['preferred_name' => 'nullable|string|max:80', 'personal_email' => 'nullable|email|max:200', 'bio' => 'nullable|string|max:300', 'phone' => 'nullable|string|max:40', 'address' => 'nullable|string|max:300', 'emergency' => 'nullable|string|max:120']));
        $person->save();

        return back()->with('status', 'Contact details saved.');
    }

    public function clock(Request $request): RedirectResponse
    {
        $data = $request->validate(['action' => 'required|in:in,out', 'latitude' => 'nullable|required_with:longitude|numeric|between:-90,90', 'longitude' => 'nullable|required_with:latitude|numeric|between:-180,180']);
        $person = $request->user()->staff;
        $now = now(config('hr.timezone'));
        $day = $now->toDateString();
        $time = $now->format('H:i');
        if ($data['action'] === 'in') {
            $office = $request->user()->workspaceOwner()->hr_settings ?? [];
            if ($office['geofence'] ?? false) {
                $request->validate(['latitude' => 'required|numeric|between:-90,90', 'longitude' => 'required|numeric|between:-180,180', 'accuracy' => 'required|numeric|min:0|max:'.(int) $office['radius']]);
                $lat = deg2rad($office['latitude']);
                $other = deg2rad($data['latitude']);
                $arc = sin(($other - $lat) / 2) ** 2 + cos($lat) * cos($other) * sin(deg2rad($data['longitude'] - $office['longitude']) / 2) ** 2;
                $distance = 6371000 * 2 * asin(sqrt(min(1, $arc)));
                if ($distance + $request->float('accuracy') > $office['radius']) {
                    throw ValidationException::withMessages(['location' => 'Your reported location and accuracy must be inside the office radius.']);
                }
            }
            $entry = $person->attendances()->firstOrCreate(['day' => $day], ['arrival' => $time, 'status' => $time > $person->shift_start ? 'Late' : 'Present', 'location' => isset($data['latitude']) ? $data['latitude'].', '.$data['longitude'] : null]);
            if (! $entry->wasRecentlyCreated) {
                throw ValidationException::withMessages(['action' => 'Today already has an attendance record.']);
            }
        } else {
            $arrival = $person->attendances()->where('day', $day)->value('arrival');
            $updated = $person->attendances()->where('day', $day)->whereNull('departure')->where('arrival', '<', $time)->update(['departure' => $time, 'overtime' => $person->extraMinutes($time, $arrival)]);
            if (! $updated) {
                throw ValidationException::withMessages(['action' => 'Clock out at least one minute after clocking in.']);
            }
        }

        return back()->with('status', 'Time recorded.');
    }

    public function submit(Request $request): RedirectResponse
    {
        $data = $request->validate(['kind' => 'required|in:Leave,Expense', 'reason' => 'required|string|max:500',
            'amount' => 'exclude_unless:kind,Expense|required|numeric|decimal:0,2|min:1|max:9999999999',
            'starts' => 'exclude_unless:kind,Leave|required|date_format:Y-m-d|after_or_equal:'.now(config('hr.timezone'))->toDateString(),
            'ends' => 'exclude_unless:kind,Leave|required|date_format:Y-m-d|after_or_equal:starts']);
        DB::transaction(function () use ($request, $data) {
            $person = Employee::lockForUpdate()->findOrFail($request->user()->staff->id);
            if ($data['kind'] === 'Leave') {
                $start = CarbonImmutable::parse($data['starts']);
                $end = CarbonImmutable::parse($data['ends']);
                if (! $start->isSameYear($end)) {
                    throw ValidationException::withMessages(['ends' => 'Split requests at the year boundary.']);
                }
                $data['days'] = (int) $start->diffInWeekdays($end->addDay());
                if (! $data['days'] || $data['days'] > $person->balance($start->year)) {
                    throw ValidationException::withMessages(['days' => 'Choose working days within your remaining allowance.']);
                }
                if (StaffRequest::where('employee_id', $person->id)->whereIn('status', ['Pending', 'Approved'])->where('starts', '<=', $data['ends'])->where('ends', '>=', $data['starts'])->exists()) {
                    throw ValidationException::withMessages(['starts' => 'Leave overlaps an existing request.']);
                }
            }
            StaffRequest::create($data + ['employee_id' => $person->id]);
        });

        return back()->with('status', 'Request submitted for review.');
    }

    public function review(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $status = $request->validate(['status' => 'required|in:Approved,Rejected'])['status'];
        DB::transaction(function () use ($request, $id, $status) {
            $item = $this->queue($request->user())->where('status', 'Pending')->lockForUpdate()->findOrFail($id);
            if ($status === 'Approved' && $item->kind === 'Leave') {
                $days = [];
                foreach (CarbonImmutable::parse($item->starts)->daysUntil($item->ends) as $day) {
                    if ($day->isWeekday()) {
                        $days[] = $day->toDateString();
                    }
                }
                $existing = $item->employee->attendances()->whereIn('day', $days)->lockForUpdate()->pluck('status', 'day');
                if ($existing->contains(fn ($state) => $state !== 'Leave')) {
                    throw ValidationException::withMessages(['status' => 'An attendance record conflicts with this leave.']);
                }
                $timestamp = now();
                $missing = [];
                foreach (array_diff($days, $existing->keys()->all()) as $day) {
                    $missing[] = ['employee_id' => $item->employee_id, 'day' => $day, 'status' => 'Leave', 'created_at' => $timestamp, 'updated_at' => $timestamp];
                }
                foreach (array_chunk($missing, 100) as $batch) {
                    Attendance::insert($batch);
                }
            }
            $item->status = $status;
            $item->reviewer_id = $request->user()->id;
            $item->save();
        });

        return $request->expectsJson() ? response()->json(['status' => $status]) : back()->with('status', 'Decision recorded.');
    }

    public function post(Request $request): RedirectResponse
    {
        $user = $request->user();
        $me = $user->staff;
        $kinds = $me ? 'Goal,Check-in' : 'Policy,Announcement,Benefits,Onboarding,Offboarding,Training,Goal,Letter,Pulse survey';
        $data = $request->validate(['kind' => 'required|in:'.$kinds, 'body' => 'required|string|max:2500', 'employee_id' => 'nullable|integer']);
        $personal = in_array($data['kind'], ['Onboarding', 'Offboarding', 'Training', 'Goal', 'Letter']);
        if (! $me && $personal && empty($data['employee_id'])) {
            throw ValidationException::withMessages(['employee_id' => 'Select a recipient.']);
        }
        $data['employee_id'] = $me?->id ?? ($personal ? $user->managedEmployees()->findOrFail($data['employee_id'] ?? 0)->id : null);
        Bulletin::create($data + ['user_id' => $me?->user_id ?? $user->id]);

        return back()->with('status', 'Entry added.');
    }

    public function respond(Request $request, int $id): RedirectResponse
    {
        $person = $request->user()->staff;
        $survey = Bulletin::where('user_id', $person->user_id)->where('kind', 'Pulse survey')->findOrFail($id);
        $data = $request->validate(['rating' => 'required|integer|between:1,5', 'body' => 'required|string|max:500']);
        Bulletin::updateOrCreate(['employee_id' => $person->id, 'survey_id' => $survey->id], $data + ['kind' => 'Pulse response', 'user_id' => $person->user_id]);

        return back()->with('status', 'Response saved.');
    }

    public function letter(Request $request, int $id): StreamedResponse
    {
        $person = $request->user()->staff;
        $letter = Bulletin::where('user_id', $person->user_id)->where('employee_id', $person->id)->where('kind', 'Letter')->findOrFail($id);

        return response()->streamDownload(function () use ($letter, $person) {
            echo $person->name."\n".$letter->created_at->toDateString()."\n\n".$letter->body;
        }, "letter-$id.txt", ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function complete(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();
        $post = Bulletin::where('user_id', $user->staff?->user_id ?? $user->id)->when($user->staff, fn ($q, $p) => $q->where('employee_id', $p->id))->whereIn('kind', ['Onboarding', 'Offboarding', 'Training', 'Goal'])->findOrFail($id);
        $post->done = ! $post->done;
        $post->save();

        return back();
    }

    public function updates(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json(['pending' => $this->queue($user)->where('status', 'Pending')->count(), 'decisions' => $user->staff ? StaffRequest::where('employee_id', $user->staff->id)->whereNotNull('reviewer_id')->count() : 0]);
    }

    public function download(Request $request, int $id): StreamedResponse
    {
        $person = $request->user()->staff;
        $slip = $person->payslips()->findOrFail($id);

        return response()->streamDownload(function () use ($person, $slip) {
            echo 'JMK HR • Payslip '.$slip->period."\n".$person->name."\n".config('hr.currency')."\n";
            foreach (['base', 'bonus', 'overtime_pay', 'tax', 'deduction'] as $field) {
                echo ucfirst($field).' '.number_format($slip->$field, 2, ',', '.')."\n";
            }
            echo 'Net '.number_format($slip->netCents() / 100, 2, ',', '.');
        }, "payslip-$slip->period.txt", ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function calendar(Request $request): StreamedResponse
    {
        $items = StaffRequest::where('employee_id', $request->user()->staff->id)->where('kind', 'Leave')->where('status', 'Approved')->get();

        return response()->streamDownload(function () use ($items) {
            echo "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//JMK HR//Leave//EN\r\n";
            foreach ($items as $item) {
                echo "BEGIN:VEVENT\r\nUID:leave-$item->id@jmk-hr\r\nDTSTAMP:".now()->utc()->format('Ymd\THis\Z')."\r\nDTSTART;VALUE=DATE:".str_replace('-', '', $item->starts)."\r\nDTEND;VALUE=DATE:".CarbonImmutable::parse($item->ends)->addDay()->format('Ymd')."\r\nSUMMARY:Approved leave\r\nEND:VEVENT\r\n";
            }
            echo "END:VCALENDAR\r\n";
        }, 'leave.ics', ['Content-Type' => 'text/calendar']);
    }

    public function export(Request $request, string $month): StreamedResponse
    {
        abort_unless(preg_match('/^\d{4}-(0[1-9]|1[012])$/D', $month), 404);
        $people = $request->user()->managedEmployees()->with(['payslips' => fn ($q) => $q->where('period', $month)])->get();

        return response()->streamDownload(function () use ($people) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Employee ID', 'Month', 'Currency', 'Base', 'Bonus', 'Overtime', 'Tax', 'Other deductions', 'Net'], ',', '"', '');
            foreach ($people as $person) {
                foreach ($person->payslips as $slip) {
                    fputcsv($file, [$person->id, $slip->period, config('hr.currency'), $slip->base, $slip->bonus, $slip->overtime_pay, $slip->tax, $slip->deduction, $slip->netCents() / 100], ',', '"', '');
                }
            }
            fclose($file);
        }, "payroll-$month.csv", ['Content-Type' => 'text/csv']);
    }
}
