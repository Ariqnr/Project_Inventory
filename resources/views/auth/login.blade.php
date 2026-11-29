<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — AutoInventory Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="h-full bg-slate-100 antialiased">
<div class="flex min-h-full">
    <!-- Brand panel -->
    <div class="relative hidden w-1/2 flex-col justify-between overflow-hidden bg-slate-900 p-12 text-white lg:flex">
        <div class="absolute -right-24 -top-24 h-96 w-96 rounded-full bg-indigo-600/30 blur-3xl"></div>
        <div class="absolute -bottom-32 -left-16 h-96 w-96 rounded-full bg-cyan-500/20 blur-3xl"></div>

        <div class="relative flex items-center gap-3">
            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-cyan-500">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/></svg>
            </div>
            <div>
                <div class="text-lg font-bold">AutoInventory</div>
                <div class="text-xs text-slate-400">Reorder Alert System</div>
            </div>
        </div>

        <div class="relative space-y-6">
            <h2 class="text-3xl font-bold leading-tight">Inventaris otonom,<br>PO otomatis, tanpa rekap manual.</h2>
            <div class="space-y-3">
                @foreach ($roles as $role)
                    <div class="flex items-start gap-3 rounded-xl border border-slate-800 bg-slate-800/40 p-4">
                        <span class="mt-0.5 inline-flex shrink-0 rounded-full px-2 py-0.5 text-[11px] font-semibold ring-1 ring-inset {{ $role->badgeClasses() }}">{{ $role->label() }}</span>
                        <p class="text-sm text-slate-300">{{ $role->description() }}</p>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="relative text-xs text-slate-500">Laravel {{ app()->version() }} • MySQL InnoDB • Role-Based Access Control</div>
    </div>

    <!-- Login form -->
    <div class="flex flex-1 items-center justify-center px-6 py-12">
        <div class="w-full max-w-md">
            <div class="mb-8">
                <h1 class="text-2xl font-bold text-slate-900">Masuk ke Panel Admin</h1>
                <p class="mt-1 text-sm text-slate-500">Gunakan akun yang diberikan oleh Administrator.</p>
            </div>

            @if ($errors->any())
                <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-sm text-rose-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.store') }}" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-7 shadow-sm">
                @csrf
                <div>
                    <label for="email" class="mb-1.5 block text-sm font-medium text-slate-700">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                </div>
                <div>
                    <label for="password" class="mb-1.5 block text-sm font-medium text-slate-700">Password</label>
                    <input id="password" type="password" name="password" required autocomplete="current-password"
                           class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-indigo-600">
                    Ingat saya
                </label>
                <button type="submit" class="w-full rounded-lg bg-indigo-600 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500">
                    Masuk
                </button>
            </form>

            @if ($demoAccounts->isNotEmpty())
                <div class="mt-6 rounded-2xl border border-dashed border-slate-300 bg-white/60 p-5">
                    <div class="mb-3 text-xs font-semibold uppercase tracking-wider text-slate-500">Akun Demo (password: <code class="font-mono text-slate-700">password</code>)</div>
                    <div class="space-y-2">
                        @foreach ($demoAccounts as $account)
                            <button type="button"
                                    onclick="document.getElementById('email').value='{{ $account->email }}'; document.getElementById('password').value='password';"
                                    class="flex w-full items-center justify-between rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-left text-sm transition hover:border-indigo-300 hover:bg-indigo-50">
                                <span>
                                    <span class="block font-medium text-slate-800">{{ $account->name }}</span>
                                    <span class="block text-xs text-slate-500">{{ $account->email }}</span>
                                </span>
                                <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold ring-1 ring-inset {{ $account->role->badgeClasses() }}">{{ $account->role->label() }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
</body>
</html>
