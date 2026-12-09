<x-layouts.admin title="SEO Settings">
    <x-admin.page-header title="SEO Settings" description="Default metadata, social sharing image and search engine verification." />
    <div class="grid gap-6 xl:grid-cols-3">
        <form method="POST" action="{{ route('admin.seo.update') }}" enctype="multipart/form-data" class="space-y-6 xl:col-span-2" x-data="{ busy: false, title: @js(old('seo_default_title', $values['seo_default_title'])), desc: @js(old('seo_default_description', $values['seo_default_description'])) }" @submit="busy = true">
            @csrf @method('PUT')
            <x-admin.card title="Default Metadata" description="Used on the homepage and as fallback for pages without their own metadata.">
                <div class="space-y-5">
                    <div>
                        <x-form.input name="seo_default_title" label="Default SEO title" :value="$values['seo_default_title']" required maxlength="70" x-model="title" />
                        <p class="form-help"><span x-text="title.length"></span>/60 recommended characters</p>
                    </div>
                    <div>
                        <x-form.textarea name="seo_default_description" label="Default meta description" :value="$values['seo_default_description']" rows="3" required maxlength="170" x-model="desc" />
                        <p class="form-help"><span x-text="desc.length"></span>/160 recommended characters</p>
                    </div>
                    <div class="rounded-xl bg-surface p-4 ring-1 ring-slate-200">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Google preview</p>
                        <p class="mt-2 truncate text-xs text-slate-600">{{ url('/') }}</p>
                        <p class="truncate text-lg text-[#1a0dab]" x-text="title"></p>
                        <p class="line-clamp-2 text-sm text-slate-600" x-text="desc"></p>
                    </div>
                </div>
            </x-admin.card>
            <x-admin.card title="Social Sharing Image (Open Graph)">
                <x-form.image name="seo_og_image" label="Default share image" :current="settings()->assetUrl('seo_og_image') ?? asset('images/og-default.png')" remove-name="remove_og_image" help="1200×630 px recommended. JPG, PNG or WebP. Max 4 MB." />
            </x-admin.card>
            <x-admin.card title="Search Engine Verification">
                <div class="space-y-5">
                    <x-form.input name="google_site_verification" label="Google Search Console verification code" :value="$values['google_site_verification']" maxlength="200" placeholder="e.g. a1B2c3D4e5F6g7H8..." help="Paste the code from the HTML tag method. You may paste the full <meta> tag — the code is extracted automatically." />
                    <x-form.input name="bing_site_verification" label="Bing Webmaster verification code (optional)" :value="$values['bing_site_verification']" maxlength="200" />
                </div>
            </x-admin.card>
            <button type="submit" class="btn btn-primary" :disabled="busy"><x-lucide-save class="size-4" /> Save SEO Settings</button>
        </form>

        <div class="space-y-6">
            <x-admin.card title="Technical SEO">
                <ul class="space-y-3 text-sm">
                    <li class="flex items-center justify-between gap-2"><span class="flex items-center gap-2"><x-lucide-file-code class="size-4 text-electric-500" /> XML Sitemap</span><a href="{{ route('sitemap') }}" target="_blank" class="font-mono text-xs text-electric-600 hover:underline">/sitemap.xml</a></li>
                    <li class="flex items-center justify-between gap-2"><span class="flex items-center gap-2"><x-lucide-bot class="size-4 text-electric-500" /> Robots.txt</span><a href="{{ route('robots') }}" target="_blank" class="font-mono text-xs text-electric-600 hover:underline">/robots.txt</a></li>
                    <li class="flex items-center justify-between gap-2"><span class="flex items-center gap-2"><x-lucide-braces class="size-4 text-electric-500" /> Structured data</span><span class="text-xs text-slate-500">Organization, WebSite, Product, Breadcrumb</span></li>
                    <li class="flex items-center justify-between gap-2"><span class="flex items-center gap-2"><x-lucide-lock class="size-4 text-electric-500" /> HTTPS</span><span class="text-xs {{ str_starts_with(config('app.url'), 'https://') ? 'text-emerald-600' : 'text-amber-600' }}">{{ str_starts_with(config('app.url'), 'https://') ? 'Enabled' : 'Set APP_URL to https://' }}</span></li>
                    <li class="flex items-center justify-between gap-2"><span class="flex items-center gap-2"><x-lucide-server class="size-4 text-electric-500" /> Environment</span><span class="text-xs {{ app()->isProduction() ? 'text-emerald-600' : 'text-amber-600' }}">{{ app()->environment() }}{{ app()->isProduction() ? '' : ' (robots blocks indexing)' }}</span></li>
                </ul>
            </x-admin.card>
            <x-admin.card title="Google Search Console Guide">
                <ol class="space-y-4 text-sm text-slate-600">
                    @foreach ([
                        'Open <a href="https://search.google.com/search-console" target="_blank" rel="noopener" class="font-semibold text-electric-600 hover:underline">Google Search Console</a> and click <b>Add property</b>.',
                        'Choose <b>URL prefix</b> and enter <span class="font-mono text-xs">'.e(url('/')).'</span> (use your final https:// domain).',
                        'Select the <b>HTML tag</b> verification method and copy the <span class="font-mono text-xs">content="…"</span> value.',
                        'Paste it into <b>Google Search Console verification code</b> on this page and save.',
                        'Back in Search Console, click <b>Verify</b>.',
                        'Open <b>Sitemaps</b> and submit <span class="font-mono text-xs">sitemap.xml</span>.',
                        'Use <b>URL Inspection</b> → <b>Request indexing</b> for the homepage and key product pages.',
                    ] as $i => $step)
                        <li class="flex gap-3"><span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-navy-900 text-xs font-bold text-white">{{ $i + 1 }}</span><span>{!! $step !!}</span></li>
                    @endforeach
                </ol>
                <p class="mt-5 rounded-xl bg-amber-50 p-3 text-xs text-amber-800">Crawling, indexing and ranking are decided by Google and usually take days to weeks. Verification and a sitemap make the site easy to discover but do not guarantee placement in search results.</p>
            </x-admin.card>
        </div>
    </div>
</x-layouts.admin>
