<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PostResource;
use App\Models\Post;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PostController extends Controller
{
    /** Requête de base : auteur, nombre de likes et "likedByMe". */
    private function query(Request $request)
    {
        $userId = $request->user()->id;

        return Post::with('user')
            ->withCount(['likedBy', 'comments'])
            ->withExists([
                'likedBy as liked_by_me' => fn ($q) => $q->where('users.id', $userId),
            ]);
    }

    public function index(Request $request)
    {
        $posts = $this->query($request)->latest()->paginate(20);

        return PostResource::collection($posts);
    }

    public function userPosts(Request $request, User $user)
    {
        $posts = $this->query($request)
            ->where('user_id', $user->id)
            ->latest()
            ->paginate(20);

        return PostResource::collection($posts);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'text' => ['required', 'string', 'max:2000'],
            'imageUrl' => ['nullable', 'url', 'max:500'],
        ]);

        $post = Post::create([
            'user_id' => $request->user()->id,
            'text' => $data['text'],
            'image_url' => $data['imageUrl'] ?? null,
        ]);

        return (new PostResource($this->query($request)->findOrFail($post->id)))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Post $post)
    {
        return new PostResource($this->query($request)->findOrFail($post->id));
    }

    public function destroy(Request $request, Post $post)
    {
        if ($post->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Action non autorisée.'], 403);
        }

        $imageUrl = $post->image_url;
        $post->delete();

        if ($imageUrl) {
            $path = (string) parse_url($imageUrl, PHP_URL_PATH);
            if (preg_match('#/(?:api|storage)/images/([A-Za-z0-9._-]+)$#', $path, $matches)) {
                $relative = 'images/'.$matches[1];
                $stillUsed = Post::where('image_url', $imageUrl)->exists();
                if (! $stillUsed && Storage::disk('public')->exists($relative)) {
                    Storage::disk('public')->delete($relative);
                }
            }
        }

        return response()->noContent();
    }

        public function like(Request $request, Post $post)
    {
        $changes = $post->likedBy()->syncWithoutDetaching([$request->user()->id]);

        if (! empty($changes['attached'])) {
            UserNotification::notify($post->user_id, $request->user(), 'like', 'a aimé ta publication');
        }

        return new PostResource($this->query($request)->findOrFail($post->id));
    }

    public function unlike(Request $request, Post $post)
    {
        $post->likedBy()->detach($request->user()->id);

        return new PostResource($this->query($request)->findOrFail($post->id));
    }
}
