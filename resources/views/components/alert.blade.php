@props([
    'type' => 'status',
    'message' => null,
])

@php
    $isError = $type === 'error';
    $role = $isError ? 'alert' : 'status';
    $classes = $isError
        ? 'border-rose-200 bg-rose-50/90 text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-200'
        : 'border-emerald-200 bg-emerald-50/90 text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-200';
    $iconClasses = $isError
        ? 'text-rose-600 dark:text-rose-400'
        : 'text-emerald-600 dark:text-emerald-400';
@endphp

@if ($message)
    <div role="{{ $role }}" {{ $attributes->merge(['class' => "mb-5 flex items-start gap-3 rounded-xl border px-4 py-3 text-sm {$classes}"]) }}>
        @if ($isError)
            <svg class="mt-0.5 h-4 w-4 shrink-0 {{ $iconClasses }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10" />
                <line x1="12" y1="8" x2="12" y2="12" />
                <line x1="12" y1="16" x2="12.01" y2="16" />
            </svg>
        @else
            <svg class="mt-0.5 h-4 w-4 shrink-0 {{ $iconClasses }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10" />
                <path d="m9 12 2 2 4-4" />
            </svg>
        @endif

        <p class="flex-1 leading-relaxed">{{ $message }}</p>

        <button
            type="button"
            data-dismiss-alert
            aria-label="Dismiss message"
            class="-mr-1 -mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-md opacity-70 transition hover:opacity-100 cursor-pointer"
        >
            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M18 6 6 18M6 6l12 12" />
            </svg>
        </button>
    </div>
@endif
