
$ErrorActionPreference = "Stop"

$Root = "C:\WORKING FOLDER\SANKAR\PROGRAMMING\SMARTMLRO"
Set-Location $Root

function Write-PhpFile {
    param([string]$Path, [string]$Content)

    $Directory = Split-Path $Path -Parent
    if (!(Test-Path $Directory)) {
        New-Item -ItemType Directory -Path $Directory -Force | Out-Null
    }

    [System.IO.File]::WriteAllText(
        $Path,
        $Content.TrimStart([char]13, [char]10),
        (New-Object System.Text.UTF8Encoding($false))
    )
}

Write-Host "`n=== CREATING KYC CUSTOMER MIGRATION ===" -ForegroundColor Cyan

$stamp = (Get-Date).AddSeconds(5).ToString("yyyy_MM_dd_HHmmss")

Write-PhpFile "$Root\database\migrations\${stamp}_create_kyc_customers_table.php" @'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kyc_customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();

            $table->string('customer_reference', 30);
            $table->string('customer_type', 20);
            $table->string('legal_name');
            $table->string('trading_name')->nullable();

            $table->date('date_of_birth')->nullable();
            $table->date('incorporation_date')->nullable();
            $table->string('nationality', 100)->nullable();
            $table->string('country_of_incorporation', 100)->nullable();

            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();

            $table->string('id_document_type', 50)->nullable();
            $table->text('id_number')->nullable();
            $table->date('id_expiry_date')->nullable();

            $table->string('kyc_status', 30)->default('pending');
            $table->string('risk_rating', 20)->default('pending');

            $table->text('notes')->nullable();

            $table->foreignId('created_by')->nullable()
                ->constrained('users')->nullOnDelete();

            $table->foreignId('assigned_to')->nullable()
                ->constrained('users')->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['organization_id', 'customer_reference']);
            $table->index(['organization_id', 'kyc_status']);
            $table->index(['organization_id', 'risk_rating']);
            $table->index(['organization_id', 'customer_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kyc_customers');
    }
};
'@

Write-Host "`n=== CREATING CUSTOMER MODEL ===" -ForegroundColor Cyan

Write-PhpFile "$Root\app\Models\KycCustomer.php" @'
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KycCustomer extends Model
{
    use SoftDeletes;

    protected $table = 'kyc_customers';

    protected $fillable = [
        'organization_id',
        'customer_reference',
        'customer_type',
        'legal_name',
        'trading_name',
        'date_of_birth',
        'incorporation_date',
        'nationality',
        'country_of_incorporation',
        'email',
        'phone',
        'id_document_type',
        'id_number',
        'id_expiry_date',
        'kyc_status',
        'risk_rating',
        'notes',
        'created_by',
        'assigned_to',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'incorporation_date' => 'date',
            'id_expiry_date' => 'date',
            'id_number' => 'encrypted',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
}
'@

Write-Host "`n=== CREATING CUSTOMER CONTROLLER ===" -ForegroundColor Cyan

Write-PhpFile "$Root\app\Http\Controllers\KycCustomerController.php" @'
<?php

namespace App\Http\Controllers;

use App\Models\KycCustomer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class KycCustomerController extends Controller
{
    public function index(Request $request)
    {
        $organization = $request->attributes->get('currentOrganization');

        $customers = KycCustomer::where('organization_id', $organization->id)
            ->latest()
            ->paginate(15);

        return view('kyc.customers.index', compact('organization', 'customers'));
    }

    public function create(Request $request)
    {
        $organization = $request->attributes->get('currentOrganization');

        return view('kyc.customers.create', compact('organization'));
    }

    public function store(Request $request)
    {
        $organization = $request->attributes->get('currentOrganization');

        $validated = $request->validate([
            'customer_type' => ['required', Rule::in(['individual', 'corporate'])],
            'legal_name' => ['required', 'string', 'max:255'],
            'trading_name' => ['nullable', 'string', 'max:255'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'incorporation_date' => ['nullable', 'date', 'before_or_equal:today'],
            'nationality' => ['nullable', 'string', 'max:100'],
            'country_of_incorporation' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'id_document_type' => ['nullable', 'string', 'max:50'],
            'id_number' => ['nullable', 'string', 'max:255'],
            'id_expiry_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        if ($validated['customer_type'] === 'individual') {
            $validated['incorporation_date'] = null;
            $validated['country_of_incorporation'] = null;
        } else {
            $validated['date_of_birth'] = null;
            $validated['nationality'] = null;
        }

        $customer = KycCustomer::create(array_merge($validated, [
            'organization_id' => $organization->id,
            'customer_reference' => 'KYC-' . strtoupper(Str::random(10)),
            'kyc_status' => 'pending',
            'risk_rating' => 'pending',
            'created_by' => $request->user()->id,
        ]));

        return redirect()->route('kyc.customers.show', $customer)
            ->with('success', 'Customer record created successfully.');
    }

    public function show(Request $request, int $customer)
    {
        $organization = $request->attributes->get('currentOrganization');

        $customer = KycCustomer::where('organization_id', $organization->id)
            ->findOrFail($customer);

        return view('kyc.customers.show', compact('organization', 'customer'));
    }
}
'@

Write-Host "`n=== ADDING CUSTOMER PERMISSIONS ===" -ForegroundColor Cyan

$permissionPath = "$Root\app\Services\OrganizationPermissionService.php"
$permissionCode = [System.IO.File]::ReadAllText($permissionPath)

if ($permissionCode -notmatch "'customers\.view'") {
    $permissionCode = $permissionCode.Replace(
        "    private const PERMISSIONS = [`r`n",
        @'
    private const PERMISSIONS = [
        'customers.view' => [
            OrganizationRole::ORGANIZATION_ADMIN->value,
            OrganizationRole::MLRO->value,
            OrganizationRole::COMPLIANCE_OFFICER->value,
            OrganizationRole::ANALYST->value,
            OrganizationRole::AUDITOR->value,
            OrganizationRole::READ_ONLY->value,
        ],
        'customers.create' => [
            OrganizationRole::ORGANIZATION_ADMIN->value,
            OrganizationRole::MLRO->value,
            OrganizationRole::COMPLIANCE_OFFICER->value,
            OrganizationRole::ANALYST->value,
        ],
'@
    )

    [System.IO.File]::WriteAllText(
        $permissionPath,
        $permissionCode,
        (New-Object System.Text.UTF8Encoding($false))
    )
}

Write-Host "`n=== CREATING CUSTOMER VIEWS ===" -ForegroundColor Cyan

Write-PhpFile "$Root\resources\views\kyc\customers\index.blade.php" @'
@extends('layouts.app')

@section('title', 'KYC Customers | SmartMLRO')

@section('content')
<h1>KYC Customer Registry</h1>
<p class="muted">{{ $organization->name }}</p>

@if(session('success'))
    <div class="card" style="margin-bottom:15px">{{ session('success') }}</div>
@endif

<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center">
        <h2>Customers</h2>
        <a class="button" href="{{ route('kyc.customers.create') }}">Add customer</a>
    </div>

    <p class="muted">{{ $customers->total() }} customer records</p>

    @forelse($customers as $customer)
        <div class="organization">
            <strong>
                <a href="{{ route('kyc.customers.show', $customer->id) }}">
                    {{ $customer->legal_name }}
                </a>
            </strong>
            <p class="muted">
                {{ $customer->customer_reference }} ·
                {{ ucfirst($customer->customer_type) }}
            </p>
            <p>
                KYC: {{ ucfirst(str_replace('_', ' ', $customer->kyc_status)) }}
                · Risk: {{ ucfirst($customer->risk_rating) }}
            </p>
        </div>
    @empty
        <p>No customer records yet. Add your first test customer.</p>
    @endforelse

    <div style="margin-top:20px">{{ $customers->links() }}</div>
</div>
@endsection
'@

Write-PhpFile "$Root\resources\views\kyc\customers\create.blade.php" @'
@extends('layouts.app')

@section('title', 'Add KYC Customer | SmartMLRO')

@section('content')
<h1>Add KYC customer</h1>
<p class="muted">{{ $organization->name }}</p>

@if($errors->any())
    <div class="card" style="margin-bottom:15px">
        @foreach($errors->all() as $error)
            <p class="error">{{ $error }}</p>
        @endforeach
    </div>
@endif

<div class="card">
    <form method="POST" action="{{ route('kyc.customers.store') }}">
        @csrf

        <label>Customer type</label>
        <select name="customer_type" required>
            <option value="individual" @selected(old('customer_type') === 'individual')>Individual</option>
            <option value="corporate" @selected(old('customer_type') === 'corporate')>Corporate</option>
        </select>

        <label>Legal name</label>
        <input name="legal_name" value="{{ old('legal_name') }}" required>

        <label>Trading name (if applicable)</label>
        <input name="trading_name" value="{{ old('trading_name') }}">

        <label>Date of birth (individual)</label>
        <input type="date" name="date_of_birth" value="{{ old('date_of_birth') }}">

        <label>Incorporation date (corporate)</label>
        <input type="date" name="incorporation_date" value="{{ old('incorporation_date') }}">

        <label>Nationality (individual)</label>
        <input name="nationality" value="{{ old('nationality') }}">

        <label>Country of incorporation (corporate)</label>
        <input name="country_of_incorporation" value="{{ old('country_of_incorporation') }}">

        <label>Email</label>
        <input type="email" name="email" value="{{ old('email') }}">

        <label>Phone</label>
        <input name="phone" value="{{ old('phone') }}">

        <label>Identity document type</label>
        <select name="id_document_type">
            <option value="">Select document type</option>
            <option value="emirates_id">Emirates ID</option>
            <option value="passport">Passport</option>
            <option value="trade_license">Trade licence</option>
            <option value="other">Other</option>
        </select>

        <label>Identity / registration number</label>
        <input name="id_number" value="{{ old('id_number') }}">

        <label>Document expiry date</label>
        <input type="date" name="id_expiry_date" value="{{ old('id_expiry_date') }}">

        <label>Notes</label>
        <textarea name="notes" rows="4" style="width:100%;padding:12px;border:1px solid #ccd4df;border-radius:7px">{{ old('notes') }}</textarea>

        <button type="submit" style="margin-top:20px">Create customer record</button>
    </form>
</div>
@endsection
'@

Write-PhpFile "$Root\resources\views\kyc\customers\show.blade.php" @'
@extends('layouts.app')

@section('title', 'Customer Record | SmartMLRO')

@section('content')
<h1>{{ $customer->legal_name }}</h1>
<p class="muted">{{ $customer->customer_reference }} · {{ ucfirst($customer->customer_type) }}</p>

@if(session('success'))
    <div class="card">{{ session('success') }}</div>
@endif

<div class="card">
    <h2>Customer information</h2>
    <p>Legal name: <strong>{{ $customer->legal_name }}</strong></p>
    <p>Trading name: {{ $customer->trading_name ?: '—' }}</p>
    <p>Email: {{ $customer->email ?: '—' }}</p>
    <p>Phone: {{ $customer->phone ?: '—' }}</p>
    <p>Nationality: {{ $customer->nationality ?: '—' }}</p>
    <p>Country of incorporation: {{ $customer->country_of_incorporation ?: '—' }}</p>
    <p>Date of birth: {{ $customer->date_of_birth?->format('d M Y') ?: '—' }}</p>
    <p>Incorporation date: {{ $customer->incorporation_date?->format('d M Y') ?: '—' }}</p>
</div>

<div class="card" style="margin-top:20px">
    <h2>Identity document details</h2>
    <p>Document type: {{ $customer->id_document_type ?: '—' }}</p>
    <p>Document number: {{ $customer->id_number ?: '—' }}</p>
    <p>Expiry: {{ $customer->id_expiry_date?->format('d M Y') ?: '—' }}</p>
</div>

<div class="card" style="margin-top:20px">
    <h2>Compliance status</h2>
    <p>KYC status: <strong>{{ ucfirst(str_replace('_', ' ', $customer->kyc_status)) }}</strong></p>
    <p>Risk rating: <strong>{{ ucfirst($customer->risk_rating) }}</strong></p>
    <p>Notes: {{ $customer->notes ?: '—' }}</p>
</div>

<p style="margin-top:20px">
    <a href="{{ route('kyc.customers.index') }}">Back to customer registry</a>
</p>
@endsection
'@

Write-Host "`n=== REGISTERING KYC ROUTES ===" -ForegroundColor Cyan

$routes = @'
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\OrganizationPermissionController;
use App\Http\Controllers\OrganizationMemberController;
use App\Http\Controllers\KycCustomerController;
use App\Http\Middleware\EnsureOrganizationAccess;
use App\Http\Middleware\EnsureOrganizationPermission;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::post('/organizations/switch', [OrganizationController::class, 'switch'])
        ->name('organizations.switch');

    Route::middleware(EnsureOrganizationAccess::class)->group(function () {
        Route::get('/workspace', function () {
            $organization = request()->attributes->get('currentOrganization');
            return view('workspace', compact('organization'));
        })->name('workspace');

        Route::middleware(EnsureOrganizationPermission::class . ':members.manage')
            ->group(function () {
                Route::get('/workspace/members', [OrganizationMemberController::class, 'index'])
                    ->name('workspace.members');
                Route::post('/workspace/members', [OrganizationMemberController::class, 'store'])
                    ->name('workspace.members.store');
                Route::patch('/workspace/members/{userId}', [OrganizationMemberController::class, 'update'])
                    ->whereNumber('userId')->name('workspace.members.update');
            });

        Route::get('/workspace/permissions', [OrganizationPermissionController::class, 'index'])
            ->name('workspace.permissions');

        Route::middleware(EnsureOrganizationPermission::class . ':customers.view')
            ->group(function () {
                Route::get('/kyc/customers', [KycCustomerController::class, 'index'])
                    ->name('kyc.customers.index');
                Route::get('/kyc/customers/{customer}', [KycCustomerController::class, 'show'])
                    ->whereNumber('customer')->name('kyc.customers.show');
            });

        Route::middleware(EnsureOrganizationPermission::class . ':customers.create')
            ->group(function () {
                Route::get('/kyc/customers/create', [KycCustomerController::class, 'create'])
                    ->name('kyc.customers.create');
                Route::post('/kyc/customers', [KycCustomerController::class, 'store'])
                    ->name('kyc.customers.store');
            });
    });
});

Route::redirect('/', '/dashboard');
'@

[System.IO.File]::WriteAllText(
    "$Root\routes\web.php",
    $routes,
    (New-Object System.Text.UTF8Encoding($false))
)

Write-Host "`n=== RUNNING KYC MIGRATION ===" -ForegroundColor Cyan

cmd.exe /d /c "php artisan migrate --force"
if ($LASTEXITCODE -ne 0) {
    throw "KYC migration failed."
}

Write-Host "`n=== CLEARING LARAVEL CACHES ===" -ForegroundColor Cyan

cmd.exe /d /c "php artisan optimize:clear"
if ($LASTEXITCODE -ne 0) {
    throw "Laravel cache clearing failed."
}

Write-Host "`n=== STEP 14 COMPLETE ===" -ForegroundColor Green
