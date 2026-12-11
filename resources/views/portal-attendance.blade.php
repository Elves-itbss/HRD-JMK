<section class="panel">
    <div class="flex flex-wrap items-center justify-between gap-3 pb-4">
        <h2 class="font-semibold">{{ $managed->pluck('name')->join(' · ') }}</h2>
        <form class="flex gap-2">
            <input type="date" aria-label="Attendance date" name="date" value="{{ $date }}" required max="{{ $today->toDateString() }}">
            <button class="action">View</button>
        </form>
    </div>
    @forelse($team as $person)
        @php($entry=$person->attendances->first())
        <div class="flex flex-wrap items-center justify-between gap-4 border-t border-zinc-200 py-4 dark:border-zinc-700">
            <div>
                <b>{{ $person->name }} @unless($person->active) · Inactive @endunless</b>
                <p class="mt-1 text-xs opacity-70">{{ $person->division->name }} · {{ $person->shift_start }} – {{ $person->shift_end }}</p>
                @if($entry)<p class="text-xs">{{ $entry->overtime }} min overtime</p>@endif
            </div>
            @include('attendance-form')
        </div>
    @empty
        <p>No other employees are assigned to your division.</p>
    @endforelse
</section>
