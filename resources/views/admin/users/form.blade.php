@php($editing = $user->exists)
<x-layouts.admin :title="$editing ? 'Edit Administrator' : 'Add Administrator'">
    <x-admin.page-header :title="$editing ? 'Edit: '.$user->name : 'Add Administrator'" :back="route('admin.users.index')" />
    <form method="POST" action="{{ $editing ? route('admin.users.update', $user) : route('admin.users.store') }}" class="max-w-3xl" x-data="{ busy: false }" @submit="busy = true">
        @csrf
        @if ($editing) @method('PUT') @endif
        <x-admin.card>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-form.input name="name" label="Full name" :value="$user->name" required maxlength="120" />
                <x-form.input type="email" name="email" label="Email" :value="$user->email" required maxlength="190" autocomplete="off" />
                <x-form.select name="role_id" label="Role" :options="$roles->filter(fn ($r) => ! $r->isSuperAdmin() || auth()->user()->isSuperAdmin())->pluck('name', 'id')" :value="$user->role_id" placeholder="Select role" required />
                <x-form.toggle name="is_active" label="Active" help="Inactive accounts cannot sign in." :checked="$user->is_active" class="sm:mt-7" />
                <x-form.input type="password" name="password" :label="$editing ? 'New password (optional)' : 'Password'" :required="! $editing" autocomplete="new-password" help="Min. 10 characters with upper & lower case letters and a number." />
                <x-form.input type="password" name="password_confirmation" label="Confirm password" :required="! $editing" autocomplete="new-password" />
            </div>
            <div class="mt-6 flex gap-2 border-t border-slate-100 pt-6">
                <button type="submit" class="btn btn-primary" :disabled="busy"><x-lucide-save class="size-4" /> {{ $editing ? 'Save Changes' : 'Create Administrator' }}</button>
                <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">Cancel</a>
            </div>
        </x-admin.card>
    </form>
</x-layouts.admin>
