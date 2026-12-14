<details class="panel mb-4"><summary class="cursor-pointer font-semibold">Import {{ $type }} · CSV / Excel</summary>
<p class="my-3 text-sm">{{ $type==='employees'?'Use existing division names and a unique employee code. Matching codes update the employee. Replace the example row before importing. Use YYYY-MM-DD for dates and HH:MM for times.':'Use employee codes from the directory. Provide one row per employee and date. Matching dates replace recorded times.' }}</p>
<a class="underline" href="/import/{{ $type }}/template/csv">CSV template</a> · <a class="underline" href="/import/{{ $type }}/template/xlsx">Excel template</a>
<form enctype="multipart/form-data" method="post" action="/import/{{ $type }}" class="mt-4 flex flex-wrap gap-3">@csrf
<input aria-label="Import file" name="file" type="file" accept=".xlsx,.csv" required><button class="action">Import file</button></form></details>
