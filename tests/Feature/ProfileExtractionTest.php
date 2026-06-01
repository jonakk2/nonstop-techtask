<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ProfileExtractionTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_extracts_and_stores_a_structured_profile(): void
    {
        // Fake the OpenAI structured-output response.
        Http::fake([
            'api.openai.com/*' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'techSkills' => ['PHP', 'Laravel', 'Vue 3'],
                            'yearsOfExperience' => 6,
                            'seniority' => 'senior',
                            'locationPreference' => 'remote',
                        ]),
                    ],
                ]],
            ]),
        ]);

        $user = User::factory()->create();
        $contact = Contact::factory()->for($user)->create([
            'description' => 'Pavel, 6 let senior PHP, Laravel a Vue 3, chce remote.',
            'profile' => null,
        ]);

        $response = $this->actingAs($user)
            ->postJson("/api/contacts/{$contact->id}/extract");

        $response->assertOk()
            ->assertJsonPath('data.profile.seniority', 'senior')
            ->assertJsonPath('data.profile.yearsOfExperience', 6)
            ->assertJsonPath('data.profile.techSkills', ['PHP', 'Laravel', 'Vue 3'])
            ->assertJsonPath('data.profile.locationPreference', 'remote');

        $this->assertNotNull($contact->fresh()->profile);
    }

    public function test_it_returns_422_when_the_contact_has_no_description(): void
    {
        Http::fake();

        $user = User::factory()->create();
        $contact = Contact::factory()->for($user)->create(['description' => null]);

        $this->actingAs($user)
            ->postJson("/api/contacts/{$contact->id}/extract")
            ->assertStatus(422);

        Http::assertNothingSent();
    }

    public function test_it_returns_502_when_the_provider_fails(): void
    {
        Http::fake([
            'api.openai.com/*' => Http::response('rate limited', 429),
        ]);

        $user = User::factory()->create();
        $contact = Contact::factory()->for($user)->create([
            'description' => 'Some description.',
        ]);

        $this->actingAs($user)
            ->postJson("/api/contacts/{$contact->id}/extract")
            ->assertStatus(502);
    }

    public function test_another_user_cannot_extract_your_contact(): void
    {
        Http::fake();

        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $contact = Contact::factory()->for($owner)->create();

        $this->actingAs($intruder)
            ->postJson("/api/contacts/{$contact->id}/extract")
            ->assertForbidden();
    }
}
