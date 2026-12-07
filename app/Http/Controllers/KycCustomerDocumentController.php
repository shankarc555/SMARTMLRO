<?php

namespace App\Http\Controllers;

use App\Models\KycCustomer;
use App\Models\KycCustomerDocument;
use App\Models\KycDocumentAuditLog;
use App\Models\KycCustomerReviewLog;
use App\Services\OrganizationPermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class KycCustomerDocumentController extends Controller
{
    public function __construct(private OrganizationPermissionService $permissions)
    {
    }

    private function organizationId(Request $request): int
    {
        return (int) $request->attributes->get('currentOrganization')->id;
    }

    private function customer(int $id, int $organizationId): KycCustomer
    {
        return KycCustomer::where('organization_id', $organizationId)
            ->findOrFail($id);
    }

    public function index(Request $request, int $customer)
    {
        $organizationId = $this->organizationId($request);
        $customer = $this->customer($customer, $organizationId);

        $archived = $request->boolean('archived');
        $query = KycCustomerDocument::where('organization_id', $organizationId)
            ->where('kyc_customer_id', $customer->id);

        if ($archived) {
            $query->onlyTrashed();
        }

        $documents = $query->with(['uploader', 'verifier'])->latest()->get();
        $auditLogs = KycDocumentAuditLog::with('user')
            ->where('organization_id', $organizationId)
            ->whereIn('document_id', $documents->pluck('id'))
            ->latest()
            ->get()
            ->groupBy('document_id');
        $canManage = $this->permissions->allows(
            (string) $request->attributes->get('organizationRole'),
            'customers.documents.manage'
        );

        return view('kyc.documents.index', compact(
            'customer',
            'documents',
            'auditLogs',
            'canManage',
            'archived'
        ));
    }

    public function reviewQueue(Request $request)
    {
        $organizationId = $this->organizationId($request);
        $documents = KycCustomerDocument::with(['customer', 'uploader'])
            ->where('organization_id', $organizationId)
            ->where('verification_status', 'pending')
            ->latest('created_at')
            ->paginate(25)->withQueryString();
        return view('kyc.documents.review-queue', compact('documents'));
    }

    public function store(Request $request, int $customer)
    {
        $organizationId = $this->organizationId($request);
        $customer = $this->customer($customer, $organizationId);

        $validated = $request->validate([
            'document_category' => [
                'required',
                'in:passport,national_id,trade_license,proof_of_address,ubo_document,source_of_funds,other',
            ],
            'document' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:10240',
            ],
        ]);

        $file = $request->file('document');
        $detectedExtension = strtolower((string) $file->extension());
        abort_unless(in_array($detectedExtension, ['pdf','jpg','jpeg','png'], true), 422, 'The uploaded document type could not be verified.');
        $storedFilename = (string) Str::uuid() . '.enc';
        $directory = 'kyc/' . $organizationId . '/' . $customer->id;
        $path = $directory . '/' . $storedFilename;
        $plainContents = file_get_contents($file->getRealPath());
        $stored = $plainContents !== false
            && Storage::disk('local')->put($path, Crypt::encryptString($plainContents));

        if (!$stored) {
            Storage::disk('local')->delete($path);
            return back()->withErrors([
                'document' => 'The document could not be stored. Please try again.',
            ]);
        }

        try {
            DB::transaction(function () use (
                $organizationId,
                $customer,
                $request,
                $validated,
                $file,
                $storedFilename,
                $path
            ): void {
                $lockedCustomer = KycCustomer::where('organization_id', $organizationId)
                    ->lockForUpdate()->findOrFail($customer->id);
                if ($lockedCustomer->kyc_status !== 'pending') {
                    $previousStatus = $lockedCustomer->kyc_status;
                    $lockedCustomer->update(['kyc_status' => 'pending']);
                    KycCustomerReviewLog::create([
                        'organization_id' => $organizationId,
                        'customer_id' => $lockedCustomer->id,
                        'user_id' => $request->user()->id,
                        'action' => 'reopened_after_document_upload',
                        'from_status' => $previousStatus,
                        'to_status' => 'pending',
                    ]);
                }
                $document = KycCustomerDocument::create([
                    'organization_id' => $organizationId,
                    'kyc_customer_id' => $customer->id,
                    'uploaded_by' => $request->user()->id,
                    'document_category' => $validated['document_category'],
                    'original_filename' => Str::limit(
                        basename($file->getClientOriginalName()),
                        250,
                        ''
                    ),
                    'stored_filename' => $storedFilename,
                    'storage_path' => $path,
                    'mime_type' => $file->getMimeType(),
                    'file_size' => $file->getSize(),
                    'sha256_checksum' => hash_file('sha256', $file->getRealPath()),
                    'encryption_version' => 1,
                    'verification_status' => 'pending',
                ]);

                KycDocumentAuditLog::create([
                    'organization_id' => $organizationId,
                    'document_id' => $document->id,
                    'user_id' => $request->user()->id,
                    'action' => 'uploaded',
                    'metadata' => [
                        'category' => $document->document_category,
                    ],
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return back()->with('success', 'Document uploaded successfully.');
    }

    public function download(Request $request, int $document)
    {
        $organizationId = $this->organizationId($request);

        $document = KycCustomerDocument::where('organization_id', $organizationId)
            ->findOrFail($document);

        abort_unless(
            Storage::disk('local')->exists($document->storage_path),
            404
        );

        $disk = Storage::disk('local');
        if ((int) $document->encryption_version === 1) {
            try {
                $encryptedContents = $disk->get($document->storage_path);
                $contents = Crypt::decryptString($encryptedContents);
            } catch (\Throwable) {
                abort(500, 'The stored document could not be decrypted.');
            }
            if (!hash_equals($document->sha256_checksum, hash('sha256', $contents))) {
                abort(500, 'The stored document failed its integrity check.');
            }

            KycDocumentAuditLog::create([
                'organization_id' => $organizationId,
                'document_id' => $document->id,
                'user_id' => $request->user()->id,
                'action' => 'downloaded',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return response()->streamDownload(
                static function () use ($contents): void { echo $contents; },
                $document->original_filename,
                ['Content-Type' => $document->mime_type, 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']
            );
        }

        KycDocumentAuditLog::create([
            'organization_id' => $organizationId,
            'document_id' => $document->id,
            'user_id' => $request->user()->id,
            'action' => 'downloaded',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return Storage::disk('local')->download(
            $document->storage_path,
            $document->original_filename,
            ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']
        );
    }

    public function verify(Request $request, int $document)
    {
        $organizationId = $this->organizationId($request);

        $validated = $request->validate([
            'verification_status' => 'required|in:verified,rejected',
            'verification_notes' => 'nullable|string|max:5000',
        ]);

        DB::transaction(function () use ($document, $organizationId, $request, $validated): void {
            $document = KycCustomerDocument::where('organization_id', $organizationId)
                ->lockForUpdate()
                ->findOrFail($document);
            abort_unless($document->verification_status === 'pending', 409, 'Only pending documents can receive a review decision.');

            $document->update([
                'verification_status' => $validated['verification_status'],
                'verification_notes' => $validated['verification_notes'] ?? null,
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
            ]);

            KycDocumentAuditLog::create([
                'organization_id' => $organizationId,
                'document_id' => $document->id,
                'user_id' => $request->user()->id,
                'action' => $validated['verification_status'],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        return back()->with('success', 'Document verification status updated.');
    }

    public function archive(Request $request, int $document)
    {
        $organizationId = $this->organizationId($request);
        $document = KycCustomerDocument::where('organization_id', $organizationId)
            ->findOrFail($document);

        DB::transaction(function () use ($document, $organizationId, $request): void {
            $this->reopenKycAfterEvidenceChange($request, $organizationId, $document->kyc_customer_id, 'reopened_after_document_archive');
            KycDocumentAuditLog::create([
                'organization_id' => $organizationId,
                'document_id' => $document->id,
                'user_id' => $request->user()->id,
                'action' => 'archived',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            $document->delete();
        });

        return back()->with('success', 'Document archived. Its private file and audit history were retained.');
    }

    private function reopenKycAfterEvidenceChange(Request $request, int $organizationId, int $customerId, string $action): void
    {
        $customer = KycCustomer::where('organization_id', $organizationId)
            ->lockForUpdate()->findOrFail($customerId);
        if ($customer->kyc_status === 'pending') return;
        $from = $customer->kyc_status;
        $customer->update(['kyc_status' => 'pending']);
        KycCustomerReviewLog::create([
            'organization_id' => $organizationId,
            'customer_id' => $customer->id,
            'user_id' => $request->user()->id,
            'action' => $action,
            'from_status' => $from,
            'to_status' => 'pending',
        ]);
    }

    public function restore(Request $request, int $document)
    {
        $organizationId = $this->organizationId($request);
        $document = KycCustomerDocument::onlyTrashed()
            ->where('organization_id', $organizationId)
            ->findOrFail($document);

        DB::transaction(function () use ($document, $organizationId, $request): void {
            $document->restore();

            KycDocumentAuditLog::create([
                'organization_id' => $organizationId,
                'document_id' => $document->id,
                'user_id' => $request->user()->id,
                'action' => 'restored',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        return back()->with('success', 'Document restored to the active document list.');
    }
}
