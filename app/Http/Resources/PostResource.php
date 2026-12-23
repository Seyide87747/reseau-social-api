<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PostResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'text' => $this->text,
            'imageUrl' => $this->image_url ?? '',
            'likesCount' => (int) ($this->liked_by_count ?? 0),
            'commentsCount' => (int) ($this->comments_count ?? 0),// sera calculé quand les commentaires existeront
            'likedByMe' => (bool) ($this->liked_by_me ?? false),
            'createdAt' => $this->created_at->getTimestamp() * 1000,
            'author' => [
                'id' => (string) $this->user->id,
                'username' => $this->user->username,
                'photoUrl' => $this->user->photo_url ?? '',
            ],
        ];
    }
}
