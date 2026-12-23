<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isMe = $request->user()?->id === $this->id;

        return [
            'id' => (string) $this->id,
            'username' => $this->username,
            'email' => $isMe ? $this->email : '', // l'email reste privé
            'bio' => $this->bio ?? '',
            'photoUrl' => $this->photo_url ?? '',
            'createdAt' => $this->created_at->getTimestamp() * 1000,
            'followersCount' => (int) ($this->followers_count ?? 0),
            'followingCount' => (int) ($this->following_count ?? 0),
            'postsCount' => (int) ($this->posts_count ?? 0),
            'isFollowing' => (bool) ($this->is_following ?? false),
            'isMe' => $isMe,
        ];
    }
}