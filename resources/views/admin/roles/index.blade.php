<x-layouts.admin title="Roles & Permissions">
    <x-admin.page-header title="Roles & Permissions" description="Roles define which admin features an administrator can access." :back="route('admin.users.index')">
        <x-slot:actions><a href="{{ route('admin.roles.create') }}" class="btn btn-sm btn-primary"><x-lucide-plus class="size-4" /> Add Role</a></x-slot:actions>
    </x-admin.page-header>
    <div class="grid gap-6 lg:grid-cols-2">
        @foreach ($roles as $role)
            <div class="card flex flex-col p-6">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="flex items-center gap-2 font-semibold text-navy-900">{{ $role->name }} @if ($role->is_system)<span class="badge bg-slate-100 text-slate-500 ring-slate-500/20">System</span>@endif</h2>
                        <p class="mt-1 text-sm text-slate-500">{{ $role->description }}</p>
                    </div>
                    <span class="shrink-0 text-sm text-slate-500"><x-lucide-users class="inline size-4" /> {{ $role->users_count }}</span>
                </div>
                <div class="mt-4 flex flex-wrap gap-1.5">
                    @if ($role->isSuperAdmin())
                        <span class="badge bg-electric-50 text-electric-700 ring-electric-600/20">All permissions</span>
                    @else
                        @forelse ($role->permissions ?? [] as $perm)
                            <span class="rounded-md bg-slate-100 px-2 py-0.5 text-xs text-slate-600">{{ $permissions[$perm] ?? $perm }}</span>
                        @empty
                            <span class="text-xs text-slate-400">No permissions — dashboard only</span>
                        @endforelse
                    @endif
                </div>
                <div class="mt-auto flex justify-end gap-1 pt-5">
                    @can('update', $role)<a href="{{ route('admin.roles.edit', $role) }}" class="btn btn-sm btn-secondary"><x-lucide-pencil class="size-4" /> Edit</a>@endcan
                    @can('delete', $role)<x-admin.delete-button :action="route('admin.roles.destroy', $role)" label="Delete" title="Delete role {{ $role->name }}?" message="Only roles without assigned administrators can be deleted." />@endcan
                </div>
            </div>
        @endforeach
    </div>
</x-layouts.admin>
