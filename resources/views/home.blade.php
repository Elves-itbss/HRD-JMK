<x-layouts.app title="{{ $page }} · JMK HR">
@php($currency = config('hr.currency'))
<nav class="flex gap-5 overflow-auto border-b border-zinc-200 dark:border-zinc-800 text-sm font-semibold">
@foreach(['Overview'=>'/', 'Employees'=>'/Employees','Attendance'=>'/Attendance','Payroll'=>'/Payroll','Approvals'=>'/portal','Company'=>'/portal/company','Reports'=>'/portal/reports','Security'=>'/portal/security'] as $label=>$url)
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
<section class="panel mb-6" id="add"><h2 class="mb-4 font-semibold">New employee</h2>
@include('employee-form',['person'=>null])
</section>
@elseif($page==='Payroll')
<p class="mb-5 text-sm">Net pay for {{ $month }} · <b>{{ $currency }} {{ number_format($total/100, 2, ',', '.') }}</b> across saved records. Base pay is fixed on first save. Enter all deductions manually.</p>
@endif
<section class="panel">
<div class="flex flex-wrap items-center justify-between gap-3 pb-4">
<h2 class="font-semibold">{{ $page==='Overview'?'Team snapshot':'Employee records' }}</h2>
<input type="search" placeholder="Search name or department" aria-label="Search employees" oninput="document.querySelectorAll('[data-person]').forEach(row=>row.hidden=!row.dataset.person.toLowerCase().includes(this.value.toLowerCase()))">
</div>
@forelse($employees as $person)
@php($entry=$person->attendances->first())
@php($slip=$person->payslips->first())
<div data-person="{{ $person->name }} {{ $person->department }}" class="border-t border-zinc-200 py-4 dark:border-zinc-800">
<div class="flex flex-wrap items-center justify-between gap-3">
<div class="flex items-center gap-3">
<span class="grid size-10 place-items-center rounded-full bg-teal-100 font-bold text-teal-800">{{ mb_strtoupper(mb_substr($person->name,0,1)) }}</span>
<div><b class="text-sm">{{ $person->name }}</b> @unless($person->active)<small>Inactive</small>@endunless
<p class="text-xs opacity-70">#{{ $person->id }} · {{ $person->position }} · {{ $person->department }}</p></div>
</div>
@if($page==='Overview')
<span class="text-sm">{{ $entry?->status ?? 'Unmarked' }}</span>
@elseif($page==='Employees')
<span class="text-sm">{{ $currency }} {{ number_format($person->salary, 2, ',', '.') }} / month</span>
@elseif($page==='Attendance')
<form method="post" action="/attendance/{{ $person->id }}" class="flex flex-wrap items-end gap-3">
@csrf
<input type="hidden" name="day" value="{{ $date }}">
<label>Status<select required name="status" onchange="this.form.querySelectorAll('[type=time]').forEach(el=>el.disabled=['Absent','Leave'].includes(this.value))">
<option value="">Unmarked</option>
@foreach(['Present','Late','Absent','Leave'] as $status)
<option @selected($entry?->status===$status)>{{ $status }}</option>
@endforeach
</select></label>
@foreach(['arrival'=>'In','departure'=>'Out'] as $key=>$label)
<label>{{ $label }}<input type="time" name="{{ $key }}" value="{{ substr($entry?->$key ?? '',0,5) }}" @disabled(in_array($entry?->status,['Absent','Leave']))></label>
@endforeach
<button class="action">Save</button></form>
@if($entry)<small>{{ $entry->overtime }} min overtime {{ $entry->location ? ' · GPS '.$entry->location : '' }}</small>@endif
@else
<form method="post" action="/payroll/{{ $person->id }}" class="flex flex-wrap items-end gap-3">
@csrf
<input type="hidden" name="period" value="{{ $month }}">
<div class="text-sm">Base {{ number_format($slip?->base ?? $person->salary, 2, ',', '.') }}<br><b>{{ $slip ? 'Net '.number_format($slip->netCents()/100, 2, ',', '.') : 'Unsaved' }}</b></div>
@foreach(['bonus','tax','deduction'] as $key)
<label>{{ ucfirst($key) }}<input class="w-28" type="number" required min="0" step=".01" name="{{ $key }}" value="{{ $slip?->$key ?? 0 }}"></label>
@endforeach
<button class="action">Save</button></form>
@endif
</div>
@if($page==='Employees')
<details class="mt-2"><summary class="cursor-pointer text-sm text-teal-600 dark:text-teal-400">Edit employee</summary>
@include('employee-form')
@if($person->account_id)
<p class="my-3 text-sm">Portal account · {{ $person->account_id }} · {{ $person->contact['phone']??'' }} {{ $person->contact['address']??'' }}</p>
@else
<form method="post" action="/accounts/{{ $person->id }}" class="mt-5 flex flex-wrap items-end gap-3">@csrf
<label>Staff email<input type="email" name="email" required></label><label>Initial password<input name="password" type="password" minlength="12" required autocomplete="new-password"></label><button class="action">Create staff login</button></form>
@endif
</details>
@endif
</div>
@empty
<p class="py-8 text-center text-sm">Your directory is empty. <a href="/Employees#add" class="underline">Add your first employee</a> to start tracking attendance and pay.</p>
@endforelse
</section>
</x-layouts.app>
