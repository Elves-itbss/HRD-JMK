<x-layouts.app title="{{ ucfirst($tab) }} · JMK HR">
@php
$links=$me ? ['My day'=>'/portal','Requests'=>'/portal/requests','Profile & pay'=>'/portal/profile'] : ['Overview'=>'/','Employees'=>'/Employees','Attendance'=>'/Attendance','Payroll'=>'/Payroll','Approvals'=>'/portal','Reports'=>'/portal/reports'];
if($managed->isNotEmpty()) { $links['Team attendance']='/portal/attendance'; }
if($me && $user->canManagePayroll()){ $links['Payroll']='/Payroll'; }
$links+=['Company'=>'/portal/company','Security'=>'/portal/security'];
$currency=config('hr.currency');
@endphp
<nav class="flex gap-5 overflow-auto whitespace-nowrap border-b border-zinc-200 text-sm font-semibold dark:border-zinc-800">
@foreach($links as $label=>$link)
<a class="pb-3 {{ request()->getPathInfo()===$link?'border-b-2 border-teal-600 text-teal-600':'opacity-70' }}" href="{{ $link }}">{{ $label }}</a>
@endforeach
</nav>
<div class="my-7 flex flex-wrap items-center justify-between gap-4">
<div><p class="text-xs font-semibold uppercase tracking-widest text-teal-600 dark:text-teal-400">{{ !$me?'HR administrator':($managed->isNotEmpty()?'Division manager':'Employee') }} · {{ $today->format('D, d M Y') }}</p>
<h1 class="mt-1 text-3xl font-semibold tracking-tight">{{ $tab==='work' ? 'My day' : ($tab==='requests' && !$me?'Approvals':ucfirst($tab)) }}</h1></div>
<a class="text-sm font-medium" id="updates" href="/portal/requests">{{ $pending }} awaiting review</a>
</div>
<x-alert type="status" :message="session('status')" />
<x-alert type="error" :message="$errors->first()" />
<div class="grid gap-5 text-sm">
@include('portal-'.$tab)
</div>
<script>
let previous;
async function refreshUpdates(){
    const result=await fetch('/updates',{headers:{Accept:'application/json'}});
    if(!result.ok || result.redirected) return;
    const data=await result.json();
    const label=data.pending+' awaiting review · '+data.decisions+' decisions';
    document.getElementById('updates').textContent=label;
    if(previous && previous!==label && window.Notification?.permission==='granted'){
        new Notification('JMK HR · Requests updated',{body:label});
    }
    previous=label;
}
refreshUpdates();
setInterval(refreshUpdates,60000);
</script>
</x-layouts.app>
