<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CommentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'postId' => (string) $this->post_id,
            'text' => $this->text,
            'createdAt' => $this->created_at->getTimestamp() * 1000,
            'author' => new AuthorResource($this->user),
        ];
    }
}