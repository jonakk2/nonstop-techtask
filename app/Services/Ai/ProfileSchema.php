<?php

namespace App\Services\Ai;

/**
 * Single source of truth for the extraction contract: the instruction we give
 * the model and the JSON schema we hold it to. Shared by every provider so they
 * stay interchangeable.
 */
final class ProfileSchema
{
    public const SYSTEM_PROMPT = <<<'TXT'
        You extract a structured candidate profile from a free-text description.
        Return ONLY the fields defined by the schema.

        Rules:
        - techSkills: technologies, languages or frameworks explicitly mentioned. Empty array if none.
        - yearsOfExperience: integer years of experience, or null if the text does not state it. Do not guess.
        - seniority: one of "junior", "medior", "senior", or null if not derivable.
        - locationPreference: stated work-location preference (e.g. "remote", "Praha"), or null.
        Never invent values. When unsure, use null (or an empty array for techSkills).
        TXT;

    /** JSON schema used for OpenAI structured outputs / as a contract description for others. */
    public static function jsonSchema(): array
    {
        return [
            'type' => 'object',
            'additionalProperties' => false,
            'properties' => [
                'techSkills' => [
                    'type' => 'array',
                    'items' => ['type' => 'string'],
                ],
                'yearsOfExperience' => [
                    'type' => ['integer', 'null'],
                ],
                'seniority' => [
                    'type' => ['string', 'null'],
                    'enum' => ['junior', 'medior', 'senior', null],
                ],
                'locationPreference' => [
                    'type' => ['string', 'null'],
                ],
            ],
            'required' => ['techSkills', 'yearsOfExperience', 'seniority', 'locationPreference'],
        ];
    }

    public static function userPrompt(string $description): string
    {
        return "Extract the profile from this description:\n\n".$description;
    }
}
