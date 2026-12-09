<x-layouts.admin title="Administrator Management">
    <x-admin.page-header title="Administrators" description="Accounts that can sign in to the admin area. Access is controlled by roles.">
        <x-slot:actions>
            <a href="{{ route('admin.roles.index') }}" class="btn btn-sm btn-secondary"><x-lucide-key-round class="size-4" /> Roles</a>
            <a href="{{ route('admin.users.create') }}" class="btn btn-sm btn-primary"><x-lucide-user-plus class="size-4" /> Add Administrator</a>
        </x-slot:actions>
    </x-admin.page-header>
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table-hw">
                <thead><tr><th>Name</th><th>Role</th><th>Status</th><th>Last Login</th><th class="text-right">Actions</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($users as $user)
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <span class="flex size-9 items-center justify-center rounded-lg bg-navy-900 text-xs font-bold text-white">{{ $user->initials() }}</span>
                                    <div><p class="font-semibold text-navy-900">{{ $user->name }} @if ($user->is(auth()->user()))<span class="text-xs font-normal text-slate-400">(you)</span>@endif</p><p class="text-xs text-slate-500">{{ $user->email }}</p></div>
                                </div>
                            </td>
                            <td>{{ $user->role?->name ?? '— No role (no access)' }}</td>
                            <td><span class="badge {{ $user->is_active ? 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' : 'bg-slate-100 text-slate-600 ring-slate-500/20' }}">{{ $user->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td class="whitespace-nowrap text-slate-500">{{ $user->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                            <td>
                                <div class="flex justify-end gap-1">
                                    @can('update', $user)<a href="{{ route('admin.users.edit', $user) }}" class="inline-flex size-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-electric-600" aria-label="Edit"><x-lucide-pencil class="size-4" /></a>@endcan
                                    @can('delete', $user)<x-admin.delete-button :action="route('admin.users.destroy', $user)" title="Delete {{ $user->name }}?" message="This administrator will lose access immediately." />@endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($users->hasPages())<div class="border-t border-slate-100 p-4">{{ $users->links() }}</div>@endif
    </div>
</x-layouts.admin>
