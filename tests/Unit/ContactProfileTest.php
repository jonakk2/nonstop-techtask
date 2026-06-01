<?php

namespace Tests\Unit;

use App\Services\Ai\ContactProfile;
use PHPUnit\Framework\TestCase;

class ContactProfileTest extends TestCase
{
    public function test_it_coerces_loose_values_into_the_schema(): void
    {
        $profile = ContactProfile::fromArray([
            'techSkills' => ['PHP', ' Laravel ', '', 42, 'Vue 3'],
            'yearsOfExperience' => '6',          // numeric string -> int
            'seniority' => 'senior',
            'locationPreference' => '  remote ',
        ]);

        $this->assertSame(['PHP', 'Laravel', 'Vue 3'], $profile->techSkills);
        $this->assertSame(6, $profile->yearsOfExperience);
        $this->assertSame('senior', $profile->seniority);
        $this->assertSame('remote', $profile->locationPreference);
    }

    public function test_it_nullifies_unknown_or_missing_values(): void
    {
        $profile = ContactProfile::fromArray([
            'techSkills' => [],
            'yearsOfExperience' => 'not-a-number',
            'seniority' => 'principal',          // not in enum -> null
            'locationPreference' => '',
        ]);

        $this->assertSame([], $profile->techSkills);
        $this->assertNull($profile->yearsOfExperience);
        $this->assertNull($profile->seniority);
        $this->assertNull($profile->locationPreference);
    }
}
