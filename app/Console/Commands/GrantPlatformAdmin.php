<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class GrantPlatformAdmin extends Command
{
    protected $signature='smartmlro:grant-platform-admin {email : Existing SmartMLRO account email}';
    protected $description='Grant platform administration to an existing SmartMLRO account';

    public function handle():int
    {
        $user=User::where('email',$this->argument('email'))->first();
        if(!$user){$this->error('No account exists for that email.');return self::FAILURE;}
        $granted = DB::transaction(function () use ($user): bool {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if ($lockedUser->is_platform_admin) {
                return false;
            }

            $lockedUser->forceFill(['is_platform_admin'=>true])->save();
            DB::table('platform_audit_logs')->insert([
                'user_id' => null,
                'organization_id' => null,
                'action' => 'platform_admin_granted',
                'metadata' => json_encode(['actor' => 'console command', 'target_user_id' => $lockedUser->id, 'email' => $lockedUser->email]),
                'created_at' => now(),
            ]);
            return true;
        });
        if (!$granted) {
            $this->info('This account is already a platform administrator.');
            return self::SUCCESS;
        }
        $this->info('Platform administration granted to '.$user->email.'.');
        return self::SUCCESS;
    }
}
