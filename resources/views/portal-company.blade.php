<section class="panel">
<form method="post" action="/posts" class="grid gap-3">@csrf
<div class="flex flex-wrap gap-4">
<label>New entry<select name="kind">
@foreach($me?['Goal','Check-in']:['Announcement','Policy','Benefits','Onboarding','Offboarding','Training','Goal','Letter','Pulse survey'] as $kind)
<option>{{ $kind }}</option>
@endforeach</select></label>
@if(!$me)<label>Recipient for tasks, letters and goals<select name="employee_id"><option value="">Choose employee</option>
@foreach($team as $person)<option value="{{ $person->id }}">{{ $person->name }}</option>@endforeach</select></label>@endif</div>
<label>Message<textarea name="body" required maxlength="2500" class="rounded-lg border border-zinc-300 p-3 text-sm" rows="3"></textarea></label>
<p class="opacity-70">{{ $me?'Your entries are visible to you and HR. Pulse responses are identified.':'Announcements, benefits, policies and surveys are visible to everyone. Tasks, letters and goals go to the selected employee.' }}</p>
<button class="action justify-self-start">Add entry</button>
</form></section>
@forelse($posts as $post)
<article class="panel"><div class="flex flex-wrap justify-between gap-3"><b>{{ $post->kind }} · {{ $post->employee_id ? ($me?->name??$team->find($post->employee_id)?->name) : 'Company' }}</b><small>{{ $post->created_at->format('d M Y') }}</small></div>
<p class="mt-3 whitespace-pre-wrap break-words">{{ $post->body }}</p>
@if($post->kind==='Letter' && $me)<a class="underline" href="/letters/{{ $post->id }}">Download letter</a>@endif
@if($post->kind==='Pulse response')<p class="mt-2 font-semibold">{{ $posts->find($post->survey_id)?->body }} · {{ $post->rating }}/5</p>@endif
@if($post->kind==='Pulse survey')
@php($answers=$posts->where('survey_id',$post->id))
@if($me)
<form method="post" action="/surveys/{{ $post->id }}" class="mt-3 grid gap-3">@csrf
<label>Rating from 1 (low) to 5 (high)<input required type="number" min="1" max="5" name="rating" value="{{ $answers->first()?->rating }}"></label>
<label>Comment visible to HR with your name<input required name="body" maxlength="500" value="{{ $answers->first()?->body }}"></label>
<button class="action">Save response</button></form>
@else
<p class="mt-3">{{ $answers->count() }} responses · Average {{ $answers->count()?round($answers->avg('rating'),1):'—' }} / 5</p>
@endif
@endif
@if(in_array($post->kind,['Goal','Training','Onboarding','Offboarding']))
<form method="post" action="/tasks/{{ $post->id }}" class="mt-4">@csrf<button class="action">{{ $post->done?'Completed · Reopen':'Mark complete' }}</button></form>
@endif</article>
@empty <p>No company updates yet.</p> @endforelse
