<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PostApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_list_like_unlike_and_delete_post(): void
    {
        $author = User::factory()->create(['username' => 'joshua']);
        $reader = User::factory()->create(['username' => 'enoch']);

        Sanctum::actingAs($author);

        $created = $this->postJson('/api/posts', [
            'text' => 'Premier post sur le réseau !',
            'imageUrl' => 'http://localhost:8000/storage/images/test.jpg',
        ]);

        $created->assertCreated()
            ->assertJsonPath('data.text', 'Premier post sur le réseau !')
            ->assertJsonPath('data.imageUrl', 'http://localhost:8000/storage/images/test.jpg')
            ->assertJsonPath('data.likesCount', 0)
            ->assertJsonPath('data.likedByMe', false)
            ->assertJsonPath('data.author.username', 'joshua');

        $postId = $created->json('data.id');

        Sanctum::actingAs($reader);

        $this->getJson('/api/posts')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $postId);

        $this->postJson("/api/posts/{$postId}/like")
            ->assertOk()
            ->assertJsonPath('data.likesCount', 1)
            ->assertJsonPath('data.likedByMe', true);

        // Liker deux fois ne doit pas dupliquer le like ni la notification.
        $this->postJson("/api/posts/{$postId}/like")
            ->assertOk()
            ->assertJsonPath('data.likesCount', 1);

        $this->assertDatabaseCount('user_notifications', 1);

        $this->deleteJson("/api/posts/{$postId}/like")
            ->assertOk()
            ->assertJsonPath('data.likesCount', 0)
            ->assertJsonPath('data.likedByMe', false);

        // Un autre utilisateur ne peut pas supprimer le post.
        $this->deleteJson("/api/posts/{$postId}")
            ->assertForbidden();

        Sanctum::actingAs($author);

        $this->deleteJson("/api/posts/{$postId}")
            ->assertNoContent();

        $this->assertDatabaseMissing('posts', ['id' => $postId]);
    }

    public function test_create_post_requires_text_and_valid_image_url(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/posts', [
            'text' => '',
            'imageUrl' => 'pas-une-url',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['text', 'imageUrl']);
    }

    public function test_show_post_returns_single_resource(): void
    {
        $user = User::factory()->create();
        $post = Post::create(['user_id' => $user->id, 'text' => 'Bonjour']);

        Sanctum::actingAs($user);

        $this->getJson("/api/posts/{$post->id}")
            ->assertOk()
            ->assertJsonPath('data.id', (string) $post->id)
            ->assertJsonPath('data.text', 'Bonjour');
    }
}
