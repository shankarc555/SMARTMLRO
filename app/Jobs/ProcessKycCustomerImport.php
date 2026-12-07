<?php

namespace App\Jobs;

use App\Models\KycCustomerImport;
use App\Services\CustomerImportProcessor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Throwable;

class ProcessKycCustomerImport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 60;

    public function __construct(public int $organizationId, public int $importId)
    {
    }

    public function handle(CustomerImportProcessor $processor): void
    {
        $claim = DB::transaction(function (): ?array {
            DB::table('organizations')->where('id', $this->organizationId)->lockForUpdate()->first();
            $record = KycCustomerImport::where('organization_id', $this->organizationId)
                ->lockForUpdate()->find($this->importId);
            if (!$record || $record->status === 'cancelled' || $record->status === 'completed') {
                return null;
            }

            $staleProcessing = $record->status === 'processing'
                && ($this->attempts() > 1
                    || $record->processing_started_at?->lte(now()->subSeconds(75)));
            if ($record->status !== 'queued' && !$staleProcessing) {
                return null;
            }

            $record->update([
                'status' => 'processing',
                'processing_started_at' => now(),
                'processing_error' => null,
            ]);

            return ['confirmed_by' => $record->confirmed_by];
        });

        if ($claim === null) {
            return;
        }

        $processor->process($this->organizationId, $this->importId, $claim['confirmed_by'], null, null, 'processing');
    }

    public function failed(Throwable $exception): void
    {
        Cache::store('import_progress')->forget("customer-import:{$this->organizationId}:{$this->importId}");
        $record = KycCustomerImport::where('organization_id', $this->organizationId)
            ->whereKey($this->importId)->where('status', 'processing')->first();
        if (!$record) {
            return;
        }

        $record->update([
            'status' => 'failed',
            'processing_started_at' => null,
            'processing_error' => 'Background processing did not complete. No partial customer rows were committed. Review the mapping or retry the import.',
            'expires_at' => now()->addDays(7),
        ]);
    }
}
