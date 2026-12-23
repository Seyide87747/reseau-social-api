<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UploadApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_upload_valid_image(): void
    {
        Storage::fake('public');
        Sanctum::actingAs(User::factory()->create());

        $file = UploadedFile::fake()->create('photo.jpg', 120, 'image/jpeg');

        $response = $this->postJson('/api/uploads', ['image' => $file]);

        $response->assertCreated()
            ->assertJsonStructure(['data' => ['url']]);

        $url = $response->json('data.url');
        $this->assertStringContainsString('/api/images/', $url);

        $filename = basename((string) parse_url($url, PHP_URL_PATH));
        Storage::disk('public')->assertExists('images/'.$filename);

        $this->get('/api/images/'.$filename, ['Origin' => 'http://localhost:5000'])
            ->assertOk()
            ->assertHeader('Access-Control-Allow-Origin');
    }

    public function test_upload_rejects_non_image_file(): void
    {
        Storage::fake('public');
        Sanctum::actingAs(User::factory()->create());

        $file = UploadedFile::fake()->create('doc.pdf', 50, 'application/pdf');

        $this->postJson('/api/uploads', ['image' => $file])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['image']);
    }

    public function test_upload_requires_authentication(): void
    {
        $file = UploadedFile::fake()->create('photo.png', 50, 'image/png');

        $this->postJson('/api/uploads', ['image' => $file])
            ->assertUnauthorized();
    }
}
