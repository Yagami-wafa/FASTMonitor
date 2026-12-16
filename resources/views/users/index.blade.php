@extends('layouts.app')

@section('title', 'Pengguna')

@section('content')
    <h1 class="text-xl font-semibold">Pengguna &amp; Hak Akses</h1>

    <form method="POST" action="{{ route('users.store') }}" class="mt-4 grid gap-2 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-5">
        @csrf
        <input name="name" placeholder="Nama (PIC)" required value="{{ old('name') }}" class="rounded-lg border-slate-300 text-sm">
        <input name="email" type="email" placeholder="Email" required value="{{ old('email') }}" class="rounded-lg border-slate-300 text-sm">
        <select name="role" class="rounded-lg border-slate-300 text-sm">
            @foreach ($roles as $role)
                <option value="{{ $role->value }}">{{ $role->label() }}</option>
            @endforeach
        </select>
        <input name="password" type="password" placeholder="Password (min 8)" required class="rounded-lg border-slate-300 text-sm">
        <button class="rounded-lg bg-slate-900 px-3 py-2 text-sm text-white">Tambah akun</button>
    </form>

    <div class="mt-4 overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-3 py-2">Nama</th>
                    <th class="px-3 py-2">Email</th>
                    <th class="px-3 py-2">Role</th>
                    <th class="px-3 py-2">Status</th>
                    <th class="px-3 py-2">Telegram chat id</th>
                    <th class="px-3 py-2">Reset password</th>
                    <th class="px-3 py-2"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($users as $user)
                    <tr>
                        <td class="px-3 py-2 font-medium">{{ $user->name }}</td>
                        <td class="px-3 py-2 text-slate-600">{{ $user->email }}</td>
                        <td class="px-3 py-2">
                            <select name="role" form="user-{{ $user->id }}" class="rounded border-slate-300 text-xs">
                                @foreach ($roles as $role)
                                    <option value="{{ $role->value }}" title="{{ $role->description() }}" @selected($user->role === $role)>{{ $role->label() }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td class="px-3 py-2">
                            <select name="active" form="user-{{ $user->id }}" class="rounded border-slate-300 text-xs">
                                <option value="1" @selected($user->active)>Aktif</option>
                                <option value="0" @selected(! $user->active)>Nonaktif</option>
                            </select>
                        </td>
                        <td class="px-3 py-2">
                            <input name="telegram_chat_id" form="user-{{ $user->id }}" value="{{ $user->telegram_chat_id }}" placeholder="—"
                                   class="w-28 rounded border-slate-300 text-xs">
                        </td>
                        <td class="px-3 py-2">
                            <input name="password" type="password" form="user-{{ $user->id }}" placeholder="kosongkan"
                                   class="w-28 rounded border-slate-300 text-xs">
                        </td>
                        <td class="px-3 py-2 text-right">
                            <button form="user-{{ $user->id }}" class="rounded bg-slate-900 px-2 py-1 text-xs text-white">Simpan</button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @foreach ($users as $user)
        <form id="user-{{ $user->id }}" method="POST" action="{{ route('users.update', $user) }}" class="hidden">
            @csrf @method('PUT')
        </form>
    @endforeach

    <div class="mt-4">{{ $users->links() }}</div>

    <div class="mt-6 rounded-xl border border-slate-200 bg-white p-4 text-sm text-slate-600">
        <h2 class="font-semibold text-slate-800">Matriks hak akses</h2>
        <ul class="mt-2 list-disc space-y-1 pl-5">
            @foreach ($roles as $role)
                <li><strong>{{ $role->label() }}</strong> — {{ $role->description() }}</li>
            @endforeach
        </ul>
        <p class="mt-2 text-xs text-slate-400">Hak edit jadwal, status, dan bukti tayang mengikuti tipe konten yang dimiliki role. PIC tanpa akses ke suatu tipe tidak melihat menu tipe tersebut.</p>
    </div>
@endsection