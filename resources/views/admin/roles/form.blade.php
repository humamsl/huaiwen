@php($editing = $role->exists)
<x-layouts.admin :title="$editing ? 'Edit Role' : 'Add Role'">
    <x-admin.page-header :title="$editing ? 'Edit role: '.$role->name : 'Add Role'" :back="route('admin.roles.index')" />
    <form method="POST" action="{{ $editing ? route('admin.roles.update', $role) : route('admin.roles.store') }}" class="max-w-3xl" x-data="{ busy: false }" @submit="busy = true">
        @csrf
        @if ($editing) @method('PUT') @endif
        <x-admin.card>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-form.input name="name" label="Role name" :value="$role->name" required maxlength="100" />
                <x-form.input name="slug" label="Identifier" :value="$role->slug" maxlength="100" :disabled="$role->is_system" help="{{ $role->is_system ? 'System role identifiers cannot be changed.' : 'Leave empty to generate from name.' }}" />
                <x-form.input name="description" label="Description" :value="$role->description" maxlength="255" class="sm:col-span-2" />
            </div>
            <fieldset class="mt-6 border-t border-slate-100 pt-6">
                <legend class="text-sm font-semibold text-navy-900">Permissions</legend>
                @if ($role->isSuperAdmin())
                    <p class="mt-2 text-sm text-slate-500">The super administrator role always has every permission.</p>
                @else
                    @php($checked = old('permissions', $role->permissions ?? []))
                    <div class="mt-3 grid gap-2 sm:grid-cols-2">
                        @foreach ($permissions as $key => $label)
                            <label class="flex cursor-pointer items-center gap-3 rounded-xl p-3 ring-1 ring-slate-200 transition hover:bg-slate-50 has-[:checked]:bg-electric-50 has-[:checked]:ring-electric-200">
                                <input type="checkbox" name="permissions[]" value="{{ $key }}" class="form-checkbox-ui" @checked(in_array($key, $checked, true))>
                                <span><span class="block text-sm font-medium text-slate-700">{{ $label }}</span><span class="block font-mono text-[11px] text-slate-400">{{ $key }}</span></span>
                            </label>
                        @endforeach
                    </div>
                @endif
            </fieldset>
            @if ($role->is_system)<input type="hidden" name="slug" value="{{ $role->slug }}">@endif
            <div class="mt-6 flex gap-2 border-t border-slate-100 pt-6">
                <button type="submit" class="btn btn-primary" :disabled="busy"><x-lucide-save class="size-4" /> Save Role</button>
                <a href="{{ route('admin.roles.index') }}" class="btn btn-secondary">Cancel</a>
            </div>
        </x-admin.card>
    </form>
</x-layouts.admin>
