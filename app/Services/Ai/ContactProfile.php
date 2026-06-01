<?php

namespace App\Services\Ai;

/**
 * Structured profile extracted from a contact's free-text description.
 *
 * Mirrors the schema required by the task:
 *   techSkills, yearsOfExperience, seniority, locationPreference.
 */
class ContactProfile
{
    /**
     * @param  list<string>  $techSkills
     * @param  'junior'|'medior'|'senior'|null  $seniority
     */
    public function __construct(
        public readonly array $techSkills,
        public readonly ?int $yearsOfExperience,
        public readonly ?string $seniority,
        public readonly ?string $locationPreference,
    ) {}

    /**
     * Build from a decoded LLM JSON payload, coercing loosely-typed values
     * and dropping anything that does not fit the schema.
     */
    public static function fromArray(array $data): self
    {
        $skills = array_values(array_filter(
            array_map(
                static fn ($s) => is_string($s) ? trim($s) : null,
                $data['techSkills'] ?? []
            ),
            static fn (?string $s) => $s !== null && $s !== '',
        ));

        $years = $data['yearsOfExperience'] ?? null;
        $years = is_numeric($years) ? (int) $years : null;

        $seniority = $data['seniority'] ?? null;
        $seniority = in_array($seniority, ['junior', 'medior', 'senior'], true)
            ? $seniority
            : null;

        $location = $data['locationPreference'] ?? null;
        $location = is_string($location) && trim($location) !== ''
            ? trim($location)
            : null;

        return new self($skills, $years, $seniority, $location);
    }

    /** @return array{techSkills: list<string>, yearsOfExperience: int|null, seniority: string|null, locationPreference: string|null} */
    public function toArray(): array
    {
        return [
            'techSkills' => $this->techSkills,
            'yearsOfExperience' => $this->yearsOfExperience,
            'seniority' => $this->seniority,
            'locationPreference' => $this->locationPreference,
        ];
    }
}
