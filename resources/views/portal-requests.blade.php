@if($me)
<div class="grid gap-5 md:grid-cols-2">
@foreach(['Leave','Expense'] as $kind)
<form class="panel grid gap-4" method="post" action="/requests">@csrf
<h2 class="text-lg font-semibold">{{ $kind }} request</h2>
<input type="hidden" name="kind" value="{{ $kind }}">
@if($kind==='Leave')
<p>{{ $me->balance($today->year) }} days left this year, including pending reservations. Monday to Friday only.</p>
<div class="grid gap-2 sm:grid-cols-2"><label>From<input name="starts" type="date" required min="{{ $today->toDateString() }}"></label><label>Through<input name="ends" type="date" required min="{{ $today->toDateString() }}"></label></div>
@else
<label>Amount ({{ $currency }})<input type="number" name="amount" step="0.01" min="1" required></label>
@endif
<label>Reason<input name="reason" required maxlength="500"></label>
<button class="action">Submit {{ strtolower($kind) }}</button></form>
@endforeach</div>
@endif
@foreach(['My requests'=>$own,'Team requests'=>$queue] as $heading=>$items)
@continue(($heading==='My requests' && !$me)||($heading==='Team requests' && $me && $managed->isEmpty()))
<section class="panel">
<h2 class="mb-3 text-lg font-semibold">{{ $heading }} @if($me && $heading==='Team requests') · {{ $managed->pluck('name')->join(', ') }}{{ $user->canManagePayroll()?' · Expenses across divisions':'' }} @endif</h2>
@forelse($items as $item)
<div class="flex flex-wrap items-center justify-between gap-3 border-t border-zinc-200 py-4 dark:border-zinc-700">
<div class="min-w-0 break-words"><b>{{ $heading==='Team requests'?$item->employee->name:$me->name }} · {{ $item->kind }}</b>
<p>{{ $item->days ? "$item->starts – $item->ends ($item->days days)" : $currency.' '.number_format($item->amount,2,',','.') }}</p>
<p class="opacity-70">{{ $item->reason }}</p></div>
@if($heading==='Team requests' && $item->status==='Pending')
<form data-review method="post" action="/review/{{ $item->id }}" class="flex gap-3">@csrf
<button class="action" name="status" value="Approved">Approve</button><button name="status" class="cursor-pointer text-rose-600" value="Rejected">Reject</button></form>
@else <b>{{ $item->status }}</b> @endif
</div>
@empty No requests yet. @endforelse
</section>
@endforeach
@if($me)<a href="/calendar" class="underline">Download approved leave calendar (.ics)</a>@endif
<button class="cursor-pointer text-left underline" onclick="if(window.Notification){Notification.requestPermission().then(p=>this.textContent='Notifications: '+p)}else{this.textContent='Browser notifications unavailable'}">Enable notifications while this portal is open</button>
<script>
document.querySelectorAll('form[data-review]').forEach(form => form.addEventListener('submit', async event => {
    event.preventDefault();
    if(form.dataset.busy) return;
    const data=new FormData(form);
    data.set('status',event.submitter.value);
    form.dataset.busy='1';
    const buttons=form.querySelectorAll('button');
    buttons.forEach(button=>button.disabled=true);
    const message=form.querySelector('output') || form.appendChild(document.createElement('output'));
    message.textContent='Saving…';
    try {
        const response=await fetch(form.action,{method:'POST',body:data,headers:{Accept:'application/json'}});
        if(response.redirected) {location.assign(response.url);return;}
        const result=await response.json();
        if(!response.ok) throw Error(Object.values(result.errors||{}).flat()[0] || 'Unable to save. Refresh and retry.');
        const decision=document.createElement('strong');
        decision.textContent=result.status;
        form.replaceWith(decision);
        refreshUpdates();
    } catch(error) {
        message.textContent=error.message;
        buttons.forEach(button=>button.disabled=false);
        delete form.dataset.busy;
    }
}));
</script>
