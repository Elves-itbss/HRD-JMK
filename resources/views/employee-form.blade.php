<form method="post" action="{{ $person ? '/employees/'.$person->id : '/employees' }}" class="mt-3 grid items-end gap-3 sm:grid-cols-3">
@csrf
@foreach(['name'=>'Full name','department'=>'Department','position'=>'Job title','salary'=>"Monthly salary ($currency)"] as $field=>$label)
<label>{{ $label }}<input required name="{{ $field }}" value="{{ (string)old('editing')===(string)$person?->id ? old($field,$person?->$field) : $person?->$field }}" @if($field==='salary') type="number" min="0" step=".01" @endif></label>
@endforeach
<input type="hidden" name="editing" value="{{ $person?->id }}">
<label>Employment<select name="active"><option value="1">Active</option><option value="0" @selected($person && !$person->active)>Inactive</option></select></label>
<button class="action">{{ $person ? 'Save changes' : 'Add employee' }}</button>
</form>
