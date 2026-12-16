<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'FastMonitor') — FastMonitor</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-800 antialiased">
<header class="border-b border-slate-200 bg-white">
    <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-4 px-4 py-3">
        <a href="{{ route('dashboard') }}" class="text-lg font-semibold tracking-tight">FastMonitor</a>

        @auth
            <nav class="flex flex-wrap items-center gap-1 text-sm">
                @php
                    $role = auth()->user()->role;
                    $links = [['dashboard', 'Dashboard'], ['calendar', 'Kalender'], ['tasks.mine', 'Tugas Saya']];
                    foreach ($role->types() as $type) {
                        $links[] = ['schedule.index', $type->shortLabel(), ['type' => $type->value]];
                    }
                    $links[] = ['reports.index', 'Laporan'];
                    if (auth()->user()->canManageSchedule()) {
                        $links[] = ['audit.index', 'Audit Log'];
                    }
                    $links[] = ['keywords.index', 'Keyword'];
                @endphp
                @foreach ($links as $link)
                    @php
                        $active = request()->routeIs($link[0])
                            && (($link[2]['type'] ?? null) === null || ($link[2]['type'] === request()->route('type')));
                    @endphp
                    <a href="{{ route($link[0], $link[2] ?? []) }}"
                       class="rounded px-2 py-1 {{ $active ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100' }}">{{ $link[1] }}</a>
                @endforeach
                @if (auth()->user()->canManageSchedule())
                    <a href="{{ route('users.index') }}" class="rounded px-2 py-1 {{ request()->routeIs('users.*') ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100' }}">Pengguna</a>
                @endif
            </nav>

            <div class="ml-auto flex items-center gap-3 text-sm">
                <span class="text-slate-500">{{ auth()->user()->name }} · {{ auth()->user()->role->label() }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="rounded border border-slate-300 px-2 py-1 text-xs hover:bg-slate-50">Keluar</button>
                </form>
            </div>
        @endauth
    </div>
</header>

<main class="mx-auto max-w-7xl px-4 py-6">
    @if (session('ok'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm text-emerald-800">{{ session('ok') }}</div>
    @endif

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-2 text-sm text-rose-800">
            <ul class="list-disc pl-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('content')
</main>
</body>
</html>