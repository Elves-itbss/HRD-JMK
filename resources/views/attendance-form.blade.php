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
