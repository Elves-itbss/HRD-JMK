<form method="post" action="{{ $person ? '/employees/'.$person->id : '/employees' }}" class="mt-3 grid items-end gap-3 sm:grid-cols-3">
@csrf
@foreach(['name'=>'Full name','position'=>'Job title','salary'=>"Monthly salary ($currency)"] as $field=>$label)
<label>{{ $label }}<input required name="{{ $field }}" value="{{ (string)old('editing')===(string)$person?->id ? old($field,$person?->$field) : $person?->$field }}" @if($field==='salary') type="number" min="0" step=".01" @endif></label>
@endforeach
<label>Division<select required name="division_id">
<option value="">Select division</option>
@foreach($divisions as $division)
<option value="{{ $division->id }}" @selected($person?->division_id==$division->id)>{{ $division->name }}</option>
@endforeach
</select></label>
<input type="hidden" name="editing" value="{{ $person?->id }}">
<label>Employment<select name="active"><option value="1">Active</option><option value="0" @selected($person && !$person->active)>Inactive</option></select></label>
<label>Reports to<select name="manager_id"><option value="">HR administrator</option>
@foreach($employees as $boss)
@if($boss->id!==$person?->id)<option value="{{ $boss->id }}" @selected($person?->manager_id==$boss->id)>{{ $boss->name }}</option>@endif
@endforeach</select></label>
<label>Employee / machine code<input name="employee_code" maxlength="64" value="{{ $person?->employee_code }}"></label>
<label>Employment type<select name="contract">
@foreach(array_unique(array_filter(['Permanent','Intern','Contract',$person?->contract])) as $type)
<option @selected($person?->contract===$type)>{{ $type }}</option>
@endforeach</select></label>
@foreach(['joined'=>'Start date','contract_review'=>'Contract review / renewal date','exited'=>'Exit date','expires'=>'Contract or document expiry'] as $key=>$title)
<label>{{ $title }}<input type="date" name="{{ $key }}" value="{{ $person?->$key }}"></label>
@endforeach
<label>Annual leave days<input name="allowance" type="number" min="0" max="366" value="{{ $person?->allowance??12 }}" required></label>
<label>Shift start<input name="shift_start" type="time" required value="{{ $person?->shift_start??'09:00' }}"></label>
<label>Shift end<input name="shift_end" type="time" required value="{{ $person?->shift_end??'17:00' }}"></label>
<button class="action">{{ $person ? 'Save changes' : 'Add employee' }}</button>
</form>
