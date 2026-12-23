<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserNotification extends Model
{
    protected $fillable = ['user_id', 'actor_id', 'type', 'text', 'read_at'];

    protected $casts = ['read_at' => 'datetime'];

    /** Crée une notification, sauf si on se notifie soi-même. */
    public static function notify(int $recipientId, User $actor, string $type, string $text): void
    {
        if ($recipientId === $actor->id) {
            return;
        }

        static::create([
            'user_id' => $recipientId,
            'actor_id' => $actor->id,
            'type' => $type,
            'text' => $actor->username.' '.$text,
        ]);
    }
}
