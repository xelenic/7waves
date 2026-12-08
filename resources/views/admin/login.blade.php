<x-layouts.admin title="Sign in">
    <form method="POST" action="{{ route('login.store') }}" class="mx-auto mt-16 flex w-full max-w-sm flex-col gap-5 rounded-2xl bg-white p-8 shadow-sm ring-1 ring-slate-200">
        @csrf
        <h1 class="text-2xl font-bold">Seven Waves staff</h1>
        @unless ($hasStaff)
            <p class="rounded-lg bg-amber-100 px-4 py-3 text-amber-950">There are no staff logins yet. Create one in the terminal: <code class="font-semibold">php artisan kiosk:staff you@example.com</code></p>
        @endunless
        <label class="flex flex-col gap-1.5 font-semibold">
            Email
            <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="rounded-lg border border-slate-300 px-3 py-2 font-normal">
        </label>
        <label class="flex flex-col gap-1.5 font-semibold">
            Password
            <input type="password" name="password" required autocomplete="current-password" class="rounded-lg border border-slate-300 px-3 py-2 font-normal">
        </label>
        @if ($errors->any())
            <p class="text-red-700" role="alert">{{ $errors->first() }}</p>
        @endif
        <button class="cursor-pointer rounded-lg bg-night px-4 py-2.5 font-semibold text-white">Sign in</button>
    </form>
</x-layouts.admin>
