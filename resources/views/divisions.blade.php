<section class="panel mb-5 scroll-mt-20" id="divisions">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h2 class="font-semibold">Divisions · {{ $divisions->count() }}</h2>
        <form method="post" action="/divisions" class="flex flex-wrap gap-2">
            @csrf
            <input required name="name" maxlength="100" placeholder="New division name" aria-label="New division name">
            <button class="action">Add division</button>
        </form>
    </div>
    @if($divisions->isNotEmpty())
        <details class="mt-4">
            <summary class="cursor-pointer text-sm font-medium">Manage divisions and managers</summary>
            <p class="my-3 text-sm opacity-75">Choose an active employee with a login. Managers can edit attendance and review leave and expenses for their assigned division, excluding themselves.</p>
            @foreach($divisions as $division)
                <div class="mt-3 flex flex-wrap items-center gap-3 text-sm">
                    <form method="post" action="/divisions/{{ $division->id }}" class="flex flex-wrap items-center gap-3">
                        @csrf
                        <input name="name" aria-label="Rename {{ $division->name }}" value="{{ $division->name }}" required maxlength="100">
                        <label>Division manager
                            <select name="manager_id">
                                <option value="">HR only</option>
                                @foreach($active->whereNotNull('account_id') as $candidate)
                                    <option value="{{ $candidate->id }}" @selected($division->manager_id==$candidate->id)>{{ $candidate->name }} · {{ $candidate->division?->name }} #{{ $candidate->id }}</option>
                                @endforeach
                            </select>
                        </label>
                        <input type="hidden" name="finance_access" value="0">
                        <label><input type="checkbox" name="finance_access" value="1" @checked($division->finance_access)> Finance payroll and company expenses</label>
                        <button class="action">Save division</button>
                    </form>
                    <span>{{ $division->employees_count }} assigned</span>
                    @if(!$division->employees_count)
                        <form method="post" action="/divisions/{{ $division->id }}">
                            @csrf
                            @method('DELETE')
                            <button class="cursor-pointer text-rose-600">Remove</button>
                        </form>
                    @endif
                </div>
            @endforeach
        </details>
    @endif
</section>
