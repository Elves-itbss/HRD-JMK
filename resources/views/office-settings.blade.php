<details class="panel mb-4"><summary class="cursor-pointer font-semibold">Office clock-in settings</summary>
<form class="mt-4 flex flex-wrap items-end gap-3" method="post" action="/office-settings">@csrf
<label>Clock-in policy<select name="geofence"><option value="0">Remote allowed</option><option value="1" @selected($settings['geofence']??false)>Office radius required</option></select></label>
@foreach(['latitude'=>'Latitude','longitude'=>'Longitude','radius'=>'Radius (meters)'] as $field=>$label)
<label>{{ $label }}<input name="{{ $field }}" type="number" step="{{ $field==='radius'?1:'any' }}" value="{{ $settings[$field]??($field==='radius'?150:'') }}"></label>
@endforeach<button class="action">Save office settings</button></form></details>
