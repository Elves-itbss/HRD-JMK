<div class="grid gap-5 md:grid-cols-2"><section class="panel">
<h2 class="text-xl font-semibold">{{ $me->contact['preferred_name']??$me->name }}</h2><p class="my-2">{{ $me->division?->name }} · {{ $me->position }}</p>
<p>{{ $me->contract }} · Expiry {{ $me->expires??'—' }} @if($me->contract_review) · Review {{ $me->contract_review }} @endif</p>
<form class="mt-5 grid gap-3" method="post" action="/profile">@csrf
@foreach(['preferred_name'=>'Preferred name','personal_email'=>'Personal email','bio'=>'About me','phone'=>'Phone','address'=>'Home address','emergency'=>'Emergency contact'] as $field=>$label)
<label>{{ $label }}<input name="{{ $field }}" value="{{ $me->contact[$field]??'' }}"></label>
@endforeach
<button class="action">Save contact details</button></form></section>
<section class="panel"><h2 class="mb-4 text-lg font-semibold">My payslips · {{ $currency }}</h2>
@forelse($me->payslips()->latest('period')->get() as $slip)
<details class="border-t border-zinc-200 py-4 dark:border-zinc-700">
<summary class="cursor-pointer font-semibold">{{ $slip->period }} · Net {{ number_format($slip->netCents()/100,2,',','.') }}</summary>
@foreach(['base','bonus','overtime_pay','tax','deduction'] as $field)
<p class="my-2">{{ ucfirst($field) }} · {{ number_format($slip->$field,2,',','.') }}</p>
@endforeach
<a href="/slips/{{ $slip->id }}" class="underline">Download payslip</a></details>
@empty No payslips saved yet. @endforelse</section></div>
