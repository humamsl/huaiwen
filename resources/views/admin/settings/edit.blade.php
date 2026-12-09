<x-layouts.admin title="Website Settings">
    <x-admin.page-header title="Website Settings" description="Company identity, homepage content, contact information and social media." />
    <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="grid gap-6 xl:grid-cols-3" x-data="{ busy: false }" @submit="busy = true">
        @csrf @method('PUT')
        <div class="space-y-6 xl:col-span-2">
            <x-admin.card title="Company">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-form.input name="company_name" label="Company name" :value="$values['company_name']" required maxlength="120" />
                    <x-form.input name="company_tagline" label="Tagline" :value="$values['company_tagline']" maxlength="160" />
                    <x-form.textarea name="site_description" label="Website description" :value="$values['site_description']" rows="2" maxlength="500" class="sm:col-span-2" help="Shown in the footer and Organization structured data." />
                </div>
            </x-admin.card>
            <x-admin.card title="Homepage Hero">
                <div class="space-y-5">
                    <x-form.input name="hero_headline" label="Headline" :value="$values['hero_headline']" maxlength="120" />
                    <x-form.textarea name="hero_description" label="Description" :value="$values['hero_description']" rows="2" maxlength="300" />
                </div>
            </x-admin.card>
            <x-admin.card title="About the Company">
                <div class="space-y-5">
                    <x-form.textarea name="about_text" label="About text" :value="$values['about_text']" rows="5" maxlength="5000" help="Separate paragraphs with an empty line." />
                    <x-form.textarea name="vision" label="Vision" :value="$values['vision']" rows="2" maxlength="1000" />
                    <x-form.textarea name="mission" label="Mission" :value="$values['mission']" rows="4" maxlength="2000" help="One mission statement per line." />
                </div>
            </x-admin.card>
            <x-admin.card title="Contact Information">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-form.input type="email" name="company_email" label="Company email" :value="$values['company_email']" maxlength="190" />
                    <x-form.input type="email" name="support_email" label="Support email" :value="$values['support_email']" maxlength="190" />
                    <x-form.input name="company_phone" label="Phone number" :value="$values['company_phone']" maxlength="40" />
                    <x-form.input name="whatsapp" label="WhatsApp number" :value="$values['whatsapp']" maxlength="30" help="International format, e.g. 6281234567890. Leave empty to hide." />
                    <x-form.textarea name="address" label="Address" :value="$values['address']" rows="2" maxlength="500" class="sm:col-span-2" />
                    <x-form.input name="business_hours" label="Business hours" :value="$values['business_hours']" maxlength="160" class="sm:col-span-2" />
                </div>
            </x-admin.card>
            <x-admin.card title="Social Media" description="Full profile URLs. Empty fields are hidden on the website.">
                <div class="grid gap-5 sm:grid-cols-2">
                    @foreach (['facebook' => 'Facebook', 'instagram' => 'Instagram', 'linkedin' => 'LinkedIn', 'youtube' => 'YouTube', 'x' => 'X (Twitter)'] as $key => $label)
                        <x-form.input type="url" name="social_{{ $key }}" :label="$label" :value="$values['social_'.$key]" maxlength="255" placeholder="https://" />
                    @endforeach
                </div>
            </x-admin.card>
        </div>
        <div class="space-y-6">
            <x-admin.card title="Branding">
                <div class="space-y-6">
                    <x-form.image name="logo" label="Logo" :current="settings()->assetUrl('logo')" remove-name="remove_logo" help="PNG/WebP with transparent background recommended. Max 2 MB. Default logo is used when empty." accept="image/png,image/webp,image/jpeg" />
                    <x-form.image name="favicon" label="Favicon" :current="settings()->assetUrl('favicon')" remove-name="remove_favicon" :square="true" help="Square PNG, at least 192×192 px. Max 1 MB." accept="image/png,image/webp,image/jpeg" />
                </div>
            </x-admin.card>
            <div class="sticky bottom-4 rounded-2xl bg-white/90 p-3 shadow-lift ring-1 ring-slate-200 backdrop-blur">
                <button type="submit" class="btn btn-primary w-full" :disabled="busy"><x-lucide-loader-circle class="size-4 animate-spin" x-show="busy" x-cloak /> <x-lucide-save class="size-4" x-show="!busy" /> Save Settings</button>
            </div>
        </div>
    </form>
</x-layouts.admin>
