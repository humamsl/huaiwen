<x-layouts.admin title="Dashboard">
    <x-admin.page-header title="Welcome back, {{ str(auth()->user()->name)->before(' ') }}" description="Overview of the Huaiwen PC catalog, registered serial numbers and warranty coverage.">
        <x-slot:actions>
            @can('products.manage')<a href="{{ route('admin.products.create') }}" class="btn btn-sm btn-secondary"><x-lucide-plus class="size-4" /> New Product</a>@endcan
            @can('data.import')<a href="{{ route('admin.import-export.index') }}" class="btn btn-sm btn-dark"><x-lucide-upload class="size-4" /> Import SN</a>@endcan
        </x-slot:actions>
    </x-admin.page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <x-admin.stat-card label="Total Products" :value="$stats['products']" icon="package" tone="navy" :hint="$stats['published'].' published'" :href="auth()->user()->can('products.manage') ? route('admin.products.index') : null" />
        <x-admin.stat-card label="Desktop PC" :value="$stats['desktop']" icon="pc-case" :href="auth()->user()->can('products.manage') ? route('admin.products.index') : null" />
        <x-admin.stat-card label="All-in-One PC" :value="$stats['aio']" icon="monitor" :href="auth()->user()->can('products.manage') ? route('admin.products.index') : null" />
        <x-admin.stat-card label="Registered Serial Numbers" :value="$stats['serials']" icon="scan-barcode" tone="slate" :href="auth()->user()->can('serials.manage') ? route('admin.serial-numbers.index') : null" />
        <x-admin.stat-card label="Active Warranties" :value="$stats['active']" icon="shield-check" tone="emerald" :hint="$stats['expiring_soon'].' expiring within 30 days · '.$stats['pending'].' pending'" :href="auth()->user()->can('warranties.view') ? route('admin.warranties.index', ['status' => 'active']) : null" />
        <x-admin.stat-card label="Expired Warranties" :value="$stats['expired']" icon="shield-x" tone="rose" :href="auth()->user()->can('warranties.view') ? route('admin.warranties.index', ['status' => 'expired']) : null" />
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <x-admin.card title="Warranty Status" description="Calculated from warranty dates (today).">
            @if ($charts['warranty']['data']->sum() === 0)
                <x-empty-state icon="shield" title="No warranty data yet" description="Register serial numbers to see warranty statistics." class="!py-8" />
            @else
                <div class="h-64"><canvas data-chart="{{ json_encode($charts['warranty']) }}" aria-label="Warranty status chart" role="img"></canvas></div>
            @endif
        </x-admin.card>
        <x-admin.card title="Products by Category">
            <div class="h-64"><canvas data-chart="{{ json_encode($charts['categories']) }}" aria-label="Products per category chart" role="img"></canvas></div>
        </x-admin.card>
        <x-admin.card title="SN Registrations" description="Last 6 months">
            <div class="h-64"><canvas data-chart="{{ json_encode($charts['registrations']) }}" aria-label="Serial number registrations chart" role="img"></canvas></div>
        </x-admin.card>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-5">
        <x-admin.card title="Most Registered Products" description="By number of serial numbers" class="xl:col-span-2">
            @if ($charts['topProducts']['data']->sum() === 0)
                <x-empty-state icon="bar-chart-3" title="No registrations yet" class="!py-8" />
            @else
                <div class="h-72"><canvas data-chart="{{ json_encode($charts['topProducts']) }}" aria-label="Most registered products chart" role="img"></canvas></div>
            @endif
        </x-admin.card>

        <x-admin.card title="Recently Registered" :padding="false" class="xl:col-span-3">
            <x-slot:actions>@can('serials.manage')<a href="{{ route('admin.serial-numbers.index') }}" class="text-sm font-semibold text-electric-600 hover:underline">View all</a>@endcan</x-slot:actions>
            @if ($recentSerials->isEmpty())
                <x-empty-state icon="scan-barcode" title="No serial numbers yet" description="Registered serial numbers will appear here." />
            @else
                <div class="overflow-x-auto">
                    <table class="table-hw">
                        <thead><tr><th>Serial Number</th><th>Product</th><th>Warranty End</th><th>Status</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($recentSerials as $serial)
                                <tr>
                                    <td class="font-mono font-semibold text-navy-900">
                                        @can('serials.manage')<a href="{{ route('admin.serial-numbers.show', $serial) }}" class="hover:text-electric-600">{{ $serial->serial_number }}</a>@else{{ $serial->serial_number }}@endcan
                                    </td>
                                    <td><span class="line-clamp-1">{{ $serial->product->name }}</span></td>
                                    <td class="whitespace-nowrap">{{ $serial->warranty?->end_date->format('d M Y') ?? '—' }}</td>
                                    <td><x-warranty-badge :status="$serial->warrantyStatus()" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-admin.card>
    </div>

    @if ($recentActivity->isNotEmpty())
        <x-admin.card title="Recent Activity" class="mt-6">
            <x-slot:actions><a href="{{ route('admin.activity-logs.index') }}" class="text-sm font-semibold text-electric-600 hover:underline">View all</a></x-slot:actions>
            <ul class="space-y-4">
                @foreach ($recentActivity as $log)
                    <li class="flex items-start gap-3 text-sm">
                        <span class="mt-0.5 rounded-md px-2 py-0.5 text-[11px] font-semibold uppercase {{ $log->actionColor() }}">{{ str_replace('_', ' ', $log->action) }}</span>
                        <span class="flex-1 text-slate-700">{{ $log->description }}</span>
                        <span class="shrink-0 text-xs text-slate-400" title="{{ $log->created_at }}">{{ $log->user?->name ?? 'System' }} · {{ $log->created_at->diffForHumans() }}</span>
                    </li>
                @endforeach
            </ul>
        </x-admin.card>
    @endif
</x-layouts.admin>
