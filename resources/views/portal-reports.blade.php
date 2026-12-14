<div class="flex flex-wrap items-center justify-between gap-3"><form class="flex gap-2"><input aria-label="Report month" type="month" name="month" required value="{{ $month }}"><button class="action">View</button></form>
<a href="/export/{{ $month }}" class="underline">Download payroll CSV</a></div>
<div class="grid grid-cols-2 gap-4 md:grid-cols-4">
@foreach($summary as $label=>$value)
<section class="panel"><p>{{ $label }}</p><p class="mt-3 text-2xl font-semibold">{{ $value }}</p></section>
@endforeach</div>
<p>Turnover uses exits divided by average opening and closing headcount. Enter start and exit dates for accurate history. Attendance counts recorded days.</p>
<section class="panel"><h2 class="mb-3 font-semibold">Documents expired or due within 30 days</h2>
@forelse($team->filter(fn($p)=>$p->active && $p->expires && $p->expires<=$today->addDays(30)->toDateString())->sortBy('expires') as $person)
<p>{{ $person->name }} · {{ $person->contract }} · {{ $person->expires }}</p>
@empty No upcoming expiries. @endforelse</section>
<section class="panel"><h2 class="mb-3 font-semibold">Contract reviews due within 30 days</h2>
@forelse($team->filter(fn($p)=>$p->active && $p->contract_review && $p->contract_review<=$today->addDays(30)->toDateString())->sortBy('contract_review') as $person)
<p>{{ $person->name }} · {{ $person->contract_review }}</p>
@empty No upcoming reviews. @endforelse</section>
