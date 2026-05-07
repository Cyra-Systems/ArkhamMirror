<!DOCTYPE html>
<html lang="en" class="h-full" x-data="{ dark: localStorage.getItem('theme') === 'dark' }" :class="{ 'dark': dark }">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Shattered') }} — @yield('title', 'Shattered')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="h-full bg-zinc-50 text-zinc-900 dark:bg-zinc-900 dark:text-zinc-100 antialiased font-sans">
<div class="flex h-screen overflow-hidden">
    <!-- Sidebar -->
    <aside class="w-64 shrink-0 bg-white dark:bg-zinc-950 border-r border-zinc-200 dark:border-zinc-800 flex flex-col">
        <div class="h-16 flex items-center justify-between px-4 border-b border-zinc-200 dark:border-zinc-800">
            <a href="{{ route('home') }}" class="flex items-center gap-2 font-semibold text-lg">
                <span class="inline-block w-3 h-3 rounded-full bg-indigo-500"></span>
                Shattered
            </a>
            <button type="button" @click="dark = !dark; localStorage.setItem('theme', dark ? 'dark' : 'light')"
                class="text-zinc-400 hover:text-zinc-600 dark:hover:text-zinc-200 text-xs">
                <span x-show="!dark">🌙</span>
                <span x-show="dark">☀️</span>
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto p-2 text-sm">
            @php
                $shards = app(\App\Frame\ShardManager::class)->manifests();
                $byCategory = collect($shards)->groupBy(fn ($m) => $m['navigation']['category'] ?? 'Other');
            @endphp
            @foreach (['System', 'Data', 'Search', 'Analysis', 'Visualize', 'Export'] as $category)
                @if ($byCategory->has($category))
                    <div class="px-3 pt-4 pb-1 text-xs uppercase tracking-wider text-zinc-400">{{ $category }}</div>
                    @foreach ($byCategory[$category]->sortBy(fn($m) => $m['navigation']['order'] ?? 99) as $m)
                        @php
                            $route = $m['navigation']['route'] ?? '/'.$m['name'];
                            $active = request()->is(ltrim($route, '/').'*');
                        @endphp
                        <a href="{{ $route }}" class="flex items-center justify-between gap-2 px-3 py-1.5 rounded-md hover:bg-zinc-100 dark:hover:bg-zinc-800 {{ $active ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-300' : '' }}">
                            <span>{{ $m['navigation']['label'] ?? $m['name'] }}</span>
                            <span class="text-[11px] text-zinc-400 font-mono">{{ $m['version'] }}</span>
                        </a>
                    @endforeach
                @endif
            @endforeach
        </nav>

        <div class="p-3 border-t border-zinc-200 dark:border-zinc-800 text-xs text-zinc-500">
            @auth
                <div class="flex items-center justify-between">
                    <span>{{ auth()->user()->email ?? 'authenticated' }}</span>
                    <form method="POST" action="{{ route('logout') }}" class="inline">@csrf
                        <button class="text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200">Sign out</button>
                    </form>
                </div>
            @else
                <a class="text-indigo-500 hover:text-indigo-700" href="{{ route('login') }}">Sign in</a>
            @endauth
        </div>
    </aside>

    <!-- Main -->
    <div class="flex-1 flex flex-col overflow-hidden">
        <header class="h-14 border-b border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-950 flex items-center px-6 justify-between">
            <h1 class="text-base font-medium">@yield('header', '')</h1>
            <div class="text-xs text-zinc-400">@yield('header-actions')</div>
        </header>
        <main class="flex-1 overflow-y-auto">
            <div class="max-w-7xl mx-auto px-6 py-8">
                @if (session('status'))
                    <div class="mb-4 rounded-md bg-emerald-50 text-emerald-700 px-4 py-2 text-sm">{{ session('status') }}</div>
                @endif
                @yield('content')
                {{ $slot ?? '' }}
            </div>
        </main>
    </div>
</div>
@livewireScripts
</body>
</html>
