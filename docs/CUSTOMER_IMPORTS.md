# Customer import workflow

The customer registry accepts CSV and XLSX files through **Customer imports**. `.xls` files are not supported. A file may contain up to 2,000 non-empty customer rows and must be no larger than 5 MB. For XLSX files, the first worksheet is read.

## Import fields

The downloadable CSV template contains the customer model's supported fields: `customer_reference`, `customer_type`, `legal_name`, `trading_name`, `date_of_birth`, `incorporation_date`, `nationality`, `country_of_incorporation`, `email`, `phone`, `id_document_type`, `id_number`, and `id_expiry_date`. Customer type and legal name are required. References are preserved when present; otherwise SmartMLRO creates one. Individual/corporate-only fields are normalized using the selected customer type.

## Review and import behavior

The user uploads a file, maps its columns, reviews a safe preview, checks the row validation summary, and explicitly confirms creation. Existing or repeated customer references are marked invalid; records are never overwritten. Valid rows are created as new pending KYC records in one database transaction. Invalid rows are skipped only after confirmation. Each created customer receives the normal organization-scoped customer audit and review history. The import audit stores file type, row counts, status, and field names only; it does not store customer values.

The preview shows only source row, legal name, customer type, and reference. Error CSVs contain row numbers and validation messages, without imported values. To correct failed rows, edit the original file and submit a new import. The database retains the import outcome and error messages, not the source file after completion.

## File protection and cleanup

The uploaded source is encrypted with Laravel's application key and stored on the private local disk. It is deleted after completion or cancellation. Staged uploads expire after 24 hours. Accessing an expired import removes its source file immediately; an hourly scheduled command also removes expired or orphaned staged files. Production hosting must run Laravel's scheduler for the hourly cleanup (`php artisan schedule:run` from the host cron, typically every minute). Keep the application key stable or preserve old keys in `APP_PREVIOUS_KEYS` until staged encrypted files have been removed.

Import processing is synchronous up to the 2,000-row limit. No queue worker or spreadsheet package is required. Larger uploads need a separately designed queued workflow and operational monitoring before raising this limit.
