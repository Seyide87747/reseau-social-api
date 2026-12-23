<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NotificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'type' => $this->type,
            'text' => $this->text,
            'read' => $this->read_at !== null,
            'createdAt' => $this->created_at->getTimestamp() * 1000,
        ];
    }
}