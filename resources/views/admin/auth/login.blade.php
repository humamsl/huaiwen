<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Administrator Login · {{ setting('company_name') }}</title>
    <x-favicons />
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-surface">
    <div class="grid min-h-screen lg:grid-cols-2">
        <div class="relative hidden overflow-hidden bg-navy-950 p-12 text-white lg:flex lg:flex-col">
            <div class="pointer-events-none absolute inset-0 bg-grid opacity-50"></div>
            <div class="pointer-events-none absolute -bottom-40 -right-40 size-[560px] rounded-full bg-electric-500/30 blur-[120px]"></div>
            <a href="{{ route('home') }}" class="relative"><x-logo variant="light" /></a>
            <div class="relative my-auto max-w-md">
                <img src="{{ asset('images/placeholders/aio.svg') }}" alt="" class="w-80 drop-shadow-2xl" width="480" height="360">
                <h1 class="mt-10 text-4xl font-extrabold leading-tight">Administrator Console</h1>
                <p class="mt-4 text-white/65">Manage the product catalog, register serial numbers and keep warranty information accurate for every customer.</p>
            </div>
            <p class="relative text-xs text-white/40">&copy; {{ date('Y') }} {{ setting('company_name') }}</p>
        </div>

        <div class="flex items-center justify-center p-6 sm:p-12">
            <div class="w-full max-w-sm">
                <a href="{{ route('home') }}" class="lg:hidden"><x-logo /></a>
                <h2 class="mt-8 text-2xl font-bold text-navy-900 lg:mt-0">Sign in</h2>
                <p class="mt-1.5 text-sm text-slate-500">Restricted area for authorised administrators only.</p>

                @if (session('status'))
                    <div class="mt-6 flex items-center gap-2 rounded-xl bg-electric-50 p-3 text-sm text-electric-700 ring-1 ring-electric-100"><x-lucide-info class="size-4" /> {{ session('status') }}</div>
                @endif

                <form method="POST" action="{{ route('admin.login.store') }}" class="mt-8 space-y-5" x-data="{ busy: false, show: false }" @submit="busy = true">
                    @csrf
                    <x-form.input name="email" type="email" label="Email address" autocomplete="username" required autofocus />
                    <div>
                        <label for="password" class="form-label">Password</label>
                        <div class="relative">
                            <input id="password" name="password" :type="show ? 'text' : 'password'" type="password" required autocomplete="current-password" class="form-input pr-11">
                            <button type="button" @click="show = !show" class="absolute right-2 top-1/2 -translate-y-1/2 rounded-lg p-1.5 text-slate-400 hover:text-slate-600" :aria-label="show ? 'Hide password' : 'Show password'">
                                <x-lucide-eye class="size-4" x-show="!show" />
                                <x-lucide-eye-off class="size-4" x-show="show" x-cloak />
                            </button>
                        </div>
                    </div>
                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" name="remember" value="1" class="form-checkbox-ui"> Keep me signed in
                    </label>
                    <button type="submit" class="btn btn-primary w-full py-3" :disabled="busy">
                        <x-lucide-loader-circle class="size-4 animate-spin" x-show="busy" x-cloak />
                        Sign in
                    </button>
                </form>
                <a href="{{ route('home') }}" class="mt-8 inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-electric-600"><x-lucide-arrow-left class="size-4" /> Back to website</a>
            </div>
        </div>
    </div>
</body>
</html>
