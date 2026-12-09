<x-layouts.admin title="Import / Export Data">
    <x-admin.page-header title="Import / Export Data" description="Bulk-register serial numbers from Excel/CSV and export catalog or warranty data." />

    @if ($report)
        <x-admin.card class="mb-6" title="Import Report" description="{{ $report['filename'] ?? '' }}">
            <div class="grid gap-4 sm:grid-cols-4">
                <div class="rounded-xl bg-slate-50 p-4"><p class="text-xs text-slate-500">Rows processed</p><p class="mt-1 font-display text-2xl font-bold">{{ $report['total'] }}</p></div>
                <div class="rounded-xl bg-emerald-50 p-4"><p class="text-xs text-emerald-700">Imported</p><p class="mt-1 font-display text-2xl font-bold text-emerald-700">{{ $report['imported'] }}</p></div>
                <div class="rounded-xl bg-electric-50 p-4"><p class="text-xs text-electric-700">Updated</p><p class="mt-1 font-display text-2xl font-bold text-electric-700">{{ $report['updated'] }}</p></div>
                <div class="rounded-xl bg-rose-50 p-4"><p class="text-xs text-rose-700">Failed</p><p class="mt-1 font-display text-2xl font-bold text-rose-700">{{ count($report['failed']) }}</p></div>
            </div>
            @if (count($report['failed']))
                <div class="mt-6 max-h-96 overflow-auto rounded-xl ring-1 ring-slate-200">
                    <table class="table-hw">
                        <thead class="sticky top-0"><tr><th>Row</th><th>Serial Number</th><th>Reason</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($report['failed'] as $fail)
                                <tr><td class="font-semibold">{{ $fail['row'] }}</td><td class="font-mono">{{ $fail['serial'] }}</td><td class="text-rose-700">{{ implode(' ', $fail['errors']) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-admin.card>
    @endif

    <div class="grid gap-6 xl:grid-cols-2">
        @can('data.import')
            <x-admin.card title="Import Serial Numbers" description="Upload an .xlsx or .csv file (max 10 MB, {{ number_format(config('huaiwen.import_max_rows')) }} rows).">
                <form method="POST" action="{{ route('admin.import-export.import') }}" enctype="multipart/form-data" x-data="{ busy: false, name: '' }" @submit="busy = true">
                    @csrf
                    <label class="flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed {{ $errors->has('file') ? 'border-rose-300' : 'border-slate-200' }} px-6 py-10 text-center transition hover:border-electric-300 hover:bg-electric-50/40">
                        <x-lucide-file-spreadsheet class="size-9 text-electric-500" />
                        <span class="mt-3 font-semibold text-navy-900" x-text="name || 'Choose Excel or CSV file'"></span>
                        <span class="mt-1 text-xs text-slate-500">.xlsx or .csv — first row must contain column headings</span>
                        <input type="file" name="file" accept=".xlsx,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv" class="sr-only" required @change="name = $event.target.files[0]?.name ?? ''">
                    </label>
                    @error('file')<p class="form-error">{{ $message }}</p>@enderror
                    <label class="mt-4 flex items-start gap-2.5 text-sm text-slate-600">
                        <input type="checkbox" name="update_existing" value="1" class="form-checkbox-ui mt-0.5">
                        <span>Update serial numbers that already exist <span class="block text-xs text-slate-400">If unchecked, existing serial numbers are reported as failed rows (duplicates).</span></span>
                    </label>
                    <div class="mt-6 flex flex-wrap items-center gap-2">
                        <button type="submit" class="btn btn-primary" :disabled="busy || !name">
                            <x-lucide-loader-circle class="size-4 animate-spin" x-show="busy" x-cloak />
                            <x-lucide-upload class="size-4" x-show="!busy" /> <span x-text="busy ? 'Importing…' : 'Start Import'">Start Import</span>
                        </button>
                        <a href="{{ route('admin.import-export.template', 'xlsx') }}" class="btn btn-secondary"><x-lucide-file-down class="size-4" /> Template (.xlsx)</a>
                        <a href="{{ route('admin.import-export.template', 'csv') }}" class="btn btn-ghost">Template (.csv)</a>
                    </div>
                </form>

                <div class="mt-6 overflow-hidden rounded-xl ring-1 ring-slate-200">
                    <table class="table-hw">
                        <thead><tr><th>Column</th><th>Rules</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($columns as $column => $rule)
                                <tr><td class="font-mono text-xs font-semibold text-navy-900">{{ $column }}</td><td class="text-xs">{{ $rule }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-admin.card>
        @endcan

        @can('data.export')
            <div class="space-y-6">
                <x-admin.card title="Export Serial Numbers & Warranties" description="Includes internal fields (customer, notes). Handle exported files securely.">
                    <form method="GET" action="{{ route('admin.import-export.export-serials') }}" class="grid gap-4 sm:grid-cols-2">
                        <x-form.select name="product" label="Product" :options="$products->mapWithKeys(fn ($p) => [$p->id => $p->model_number.' — '.$p->name])" placeholder="All products" />
                        <x-form.select name="status" label="Warranty status" :options="['active' => 'Active', 'pending' => 'Pending', 'expired' => 'Expired']" placeholder="All statuses" />
                        <x-form.select name="format" label="Format" :options="['xlsx' => 'Excel (.xlsx)', 'csv' => 'CSV (.csv)']" value="xlsx" />
                        <div class="flex items-end"><button class="btn btn-dark w-full"><x-lucide-download class="size-4" /> Export Serial Numbers</button></div>
                    </form>
                </x-admin.card>
                <x-admin.card title="Export Products" description="Product catalog with categories and specifications.">
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('admin.import-export.export-products', ['format' => 'xlsx']) }}" class="btn btn-dark"><x-lucide-download class="size-4" /> Excel (.xlsx)</a>
                        <a href="{{ route('admin.import-export.export-products', ['format' => 'csv']) }}" class="btn btn-secondary">CSV (.csv)</a>
                    </div>
                </x-admin.card>
            </div>
        @endcan
    </div>
</x-layouts.admin>
