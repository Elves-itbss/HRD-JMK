<form method="post" action="/attendance/{{ $person->id }}" class="flex flex-wrap items-end gap-3">
@csrf
<input type="hidden" name="day" value="{{ $date }}">
<label>Status<select required name="status" onchange="this.form.querySelectorAll('[type=time]').forEach(el=>el.disabled=['Absent','Leave'].includes(this.value))">
<option value="Auto">Automatic{{ $entry?' · '.$entry->status:'' }}</option>
@foreach(['Absent','Leave'] as $status)
<option @selected($entry?->status===$status)>{{ $status }}</option>
@endforeach
</select></label>
@foreach(['arrival'=>'In','departure'=>'Out'] as $key=>$label)
<label>{{ $label }}<input type="time" name="{{ $key }}" value="{{ substr($entry?->$key ?? '',0,5) }}" @disabled(in_array($entry?->status,['Absent','Leave']))></label>
@endforeach
<button type="button" class="underline" onclick="const f=this.form;f.elements.status.value='Auto';f.elements.status.dispatchEvent(new Event('change'));f.elements.arrival.value='{{ $person->shift_start }}';f.elements.departure.value='{{ $person->shift_end }}'">Use shift times</button>
@foreach(['arrival'=>'In now','departure'=>'Out now'] as $field=>$label)
<button type="button" class="underline" onclick="const f=this.form;f.elements.status.value='Auto';f.elements.status.dispatchEvent(new Event('change'));f.elements.{{ $field }}.value=new Intl.DateTimeFormat('en-GB',{timeZone:'{{ config('hr.timezone') }}',hour:'2-digit',minute:'2-digit',hourCycle:'h23'}).format(new Date())">{{ $label }}</button>
@endforeach
<button class="action">Save</button></form>
