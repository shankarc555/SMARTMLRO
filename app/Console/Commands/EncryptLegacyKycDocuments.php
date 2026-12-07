<?php

namespace App\Console\Commands;

use App\Models\KycCustomerDocument;
use App\Models\KycDocumentAuditLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class EncryptLegacyKycDocuments extends Command
{
    protected $signature = 'smartmlro:encrypt-legacy-kyc-documents';
    protected $description = 'Encrypt existing private KYC document files and verify their stored checksums';

    public function handle(): int
    {
        $disk = Storage::disk('local');
        $converted = 0;
        $errors = 0;

        KycCustomerDocument::withTrashed()->where('encryption_version', 0)->orderBy('id')->chunkById(100, function ($documents) use ($disk, &$converted, &$errors): void {
            foreach ($documents as $document) {
                if (!$disk->exists($document->storage_path)) {
                    $this->error("Document {$document->id}: source file is missing.");
                    $errors++;
                    continue;
                }

                $plain = $disk->get($document->storage_path);
                if (!is_string($plain) || !hash_equals($document->sha256_checksum, hash('sha256', $plain))) {
                    $this->error("Document {$document->id}: source checksum does not match; source was left untouched.");
                    $errors++;
                    continue;
                }

                $newFilename = (string) Str::uuid() . '.enc';
                $newPath = trim(dirname($document->storage_path), './') . '/' . $newFilename;
                try {
                    if (!$disk->put($newPath, Crypt::encryptString($plain))) {
                        $this->error("Document {$document->id}: encrypted copy could not be stored.");
                        $errors++;
                        continue;
                    }
                    $roundTrip = Crypt::decryptString($disk->get($newPath));
                    if (!hash_equals($document->sha256_checksum, hash('sha256', $roundTrip))) {
                        $disk->delete($newPath);
                        $this->error("Document {$document->id}: encrypted copy failed its integrity check.");
                        $errors++;
                        continue;
                    }
                } catch (Throwable $exception) {
                    $disk->delete($newPath);
                    $this->error("Document {$document->id}: encryption failed; source was left untouched.");
                    $errors++;
                    continue;
                }

                $oldPath = $document->storage_path;
                $updated = DB::transaction(function () use ($document, $oldPath, $newPath, $newFilename): bool {
                    $locked = KycCustomerDocument::withTrashed()
                        ->where('organization_id', $document->organization_id)
                        ->lockForUpdate()
                        ->findOrFail($document->id);
                    if ((int) $locked->encryption_version !== 0 || $locked->storage_path !== $oldPath) {
                        return false;
                    }

                    $locked->update([
                        'stored_filename' => $newFilename,
                        'storage_path' => $newPath,
                        'encryption_version' => 1,
                    ]);
                    KycDocumentAuditLog::create([
                        'organization_id' => $locked->organization_id,
                        'document_id' => $locked->id,
                        'user_id' => null,
                        'action' => 'encrypted_at_rest',
                        'metadata' => ['encryption_version' => 1],
                    ]);
                    return true;
                });

                if (!$updated) {
                    $disk->delete($newPath);
                    continue;
                }

                if (!$disk->delete($oldPath)) {
                    $this->warn("Document {$document->id}: encrypted copy is active, but the old private file could not be removed.");
                    $errors++;
                }
                $converted++;
            }
        });

        $this->info("Encrypted {$converted} KYC document(s). Issues: {$errors}.");
        return $errors === 0 ? self::SUCCESS : self::FAILURE;
    }
}
