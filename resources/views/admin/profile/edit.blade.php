<x-layouts.admin title="Profile & Password">
    <x-admin.page-header title="Profile & Password" description="Signed in as {{ $user->role?->name }}." />
    <div class="grid max-w-5xl gap-6 lg:grid-cols-2">
        <x-admin.card title="Profile">
            <form method="POST" action="{{ route('admin.profile.update') }}" class="space-y-5">
                @csrf @method('PUT')
                <x-form.input name="name" label="Name" :value="$user->name" required maxlength="120" />
                <x-form.input type="email" name="email" label="Email" :value="$user->email" required maxlength="190" />
                <button class="btn btn-primary"><x-lucide-save class="size-4" /> Save Profile</button>
            </form>
        </x-admin.card>
        <x-admin.card title="Change Password">
            <form method="POST" action="{{ route('admin.profile.password') }}" class="space-y-5">
                @csrf @method('PUT')
                @foreach (['current_password' => 'Current password', 'password' => 'New password', 'password_confirmation' => 'Confirm new password'] as $field => $label)
                    <div>
                        <label for="pw_{{ $field }}" class="form-label">{{ $label }}</label>
                        <input id="pw_{{ $field }}" type="password" name="{{ $field }}" required autocomplete="{{ $field === 'current_password' ? 'current-password' : 'new-password' }}" class="form-input {{ $errors->password->has($field) ? 'form-input-error' : '' }}">
                        @if ($errors->password->has($field))<p class="form-error">{{ $errors->password->first($field) }}</p>@endif
                    </div>
                @endforeach
                <p class="form-help">Min. 10 characters with upper & lower case letters and a number.</p>
                <button class="btn btn-dark"><x-lucide-key-round class="size-4" /> Change Password</button>
            </form>
        </x-admin.card>
    </div>
</x-layouts.admin>
