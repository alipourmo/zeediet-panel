<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use App\Services\MobileNumber;
use App\Services\AuditLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    protected $signature = 'app:create-admin';
    protected $description = 'Create the first ZeeDiet administrator interactively.';

    public function handle(AuditLogger $audit): int
    {
        if (User::whereHas('roles', fn ($query) => $query->where('name', 'admin'))->exists()) {
            $this->error('An administrator already exists. Use the user-management panel to add another.');
            return self::FAILURE;
        }

        $name = trim((string) $this->ask('Administrator full name'));
        $mobile = MobileNumber::normalize((string) $this->ask('Mobile number'));
        $password = (string) $this->secret('Set a strong password (minimum 12 characters)');
        $confirmation = (string) $this->secret('Confirm password');

        $validator = Validator::make([
            'name' => $name,
            'mobile' => $mobile,
            'password' => $password,
            'password_confirmation' => $confirmation,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'mobile' => ['required', 'regex:/^\+?[0-9]{8,15}$/', 'unique:users,mobile'],
            'password' => ['required', 'confirmed', Password::min(12)->letters()->numbers()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }
            return self::INVALID;
        }

        DB::transaction(function () use ($name, $mobile, $password, $audit): void {
            $user = User::create([
                'name' => $name,
                'mobile' => $mobile,
                'password' => Hash::make($password),
                'is_active' => true,
                'force_password_change' => false,
            ]);
            $user->roles()->attach(Role::where('name', 'admin')->firstOrFail());
            $audit->record('bootstrap.admin_created', $user, [], ['user_id' => $user->id]);
        });

        $this->info('Administrator created. No credentials were written to application files.');
        return self::SUCCESS;
    }
}
