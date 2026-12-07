<?php

namespace App\Services\Screening;

use UnexpectedValueException;

final class ScreeningProviderProfile
{
    private const FIELDS = ['name','customer_type','given_name','middle_name','family_name','nationality','country_of_incorporation','date_of_birth','incorporation_date'];
    private const CATEGORIES = ['sanctions','pep','adverse_media'];

    public static function describe(ScreeningProvider $provider): array
    {
        $fields = array_values(array_unique($provider->requiredSubjectFields()));
        $categories = array_values(array_unique($provider->supportedCategories()));

        foreach ([$fields, $categories] as $declarations) {
            if (array_filter($declarations, fn ($value) => !is_string($value)) !== []) {
                throw new UnexpectedValueException('The screening adapter declarations must contain only strings.');
            }
        }

        if (array_diff($fields, self::FIELDS) || array_diff($categories, self::CATEGORIES)) {
            throw new UnexpectedValueException('The screening adapter declared unsupported request fields or categories.');
        }

        $scope = trim($provider->scopeStatement());
        $scope .= "\nAdapter-requested customer fields: " . ($fields ? implode(', ', $fields) : 'none');
        $scope .= "\nAccepted workflow categories (not a data coverage claim): " . ($categories ? implode(', ', $categories) : 'none');

        return ['fields'=>$fields, 'categories'=>$categories, 'scope'=>$scope];
    }
}
