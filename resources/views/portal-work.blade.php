@php($entry=$me->attendances()->where('day',$today->toDateString())->first())
<div class="grid gap-5 md:grid-cols-3">
<section class="panel md:col-span-2">
<h2 class="text-xl font-semibold">{{ $me->contact['preferred_name']??$me->name }}</h2>
<p class="mt-1 opacity-70">{{ $me->position }} · {{ $me->division?->name }} · Shift {{ $me->shift_start }} – {{ $me->shift_end }} {{ $today->timezoneName }}</p>
<div class="my-6 flex flex-wrap gap-5 text-lg font-semibold"><span>{{ $entry?->status??'Not clocked in' }}</span><span>In {{ $entry?->arrival??'—' }}</span><span>Out {{ $entry?->departure??'—' }}</span></div>
@if(!$entry || ($entry->arrival && !$entry->departure))
<form method="post" action="/clock" class="flex flex-wrap items-center gap-3">@csrf
<input type="hidden" name="action" value="{{ $entry?'out':'in' }}">
@if(!$entry)
<input type="hidden" name="latitude"><input type="hidden" name="longitude"><input type="hidden" name="accuracy">
<button type="button" class="underline" onclick="const form=this.form; if(!navigator.geolocation){this.textContent='GPS unavailable';return} navigator.geolocation.getCurrentPosition(p=>{form.latitude.value=p.coords.latitude;form.longitude.value=p.coords.longitude;form.accuracy.value=p.coords.accuracy;this.textContent='Location attached for HR'},()=>this.textContent='Location unavailable',{enableHighAccuracy:true,timeout:15000,maximumAge:0})">{{ auth()->user()->workspaceOwner()->hr_settings['geofence']??false ? 'Verify office location' : 'Attach location (optional)' }}</button>
@endif
<button class="action">Clock {{ $entry?'out':'in' }}</button></form>
@endif</section>
<section class="panel"><h2 class="font-semibold">Annual leave available</h2><p class="my-4 text-3xl font-semibold">{{ $me->balance($today->year) }} days</p><a href="/portal/requests" class="text-teal-600">Request time off →</a></section></div>
<section class="panel"><h2 class="mb-4 text-lg font-semibold">Recent attendance</h2>
@forelse($me->attendances()->where('day','<=',$today->toDateString())->latest('day')->limit(14)->get() as $row)
<div class="grid grid-cols-2 gap-2 border-t border-zinc-200 py-3 sm:grid-cols-4 dark:border-zinc-700"><span>{{ $row->day }}</span><b>{{ $row->status }}</b><span>{{ $row->arrival??'—' }} – {{ $row->departure??'—' }}</span><span>{{ $row->overtime }} min overtime</span></div>
@empty No records yet. @endforelse</section>
@if($posts->isNotEmpty())<a class="panel" href="/portal/company">Company updates & tasks · {{ $posts->first()->kind }} →</a>@endif
