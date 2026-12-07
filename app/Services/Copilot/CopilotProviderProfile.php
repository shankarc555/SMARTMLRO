<?php

namespace App\Services\Copilot;

use UnexpectedValueException;

final class CopilotProviderProfile
{
    public const ALLOWED_CONTEXT_FIELDS = [
        'case.type','case.priority','case.status',
        'screening.category','screening.review_status','screening.source_name',
        'screening.match_type','screening.match_score','screening.source_as_of',
        'screening.provider_name','screening.provider_scope',
    ];

    public static function describe(InvestigationCopilotProvider $provider): array
    {
        $fields = $provider->requiredContextFields();
        if (!is_array($fields) || array_filter($fields, fn ($field) => !is_string($field)) !== []) {
            throw new UnexpectedValueException('The copilot adapter context declaration must contain only field paths.');
        }
        $fields = array_values(array_unique($fields));
        if (array_diff($fields, self::ALLOWED_CONTEXT_FIELDS)) {
            throw new UnexpectedValueException('The copilot adapter requested a context field that is not approved for external processing.');
        }

        $scope = trim($provider->dataUseStatement());
        $scope .= "\nAdapter-requested case context fields: " . ($fields ? implode(', ', $fields) : 'none');

        return ['fields'=>$fields, 'scope'=>$scope];
    }
}
