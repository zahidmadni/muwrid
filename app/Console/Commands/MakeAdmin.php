<?php

namespace App\Console\Commands;

use App\Models\AdminAction;
use App\Models\User;
use App\Services\PlatformAccess;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class MakeAdmin extends Command
{
    protected $signature = 'lawazem:admin {email : Email of the account to grant platform access} {--create : Create a standalone admin account when the email does not exist} {--name=Platform Admin : Name for a new admin account}';

    protected $description = 'Grant the protected platform Admin role to an existing account or create a new admin';

    public function handle(PlatformAccess $access): int
    {
        $email = $this->argument('email');
        if (Validator::make(['email' => $email], ['email' => 'required|email|max:255'])->fails()) {
            $this->error('Enter a valid email address.');

            return self::FAILURE;
        }
        $user = User::where('email', $email)->first();
        if (! $user && ! $this->option('create')) {
            $this->error('Account not found. Register first, or use --create for a standalone admin.');

            return self::FAILURE;
        }
        $password = null;
        if (! $user) {
            $password = $this->secret('Choose a password (8+ characters, mixed case and a number)');
            $validation = Validator::make(['name' => $this->option('name'), 'password' => $password], ['name' => 'required|string|max:100', 'password' => ['required', Password::min(8)->mixedCase()->numbers()]]);
            if ($validation->fails()) {
                foreach ($validation->errors()->all() as $error) {
                    $this->error($error);
                }

return self::FAILURE;
            }
        }
        if ($user && ! $user->is_active) {
            $this->error('Reactivate this account before granting platform access.');

            return self::FAILURE;
        }
        DB::transaction(function () use (&$user, $email, $password, $access) {
            $user ??= User::create(['name' => $this->option('name'), 'email' => $email, 'password' => $password]);
            $access->grant($user);
            AdminAction::record('admin.granted', $user, 'Platform Admin access granted through the command line.');
        });
        $this->info('Platform Admin access granted to '.$email.'. Their existing password is unchanged.');
        $this->line('Sign in at '.route('login').' and open '.route('dashboard').'.');

        return self::SUCCESS;
    }
}
