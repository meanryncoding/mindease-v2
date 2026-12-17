<?php
declare(strict_types=1);

namespace App\Service;

use InvalidArgumentException;

/**
 * Works out the result of the 10-question self-assessment.
 *
 * Pure PHP: no database, no request. It takes the answers and returns the scores, the bands and the risk level,
 * so the rules live in one place and can be tested on their own.
 *
 * Questions
 *   A1, A2  depression screen (0 to 3 each)
 *   B1, B2  anxiety screen (0 to 3 each)
 *   A9      safety question (0 to 3), any answer above 0 means crisis
 *   C1 to C4  stress (0 to 4 each)
 *   D3      someone to talk to (context only, not scored)
 *
 * Scoring rules (to be confirmed with PPK)
 *   depression = A1 + A2, anxiety = B1 + B2, a score of 3 or more on either is flagged
 *   emotional  = depression + anxiety (0 to 12): 0-2 normal, 3-5 mild, 6-8 moderate, 9-12 severe
 *   stress     = C1 + C2 + C3 + C4 (0 to 16): 0-5 low, 6-10 moderate, 11-16 high
 *   risk level = the higher of the emotional band and the stress band; crisis if A9 is 1 or more
 */
class AssessmentScorer
{
    public const LOW = 'low';
    public const MILD = 'mild';
    public const MODERATE = 'moderate';
    public const HIGH = 'high';
    public const CRISIS = 'crisis';

    public const SUPPORT_OPTIONS = ['always', 'sometimes', 'rarely', 'alone'];

    private const MAX_0_3 = ['A1', 'A2', 'A9', 'B1', 'B2'];
    private const MAX_0_4 = ['C1', 'C2', 'C3', 'C4'];

    /** Higher number means higher risk. */
    private const RANK = [self::LOW => 0, self::MILD => 1, self::MODERATE => 2, self::HIGH => 3];

    /**
     * @param array<string, int|string|null> $answers Question code => score (D3 => option value)
     * @return array<string, mixed>
     */
    public function score(array $answers): array
    {
        $this->validate($answers);

        $depression = (int)$answers['A1'] + (int)$answers['A2'];
        $anxiety = (int)$answers['B1'] + (int)$answers['B2'];
        $emotional = $depression + $anxiety;
        $stress = (int)$answers['C1'] + (int)$answers['C2'] + (int)$answers['C3'] + (int)$answers['C4'];

        $emotionalBand = $this->emotionalBand($emotional);
        $stressBand = $this->stressBand($stress);
        $crisis = (int)$answers['A9'] >= 1;

        $risk = $this->higher($this->levelOf($emotionalBand), $this->levelOf($stressBand));
        if ($crisis) {
            $risk = self::CRISIS;
        }

        $support = $answers['D3'] ?? null;

        return [
            'depression_score' => $depression,
            'anxiety_score' => $anxiety,
            'emotional_score' => $emotional,
            'emotional_band' => $emotionalBand,
            'stress_score' => $stress,
            'stress_band' => $stressBand,
            'risk_level' => $risk,
            'crisis_flag' => $crisis,
            'support_answer' => $support === '' ? null : $support,
            'depression_flag' => $depression >= 3,
            'anxiety_flag' => $anxiety >= 3,
        ];
    }

    public function emotionalBand(int $score): string
    {
        return match (true) {
            $score <= 2 => 'normal',
            $score <= 5 => 'mild',
            $score <= 8 => 'moderate',
            default => 'severe',
        };
    }

    public function stressBand(int $score): string
    {
        return match (true) {
            $score <= 5 => 'low',
            $score <= 10 => 'moderate',
            default => 'high',
        };
    }

    private function levelOf(string $band): string
    {
        return match ($band) {
            'normal', 'low' => self::LOW,
            'mild' => self::MILD,
            'moderate' => self::MODERATE,
            default => self::HIGH,
        };
    }

    private function higher(string $a, string $b): string
    {
        return self::RANK[$a] >= self::RANK[$b] ? $a : $b;
    }

    /**
     * @param array<string, int|string|null> $answers
     */
    private function validate(array $answers): void
    {
        foreach (self::MAX_0_3 as $code) {
            $this->requireScore($answers, $code, 3);
        }
        foreach (self::MAX_0_4 as $code) {
            $this->requireScore($answers, $code, 4);
        }

        $support = $answers['D3'] ?? null;
        if ($support !== null && $support !== '' && !in_array($support, self::SUPPORT_OPTIONS, true)) {
            throw new InvalidArgumentException('Invalid answer for D3.');
        }
    }

    /**
     * @param array<string, int|string|null> $answers
     */
    private function requireScore(array $answers, string $code, int $max): void
    {
        if (!array_key_exists($code, $answers) || $answers[$code] === null || $answers[$code] === '') {
            throw new InvalidArgumentException("Missing answer for {$code}.");
        }
        $value = filter_var($answers[$code], FILTER_VALIDATE_INT);
        if ($value === false || $value < 0 || $value > $max) {
            throw new InvalidArgumentException("Answer for {$code} must be a whole number from 0 to {$max}.");
        }
    }
}