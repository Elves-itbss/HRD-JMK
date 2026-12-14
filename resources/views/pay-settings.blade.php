<details class="panel mb-4"><summary class="cursor-pointer font-semibold">Payroll defaults · {{ $currency }}</summary>
<form class="mt-4 flex flex-wrap items-end gap-3" method="post" action="/payroll-settings">@csrf
@foreach(['bonus'=>'Monthly bonus','tax'=>'Monthly tax','deduction'=>'BPJS / other monthly deductions','overtime_rate'=>'Overtime per hour'] as $field=>$label)
<label>{{ $label }}<input name="{{ $field }}" type="number" step=".01" min="0" required value="{{ $settings[$field]??0 }}"></label>
@endforeach<button class="action">Save defaults</button></form><p class="mt-3 text-sm">Fixed amounts apply to new payslips. Overtime uses recorded minutes after shift end, prorated per hour.</p></details>
