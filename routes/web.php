<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\OrganizationPermissionController;
use App\Http\Controllers\OrganizationMemberController;
use App\Http\Controllers\OrganizationRoleController;
use App\Http\Controllers\KycCustomerController;
use App\Http\Controllers\KycCustomerImportController;
use App\Http\Controllers\KycOwnershipController;
use App\Http\Controllers\KycRiskAssessmentController;
use App\Http\Controllers\KycRiskMethodologyController;
use App\Http\Controllers\ScreeningController;
use App\Http\Controllers\ComplianceCaseController;
use App\Http\Controllers\ComplianceGovernanceController;
use App\Http\Controllers\PlatformAdminController;
use App\Http\Controllers\OrganizationInvitationController;
use App\Http\Controllers\OrganizationIntegrationController;
use App\Http\Controllers\OrganizationManagementController;
use App\Http\Controllers\OrganizationProfileController;
use App\Http\Controllers\OrganizationCaseWorkflowController;
use App\Http\Middleware\EnsureOrganizationAccess;
use App\Http\Middleware\EnsureOrganizationPermission;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
    Route::get('/forgot-password', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password/{token}', [PasswordResetController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
});

Route::get('/invitations/{token}', [OrganizationInvitationController::class, 'show'])
    ->middleware('throttle:30,1')->name('invitations.show');
Route::post('/invitations/{token}', [OrganizationInvitationController::class, 'accept'])
    ->middleware('throttle:10,1')->name('invitations.accept');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::post('/organizations/switch', [OrganizationController::class, 'switch'])
        ->name('organizations.switch');

    Route::middleware(EnsureOrganizationAccess::class)->group(function () {
        Route::get('/workspace', function () {
            $organization = request()->attributes->get('currentOrganization');
            $role = (string) request()->attributes->get('organizationRole');
            $canViewIntegrations = app(\App\Services\OrganizationPermissionService::class)->allows($role, 'integrations.view');
            $entitlements = app(\App\Services\OrganizationEntitlementService::class);
            $hasProductAccess = collect(['kyc','kyc_documents','ownership','risk_edd','screening','case_management','governance','reports'])
                ->contains(fn (string $feature): bool => $entitlements->allows((int) $organization->id, $feature));
            return view('workspace', compact('organization', 'canViewIntegrations', 'hasProductAccess'));
        })->name('workspace');

        Route::middleware(EnsureOrganizationPermission::class . ':members.manage')
            ->group(function () {
                Route::get('/workspace/members', [OrganizationMemberController::class, 'index'])
                    ->name('workspace.members');
                Route::get('/workspace/members/{userId}/activity', [OrganizationMemberController::class, 'activity'])
                    ->whereNumber('userId')->name('workspace.members.activity');
                Route::post('/workspace/members', [OrganizationMemberController::class, 'store'])
                    ->name('workspace.members.store');
                Route::post('/workspace/invitations/{invitation}/resend', [OrganizationMemberController::class, 'resendInvitation'])
                    ->whereNumber('invitation')->name('workspace.invitations.resend');
                Route::patch('/workspace/invitations/{invitation}/role', [OrganizationMemberController::class, 'updateInvitationRole'])
                    ->whereNumber('invitation')->name('workspace.invitations.role');
                Route::delete('/workspace/invitations/{invitation}', [OrganizationMemberController::class, 'revokeInvitation'])
                    ->whereNumber('invitation')->name('workspace.invitations.revoke');
                Route::patch('/workspace/members/{userId}', [OrganizationMemberController::class, 'update'])
                    ->whereNumber('userId')->name('workspace.members.update');
                Route::patch('/workspace/members/{userId}/profile', [OrganizationMemberController::class, 'updateProfile'])
                    ->whereNumber('userId')->name('workspace.members.profile');
                Route::get('/workspace/roles', [OrganizationRoleController::class, 'index'])
                    ->name('workspace.roles');
                Route::post('/workspace/roles', [OrganizationRoleController::class, 'store'])
                    ->name('workspace.roles.store');
                Route::patch('/workspace/roles/{role}', [OrganizationRoleController::class, 'update'])
                    ->whereNumber('role')->name('workspace.roles.update');
                Route::delete('/workspace/roles/{role}', [OrganizationRoleController::class, 'destroy'])
                    ->whereNumber('role')->name('workspace.roles.destroy');
            });

        Route::get('/workspace/permissions', [OrganizationPermissionController::class, 'index'])
            ->name('workspace.permissions');
        Route::get('/workspace/management', [OrganizationManagementController::class, 'index'])
            ->middleware(EnsureOrganizationPermission::class . ':workspace.manage')
            ->name('workspace.management');
        Route::middleware(EnsureOrganizationPermission::class . ':workspace.manage')->group(function () {
            Route::get('/workspace/case-workflows', [OrganizationCaseWorkflowController::class, 'index'])
                ->name('workspace.case-workflows');
            Route::post('/workspace/case-workflows', [OrganizationCaseWorkflowController::class, 'update'])
                ->name('workspace.case-workflows.update');
        });
        Route::middleware(EnsureOrganizationPermission::class . ':organization.manage')->group(function () {
            Route::get('/workspace/profile', [OrganizationProfileController::class, 'edit'])->name('workspace.profile');
            Route::patch('/workspace/profile', [OrganizationProfileController::class, 'update'])->name('workspace.profile.update');
        });
        Route::get('/workspace/subscription', [PlatformAdminController::class, 'tenantSubscription'])
            ->middleware(EnsureOrganizationPermission::class . ':workspace.manage')
            ->name('workspace.subscription');
        Route::get('/workspace/integrations', [OrganizationIntegrationController::class, 'index'])
            ->middleware(EnsureOrganizationPermission::class . ':integrations.view')
            ->name('workspace.integrations');
        Route::post('/workspace/integrations/{service}/consent', [OrganizationIntegrationController::class, 'approve'])
            ->middleware(EnsureOrganizationPermission::class . ':integrations.approve')
            ->name('workspace.integrations.consent');
        Route::post('/workspace/integrations/{service}/revoke', [OrganizationIntegrationController::class, 'revoke'])
            ->middleware(EnsureOrganizationPermission::class . ':integrations.revoke')
            ->name('workspace.integrations.revoke');
        Route::get('/reports/management-summary.csv', [DashboardController::class, 'exportManagementReport'])
            ->middleware(EnsureOrganizationPermission::class . ':reports.view')
            ->name('reports.management-export');
        Route::get('/reports/management', [DashboardController::class, 'managementReport'])
            ->middleware(EnsureOrganizationPermission::class . ':reports.view')
            ->name('reports.management');

        Route::middleware(EnsureOrganizationPermission::class . ':customers.view')
            ->group(function () {
                Route::get('/kyc/customers', [KycCustomerController::class, 'index'])
                    ->name('kyc.customers.index');
                Route::get('/kyc/customers/{customer}', [KycCustomerController::class, 'show'])
                    ->whereNumber('customer')->name('kyc.customers.show');
            });

        Route::middleware(EnsureOrganizationPermission::class . ':customers.create')
            ->group(function () {
                Route::get('/kyc/customers/import', [KycCustomerImportController::class, 'create'])
                    ->name('kyc.customers.imports.create');
                Route::get('/kyc/customers/import/template.csv', [KycCustomerImportController::class, 'template'])
                    ->name('kyc.customers.import-template');
                Route::post('/kyc/customers/import', [KycCustomerImportController::class, 'upload'])
                    ->name('kyc.customers.imports.upload');
                Route::get('/kyc/customer-imports', [KycCustomerImportController::class, 'index'])
                    ->name('kyc.customers.imports.index');
                Route::get('/kyc/customer-imports/{import}/map', [KycCustomerImportController::class, 'map'])
                    ->whereNumber('import')->name('kyc.customers.imports.map');
                Route::post('/kyc/customer-imports/{import}/map', [KycCustomerImportController::class, 'reviewMapping'])
                    ->whereNumber('import')->name('kyc.customers.imports.map.save');
                Route::get('/kyc/customer-imports/{import}/errors.csv', [KycCustomerImportController::class, 'errors'])
                    ->whereNumber('import')->name('kyc.customers.imports.errors');
                Route::get('/kyc/customer-imports/{import}/correction.csv', [KycCustomerImportController::class, 'correctionFile'])
                    ->whereNumber('import')->name('kyc.customers.imports.correction-file');
                Route::post('/kyc/customer-imports/{import}/confirm', [KycCustomerImportController::class, 'confirm'])
                    ->whereNumber('import')->name('kyc.customers.imports.confirm');
                Route::post('/kyc/customer-imports/{import}/retry', [KycCustomerImportController::class, 'retry'])
                    ->whereNumber('import')->name('kyc.customers.imports.retry');
                Route::delete('/kyc/customer-imports/{import}', [KycCustomerImportController::class, 'cancel'])
                    ->whereNumber('import')->name('kyc.customers.imports.cancel');
                Route::post('/kyc/customer-drafts', [KycCustomerController::class, 'saveDraft'])
                    ->name('kyc.customer-drafts.save');
                Route::delete('/kyc/customer-drafts/{draft}', [KycCustomerController::class, 'deleteDraft'])
                    ->whereUuid('draft')->name('kyc.customer-drafts.delete');
                Route::get('/kyc/customer-imports/{import}', [KycCustomerImportController::class, 'show'])
                    ->whereNumber('import')->name('kyc.customers.imports.show');
                Route::get('/kyc/customers/create', [KycCustomerController::class, 'create'])
                    ->name('kyc.customers.create');
                Route::post('/kyc/customers', [KycCustomerController::class, 'store'])
                    ->name('kyc.customers.store');
            });

        Route::get('/kyc/customers/{customer}/edit', [KycCustomerController::class, 'edit'])
            ->middleware(EnsureOrganizationPermission::class . ':customers.manage')
            ->whereNumber('customer')->name('kyc.customers.edit');
        Route::patch('/kyc/customers/{customer}', [KycCustomerController::class, 'update'])
            ->middleware(EnsureOrganizationPermission::class . ':customers.manage')
            ->whereNumber('customer')->name('kyc.customers.update');
        Route::patch('/kyc/customers/{customer}/review/start', [KycCustomerController::class, 'startKycReview'])
            ->middleware(EnsureOrganizationPermission::class . ':kyc.review')
            ->whereNumber('customer')->name('kyc.customers.review.start');
        Route::patch('/kyc/customers/{customer}/review/decision', [KycCustomerController::class, 'decideKyc'])
            ->middleware(EnsureOrganizationPermission::class . ':kyc.approve')
            ->whereNumber('customer')->name('kyc.customers.review.decision');
    });
});

Route::middleware(['auth', \App\Http\Middleware\EnsurePlatformAdmin::class])->prefix('platform')->name('platform.')->group(function () {
    Route::get('/organizations', [PlatformAdminController::class, 'index'])->name('organizations.index');
    Route::patch('/organizations/{organization}', [PlatformAdminController::class, 'update'])->whereNumber('organization')->name('organizations.update');
    Route::get('/integrations', [\App\Http\Controllers\PlatformIntegrationController::class, 'index'])->name('integrations.index');
    Route::patch('/integrations', [\App\Http\Controllers\PlatformIntegrationController::class, 'update'])->name('integrations.update');
});

Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : view('welcome');
})->name('home');
// KYC customer document management
Route::middleware([
    'auth',
    \App\Http\Middleware\EnsureOrganizationAccess::class,
])->group(function () {
    Route::get('/kyc/documents/review-queue', [
        \App\Http\Controllers\KycCustomerDocumentController::class,
        'reviewQueue'
    ])->middleware(\App\Http\Middleware\EnsureOrganizationPermission::class . ':customers.documents.manage')
      ->name('kyc.documents.review-queue');

    Route::get('/kyc/customers/{customer}/documents', [
        \App\Http\Controllers\KycCustomerDocumentController::class,
        'index'
    ])->middleware(\App\Http\Middleware\EnsureOrganizationPermission::class . ':customers.documents.view')
      ->name('kyc.customers.documents.index');

    Route::get('/kyc/documents/{document}/download', [
        \App\Http\Controllers\KycCustomerDocumentController::class,
        'download'
    ])->middleware(\App\Http\Middleware\EnsureOrganizationPermission::class . ':customers.documents.view')
      ->name('kyc.documents.download');

    Route::post('/kyc/customers/{customer}/documents', [
        \App\Http\Controllers\KycCustomerDocumentController::class,
        'store'
    ])->middleware(\App\Http\Middleware\EnsureOrganizationPermission::class . ':customers.documents.manage')
      ->name('kyc.customers.documents.store');

    Route::patch('/kyc/documents/{document}/verify', [
        \App\Http\Controllers\KycCustomerDocumentController::class,
        'verify'
    ])->middleware(\App\Http\Middleware\EnsureOrganizationPermission::class . ':customers.documents.manage')
      ->name('kyc.documents.verify');

    Route::post('/kyc/documents/{document}/archive', [
        \App\Http\Controllers\KycCustomerDocumentController::class,
        'archive'
    ])->middleware(\App\Http\Middleware\EnsureOrganizationPermission::class . ':customers.documents.manage')
      ->name('kyc.documents.archive');

    Route::patch('/kyc/documents/{document}/restore', [
        \App\Http\Controllers\KycCustomerDocumentController::class,
        'restore'
    ])->middleware(\App\Http\Middleware\EnsureOrganizationPermission::class . ':customers.documents.manage')
      ->name('kyc.documents.restore');

    Route::get('/kyc/customers/{customer}/ownership', [KycOwnershipController::class, 'index'])
        ->middleware(EnsureOrganizationPermission::class . ':ownership.view')
        ->whereNumber('customer')
        ->name('kyc.customers.ownership.index');

    Route::get('/kyc/ownership/review-queue', [KycOwnershipController::class, 'reviewQueue'])
        ->middleware(EnsureOrganizationPermission::class . ':ownership.review')
        ->name('kyc.ownership.review-queue');

    Route::post('/kyc/customers/{customer}/ownership', [KycOwnershipController::class, 'store'])
        ->middleware(EnsureOrganizationPermission::class . ':ownership.manage')
        ->whereNumber('customer')
        ->name('kyc.customers.ownership.store');

    Route::patch('/kyc/ownership/{relationship}', [KycOwnershipController::class, 'update'])
        ->middleware(EnsureOrganizationPermission::class . ':ownership.manage')
        ->whereNumber('relationship')
        ->name('kyc.ownership.update');

    Route::patch('/kyc/ownership/{relationship}/status', [KycOwnershipController::class, 'setStatus'])
        ->middleware(EnsureOrganizationPermission::class . ':ownership.manage')
        ->whereNumber('relationship')
        ->name('kyc.ownership.status');

    Route::patch('/kyc/ownership/{relationship}/review', [KycOwnershipController::class, 'review'])
        ->middleware(EnsureOrganizationPermission::class . ':ownership.review')
        ->whereNumber('relationship')
        ->name('kyc.ownership.review');

    Route::get('/kyc/customers/{customer}/risk', [KycRiskAssessmentController::class, 'index'])
        ->middleware(EnsureOrganizationPermission::class . ':risk.view')
        ->whereNumber('customer')
        ->name('kyc.customers.risk.index');

    Route::get('/kyc/risk/review-queue', [KycRiskAssessmentController::class, 'reviewQueue'])
        ->middleware(EnsureOrganizationPermission::class . ':risk.approve')
        ->name('kyc.risk.review-queue');

    Route::get('/kyc/edd/review-queue', [KycRiskAssessmentController::class, 'eddQueue'])
        ->middleware(EnsureOrganizationPermission::class . ':risk.view')
        ->name('kyc.edd.queue');

    Route::post('/kyc/customers/{customer}/risk', [KycRiskAssessmentController::class, 'store'])
        ->middleware(EnsureOrganizationPermission::class . ':risk.assess')
        ->whereNumber('customer')
        ->name('kyc.customers.risk.store');

    Route::patch('/kyc/risk-assessments/{assessment}/review', [KycRiskAssessmentController::class, 'review'])
        ->middleware(EnsureOrganizationPermission::class . ':risk.approve')
        ->whereNumber('assessment')
        ->name('kyc.risk-assessments.review');

    Route::get('/workspace/risk-methodology', [KycRiskMethodologyController::class, 'index'])
        ->middleware(EnsureOrganizationPermission::class . ':risk.methodology.manage')
        ->name('workspace.risk-methodology');

    Route::post('/workspace/risk-methodology', [KycRiskMethodologyController::class, 'store'])
        ->middleware(EnsureOrganizationPermission::class . ':risk.methodology.manage')
        ->name('workspace.risk-methodology.store');

    Route::post('/kyc/risk-assessments/{assessment}/edd', [KycRiskAssessmentController::class, 'addEddTask'])
        ->middleware(EnsureOrganizationPermission::class . ':edd.manage')
        ->whereNumber('assessment')
        ->name('kyc.risk-assessments.edd.store');

    Route::patch('/kyc/edd-tasks/{task}', [KycRiskAssessmentController::class, 'updateEddTask'])
        ->middleware(EnsureOrganizationPermission::class . ':edd.manage')
        ->whereNumber('task')
        ->name('kyc.edd-tasks.update');

    Route::get('/kyc/customers/{customer}/screening', [ScreeningController::class, 'index'])
        ->middleware(EnsureOrganizationPermission::class . ':screening.view')
        ->whereNumber('customer')
        ->name('kyc.customers.screening.index');

    Route::get('/screening/review-queue', [ScreeningController::class, 'reviewQueue'])
        ->middleware(EnsureOrganizationPermission::class . ':screening.view')
        ->name('screening.review-queue');

    Route::post('/kyc/customers/{customer}/screening', [ScreeningController::class, 'run'])
        ->middleware(EnsureOrganizationPermission::class . ':screening.run')
        ->whereNumber('customer')
        ->name('kyc.customers.screening.run');

    Route::patch('/kyc/screening-matches/{match}/review', [ScreeningController::class, 'reviewMatch'])
        ->middleware(EnsureOrganizationPermission::class . ':screening.triage')
        ->whereNumber('match')
        ->name('kyc.screening-matches.review');

    Route::get('/cases', [ComplianceCaseController::class, 'index'])
        ->middleware(EnsureOrganizationPermission::class . ':cases.view')
        ->name('cases.index');
    Route::get('/cases/workflow-alerts', [\App\Http\Controllers\CaseWorkflowStageAlertController::class, 'index'])
        ->middleware(EnsureOrganizationPermission::class . ':cases.view')->name('cases.workflow-alerts');
    Route::post('/cases/workflow-alerts/{alert}/read', [\App\Http\Controllers\CaseWorkflowStageAlertController::class, 'markRead'])
        ->middleware(EnsureOrganizationPermission::class . ':cases.view')->whereNumber('alert')->name('cases.workflow-alerts.read');
    Route::post('/cases/workflow-alerts/read-all', [\App\Http\Controllers\CaseWorkflowStageAlertController::class, 'markAllRead'])
        ->middleware(EnsureOrganizationPermission::class . ':cases.view')->name('cases.workflow-alerts.read-all');
    Route::get('/cases/alerts', [\App\Http\Controllers\CaseEscalationAlertController::class, 'index'])
        ->middleware(EnsureOrganizationPermission::class . ':cases.view')->name('cases.alerts');
    Route::post('/cases/alerts/{alert}/read', [\App\Http\Controllers\CaseEscalationAlertController::class, 'markRead'])
        ->middleware(EnsureOrganizationPermission::class . ':cases.view')->whereNumber('alert')->name('cases.alerts.read');
    Route::post('/cases/alerts/read-all', [\App\Http\Controllers\CaseEscalationAlertController::class, 'markAllRead'])
        ->middleware(EnsureOrganizationPermission::class . ':cases.view')->name('cases.alerts.read-all');
    Route::get('/kyc/customers/{customer}/cases/create', [ComplianceCaseController::class, 'createForCustomer'])
        ->middleware(EnsureOrganizationPermission::class . ':cases.investigate')
        ->whereNumber('customer')->name('cases.create-for-customer');
    Route::post('/kyc/customers/{customer}/cases', [ComplianceCaseController::class, 'storeForCustomer'])
        ->middleware(EnsureOrganizationPermission::class . ':cases.investigate')
        ->whereNumber('customer')->name('cases.store-for-customer');
    Route::get('/cases/{case}', [ComplianceCaseController::class, 'show'])
        ->middleware(EnsureOrganizationPermission::class . ':cases.view')
        ->whereNumber('case')->name('cases.show');
    Route::post('/cases/{case}/copilot/drafts', [ComplianceCaseController::class, 'generateCopilotDraft'])
        ->middleware(EnsureOrganizationPermission::class . ':cases.investigate')
        ->whereNumber('case')->name('cases.copilot.drafts.store');
    Route::patch('/cases/{case}/copilot/drafts/{draft}', [ComplianceCaseController::class, 'reviewCopilotDraft'])
        ->middleware(EnsureOrganizationPermission::class . ':cases.investigate')
        ->whereNumber('case')->whereNumber('draft')->name('cases.copilot.drafts.review');
    Route::post('/kyc/screening-matches/{match}/case', [ComplianceCaseController::class, 'createFromScreeningMatch'])
        ->middleware(EnsureOrganizationPermission::class . ':cases.investigate')
        ->whereNumber('match')->name('cases.from-screening-match');
    Route::post('/cases/{case}/notes', [ComplianceCaseController::class, 'addNote'])
        ->middleware(EnsureOrganizationPermission::class . ':cases.investigate')
        ->whereNumber('case')->name('cases.notes.store');
    Route::patch('/cases/{case}/assignment', [ComplianceCaseController::class, 'assign'])
        ->middleware(EnsureOrganizationPermission::class . ':cases.assign')
        ->whereNumber('case')->name('cases.assign');
    Route::post('/cases/{case}/workflow-stages/{stage}/complete', [ComplianceCaseController::class, 'completeWorkflowStage'])
        ->middleware(EnsureOrganizationPermission::class . ':cases.investigate')
        ->whereNumber('case')->whereNumber('stage')->name('cases.workflow-stages.complete');
    Route::post('/cases/{case}/submit-to-mlro', [ComplianceCaseController::class, 'submitToMlro'])
        ->middleware(EnsureOrganizationPermission::class . ':cases.investigate')
        ->whereNumber('case')->name('cases.submit-to-mlro');
    Route::patch('/cases/{case}/decision', [ComplianceCaseController::class, 'decide'])
        ->middleware(EnsureOrganizationPermission::class . ':cases.approve')
        ->whereNumber('case')->name('cases.decide');

    Route::get('/compliance/governance', [ComplianceGovernanceController::class, 'index'])
        ->middleware(EnsureOrganizationPermission::class . ':governance.view')->name('governance.index');
    Route::get('/compliance/calendar', [ComplianceGovernanceController::class, 'calendar'])
        ->middleware(EnsureOrganizationPermission::class . ':governance.view')->name('governance.calendar');
    Route::get('/compliance/governance/audit-readiness.csv', [ComplianceGovernanceController::class, 'exportAuditReadiness'])
        ->middleware(EnsureOrganizationPermission::class . ':audit.view')->name('governance.audit-export');
    Route::get('/compliance/filings/{filing}/response.json', [ComplianceGovernanceController::class, 'exportFilingResponse'])
        ->middleware(EnsureOrganizationPermission::class . ':governance.sensitive_reports.view')
        ->whereNumber('filing')->name('governance.filings.response-export');
    Route::middleware(EnsureOrganizationPermission::class . ':governance.manage')->group(function () {
        Route::post('/compliance/policies', [ComplianceGovernanceController::class, 'storePolicy'])->name('governance.policies.store');
        Route::patch('/compliance/policies/{policy}', [ComplianceGovernanceController::class, 'updatePolicy'])->whereNumber('policy')->name('governance.policies.update');
        Route::post('/compliance/obligations', [ComplianceGovernanceController::class, 'storeObligation'])->name('governance.obligations.store');
        Route::patch('/compliance/obligations/{obligation}', [ComplianceGovernanceController::class, 'updateObligation'])->whereNumber('obligation')->name('governance.obligations.update');
        Route::post('/compliance/filings', [ComplianceGovernanceController::class, 'storeFiling'])->name('governance.filings.store');
        Route::post('/compliance/filings/{filing}/submit', [ComplianceGovernanceController::class, 'submitFiling'])->whereNumber('filing')->name('governance.filings.submit');
        Route::post('/compliance/report-templates', [ComplianceGovernanceController::class, 'storeReportTemplate'])->name('governance.report-templates.store');
    });
    Route::middleware(EnsureOrganizationPermission::class . ':governance.approve')->group(function () {
        Route::patch('/compliance/policies/{policy}/approve', [ComplianceGovernanceController::class, 'activatePolicy'])->whereNumber('policy')->name('governance.policies.approve');
        Route::patch('/compliance/filings/{filing}/review', [ComplianceGovernanceController::class, 'approveFiling'])->whereNumber('filing')->name('governance.filings.review');
        Route::patch('/compliance/filings/{filing}/filed', [ComplianceGovernanceController::class, 'markFilingFiled'])->whereNumber('filing')->name('governance.filings.filed');
        Route::patch('/compliance/report-templates/{template}/approve', [ComplianceGovernanceController::class, 'activateReportTemplate'])->whereNumber('template')->name('governance.report-templates.approve');
    });
});
