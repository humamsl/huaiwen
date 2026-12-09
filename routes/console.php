<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

Artisan::command('huaiwen:create-admin {--name=} {--email=} {--password=}', function () {
    $name = $this->option('name') ?: text('Name', default: 'Administrator', required: true);
    $email = strtolower($this->option('email') ?: text('Email', required: true));
    $plain = $this->option('password') ?: password('Password (min. 10 chars, upper & lower case, number)', required: true);

    $validator = Validator::make(compact('name', 'email') + ['password' => $plain], [
        'name' => ['required', 'max:120'],
        'email' => ['required', 'email', 'unique:users,email'],
        'password' => ['required', Password::defaults()],
    ]);
    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $error) {
            $this->error($error);
        }

        return 1;
    }

    $role = Role::firstWhere('slug', Role::SUPER_ADMIN);
    if (! $role) {
        $this->error('Super administrator role not found. Run: php artisan db:seed --class=RoleSeeder');

        return 1;
    }

    User::create(['name' => $name, 'email' => $email, 'password' => $plain, 'role_id' => $role->id, 'is_active' => true, 'email_verified_at' => now()]);
    $this->info("Super administrator {$email} created.");

    return 0;
})->purpose('Create a Huaiwen PC super administrator account');
