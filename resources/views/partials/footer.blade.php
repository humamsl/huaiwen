@php($social = $settings->socialLinks())
@php($socialIcons = ['facebook' => 'facebook', 'instagram' => 'instagram', 'linkedin' => 'linkedin', 'youtube' => 'youtube', 'x' => 'twitter'])
<footer class="relative overflow-hidden bg-navy-950 text-white/70">
    <div class="pointer-events-none absolute inset-0 bg-grid opacity-40"></div>
    <div class="container-page relative py-16">
        <div class="grid gap-12 lg:grid-cols-12">
            <div class="lg:col-span-4">
                <a href="{{ route('home') }}" aria-label="{{ setting('company_name') }} home"><x-logo variant="light" /></a>
                <p class="mt-5 max-w-sm text-sm leading-relaxed">{{ setting('site_description') }}</p>
                @if ($social)
                    <div class="mt-6 flex gap-2">
                        @foreach ($social as $platform => $url)
                            <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" aria-label="{{ ucfirst($platform) }}"
                               class="inline-flex size-10 items-center justify-center rounded-xl bg-white/5 ring-1 ring-white/10 transition hover:bg-electric-500 hover:text-white hover:ring-electric-500">
                                @svg('lucide-'.$socialIcons[$platform], 'size-4')
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="grid grid-cols-2 gap-8 sm:grid-cols-3 lg:col-span-8">
                <div>
                    <h2 class="text-sm font-semibold text-white">Products</h2>
                    <ul class="mt-4 space-y-3 text-sm">
                        <li><a href="{{ route('products.index') }}" class="transition hover:text-white">All Products</a></li>
                        @foreach ($navCategories as $category)
                            <li><a href="{{ $category->url() }}" class="transition hover:text-white">{{ $category->name }}</a></li>
                        @endforeach
                    </ul>
                </div>
                <div>
                    <h2 class="text-sm font-semibold text-white">Company</h2>
                    <ul class="mt-4 space-y-3 text-sm">
                        <li><a href="{{ route('about') }}" class="transition hover:text-white">About Us</a></li>
                        <li><a href="{{ route('contact') }}" class="transition hover:text-white">Contact Us</a></li>
                        <li><a href="{{ route('warranty.show') }}" class="transition hover:text-white">Warranty Check</a></li>
                    </ul>
                </div>
                <div class="col-span-2 sm:col-span-1">
                    <h2 class="text-sm font-semibold text-white">Contact</h2>
                    <ul class="mt-4 space-y-3 text-sm">
                        @if ($email = setting('company_email'))
                            <li class="flex gap-2.5"><x-lucide-mail class="mt-0.5 size-4 shrink-0 text-electric-400" /><a href="mailto:{{ $email }}" class="break-all transition hover:text-white">{{ $email }}</a></li>
                        @endif
                        @if ($phone = setting('company_phone'))
                            <li class="flex gap-2.5"><x-lucide-phone class="mt-0.5 size-4 shrink-0 text-electric-400" /><a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}" class="transition hover:text-white">{{ $phone }}</a></li>
                        @endif
                        @if ($address = setting('address'))
                            <li class="flex gap-2.5"><x-lucide-map-pin class="mt-0.5 size-4 shrink-0 text-electric-400" /><span>{{ $address }}</span></li>
                        @endif
                    </ul>
                </div>
            </div>
        </div>

        <div class="mt-14 flex flex-col gap-3 border-t border-white/10 pt-8 text-xs sm:flex-row sm:items-center sm:justify-between">
            <p>&copy; {{ date('Y') }} {{ setting('company_name') }}. All rights reserved.</p>
            <p class="flex items-center gap-1.5"><x-lucide-shield-check class="size-3.5 text-electric-400" /> Genuine products, verifiable warranty.</p>
        </div>
    </div>
</footer>
