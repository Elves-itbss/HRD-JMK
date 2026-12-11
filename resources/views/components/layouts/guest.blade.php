<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? config('app.name', 'Laravel') }}</title>

        <script>
            (() => {
                const stored = localStorage.getItem('theme');
                const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (stored === 'dark' || (!stored && prefersDark)) {
                    document.documentElement.classList.add('dark');
                }
            })();
        </script>

        @fonts

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-zinc-50 text-zinc-900 antialiased selection:bg-zinc-900 selection:text-white dark:bg-zinc-950 dark:text-zinc-100 dark:selection:bg-zinc-100 dark:selection:text-zinc-900">
        {{-- Subtle atmospheric background --}}
        <div class="pointer-events-none fixed inset-0 -z-10 overflow-hidden" aria-hidden="true">
            <div class="absolute -top-40 left-1/2 h-[30rem] w-[48rem] -translate-x-1/2 rounded-full bg-gradient-to-tr from-zinc-200/70 via-stone-100/60 to-amber-100/40 blur-3xl dark:from-zinc-800/40 dark:via-zinc-900/30 dark:to-amber-500/10"></div>
        </div>

        <div class="fixed right-4 top-4 z-20 sm:right-6 sm:top-6">
            <x-theme-toggle />
        </div>

        <div class="flex min-h-screen flex-col items-center justify-center px-4 py-12 sm:px-6 lg:px-8">
            <div class="mb-7 flex items-center gap-2.5">
                <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-zinc-900 text-white shadow-sm dark:bg-zinc-100 dark:text-zinc-900">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 2L2 7l10 5 10-5-10-5z" />
                        <path d="M2 17l10 5 10-5" />
                        <path d="M2 12l10 5 10-5" />
                    </svg>
                </div>
                <span class="text-lg font-semibold tracking-tight">JMK HR</span>
            </div>

            <main class="w-full max-w-md">
                {{ $slot }}
            </main>

            <footer class="mt-8 text-center text-xs text-zinc-500 dark:text-zinc-500">
                &copy; {{ date('Y') }} JMK HR. All rights reserved.
            </footer>
        </div>
    </body>
</html>

