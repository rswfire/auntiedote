<x-layouts.guest :title="'Sign in — ' . config('app.name')">
    <div class="w-full max-w-sm">
        <div class="mb-8 text-center">
            <h1 class="font-sans text-3xl font-semibold tracking-tight text-stone-900">Auntiedote</h1>
            <p class="mt-2 text-sm text-stone-500">Sign in to get started.</p>
        </div>

        <div class="rounded-2xl border border-stone-200 bg-white p-6 shadow-sm">
            @if (session('status'))
                <div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('status') }}
                </div>
            @endif

            @error('email')
                <div class="mb-4 rounded-lg bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    {{ $message }}
                </div>
            @enderror

            <form method="POST" action="{{ route('login') }}" class="space-y-5">
                @csrf

                <div>
                    <label for="email" class="block text-xs font-medium uppercase tracking-wider text-stone-500">
                        Email
                    </label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        inputmode="email"
                        autocomplete="username"
                        required
                        autofocus
                        value="{{ old('email') }}"
                        class="mt-2 block w-full rounded-xl border border-stone-300 bg-white px-4 py-3 text-base text-stone-900 shadow-sm outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-200"
                    >
                </div>

                <div>
                    <label for="password" class="block text-xs font-medium uppercase tracking-wider text-stone-500">
                        Password
                    </label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        autocomplete="current-password"
                        required
                        class="mt-2 block w-full rounded-xl border border-stone-300 bg-white px-4 py-3 text-base text-stone-900 shadow-sm outline-none focus:border-amber-500 focus:ring-2 focus:ring-amber-200"
                    >
                </div>

                <label class="flex items-center gap-3 text-sm text-stone-600">
                    <input type="checkbox" name="remember" class="h-5 w-5 rounded border-stone-300 text-amber-600 focus:ring-amber-200">
                    Keep me signed in
                </label>

                <button
                    type="submit"
                    class="flex w-full items-center justify-center rounded-xl bg-amber-700 px-4 py-3.5 text-sm font-semibold uppercase tracking-wider text-white shadow-sm transition hover:bg-amber-800 focus:outline-none focus:ring-2 focus:ring-amber-300 active:bg-amber-900"
                >
                    Sign in
                </button>
            </form>
        </div>
    </div>
</x-layouts.guest>
