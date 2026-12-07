<div class="card mb-4">
    <div class="card-header">Upload KYC evidence</div>
    <div class="card-body">
        <p class="small text-muted">Files are encrypted before private local storage. PDF, JPG or PNG, up to 10 MB.</p>
        <form method="POST" x-data="{ selectedFileName: '' }"
              action="{{ route('kyc.customers.documents.store', $customer->id) }}"
              enctype="multipart/form-data">
            @csrf
            <div class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label" for="document_category">Document category</label>
                    <select name="document_category" id="document_category" class="form-select" required>
                        <option value="">Select category</option>
                        <option value="passport" @selected(old('document_category') === 'passport')>Passport</option>
                        <option value="national_id" @selected(old('document_category') === 'national_id')>National ID</option>
                        <option value="trade_license" @selected(old('document_category') === 'trade_license')>Trade License</option>
                        <option value="proof_of_address" @selected(old('document_category') === 'proof_of_address')>Proof of Address</option>
                        <option value="ubo_document" @selected(old('document_category') === 'ubo_document')>UBO Document</option>
                        <option value="source_of_funds" @selected(old('document_category') === 'source_of_funds')>Source of Funds</option>
                        <option value="other" @selected(old('document_category') === 'other')>Other</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="kyc_document">Select file</label>
                    <input type="file" name="document" id="kyc_document" class="form-control"
                           accept=".pdf,.jpg,.jpeg,.png"
                           x-on:change="selectedFileName = $event.target.files[0]?.name || ''" required>
                    <span class="small text-muted" x-cloak x-show="selectedFileName" x-text="selectedFileName"></span>
                </div>
                <div class="col-md-2"><button type="submit" class="btn btn-primary w-100">Upload securely</button></div>
            </div>
        </form>
    </div>
</div>
