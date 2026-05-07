<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Sign in — {{ config('app.name', 'Shattered') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full grid place-items-center bg-zinc-50">
<div class="w-full max-w-sm bg-white border border-zinc-200 rounded-xl shadow-sm p-6">
    <div class="flex items-center gap-2 mb-6">
        <span class="inline-block w-3 h-3 rounded-full bg-indigo-500"></span>
        <h1 class="text-xl font-semibold">Shattered</h1>
    </div>
    <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
        @csrf
        @if ($errors->any())
            <div class="rounded-md bg-rose-50 text-rose-700 text-sm px-3 py-2">
                {{ $errors->first() }}
            </div>
        @endif
        <div>
            <label class="block text-sm font-medium text-zinc-700 mb-1">Email</label>
            <input type="email" name="email" required autofocus value="{{ old('email') }}"
                class="w-full rounded-md border border-zinc-300 px-3 py-2 focus:ring-2 focus:ring-indigo-500 focus:outline-none">
        </div>
        <div>
            <label class="block text-sm font-medium text-zinc-700 mb-1">Password</label>
            <input type="password" name="password" required
                class="w-full rounded-md border border-zinc-300 px-3 py-2 focus:ring-2 focus:ring-indigo-500 focus:outline-none">
        </div>
        <button type="submit"
            class="w-full bg-indigo-600 hover:bg-indigo-700 text-white rounded-md py-2 font-medium">
            Sign in
        </button>
    </form>
</div>
</body>
</html>
