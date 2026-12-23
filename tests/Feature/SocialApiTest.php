<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SocialApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_comment_and_only_author_can_delete_comment(): void
    {
        $postAuthor = User::factory()->create(['username' => 'joshua']);
        $commenter = User::factory()->create(['username' => 'enoch']);
        $post = Post::create(['user_id' => $postAuthor->id, 'text' => 'Hello']);

        Sanctum::actingAs($commenter);

        $created = $this->postJson("/api/posts/{$post->id}/comments", [
            'text' => 'Super post !',
        ]);

        $created->assertCreated()
            ->assertJsonPath('data.postId', (string) $post->id)
            ->assertJsonPath('data.text', 'Super post !')
            ->assertJsonPath('data.author.username', 'enoch');

        $commentId = $created->json('data.id');

        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $postAuthor->id,
            'actor_id' => $commenter->id,
            'type' => 'comment',
        ]);

        $this->getJson("/api/posts/{$post->id}/comments")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        Sanctum::actingAs($postAuthor);
        $this->deleteJson("/api/comments/{$commentId}")->assertForbidden();

        Sanctum::actingAs($commenter);
        $this->deleteJson("/api/comments/{$commentId}")->assertNoContent();
    }

    public function test_follow_unfollow_lists_profile_and_update_me(): void
    {
        $me = User::factory()->create(['username' => 'loic', 'email' => 'loic@example.com']);
        $other = User::factory()->create(['username' => 'ezechiel', 'email' => 'ez@example.com']);

        Sanctum::actingAs($me);

        // Ne peut pas se suivre soi-même.
        $this->postJson("/api/users/{$me->id}/follow")
            ->assertUnprocessable();

        $this->postJson("/api/users/{$other->id}/follow")
            ->assertOk()
            ->assertJsonPath('data.isFollowing', true)
            ->assertJsonPath('data.followersCount', 1)
            ->assertJsonPath('data.email', '');

        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $other->id,
            'actor_id' => $me->id,
            'type' => 'follow',
        ]);

        $this->getJson("/api/users/{$other->id}/followers")
            ->assertOk()
            ->assertJsonPath('data.0.username', 'loic');

        $this->getJson("/api/users/{$me->id}/following")
            ->assertOk()
            ->assertJsonPath('data.0.username', 'ezechiel');

        $this->deleteJson("/api/users/{$other->id}/follow")
            ->assertOk()
            ->assertJsonPath('data.isFollowing', false)
            ->assertJsonPath('data.followersCount', 0);

        $this->putJson('/api/me', [
            'username' => 'loic_dev',
            'bio' => 'Développeur Flutter & Laravel',
            'photoUrl' => 'http://localhost:8000/api/images/avatar.png',
        ])->assertOk()
            ->assertJsonPath('username', 'loic_dev')
            ->assertJsonPath('bio', 'Développeur Flutter & Laravel')
            ->assertJsonPath('photoUrl', 'http://localhost:8000/api/images/avatar.png');
    }

    public function test_search_users_filters_by_username_and_escapes_wildcards(): void
    {
        $me = User::factory()->create(['username' => 'loic']);
        User::factory()->create(['username' => 'joshua']);
        User::factory()->create(['username' => 'enoch']);

        Sanctum::actingAs($me);

        $this->getJson('/api/users/search?q=josh')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.username', 'joshua');

        $this->getJson('/api/users/search?q=')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->getJson('/api/users/search?q=%')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }
}
