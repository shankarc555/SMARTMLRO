@extends('layouts.app')

@section('title', 'UBO & Ownership | SmartMLRO')

@section('content')
<div class="workspace-page-heading d-flex flex-wrap justify-content-between align-items-start gap-3">
    <div><div class="eyebrow">CUSTOMER DUE DILIGENCE · {{ strtoupper($customer->customer_reference) }}</div>
        <h1>Ownership and UBO review</h1>
        <p class="text-muted mb-0">{{ $customer->legal_name }} · Declared ownership and control links</p>
    </div>
    <a href="{{ route('kyc.customers.show', $customer->id) }}" class="btn btn-light border">Back to customer</a>
</div>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="alert alert-info">
    Add the company's direct shareholders and people who exercise control. For a corporate owner, open that company's record and continue tracing its ownership. The application does not apply a universal UBO percentage threshold; the MLRO reviews the structure under the organization's policy.
</div>

<div class="card mb-4">
    <div class="card-header">Direct shareholding recorded</div>
    <div class="card-body">
        <strong>{{ number_format($shareholdingTotal, 4) }}%</strong>
        <span class="text-muted">of declared active direct shareholdings</span>
    </div>
</div>

<section class="card mb-4" aria-labelledby="ownership-explorer-title"
    x-data="{
        graph: @js($ownershipGraph), ownershipBase: @js(route('kyc.customers.ownership.index', ['customer' => '__CUSTOMER_ID__'])), query: '', relationship: 'all', review: 'all', selectedId: @js($customer->id),
        get visibleNodes() {
            const q = this.query.trim().toLowerCase();
            return this.graph.nodes.filter(n => (!q || (n.name + ' ' + n.reference).toLowerCase().includes(q))
                && (this.relationship === 'all' || n.type === this.relationship)
                && (this.review === 'all' || n.kyc_status === this.review));
        },
        get visibleIds() { return new Set(this.visibleNodes.map(n => n.id)); },
        get visibleEdges() { return this.graph.edges.filter(e => this.visibleIds.has(e.owner_id) && this.visibleIds.has(e.owned_id)); },
        get selectedNode() { return this.graph.nodes.find(n => n.id === this.selectedId) || null; },
        edgeLabel(e) { const kind = e.relationship_type === 'shareholder' ? (e.ownership_percentage === null ? 'Shareholder' : e.ownership_percentage + '%') : 'Control'; return kind+' · '+e.verification_status; }
    }">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h2 id="ownership-explorer-title" class="h5 mb-0">Ownership relationship explorer</h2>
        <span class="small text-muted">Active relationships · {{ count($ownershipGraph['nodes']) }} profiles</span>
    </div>
    <div class="card-body">
        <p class="small text-muted">Explore declared company ownership and control paths. Only active links are shown. Calculated interests use active, MLRO-verified shareholder links and do not determine regulatory UBO status.</p>
        <div class="row g-2 mb-3">
            <div class="col-md-5"><label class="visually-hidden" for="ownership-search">Search profiles</label><input id="ownership-search" class="form-control" type="search" placeholder="Search name or reference" x-model="query"></div>
            <div class="col-md-3"><label class="visually-hidden" for="ownership-type-filter">Profile type</label><select id="ownership-type-filter" class="form-select" x-model="relationship"><option value="all">All profile types</option><option value="corporate">Corporate</option><option value="individual">Individual</option></select></div>
            <div class="col-md-4"><label class="visually-hidden" for="ownership-review-filter">KYC status</label><select id="ownership-review-filter" class="form-select" x-model="review"><option value="all">All KYC statuses</option><option value="pending">Pending</option><option value="in_review">In review</option><option value="approved">Approved</option><option value="rejected">Rejected</option><option value="changes_requested">Changes requested</option></select></div>
        </div>
        @if($ownershipGraph['truncated'])
            <div class="alert alert-warning py-2">This diagram is limited to {{ $ownershipGraph['limits']['max_depth'] }} ownership levels and {{ $ownershipGraph['limits']['max_nodes'] }} profiles. Open an intermediary’s ownership page to continue tracing.</div>
        @endif
        <div class="border rounded bg-body-tertiary" style="overflow:auto; max-height:540px" role="region" aria-label="Scrollable ownership relationship diagram">
            <svg role="img" aria-label="Ownership links flow from the selected company toward its owners" :viewBox="`0 0 ${graph.width} ${graph.height}`" :width="graph.width" :height="graph.height" style="min-width:100%; font-family:inherit">
                <defs><marker id="ownership-arrow" viewBox="0 0 10 10" refX="8" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse"><path d="M 0 0 L 10 5 L 0 10 z" fill="var(--sm-graph-edge)" /></marker></defs>
                <template x-for="edge in visibleEdges" :key="'edge-'+edge.id">
                    <g>
                        <path :d="edge.path" fill="none" stroke="var(--sm-graph-edge)" stroke-width="2" marker-end="url(#ownership-arrow)" />
                        <text :x="edge.label_x" :y="edge.label_y" text-anchor="middle" font-size="11" fill="var(--sm-graph-label)" x-text="edgeLabel(edge)"></text>
                    </g>
                </template>
                <template x-for="node in visibleNodes" :key="'node-'+node.id">
                    <g role="button" tabindex="0" :aria-label="`${node.name}, ${node.type}, KYC ${node.kyc_status}`" @click="selectedId=node.id" @keydown.enter="selectedId=node.id" @keydown.space.prevent="selectedId=node.id" style="cursor:pointer">
                        <rect :x="node.x" :y="node.y" width="198" height="72" rx="10" :fill="node.id === selectedId ? 'var(--sm-blue-tint)' : 'var(--sm-surface)'" :stroke="node.id === graph.root_id ? 'var(--sm-royal)' : (node.type === 'corporate' ? 'var(--sm-graph-company)' : 'var(--sm-graph-person)')" :stroke-width="node.id === selectedId ? 3 : 1.5" />
                        <text :x="node.x+12" :y="node.y+23" font-size="12" font-weight="600" fill="var(--sm-text)" x-text="node.name.length > 23 ? node.name.slice(0, 21)+'…' : node.name"></text>
                        <text :x="node.x+12" :y="node.y+42" font-size="10" fill="var(--sm-graph-label)" x-text="node.reference"></text>
                        <text :x="node.x+12" :y="node.y+59" font-size="10" fill="var(--sm-graph-label)" x-text="node.type+' · '+node.kyc_status"></text>
                    </g>
                </template>
            </svg>
        </div>
        <p class="small text-muted mt-2 mb-0">Use Tab and Enter or Space to select a profile. Scroll horizontally to follow longer chains.</p>
        <div class="mt-3 p-3 border rounded" aria-live="polite" x-show="selectedNode">
            <template x-if="selectedNode"><div>
                <strong x-text="selectedNode.name"></strong> <span class="text-muted" x-text="'· '+selectedNode.reference+' · '+selectedNode.type"></span>
                <div class="small mt-1" x-text="selectedNode.verified_indirect_interest === null ? 'No verified indirect shareholding interest calculated.' : 'Calculated verified natural-person interest: '+Number(selectedNode.verified_indirect_interest).toFixed(4)+'%' "></div>
                <template x-if="selectedNode.type === 'corporate' && selectedNode.id !== graph.root_id"><a class="small" :href="ownershipBase.replace('__CUSTOMER_ID__', selectedNode.id)">Open this intermediary’s ownership page</a></template>
            </div></template>
        </div>
        <p class="small text-muted mt-2 mb-0" x-show="visibleNodes.length === 0">No profiles match these filters.</p>
    </div>
</section>

<div class="card mb-4">
    <div class="card-header">Verified natural-person ownership trace</div>
    <div class="card-body">
        <p class="small text-muted">Calculated through active, MLRO-verified shareholder links only. This is an ownership trace for review, not an automatic regulatory UBO classification.</p>
        @if($tracedIndividuals === [])
            <div class="empty-state"><x-illustration name="ownership" size="96"/><span>No verified natural-person shareholding chain is available yet.</span></div>
        @else
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Natural person</th><th>Calculated interest</th><th>Verified paths and contributions</th></tr></thead>
                    <tbody>
                        @foreach($tracedIndividuals as $interest)
                            <tr>
                                <td>{{ $interest['customer']->legal_name }} · {{ $interest['customer']->customer_reference }}</td>
                                <td>{{ number_format($interest['percentage'], 4) }}%</td>
                                <td>
                                    @foreach($interest['paths'] as $pathIndex => $path)
                                        <div class="mb-2">{{ $path }}
                                            <div class="small text-muted">Chain shares from this company outward: @foreach(data_get($interest, 'path_details.'.$pathIndex.'.shares', []) as $shareIndex => $share)@if($shareIndex) × @endif{{ number_format($share, 4) }}%@endforeach · Path contribution: {{ number_format(data_get($interest, 'path_details.'.$pathIndex.'.effective_percentage', 0), 4) }}%</div>
                                        </div>
                                    @endforeach
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

@if($canManage)
<div class="card mb-4">
    <div class="card-header">Add an owner or controller</div>
    <div class="card-body">
        <form method="POST" action="{{ route('kyc.customers.ownership.store', $customer->id) }}">
            @csrf

            <div class="mb-3">
                <label class="form-label" for="owner_customer_id">Existing organization customer (optional)</label>
                <select class="form-select" name="owner_customer_id" id="owner_customer_id">
                    <option value="">Create a new owner profile below</option>
                    @foreach($ownerOptions as $ownerOption)
                        <option value="{{ $ownerOption->id }}" @selected((string) old('owner_customer_id') === (string) $ownerOption->id)>
                            {{ $ownerOption->legal_name }} · {{ ucfirst($ownerOption->customer_type) }} · {{ $ownerOption->customer_reference }}
                        </option>
                    @endforeach
                </select>
                <div class="form-text">Existing profiles are limited to this organization.</div>
            </div>

            <fieldset class="border rounded p-3 mb-3">
                <legend class="float-none w-auto px-2 fs-6">New owner profile (used when no existing customer is selected)</legend>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label" for="owner_customer_type">Profile type</label>
                        <select class="form-select" name="owner_customer_type" id="owner_customer_type">
                            <option value="">Select type</option>
                            <option value="individual" @selected(old('owner_customer_type') === 'individual')>Individual</option>
                            <option value="corporate" @selected(old('owner_customer_type') === 'corporate')>Corporate intermediary</option>
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label" for="owner_legal_name">Legal name</label>
                        <input class="form-control" name="owner_legal_name" id="owner_legal_name" value="{{ old('owner_legal_name') }}" maxlength="255">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="owner_date_of_birth">Date of birth (individual)</label>
                        <input class="form-control" type="date" name="owner_date_of_birth" id="owner_date_of_birth" value="{{ old('owner_date_of_birth') }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="owner_nationality">Nationality (individual)</label>
                        <input class="form-control" name="owner_nationality" id="owner_nationality" value="{{ old('owner_nationality') }}" maxlength="100">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="owner_email">Email (optional)</label>
                        <input class="form-control" type="email" name="owner_email" id="owner_email" value="{{ old('owner_email') }}" maxlength="255">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="owner_incorporation_date">Incorporation date (corporate)</label>
                        <input class="form-control" type="date" name="owner_incorporation_date" id="owner_incorporation_date" value="{{ old('owner_incorporation_date') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="owner_country_of_incorporation">Country of incorporation (corporate)</label>
                        <input class="form-control" name="owner_country_of_incorporation" id="owner_country_of_incorporation" value="{{ old('owner_country_of_incorporation') }}" maxlength="100">
                    </div>
                </div>
            </fieldset>

            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="relationship_type">Relationship</label>
                    <select class="form-select" name="relationship_type" id="relationship_type" required>
                        <option value="shareholder" @selected(old('relationship_type') === 'shareholder')>Direct shareholder</option>
                        <option value="control_person" @selected(old('relationship_type') === 'control_person')>Person exercising control</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="ownership_percentage">Ownership percentage</label>
                    <input class="form-control" type="number" name="ownership_percentage" id="ownership_percentage" min="0.0001" max="100" step="0.0001" value="{{ old('ownership_percentage') }}">
                    <div class="form-text">Required for direct shareholders.</div>
                </div>
                <div class="col-12">
                    <label class="form-label" for="control_description">Control basis / notes</label>
                    <textarea class="form-control" name="control_description" id="control_description" rows="2" maxlength="2000">{{ old('control_description') }}</textarea>
                    <div class="form-text">Required for a control person. Keep identity documents in private document storage.</div>
                </div>
                <div class="col-12">
                    <label class="form-label" for="evidence_document_id">Supporting company document (optional)</label>
                    <select class="form-select" name="evidence_document_id" id="evidence_document_id">
                        <option value="">No document linked</option>
                        @foreach($evidenceOptions as $document)
                            @unless($document->trashed())
                            <option value="{{ $document->id }}" @selected((string) old('evidence_document_id') === (string) $document->id)>
                                {{ ucfirst(str_replace('_', ' ', $document->document_category)) }} · {{ ucfirst($document->verification_status) }} · {{ $document->created_at?->format('d M Y') }}
                            </option>
                            @endunless
                        @endforeach
                    </select>
                    <div class="form-text">Only active documents already stored for this company can be linked. The link is private to this organization and company.</div>
                </div>
            </div>

            <button class="btn btn-primary mt-3" type="submit">Add ownership relationship</button>
        </form>
    </div>
</div>
@endif

<div class="card">
    <div class="card-header">Ownership chain and review status</div>
    <div class="card-body">
        @if($relationships->isEmpty())
            <div class="empty-state"><x-illustration name="ownership" size="96"/><span>No owner or controller relationships have been recorded.</span></div>
        @else
            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead>
                        <tr>
                            <th>Owner / controller</th>
                            <th>Relationship</th>
                            <th>Share</th>
                            <th>Relationship state</th>
                            <th>MLRO review</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($relationships as $relationship)
                            <tr>
                                <td>
                                    <strong>{{ $relationship->ownerCustomer->legal_name }}</strong>
                                    <div class="small text-muted">
                                        {{ ucfirst($relationship->ownerCustomer->customer_type) }} · {{ $relationship->ownerCustomer->customer_reference }}
                                    </div>
                                    @if($relationship->ownerCustomer->customer_type === 'corporate')
                                        <a class="small" href="{{ route('kyc.customers.ownership.index', $relationship->ownerCustomer->id) }}">Trace this intermediary</a>
                                    @endif
                                </td>
                                <td>
                                    {{ $relationship->relationship_type === 'shareholder' ? 'Direct shareholder' : 'Person exercising control' }}
                                    @if($relationship->control_description)
                                        <div class="small text-muted">{{ $relationship->control_description }}</div>
                                    @endif
                                    @if($relationship->evidenceDocument)
                                        <div class="small mt-1">
                                            Evidence: {{ ucfirst(str_replace('_', ' ', $relationship->evidenceDocument->document_category)) }}
                                            · {{ ucfirst($relationship->evidenceDocument->verification_status) }}
                                            @if(!$relationship->evidenceDocument->trashed())
                                                · <a href="{{ route('kyc.documents.download', $relationship->evidenceDocument->id) }}">View private document</a>
                                            @else
                                                · Archived
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td>{{ $relationship->ownership_percentage !== null ? number_format((float) $relationship->ownership_percentage, 4) . '%' : '—' }}</td>
                                <td>{{ ucfirst($relationship->status) }}</td>
                                <td>
                                    <strong>{{ ucfirst($relationship->verification_status) }}</strong>
                                    @if($relationship->reviewer)
                                        <div class="small text-muted">{{ $relationship->reviewer->name }} · {{ $relationship->reviewed_at?->format('d M Y') }}</div>
                                    @endif
                                    @if($relationship->verification_notes)
                                        <div class="small text-muted">{{ $relationship->verification_notes }}</div>
                                    @endif
                                </td>
                                <td>
                                    @if($canManage)
                                        <details class="mb-2">
                                            <summary>Edit</summary>
                                            <form method="POST" action="{{ route('kyc.ownership.update', $relationship->id) }}" class="mt-2">
                                                @csrf
                                                @method('PATCH')
                                                <label class="form-label">Relationship</label>
                                                <select class="form-select form-select-sm mb-2" name="relationship_type" required>
                                                    <option value="shareholder" @selected($relationship->relationship_type === 'shareholder')>Direct shareholder</option>
                                                    <option value="control_person" @selected($relationship->relationship_type === 'control_person')>Person exercising control</option>
                                                </select>
                                                <label class="form-label">Share percentage</label>
                                                <input class="form-control form-control-sm mb-2" type="number" name="ownership_percentage" min="0.0001" max="100" step="0.0001" value="{{ $relationship->ownership_percentage }}">
                                                <label class="form-label">Control basis / notes</label>
                                                <textarea class="form-control form-control-sm mb-2" name="control_description" rows="2">{{ $relationship->control_description }}</textarea>
                                                <label class="form-label">Supporting company document</label>
                                                <select class="form-select form-select-sm mb-2" name="evidence_document_id">
                                                    <option value="">No document linked</option>
                                                    @foreach($evidenceOptions as $document)
                                                        @unless($document->trashed())
                                                        <option value="{{ $document->id }}" @selected((int) $relationship->evidence_document_id === (int) $document->id)>
                                                            {{ ucfirst(str_replace('_', ' ', $document->document_category)) }} · {{ ucfirst($document->verification_status) }} · {{ $document->created_at?->format('d M Y') }}
                                                        </option>
                                                        @endunless
                                                    @endforeach
                                                    @if($relationship->evidenceDocument?->trashed())
                                                        <option value="{{ $relationship->evidence_document_id }}" selected>
                                                            {{ ucfirst(str_replace('_', ' ', $relationship->evidenceDocument->document_category)) }} · Archived (existing link)
                                                        </option>
                                                    @endif
                                                </select>
                                                <button class="btn btn-sm btn-primary" type="submit">Save</button>
                                            </form>
                                        </details>

                                        <form method="POST" action="{{ route('kyc.ownership.status', $relationship->id) }}" class="mb-2">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="{{ $relationship->status === 'active' ? 'inactive' : 'active' }}">
                                            <button class="btn btn-sm btn-outline-secondary" type="submit">
                                                {{ $relationship->status === 'active' ? 'Deactivate' : 'Reactivate' }}
                                            </button>
                                        </form>
                                    @endif

                                    @if($canReview && $relationship->status === 'active')
                                        <details class="mb-2">
                                            <summary>Record MLRO review</summary>
                                            <form method="POST" action="{{ route('kyc.ownership.review', $relationship->id) }}" class="mt-2">
                                                @csrf
                                                @method('PATCH')
                                                <label class="form-label">Decision</label>
                                                <select class="form-select form-select-sm mb-2" name="verification_status" required>
                                                    <option value="verified">Verified</option>
                                                    <option value="rejected">Rejected</option>
                                                </select>
                                                <label class="form-label">Review notes</label>
                                                <textarea class="form-control form-control-sm mb-2" name="verification_notes" rows="2" maxlength="5000"></textarea>
                                                <button class="btn btn-sm btn-success" type="submit">Save MLRO decision</button>
                                            </form>
                                        </details>
                                    @endif

                                    <details>
                                        <summary>{{ ($auditLogs->get($relationship->id) ?? collect())->count() }} history events</summary>
                                        <ul class="small mb-0 mt-2">
                                            @foreach($auditLogs->get($relationship->id, collect()) as $event)
                                                <li>{{ ucfirst($event->action) }} by {{ $event->user?->name ?? 'Former user' }} · {{ $event->created_at?->format('d M Y H:i') }}</li>
                                            @endforeach
                                        </ul>
                                    </details>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
