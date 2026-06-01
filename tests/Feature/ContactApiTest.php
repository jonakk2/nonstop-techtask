<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_list_contacts(): void
    {
        $this->getJson('/api/contacts')->assertUnauthorized();
    }

    public function test_a_user_only_sees_their_own_contacts(): void
    {
        $user = User::factory()->create();
        Contact::factory()->for($user)->count(2)->create();
        Contact::factory()->count(3)->create(); // other users

        $response = $this->actingAs($user)->getJson('/api/contacts');

        $response->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_a_user_can_create_a_contact(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/contacts', [
            'name' => 'Pavel Novak',
            'email' => 'pavel@example.com',
            'phone' => '+420123456789',
            'description' => 'Senior PHP dev.',
        ]);

        $response->assertCreated()->assertJsonPath('data.name', 'Pavel Novak');
        $this->assertDatabaseHas('contacts', [
            'user_id' => $user->id,
            'email' => 'pavel@example.com',
        ]);
    }

    public function test_a_user_cannot_update_another_users_contact(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $contact = Contact::factory()->for($owner)->create();

        $this->actingAs($intruder)
            ->putJson("/api/contacts/{$contact->id}", ['name' => 'Hacked'])
            ->assertForbidden();

        $this->assertDatabaseMissing('contacts', ['name' => 'Hacked']);
    }

    public function test_a_user_can_delete_their_own_contact(): void
    {
        $user = User::factory()->create();
        $contact = Contact::factory()->for($user)->create();

        $this->actingAs($user)
            ->deleteJson("/api/contacts/{$contact->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('contacts', ['id' => $contact->id]);
    }

    public function test_a_user_cannot_delete_another_users_contact(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $contact = Contact::factory()->for($owner)->create();

        $this->actingAs($intruder)
            ->deleteJson("/api/contacts/{$contact->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('contacts', ['id' => $contact->id]);
    }

    public function test_validation_rejects_a_contact_without_a_name(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/contacts', ['email' => 'no-name@example.com'])
            ->assertUnprocessable()
            ->assertJsonValidationErrorFor('name');
    }
}
