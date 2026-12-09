<x-layouts.admin title="Activity Logs">
    <x-admin.page-header title="Activity Logs" description="Audit trail of administrator actions: sign-ins, data changes, imports and exports." />
    <div class="card overflow-hidden">
        <form method="GET" class="grid gap-3 border-b border-slate-100 p-4 md:grid-cols-3 xl:grid-cols-6">
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search description…" class="form-input xl:col-span-2" aria-label="Search">
            <select name="action" class="form-input pr-10" aria-label="Action">
                <option value="">All actions</option>
                @foreach ($actions as $a)<option value="{{ $a }}" @selected(($filters['action'] ?? '') === $a)>{{ str_replace('_', ' ', ucfirst($a)) }}</option>@endforeach
            </select>
            <select name="user" class="form-input pr-10" aria-label="User">
                <option value="">All users</option>
                @foreach ($users as $u)<option value="{{ $u->id }}" @selected(($filters['user'] ?? '') == $u->id)>{{ $u->name }}</option>@endforeach
            </select>
            <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="form-input" aria-label="From">
            <div class="flex gap-2"><input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="form-input" aria-label="To"><button class="btn btn-dark px-4"><x-lucide-filter class="size-4" /></button></div>
        </form>
        @if ($logs->isEmpty())
            <x-empty-state icon="history" title="No activity found" />
        @else
            <div class="overflow-x-auto">
                <table class="table-hw">
                    <thead><tr><th>Time</th><th>User</th><th>Action</th><th>Description</th><th>IP</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($logs as $log)
                            <tr x-data="{ open: false }">
                                <td class="whitespace-nowrap text-slate-500" title="{{ $log->created_at }}">{{ $log->created_at->format('d M Y H:i') }}</td>
                                <td class="whitespace-nowrap">{{ $log->user?->name ?? 'Guest / System' }}</td>
                                <td><span class="rounded-md px-2 py-0.5 text-[11px] font-semibold uppercase {{ $log->actionColor() }}">{{ str_replace('_', ' ', $log->action) }}</span></td>
                                <td class="min-w-[280px]">
                                    {{ $log->description }}
                                    @if ($log->properties)
                                        <button type="button" @click="open = !open" class="ml-1 text-xs font-semibold text-electric-600 hover:underline" x-text="open ? 'Hide details' : 'Details'">Details</button>
                                        <pre x-show="open" x-collapse class="mt-2 max-h-60 overflow-auto rounded-lg bg-slate-900 p-3 text-[11px] leading-relaxed text-slate-100">{{ json_encode($log->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap font-mono text-xs text-slate-500">{{ $log->ip_address }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($logs->hasPages())<div class="border-t border-slate-100 p-4">{{ $logs->links() }}</div>@endif
        @endif
    </div>
</x-layouts.admin>
