<?php

namespace App\Services\Screening;

final readonly class ScreeningSubject
{
    public function __construct(
        public string $name,
        public string $customerType,
        public ?string $givenName,
        public ?string $middleName,
        public ?string $familyName,
        public ?string $nationality,
        public ?string $countryOfIncorporation,
        public ?string $dateOfBirth,
        public ?string $incorporationDate,
    ) {
    }

    /** Create a provider-specific subject containing only declared fields. */
    public function only(array $fields): self
    {
        $allowed = ['name','customer_type','given_name','middle_name','family_name','nationality','country_of_incorporation','date_of_birth','incorporation_date'];
        $fields = array_values(array_intersect($allowed, $fields));

        return new self(
            name: in_array('name', $fields, true) ? $this->name : '',
            customerType: in_array('customer_type', $fields, true) ? $this->customerType : '',
            givenName: in_array('given_name', $fields, true) ? $this->givenName : null,
            middleName: in_array('middle_name', $fields, true) ? $this->middleName : null,
            familyName: in_array('family_name', $fields, true) ? $this->familyName : null,
            nationality: in_array('nationality', $fields, true) ? $this->nationality : null,
            countryOfIncorporation: in_array('country_of_incorporation', $fields, true) ? $this->countryOfIncorporation : null,
            dateOfBirth: in_array('date_of_birth', $fields, true) ? $this->dateOfBirth : null,
            incorporationDate: in_array('incorporation_date', $fields, true) ? $this->incorporationDate : null,
        );
    }

    /** Serialize only the declared customer values for a keyed, non-reversible freshness fingerprint. */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'customer_type' => $this->customerType,
            'given_name' => $this->givenName,
            'middle_name' => $this->middleName,
            'family_name' => $this->familyName,
            'nationality' => $this->nationality,
            'country_of_incorporation' => $this->countryOfIncorporation,
            'date_of_birth' => $this->dateOfBirth,
            'incorporation_date' => $this->incorporationDate,
        ];
    }
}
