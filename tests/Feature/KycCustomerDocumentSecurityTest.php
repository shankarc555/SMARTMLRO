<?php

namespace Tests\Feature;

use App\Enums\OrganizationRole;
use App\Models\KycCustomer;
use App\Models\KycCustomerDocument;
use App\Models\KycDocumentAuditLog;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class KycCustomerDocumentSecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Organization $organization;

    private KycCustomer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->user = User::factory()->create();
        $this->organization = $this->createOrganization('org-a', $this->user);
        $this->customer = $this->createCustomer($this->organization, 'CUST-A');
        $this->useRole(OrganizationRole::MLRO->value);
    }

    public function test_organization_cannot_list_upload_download_or_verify_another_organizations_documents(): void
    {
        $otherUser = User::factory()->create();
        $otherOrganization = $this->createOrganization('org-b', $otherUser);
        $otherCustomer = $this->createCustomer($otherOrganization, 'CUST-B');
        $otherDocument = $this->createDocument($otherOrganization, $otherCustomer, $otherUser);

        $this->get(route('kyc.customers.documents.index', $otherCustomer->id))
            ->assertNotFound();

        $this->post(route('kyc.customers.documents.store', $otherCustomer->id), [
            'document_category' => 'passport',
            'document' => $this->pdfUpload(),
        ])->assertNotFound();

        $this->get(route('kyc.documents.download', $otherDocument->id))
            ->assertNotFound();

        $this->patch(route('kyc.documents.verify', $otherDocument->id), [
            'verification_status' => 'verified',
        ])->assertNotFound();

        $this->assertSame('pending', $otherDocument->fresh()->verification_status);
        $this->assertSame(0, KycDocumentAuditLog::count());
    }

    public function test_composite_foreign_keys_reject_cross_organization_document_and_audit_rows(): void
    {
        $otherUser = User::factory()->create();
        $otherOrganization = $this->createOrganization('org-b', $otherUser);
        $otherCustomer = $this->createCustomer($otherOrganization, 'CUST-B');

        try {
            DB::table('kyc_customer_documents')->insert($this->documentRow(
                $this->organization->id,
                $otherCustomer->id,
                $this->user->id,
                'cross-tenant.pdf'
            ));
            $this->fail('The composite customer foreign key accepted a cross-organization document.');
        } catch (QueryException) {
            $this->assertSame(0, KycCustomerDocument::count());
        }

        $otherDocument = $this->createDocument($otherOrganization, $otherCustomer, $otherUser);

        try {
            DB::table('kyc_document_audit_logs')->insert([
                'organization_id' => $this->organization->id,
                'document_id' => $otherDocument->id,
                'user_id' => $this->user->id,
                'action' => 'downloaded',
                'metadata' => null,
                'created_at' => now(),
            ]);
            $this->fail('The composite audit foreign key accepted a cross-organization event.');
        } catch (QueryException) {
            $this->assertSame(0, KycDocumentAuditLog::count());
        }
    }

    public function test_upload_validation_rejects_unsupported_files_without_storing_a_file_or_record(): void
    {
        $route = route('kyc.customers.documents.store', $this->customer->id);

        $unsupportedFile = $this->post($route, [
            'document_category' => 'passport',
            'document' => UploadedFile::fake()->createWithContent('not-a-document.txt', 'plain text'),
        ]);

        $unsupportedFile->assertSessionHasErrors('document');

        $unsupportedCategory = $this->post($route, [
            'document_category' => 'bank_statement',
            'document' => $this->pdfUpload(),
        ]);
        $unsupportedCategory->assertSessionHasErrors('document_category');

        $oversizedFile = $this->post($route, [
            'document_category' => 'passport',
            'document' => UploadedFile::fake()->create('oversized.pdf', 10241, 'application/pdf'),
        ]);
        $oversizedFile->assertSessionHasErrors('document');

        $this->assertSame(0, KycCustomerDocument::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_upload_transaction_rolls_back_the_record_and_removes_the_file_if_audit_insert_fails(): void
    {
        DB::statement("CREATE TRIGGER fail_document_audit BEFORE INSERT ON kyc_document_audit_logs BEGIN SELECT RAISE(ABORT, 'simulated audit failure'); END");
        $this->withoutExceptionHandling();

        try {
            $this->post(route('kyc.customers.documents.store', $this->customer->id), [
                'document_category' => 'passport',
                'document' => $this->pdfUpload(),
            ]);
            $this->fail('Expected the simulated audit insert failure to abort the request.');
        } catch (QueryException) {
            $this->assertSame(0, KycCustomerDocument::count());
            $this->assertSame(0, KycDocumentAuditLog::count());
            $this->assertSame([], Storage::disk('local')->allFiles());
        }
    }

    public function test_verification_transaction_preserves_pending_state_when_audit_insert_fails(): void
    {
        $document = $this->createDocument($this->organization, $this->customer, $this->user);
        DB::statement("CREATE TRIGGER fail_document_audit BEFORE INSERT ON kyc_document_audit_logs BEGIN SELECT RAISE(ABORT, 'simulated audit failure'); END");
        $this->withoutExceptionHandling();

        try {
            $this->patch(route('kyc.documents.verify', $document->id), [
                'verification_status' => 'verified',
                'verification_notes' => 'Review completed',
            ]);
            $this->fail('Expected the simulated audit insert failure to abort the request.');
        } catch (QueryException) {
            $this->assertSame('pending', $document->fresh()->verification_status);
            $this->assertNull($document->fresh()->verified_at);
            $this->assertSame(0, KycDocumentAuditLog::count());
        }
    }

    public function test_upload_download_and_verification_events_are_consistent_without_sensitive_document_metadata(): void
    {
        $filename = 'passport-123456789.pdf';
        $upload = $this->pdfUpload($filename);

        $this->post(route('kyc.customers.documents.store', $this->customer->id), [
            'document_category' => 'passport',
            'document' => $upload,
        ])->assertRedirect();

        $document = KycCustomerDocument::firstOrFail();
        $this->get(route('kyc.documents.download', $document->id))
            ->assertOk()
            ->assertDownload($filename);

        $this->patch(route('kyc.documents.verify', $document->id), [
            'verification_status' => 'verified',
            'verification_notes' => 'Contains reviewed identity details',
        ])->assertRedirect();

        $events = KycDocumentAuditLog::orderBy('id')->get();
        $this->assertSame(['uploaded', 'downloaded', 'verified'], $events->pluck('action')->all());
        $this->assertSame(['category' => 'passport'], $events[0]->metadata);
        $this->assertNull($events[1]->metadata);
        $this->assertNull($events[2]->metadata);

        $serializedMetadata = json_encode($events->pluck('metadata')->all());
        $this->assertStringNotContainsString($filename, $serializedMetadata);
        $this->assertStringNotContainsString($document->sha256_checksum, $serializedMetadata);
        $this->assertStringNotContainsString('Contains reviewed identity details', $serializedMetadata);
    }

    #[DataProvider('documentRouteRoles')]
    public function test_each_document_route_enforces_the_expected_role_permissions(
        string $role,
        bool $canView,
        bool $canManage
    ): void {
        $this->useRole($role);
        $document = $this->createDocument($this->organization, $this->customer, $this->user);

        $listing = $this->get(route('kyc.customers.documents.index', $this->customer->id));
        $canView ? $listing->assertOk() : $listing->assertForbidden();

        $download = $this->get(route('kyc.documents.download', $document->id));
        $canView ? $download->assertOk() : $download->assertForbidden();

        $upload = $this->post(route('kyc.customers.documents.store', $this->customer->id), [
            'document_category' => 'passport',
            'document' => $this->pdfUpload(),
        ]);
        $canManage ? $upload->assertRedirect() : $upload->assertForbidden();

        $verification = $this->patch(route('kyc.documents.verify', $document->id), [
            'verification_status' => 'verified',
        ]);
        $canManage ? $verification->assertRedirect() : $verification->assertForbidden();
    }

    public static function documentRouteRoles(): array
    {
        return [
            'organization admin' => [OrganizationRole::ORGANIZATION_ADMIN->value, true, true],
            'MLRO' => [OrganizationRole::MLRO->value, true, true],
            'compliance officer' => [OrganizationRole::COMPLIANCE_OFFICER->value, true, true],
            'auditor' => [OrganizationRole::AUDITOR->value, true, false],
            'read only' => [OrganizationRole::READ_ONLY->value, true, false],
            'analyst' => [OrganizationRole::ANALYST->value, false, false],
        ];
    }

    public function test_all_document_routes_require_authentication(): void
    {
        $document = $this->createDocument($this->organization, $this->customer, $this->user);
        auth()->logout();

        $this->get(route('kyc.customers.documents.index', $this->customer->id))->assertRedirect(route('login'));
        $this->post(route('kyc.customers.documents.store', $this->customer->id), [
            'document_category' => 'passport',
            'document' => $this->pdfUpload(),
        ])->assertRedirect(route('login'));
        $this->get(route('kyc.documents.download', $document->id))->assertRedirect(route('login'));
        $this->patch(route('kyc.documents.verify', $document->id), [
            'verification_status' => 'verified',
        ])->assertRedirect(route('login'));
    }

    private function createOrganization(string $slug, User $creator): Organization
    {
        return Organization::create([
            'name' => strtoupper($slug),
            'slug' => $slug,
            'created_by' => $creator->id,
        ]);
    }

    private function createCustomer(Organization $organization, string $reference): KycCustomer
    {
        return KycCustomer::create([
            'organization_id' => $organization->id,
            'customer_reference' => $reference,
            'customer_type' => 'individual',
            'legal_name' => 'Test Customer ' . $reference,
            'created_by' => $this->user->id,
        ]);
    }

    private function useRole(string $role): void
    {
        $this->organization->users()->syncWithoutDetaching([
            $this->user->id => [
                'role' => $role,
                'status' => 'active',
                'joined_at' => now(),
            ],
        ]);
        $this->user->organizations()->updateExistingPivot($this->organization->id, [
            'role' => $role,
            'status' => 'active',
            'joined_at' => now(),
        ]);

        $this->actingAs($this->user)
            ->withSession(['active_organization_id' => $this->organization->id]);
    }

    private function createDocument(
        Organization $organization,
        KycCustomer $customer,
        User $uploader
    ): KycCustomerDocument {
        $storedFilename = fake()->uuid() . '.pdf';
        $path = 'kyc/' . $organization->id . '/' . $customer->id . '/' . $storedFilename;
        $contents = '%PDF-1.4 test content';
        Storage::disk('local')->put($path, $contents);

        return KycCustomerDocument::create([
            'organization_id' => $organization->id,
            'kyc_customer_id' => $customer->id,
            'uploaded_by' => $uploader->id,
            'document_category' => 'passport',
            'original_filename' => 'evidence.pdf',
            'stored_filename' => $storedFilename,
            'storage_path' => $path,
            'mime_type' => 'application/pdf',
            'file_size' => strlen($contents),
            'sha256_checksum' => hash('sha256', $contents),
            'verification_status' => 'pending',
        ]);
    }

    private function documentRow(int $organizationId, int $customerId, int $uploaderId, string $filename): array
    {
        $now = now();

        return [
            'organization_id' => $organizationId,
            'kyc_customer_id' => $customerId,
            'uploaded_by' => $uploaderId,
            'document_category' => 'passport',
            'original_filename' => $filename,
            'stored_filename' => fake()->uuid() . '.pdf',
            'storage_path' => 'kyc/test/' . fake()->uuid() . '.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 10,
            'sha256_checksum' => hash('sha256', 'test'),
            'verification_status' => 'pending',
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    private function pdfUpload(string $name = 'evidence.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\nTest PDF content\n%%EOF");
    }
}
