<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RevokePlatformAdmin extends Command
{
    protected $signature = 'smartmlro:revoke-platform-admin {email : Existing platform administrator email}';
    protected $description = 'Revoke platform administration from an existing SmartMLRO account';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();
        if (!$user) {
            $this->error('No account exists for that email.');
            return self::FAILURE;
        }

        if (!$user->is_platform_admin) {
            $this->info('This account is not a platform administrator.');
            return self::SUCCESS;
        }

        $revoked = DB::transaction(function () use ($user): bool {
            $administrators = User::where('is_platform_admin', true)
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id']);
            if (!$administrators->contains(fn ($administrator) => (int) $administrator->id !== (int) $user->id)) {
                return false;
            }

            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if (!$lockedUser->is_platform_admin) {
                return false;
            }

            $lockedUser->forceFill(['is_platform_admin' => false])->save();
            DB::table('platform_audit_logs')->insert([
                'user_id' => null,
                'organization_id' => null,
                'action' => 'platform_admin_revoked',
                'metadata' => json_encode([
                    'actor' => 'console command',
                    'target_user_id' => $lockedUser->id,
                    'email' => $lockedUser->email,
                ]),
                'created_at' => now(),
            ]);
            return true;
        });

        if (!$revoked) {
            $this->error('The last platform administrator cannot be removed. Grant the role to another account first.');
            return self::FAILURE;
        }

        $this->info('Platform administration revoked from '.$user->email.'.');
        return self::SUCCESS;
    }
}
