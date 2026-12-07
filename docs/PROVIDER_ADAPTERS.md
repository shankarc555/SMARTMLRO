# SmartMLRO provider adapter integration

This guide describes the provider-neutral connection points currently in SmartMLRO. It does not endorse a provider or assert coverage. A licensed vendor, documented scope, applicable contract, retention terms, transfer basis, and supported deployment method must be selected and reviewed before an external adapter is enabled.

## Current controls

- Provider classes are registered in `config/screening.php` or `config/ai_copilot.php`; the selected adapter key comes from application configuration. Provider selection is application-wide, not per organization.
- `SCREENING_EXTERNAL_DATA_APPROVED` and `AI_COPILOT_EXTERNAL_DATA_APPROVED` are separate application-wide gates and default to false.
- Platform administrators can manage the registered screening adapter, threshold/result limit, application gate, and credential source in Platform → Provider integrations. API keys may remain in the deployment environment or be stored encrypted in the platform settings table with Laravel's application key. The interface and audit events show status/change field names only, never credentials. Organization MLRO consent remains separate. The AI copilot remains disabled until an adapter is registered and reviewed.
- The organization’s MLRO records consent under Workspace → Provider integrations. Consent is bound to the service, provider key, version, and the exact adapter-declared scope. Changing the key, version, or scope invalidates the existing consent. Revocation blocks subsequent calls.
- The integration settings page reads adapter declarations. Adapter constructors and metadata/declaration methods must not perform network calls, send customer data, or require an outbound connection. Only `screen()` or `draftSummary()` may contact a provider, and those methods are invoked only after the organization consent check.
- External copilot adapters expose local `isReady()` and `readinessStatement()` methods for credential/setup status. The application transfer gate does not block local metadata display or organization consent recording; the generation action checks the gate and exact tenant consent immediately before it can call `draftSummary()`.
- Adapter metadata may describe scope only from vendor documentation and reviewed terms. Accepted workflow categories do not prove list coverage, geographic coverage, source freshness, matching quality, or an included license.

## Screening adapter

Implement `App\Services\Screening\ScreeningProvider` and register the class under `screening.adapters` with a unique key. The adapter declares:

- `key()`, `label()`, and `version()` for traceable adapter identity;
- `scopeStatement()` for the documented source scope and limitations;
- `supportedCategories()` for accepted workflow categories (`sanctions`, `pep`, `adverse_media`); this is a request taxonomy, not evidence that a data source covers any category;
- `requiredSubjectFields()` using only `name`, `customer_type`, `given_name`, `middle_name`, `family_name`, `nationality`, `country_of_incorporation`, `date_of_birth`, or `incorporation_date`.

SmartMLRO projects the customer subject to the declared fields before calling the adapter. The field names, categories, and scope statement are shown to the MLRO and included in the consent fingerprint. Do not request fields that the selected provider does not need or whose transfer has not been reviewed.

`screen()` returns a `ScreeningResponse` containing candidate arrays and an optional opaque `providerRunReference`. Required candidate keys are `category`, `candidate_name`, and `source_name`. Optional keys are `source_record_reference`, `match_type`, `match_score` (0–100), `evidence_summary`, and `source_as_of`. The caller validates and normalizes candidate data. The run reference must be an opaque, non-personal identifier no longer than 255 characters and contain no control characters.

Every returned candidate remains pending human review. The provider score is displayed as provider-supplied information only. The adapter must not set a final match/clearance decision or bypass the MLRO workflow. Run scope, adapter identity, requested categories, run reference, candidates, and review events are retained in the organization-scoped application records; the audit-readiness CSV omits customer identifiers and provider scope text.

### OpenSanctions hosted API adapter

The registered `opensanctions` adapter sends a metered `POST /match/default` query for each selected category, with up to one additional query if the detailed query returns no candidates. The second query omits date of birth and nationality so conflicting or incomplete identity details do not silently suppress a possible candidate. When separate person name parts are recorded, both detailed and fallback queries send them as `firstName`, `middleName`, and `lastName`; otherwise the legal name is sent in `name`. Any fallback candidate is explicitly labeled and requires human comparison of identity attributes. This can use up to two queries per selected category. The sanctions query is scoped to OpenSanctions topics `sanction`, `sanction.linked`, and `debarment`; the PEP query is scoped to `role.pep` and `role.rca`. These are candidate filters, not a guarantee that every relevant list or person is covered. The adapter does not implement adverse-media screening. Customer identity data is sent to the hosted API only after both the application transfer gate and the organization's MLRO consent are active. Person name-part query support is included in adapter version `match-default-v3` and the displayed consent scope; existing consent for an earlier version does not authorize it.

The KYC profile can capture optional encrypted-at-rest given, middle, and family names for an individual alongside the legal name, date of birth, and nationality; corporate matching uses company name, jurisdiction, and incorporation date. OpenSanctions recommends specific person name-part properties and company registration numbers where available. Company registration numbers are not currently sent because the screening field manifest and customer profile do not include them. OpenSanctions results are ranked candidates only. Thresholds and match scores do not make or replace SmartMLRO's human decision.

The request property guidance and hosted endpoint pattern were checked against the [OpenSanctions API request documentation](https://www.opensanctions.org/docs/api/request/). This documentation review did not send a customer query or verify data coverage.

Commercial use requires the applicable OpenSanctions data license and API key. Configure `OPEN_SANCTIONS_API_KEY` in the local environment, then explicitly select `SCREENING_PROVIDER=opensanctions`. Keep `SCREENING_EXTERNAL_DATA_APPROVED=false` until license, privacy, retention, jurisdiction, and data-transfer terms have been reviewed. Each organization's MLRO must separately record consent to the displayed scope. The development default remains `synthetic_demo`; there is no API key in source control and no external request is made during setup or metadata display.

## Copilot adapter

Implement `App\Services\Copilot\InvestigationCopilotProvider` and register it under `ai_copilot.adapters`. `requiredContextFields()` may select only these exact paths:

- `case.type`, `case.priority`, `case.status`
- `screening.category`, `screening.review_status`, `screening.source_name`, `screening.match_type`, `screening.match_score`, `screening.source_as_of`, `screening.provider_name`, `screening.provider_scope`

The selected paths are included in the consent scope and only those values are passed to `draftSummary()`. Customer/candidate names, identity values, source references, evidence summaries, case notes, decision notes, and internal identifiers are not in the allowlist. The generated summary is an unverified draft; an investigator must review it, and the MLRO retains final decision authority.

## Enablement sequence

1. Select a licensed provider and confirm its documented capabilities, source coverage, applicable jurisdiction, retention, transfer, and deployment requirements.
2. Implement and register an adapter using the actual vendor documentation. Store credentials only in environment/configuration; never commit credentials or request/response fixtures containing personal data.
3. Review that constructors and metadata methods are side-effect free, required fields are minimal, outbound timeouts are bounded, provider errors are sanitized, and logs do not contain customer data or full provider responses.
4. Keep the application transfer gate disabled while installing the adapter. Verify the displayed provider key, version, data scope, and field manifest against the reviewed vendor materials.
5. Enable the application gate only after application-level approval. Each organization’s MLRO must separately approve the exact displayed scope before any customer case is sent.
6. Perform the planned automated integration, isolation, rollback, authorization, and security checks in roadmap milestone 10 before release. Do not use production data for development validation.

The current built-in screening adapter uses fictional fixtures only. The built-in copilot is disabled. Neither provides real screening coverage or AI services.
