@php
    $editing = $serial->exists;
    $productData = $products->mapWithKeys(fn ($p) => [$p->id => ['model' => $p->model_number, 'months' => $p->default_warranty_months]]);
    $startValue = old('warranty_start_date', $serial->warranty?->start_date?->toDateString() ?? now()->toDateString());
    $monthsValue = old('warranty_duration_months', $serial->warranty?->duration_months ?? ($serial->product_id ? $productData[$serial->product_id]['months'] ?? 24 : 24));
@endphp
<x-layouts.admin :title="$editing ? 'Edit Serial Number' : 'Add Serial Number'">
    <x-admin.page-header :title="$editing ? 'Edit '.$serial->serial_number : 'Register Serial Number'" :back="$editing ? route('admin.serial-numbers.show', $serial) : route('admin.serial-numbers.index')"
                         description="Warranty end date and status are calculated automatically from the start date and duration." />

    <form method="POST" action="{{ $editing ? route('admin.serial-numbers.update', $serial) : route('admin.serial-numbers.store') }}" class="grid gap-6 xl:grid-cols-3"
          x-data="serialForm(@js($productData), @js((string) old('product_id', $serial->product_id)), @js($startValue), @js((int) $monthsValue), @js($editing))" @submit="busy = true">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="space-y-6 xl:col-span-2">
            <x-admin.card title="Unit & Product">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-form.input name="serial_number" label="Serial Number" :value="$serial->serial_number" required maxlength="64" class="sm:col-span-2" placeholder="e.g. HWPC20260001"
                                  style="text-transform: uppercase; font-family: ui-monospace, monospace; letter-spacing: .04em" help="Must be unique. Letters, numbers, - _ / . only. Saved in uppercase." autocomplete="off" />
                    <div>
                        <label for="f_product_id" class="form-label">Product <span class="text-rose-500">*</span></label>
                        <select id="f_product_id" name="product_id" x-model="productId" @change="onProductChange()" required class="form-input pr-10 @error('product_id') form-input-error @enderror">
                            <option value="">Select product</option>
                            @foreach ($products as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
                        </select>
                        @error('product_id')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="form-label" for="model-preview">Model Number</label>
                        <input id="model-preview" type="text" :value="model" readonly placeholder="Follows the selected product" class="form-input bg-slate-50 font-mono text-slate-600" tabindex="-1">
                        <p class="form-help">Automatically follows the selected product.</p>
                    </div>
                </div>
            </x-admin.card>

            <x-admin.card title="Warranty">
                <div class="grid gap-5 sm:grid-cols-3">
                    <div>
                        <label for="f_warranty_start_date" class="form-label">Warranty Start Date <span class="text-rose-500">*</span></label>
                        <input id="f_warranty_start_date" type="date" name="warranty_start_date" x-model="start" required class="form-input @error('warranty_start_date') form-input-error @enderror">
                        @error('warranty_start_date')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="f_warranty_duration_months" class="form-label">Warranty Duration (months) <span class="text-rose-500">*</span></label>
                        <input id="f_warranty_duration_months" type="number" name="warranty_duration_months" x-model.number="months" min="1" max="120" required class="form-input @error('warranty_duration_months') form-input-error @enderror">
                        <div class="mt-1.5 flex gap-1">
                            @foreach ([12, 24, 36] as $m)<button type="button" @click="months = {{ $m }}" class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600 hover:bg-electric-50 hover:text-electric-700">{{ $m / 12 }}y</button>@endforeach
                        </div>
                        @error('warranty_duration_months')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="form-label" for="end-preview">Warranty End Date</label>
                        <input id="end-preview" type="text" :value="endLabel" readonly class="form-input bg-slate-50 font-semibold text-navy-900" tabindex="-1">
                        <p class="form-help">Calculated automatically.</p>
                    </div>
                    <x-form.input name="coverage" label="Coverage (optional)" :value="$serial->warranty?->coverage" maxlength="150" class="sm:col-span-3" placeholder="e.g. Standard Warranty – Parts & Labour" />
                </div>
                <div class="mt-5 flex items-center gap-3 rounded-xl bg-surface p-4 text-sm" x-show="start && months > 0">
                    <span class="text-slate-500">Status today:</span>
                    <span class="badge" :class="statusClasses" x-text="status.toUpperCase()"></span>
                </div>
            </x-admin.card>
        </div>

        <div class="space-y-6">
            <x-admin.card title="Internal Information" description="Private — never shown on the public website.">
                <div class="space-y-5">
                    <x-form.input name="customer_name" label="Customer Name (optional)" :value="$serial->customer_name" maxlength="150" />
                    <x-form.input type="date" name="purchase_date" label="Purchase Date (optional)" :value="$serial->purchase_date?->toDateString()" max="{{ now()->toDateString() }}" />
                    <x-form.textarea name="notes" label="Internal Notes" :value="$serial->notes" rows="4" maxlength="2000" />
                </div>
            </x-admin.card>

            <div class="space-y-2">
                <button type="submit" class="btn btn-primary w-full" :disabled="busy">
                    <x-lucide-loader-circle class="size-4 animate-spin" x-show="busy" x-cloak /> {{ $editing ? 'Save Changes' : 'Register Serial Number' }}
                </button>
                @unless ($editing)
                    <button type="submit" name="add_another" value="1" class="btn btn-secondary w-full" :disabled="busy">Save & add another</button>
                @endunless
                <a href="{{ $editing ? route('admin.serial-numbers.show', $serial) : route('admin.serial-numbers.index') }}" class="btn btn-ghost w-full">Cancel</a>
            </div>
        </div>
    </form>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('serialForm', (products, productId, start, months, editing) => ({
                    products, productId, start, months, busy: false,
                    get model() { return this.products[this.productId]?.model ?? ''; },
                    onProductChange() { if (!editing && this.products[this.productId]) this.months = this.products[this.productId].months; },
                    get end() {
                        if (!this.start || !(this.months > 0)) return null;
                        const [y, m, d] = this.start.split('-').map(Number);
                        const target = new Date(y, m - 1 + this.months, 1);
                        const lastDay = new Date(target.getFullYear(), target.getMonth() + 1, 0).getDate();
                        target.setDate(Math.min(d, lastDay));
                        return target;
                    },
                    get endLabel() { return this.end ? this.end.toLocaleDateString('en-GB', { day: '2-digit', month: 'long', year: 'numeric' }) : '—'; },
                    get status() {
                        if (!this.end) return '';
                        const today = new Date(); today.setHours(0, 0, 0, 0);
                        const [y, m, d] = this.start.split('-').map(Number);
                        const s = new Date(y, m - 1, d);
                        if (today < s) return 'pending';
                        if (today > this.end) return 'expired';
                        return 'active';
                    },
                    get statusClasses() {
                        return { active: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20', expired: 'bg-rose-50 text-rose-700 ring-rose-600/20', pending: 'bg-amber-50 text-amber-700 ring-amber-600/20' }[this.status] ?? '';
                    },
                }));
            });
        </script>
    @endpush
</x-layouts.admin>
