<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AuthorResource;
use App\Http\Resources\ProfileResource;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\UserNotification;
class UserController extends Controller
{
    /** Utilisateur avec ses compteurs et "isFollowing". */
    private function profile(Request $request, User $user): User
    {
        $meId = $request->user()->id;

        return User::withCount(['followers', 'following', 'posts'])
            ->withExists([
                'followers as is_following' => fn ($q) => $q->where('follows.follower_id', $meId),
            ])
            ->findOrFail($user->id);
    }

    public function show(Request $request, User $user)
    {
        return new ProfileResource($this->profile($request, $user));
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'username' => [
                'sometimes', 'string', 'min:3', 'max:30',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
            'bio' => ['nullable', 'string', 'max:300'],
            'photoUrl' => ['nullable', 'url', 'max:500'],
        ]);

        if (array_key_exists('username', $data)) {
            $user->username = $data['username'];
        }
        if (array_key_exists('bio', $data)) {
            $user->bio = $data['bio'];
        }
        if (array_key_exists('photoUrl', $data)) {
            $user->photo_url = $data['photoUrl'];
        }
        $user->save();

        // Même format (non enveloppé) que GET /me.
        return response()->json((new UserResource($user))->resolve());
    }

    public function search(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        if ($q === '') {
            return AuthorResource::collection(collect());
        }

        $users = User::where('username', 'like', '%'.addcslashes($q, '%_\\').'%')
            ->orderBy('username')
            ->limit(20)
            ->get();

        return AuthorResource::collection($users);
    }

    public function follow(Request $request, User $user)
    {
        $me = $request->user();

        if ($me->id === $user->id) {
            return response()->json(['message' => 'Vous ne pouvez pas vous suivre vous-même.'], 422);
        }

                $changes = $me->following()->syncWithoutDetaching([$user->id]);

        if (! empty($changes['attached'])) {
            UserNotification::notify($user->id, $me, 'follow', "s'est abonné à toi");
        }

        return new ProfileResource($this->profile($request, $user));
    }

    public function unfollow(Request $request, User $user)
    {
        $request->user()->following()->detach($user->id);

        return new ProfileResource($this->profile($request, $user));
    }

    public function followers(User $user)
    {
        return AuthorResource::collection($user->followers()->orderBy('username')->paginate(50));
    }

    public function following(User $user)
    {
        return AuthorResource::collection($user->following()->orderBy('username')->paginate(50));
    }
}
