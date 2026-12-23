<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MessagingAndNotificationsApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_can_exchange_messages_and_list_conversations(): void
    {
        $loic = User::factory()->create(['username' => 'loic']);
        $ez = User::factory()->create(['username' => 'ezechiel']);

        Sanctum::actingAs($loic);

        $this->postJson("/api/messages/{$loic->id}", ['text' => 'Moi-même'])
            ->assertUnprocessable();

        $this->postJson("/api/messages/{$ez->id}", ['text' => 'Salut Ezéchiel !'])
            ->assertCreated()
            ->assertJsonPath('data.senderId', (string) $loic->id)
            ->assertJsonPath('data.text', 'Salut Ezéchiel !');

        Sanctum::actingAs($ez);

        $this->postJson("/api/messages/{$loic->id}", ['text' => 'Salut Loïc !'])
            ->assertCreated();

        $this->getJson('/api/conversations')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.user.username', 'loic')
            ->assertJsonPath('data.0.lastMessage', 'Salut Loïc !');

        $this->getJson("/api/messages/{$loic->id}")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.text', 'Salut Ezéchiel !')
            ->assertJsonPath('data.1.text', 'Salut Loïc !');
    }

    public function test_notifications_can_be_listed_and_marked_as_read_only_by_owner(): void
    {
        $owner = User::factory()->create(['username' => 'loic']);
        $other = User::factory()->create(['username' => 'enoch']);

        $notif = UserNotification::create([
            'user_id' => $owner->id,
            'actor_id' => $other->id,
            'type' => 'follow',
            'text' => "enoch s'est abonné à toi",
        ]);

        Sanctum::actingAs($other);
        $this->postJson("/api/notifications/{$notif->id}/read")
            ->assertForbidden();

        Sanctum::actingAs($owner);
        $this->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.read', false);

        $this->postJson("/api/notifications/{$notif->id}/read")
            ->assertOk()
            ->assertJsonPath('data.read', true);
    }
}
