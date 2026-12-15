@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
    <div class="mx-auto mt-16 max-w-sm rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <h1 class="text-xl font-semibold">Masuk FastMonitor</h1>
        <p class="mt-1 text-sm text-slate-500">Jadwal artikel, iklan, dan video dalam satu tempat.</p>

        <form method="POST" action="{{ route('login.attempt') }}" class="mt-6 space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium">Email</label>
                <input name="email" type="email" value="{{ old('email') }}" required autofocus
                       class="mt-1 w-full rounded-lg border-slate-300 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium">Password</label>
                <input name="password" type="password" required class="mt-1 w-full rounded-lg border-slate-300 text-sm">
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="remember" class="rounded border-slate-300"> Ingat saya
            </label>
            <button class="w-full rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">Masuk</button>
        </form>

        <p class="mt-4 text-xs text-slate-400">Akun demo: admin@fastmonitor.test / password</p>
    </div>
@endsection