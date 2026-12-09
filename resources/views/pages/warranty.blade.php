<x-layouts.app>
    <div x-data="warrantyCheck(@js($serial ?? ''))">
        <section class="relative overflow-hidden bg-navy-950 text-white">
            <div class="pointer-events-none absolute inset-0 bg-grid opacity-50 [mask-image:linear-gradient(to_bottom,black,transparent)]"></div>
            <div class="pointer-events-none absolute -left-24 -top-40 size-[520px] rounded-full bg-electric-500/25 blur-[120px]"></div>
            <div class="container-page relative pb-28 pt-14 lg:pb-32 lg:pt-16">
                <x-breadcrumbs :light="true" />
                <div class="mx-auto mt-10 max-w-2xl text-center">
                    <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-electric-500 text-white shadow-lg shadow-electric-500/30"><x-lucide-shield-check class="size-7" /></span>
                    <h1 class="mt-6 text-3xl font-extrabold text-balance sm:text-5xl">Product Warranty Verification</h1>
                    <p class="mt-4 text-base text-white/70 sm:text-lg">Enter your product serial number to verify product specifications and warranty information.</p>
                </div>
            </div>
        </section>

        <section class="relative -mt-20 pb-20">
            <div class="container-page">
                <div class="mx-auto max-w-3xl">
                    <form method="POST" action="{{ route('warranty.check') }}" @submit.prevent="submit($event)" novalidate
                          class="card p-5 shadow-lift sm:p-7">
                        @csrf
                        <label for="serial_number" class="form-label">Serial Number (SN)</label>
                        <div class="flex flex-col gap-3 sm:flex-row">
                            <div class="relative flex-1">
                                <x-lucide-scan-line class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-slate-400" />
                                <input id="serial_number" name="serial_number" type="text" x-model="serial" value="{{ $serial }}"
                                       required minlength="4" maxlength="64" autocomplete="off" autocapitalize="characters" spellcheck="false" autofocus
                                       placeholder="e.g. HWPC20260001"
                                       class="form-input h-14 pl-12 font-mono text-base uppercase tracking-wider placeholder:font-sans placeholder:normal-case placeholder:tracking-normal @error('serial_number') form-input-error @enderror"
                                       :class="error && 'form-input-error'" aria-describedby="sn-help">
                            </div>
                            <button type="submit" class="btn btn-primary h-14 px-8 text-[15px]" :disabled="loading">
                                <x-lucide-loader-circle class="size-5 animate-spin" x-show="loading" x-cloak />
                                <x-lucide-search-check class="size-5" x-show="!loading" />
                                <span x-text="loading ? 'Verifying…' : 'Verify Now'">Verify Now</span>
                            </button>
                        </div>
                        @error('serial_number')
                            <p class="form-error" x-show="!error">{{ $message }}</p>
                        @enderror
                        <p class="form-error" x-show="error" x-text="error" x-cloak role="alert"></p>
                        <p id="sn-help" class="mt-3 flex items-start gap-2 text-xs text-slate-500">
                            <x-lucide-info class="mt-px size-3.5 shrink-0" />
                            The serial number is printed on the label at the back or bottom of your device and on the original packaging. It is not case-sensitive.
                        </p>
                    </form>

                    {{-- Loading skeleton --}}
                    <div x-show="loading" x-cloak class="card mt-8 overflow-hidden" aria-hidden="true">
                        <div class="skeleton h-24 rounded-none"></div>
                        <div class="grid gap-6 p-6 sm:grid-cols-3 sm:p-8">
                            <div class="skeleton aspect-square"></div>
                            <div class="space-y-3 sm:col-span-2">
                                <div class="skeleton h-5 w-2/3"></div>
                                <div class="skeleton h-4 w-1/3"></div>
                                <div class="skeleton h-4 w-full"></div>
                                <div class="skeleton h-4 w-5/6"></div>
                                <div class="skeleton h-4 w-3/4"></div>
                            </div>
                        </div>
                    </div>

                    <div id="warranty-result" x-show="!loading" class="mt-8 scroll-mt-28" aria-live="polite">
                        @if ($result)
                            @include('pages.partials.warranty-result', ['result' => $result])
                        @endif
                    </div>

                    @unless ($result)
                        <div class="mt-10 grid gap-4 sm:grid-cols-3" x-show="!loading">
                            @foreach ([['scan-line', 'Find your SN', 'Check the label on the back or bottom of your device.'], ['keyboard', 'Enter the code', 'Type the serial number exactly as printed.'], ['badge-check', 'Get results', 'See specifications and warranty status instantly.']] as [$icon, $title, $text])
                                <div class="card p-5">
                                    <span class="flex size-10 items-center justify-center rounded-xl bg-electric-50 text-electric-600">@svg('lucide-'.$icon, 'size-5')</span>
                                    <h2 class="mt-4 text-sm font-bold text-navy-900">{{ $title }}</h2>
                                    <p class="mt-1 text-sm text-muted">{{ $text }}</p>
                                </div>
                            @endforeach
                        </div>
                    @endunless
                </div>
            </div>
        </section>
    </div>
</x-layouts.app>
