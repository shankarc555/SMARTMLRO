<?php

namespace App\Services;

use App\Models\KycRiskMethodology;

class KycRiskScoringService
{
    /**
     * Calculate a transparent weighted score using the organization's active
     * methodology. This calculation proposes a rating; it does not approve it.
     *
     * @return array{score: float, rating: string}
     */
    public function calculate(array $factors, KycRiskMethodology $methodology): array
    {
        $points = ['low' => 0.0, 'medium' => 50.0, 'high' => 100.0];
        $score = 0.0;

        foreach ($methodology->factor_weights as $factor => $weight) {
            $score += $points[$factors[$factor]['rating']] * ((float) $weight / 100);
        }

        $score = round($score, 2);
        $rating = match (true) {
            $score <= (float) $methodology->low_max => 'low',
            $score <= (float) $methodology->medium_max => 'medium',
            $score <= (float) $methodology->high_max => 'high',
            default => 'very_high',
        };

        return ['score' => $score, 'rating' => $rating];
    }
}
