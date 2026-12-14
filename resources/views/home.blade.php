<x-layouts.app title="{{ $page }} · JMK HR">
@php($currency = config('hr.currency'))
<nav class="flex gap-5 overflow-auto border-b border-zinc-200 dark:border-zinc-800 text-sm font-semibold">
@foreach(auth()->user()->staff ? ['My day'=>'/portal','Requests'=>'/portal/requests','Payroll'=>'/Payroll'] : ['Overview'=>'/', 'Employees'=>'/Employees','Attendance'=>'/Attendance','Payroll'=>'/Payroll','Approvals'=>'/portal','Company'=>'/portal/company','Reports'=>'/portal/reports','Security'=>'/portal/security'] as $label=>$url)
<a href="{{ $url }}" class="pb-3 {{ $page === $label ? 'border-b-2 border-teal-600 text-teal-600 dark:text-teal-400' : 'opacity-70 hover:opacity-100' }}">{{ $label }}</a>
@endforeach
</nav>
<div class="my-7 flex flex-wrap items-center justify-between gap-4">
<div><p class="text-xs font-semibold tracking-widest uppercase text-teal-600 dark:text-teal-400">People operations · Beta</p>
<h1 class="mt-1 text-3xl font-semibold tracking-tight">{{ $page }}</h1></div>
@if($page==='Attendance' || $page==='Payroll')
<form class="flex items-center gap-2">
@if($page==='Attendance')
<input aria-label="Attendance date" type="date" name="date" value="{{ $date }}" max="{{ $today }}" required>
@else
<input aria-label="Salary month" type="month" name="month" value="{{ $month }}" required>
@endif
<button class="action">View</button></form>
@else
<a class="action" href="/Employees#add">+ Add employee</a>
@endif
</div>
<x-alert type="status" :message="session('status')" />
<x-alert type="error" :message="$errors->first()" />
@if($page==='Overview')
<section class="grid gap-4 sm:grid-cols-3">
@foreach(['Active employees'=>[$active->count(),'/Employees'],'Present incl. late'=>[($counts['Present']??0)+($counts['Late']??0),'/Attendance'],"Saved net pay · $currency"=>[number_format($total/100, 2, ',', '.'),'/Payroll']] as $label=>[$value,$url])
<a href="{{ $url }}" class="panel hover:border-teal-500"><div class="flex justify-between text-sm opacity-75">{{ $label }} <span>↗</span></div><div class="mt-4 text-3xl font-semibold tracking-tight">{{ $value }}</div></a>
@endforeach
</section>
<section class="panel my-5">
<div class="flex flex-wrap justify-between gap-2"><h2 class="font-semibold">Daily attendance · {{ $date }}</h2><a class="text-sm text-teal-600 dark:text-teal-400" href="/Attendance">Record attendance →</a></div>
@php($colors=['Present'=>'bg-teal-500','Late'=>'bg-amber-400','Absent'=>'bg-rose-400','Leave'=>'bg-indigo-400','Unmarked'=>'bg-zinc-300'])
<div class="my-6 flex h-3 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700">
@foreach($colors as $label=>$color)
<div class="{{ $color }}" style="width:{{ 100*($counts[$label]??0)/max(1,$active->count()) }}%"></div>
@endforeach
</div>
<div class="flex flex-wrap gap-5 text-sm">
@foreach($colors as $label=>$color)
<span><i class="mr-1 inline-block size-2 rounded-full {{ $color }}"></i> {{ $label }} <b>{{ $counts[$label]??0 }}</b></span>
@endforeach
</div></section>
@endif
@if($page==='Employees')
@include('divisions')
@include('import-form',['type'=>'employees'])
<section class="panel mb-6" id="add"><h2 class="mb-4 font-semibold">New employee</h2>
@if($divisions->isEmpty())
<a class="underline" href="#divisions">Create a division first</a>
@else
@include('employee-form',['person'=>null])
@endif
</section>
@elseif($page==='Attendance')
@include('office-settings')
@include('import-form',['type'=>'attendance'])
@elseif($page==='Payroll')
@include('pay-settings')
<p class="mb-5 text-sm">Net pay for {{ $month }} · <b>{{ $currency }} {{ number_format($total/100, 2, ',', '.') }}</b> across saved records. Base pay is fixed on first save. Overtime is fixed on first save.</p>
@endif
<section class="panel">
<div class="flex flex-wrap items-center justify-between gap-3 pb-4">
<h2 class="font-semibold">{{ $page==='Overview'?'Team snapshot':'Employee records' }}</h2>
<div class="flex flex-wrap gap-2">
<select id="division-filter" aria-label="Filter employees by division">
<option value="">All divisions</option>
@foreach($divisions as $division)
<option value="{{ $division->id }}">{{ $division->name }} ({{ $division->employees_count }})</option>
@endforeach
</select>
<input id="employee-search" type="search" placeholder="Search name or division" aria-label="Search employees">
</div>
</div>
@forelse($employees as $person)
@php($entry=$person->attendances->first())
@php($slip=$person->payslips->first())
<div data-division="{{ $person->division_id }}" data-person="{{ $person->name }} {{ $person->division?->name }}" class="border-t border-zinc-200 py-4 dark:border-zinc-800">
<div class="flex flex-wrap items-center justify-between gap-3">
<div class="flex items-center gap-3">
<span class="grid size-10 place-items-center rounded-full bg-teal-100 font-bold text-teal-800">{{ mb_strtoupper(mb_substr($person->name,0,1)) }}</span>
<div><b class="text-sm">{{ $person->name }}</b> @unless($person->active)<small>Inactive</small>@endunless
<p class="text-xs opacity-70">#{{ $person->id }} · {{ $person->position }} · {{ $person->division?->name }}</p></div>
</div>
@if($page==='Overview')
<span class="text-sm">{{ $entry?->status ?? 'Unmarked' }}</span>
@elseif($page==='Employees')
<span class="text-sm">{{ $currency }} {{ number_format($person->salary, 2, ',', '.') }} / month</span>
@elseif($page==='Attendance')
@include('attendance-form')
@if($entry)<small>{{ $entry->overtime }} min overtime {{ $entry->location ? ' · GPS '.$entry->location : '' }}</small>@endif
@else
@if(auth()->user()->staff?->id !== $person->id)
<details><summary class="cursor-pointer text-sm">Set base salary</summary><form method="post" class="mt-2 flex gap-2" action="/salary/{{ $person->id }}">@csrf<input aria-label="Monthly salary" type="number" step=".01" min="0" name="salary" value="{{ $person->salary }}" required><button class="action">Save salary</button></form></details>
<form method="post" action="/payroll/{{ $person->id }}" class="flex flex-wrap items-end gap-3">
@csrf
<input type="hidden" name="period" value="{{ $month }}">
<div class="text-sm">Base {{ number_format($slip?->base ?? $person->salary, 2, ',', '.') }}<br>Overtime {{ number_format($slip?->overtime_pay ?? round(($overtime[$person->id]??0)*($settings['overtime_rate']??0)/60,2),2,',','.') }}<br><b>{{ $slip ? 'Net '.number_format($slip->netCents()/100, 2, ',', '.') : 'Unsaved' }}</b></div>
@foreach(['bonus','tax','deduction'] as $key)
<label>{{ ucfirst($key) }}<input class="w-28" type="number" required min="0" step=".01" name="{{ $key }}" value="{{ $slip?->$key ?? ($settings[$key]??0) }}"></label>
@endforeach
<button class="action">Save</button></form>
@else <p>HR manages your salary.</p> @endif
@endif
</div>
@if($page==='Employees')
<details class="mt-2"><summary class="cursor-pointer text-sm text-teal-600 dark:text-teal-400">Edit employee</summary>
@include('employee-form')
</details>
@if($person->account_id)
<p class="my-3 text-sm">Employee login · {{ $person->account->email }} · {{ $person->contact['phone']??'' }} {{ $person->contact['address']??'' }}</p>
@elseif($person->active)
<details class="mt-3" @if(old('login_for')==$person->id) open @endif>
<summary class="cursor-pointer text-sm font-semibold text-teal-700 dark:text-teal-400">Create employee login</summary>
<p class="mt-2 text-sm">Staff can access their own records. Assign managers under Divisions to enable team attendance and approvals.</p>
<form method="post" action="/accounts/{{ $person->id }}" class="mt-5 flex flex-wrap items-end gap-3">@csrf
<input type="hidden" name="login_for" value="{{ $person->id }}">
<label>Employee email<input type="email" name="email" value="{{ old('login_for')==$person->id ? old('email') : '' }}" required></label><label>Initial password<input name="password" type="password" minlength="12" required autocomplete="new-password"></label><button class="action">Create login</button></form>
</details>
@else
<p class="mt-2 text-sm">Reactivate this employee to create a login.</p>
@endif
@endif
</div>
@empty
<p class="py-8 text-center text-sm">Your directory is empty. <a href="/Employees#add" class="underline">Add your first employee</a> to start tracking attendance and pay.</p>
@endforelse
</section>
<p id="no-matches" hidden class="py-4 text-center text-sm">No employees match these filters.</p>
<script>
const divisionFilter = document.getElementById('division-filter');
const employeeSearch = document.getElementById('employee-search');
function filterEmployees() {
    const query = employeeSearch.value.trim().toLowerCase();
    const rows = [...document.querySelectorAll('[data-person]')];
    for (const row of rows) {
        row.hidden = (divisionFilter.value && row.dataset.division !== divisionFilter.value)
            || !row.dataset.person.toLowerCase().includes(query);
    }
    document.getElementById('no-matches').hidden = !rows.length || rows.some(row => !row.hidden);
}
divisionFilter.addEventListener('change', filterEmployees);
employeeSearch.addEventListener('input', filterEmployees);
filterEmployees();
</script>
</x-layouts.app>
