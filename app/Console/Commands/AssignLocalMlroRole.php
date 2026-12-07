<?php

namespace App\Console\Commands;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AssignLocalMlroRole extends Command
{
    protected $signature = 'smartmlro:assign-local-mlro {email : Existing active organization member email} {organization_id : Organization to update}';

    protected $description = 'Perform an audited local-only MLRO role recovery for an active organization admin';

    public function handle(): int
    {
        if (!app()->environment('local')) {
            $this->error('This recovery command is restricted to the local environment.');
            return self::FAILURE;
        }

        $email = mb_strtolower(trim((string) $this->argument('email')));
        $organizationId = filter_var($this->argument('organization_id'), FILTER_VALIDATE_INT);
        if ($organizationId === false || $organizationId < 1) {
            $this->error('A valid organization ID is required.');
            return self::FAILURE;
        }

        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();
        if (!$user) {
            $this->error('No account exists for that email.');
            return self::FAILURE;
        }

        $result = DB::transaction(function () use ($user, $organizationId): string {
            $organization = Organization::whereKey($organizationId)->lockForUpdate()->first();
            if (!$organization || $organization->status !== 'active') {
                return 'organization_unavailable';
            }

            $membership = DB::table('organization_user')
                ->where('organization_id', $organization->id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if (!$membership || $membership->status !== 'active') {
                return 'active_membership_required';
            }
            if ($membership->role === 'mlro') {
                return 'already_mlro';
            }
            if ($membership->role !== 'organization_admin') {
                return 'organization_admin_required';
            }

            DB::table('organization_user')
                ->where('organization_id', $organization->id)
                ->where('user_id', $user->id)
                ->update(['role' => 'mlro', 'updated_at' => now()]);

            DB::table('compliance_governance_audit_logs')->insert([
                'organization_id' => $organization->id,
                'subject_type' => 'member',
                'subject_id' => $user->id,
                'user_id' => null,
                'action' => 'organization_member_mlro_recovered',
                'metadata' => json_encode([
                    'actor' => 'local console recovery command',
                    'before_role' => $membership->role,
                    'after_role' => 'mlro',
                ], JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ]);

            return 'assigned';
        });

        return match ($result) {
            'assigned' => $this->success('The requested active organization administrator is now an MLRO. The change was added to the organization audit log.'),
            'already_mlro' => $this->success('The requested member already has the MLRO role.'),
            'organization_unavailable' => $this->failure('The organization does not exist or is not active.'),
            'active_membership_required' => $this->failure('The requested account is not an active member of that organization.'),
            default => $this->failure('This recovery command only promotes an active organization administrator to MLRO.'),
        };
    }

    private function success(string $message): int
    {
        $this->info($message);
        return self::SUCCESS;
    }

    private function failure(string $message): int
    {
        $this->error($message);
        return self::FAILURE;
    }
}
