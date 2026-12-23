<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AuthorResource;
use App\Http\Resources\MessageResource;
use App\Models\Message;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    /** Une entrée par interlocuteur, avec le dernier message. */
    public function conversations(Request $request)
    {
        $me = $request->user()->id;

        $latest = Message::where(fn ($q) => $q->where('sender_id', $me)->orWhere('recipient_id', $me))
            ->latest('id')
            ->get()
            ->groupBy(fn ($m) => $m->sender_id == $me ? $m->recipient_id : $m->sender_id)
            ->map->first();

        $users = User::whereIn('id', $latest->keys())->get()->keyBy('id');

        $data = $latest->map(fn ($m, $otherId) => [
            'user' => (new AuthorResource($users[$otherId]))->resolve(),
            'lastMessage' => $m->text,
            'lastMessageAt' => $m->created_at->getTimestamp() * 1000,
        ])->values();

        return response()->json(['data' => $data]);
    }

    /** Les 100 derniers messages échangés avec $user, du plus ancien au plus récent. */
    public function index(Request $request, User $user)
    {
        $me = $request->user()->id;

        $messages = Message::where(fn ($q) => $q->where('sender_id', $me)->where('recipient_id', $user->id))
            ->orWhere(fn ($q) => $q->where('sender_id', $user->id)->where('recipient_id', $me))
            ->latest('id')
            ->limit(100)
            ->get()
            ->reverse()
            ->values();

        return MessageResource::collection($messages);
    }

    public function store(Request $request, User $user)
    {
        $data = $request->validate([
            'text' => ['required', 'string', 'max:2000'],
        ]);

        $me = $request->user();

        if ($me->id === $user->id) {
            return response()->json(['message' => 'Vous ne pouvez pas vous écrire à vous-même.'], 422);
        }

        $message = Message::create([
            'sender_id' => $me->id,
            'recipient_id' => $user->id,
            'text' => $data['text'],
        ]);

        UserNotification::notify($user->id, $me, 'message', "t'a envoyé un message");

        return (new MessageResource($message))->response()->setStatusCode(201);
    }
}
