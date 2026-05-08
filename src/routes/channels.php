<?php

use App\Models\Conversation;
use App\Models\Persona;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels — Voicra
|--------------------------------------------------------------------------
|
| Private channel authorization for real-time voice communication.
| All channels require authentication and ownership verification.
|
*/

// Default user channel
Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

/**
 * Voice Note Mode — private conversation channel.
 * User must own the conversation to receive VoiceResponseReady events.
 */
Broadcast::channel('conversation.{conversationId}', function (User $user, string $conversationId) {
    return Conversation::where('id', $conversationId)
        ->where('user_id', $user->id)
        ->exists();
});

/**
 * Live Call Mode — private call channel.
 * User can only authorize their own live call channels for their own active personas.
 */
Broadcast::channel('live-call.{userId}.{personaId}', function (User $user, $userId, $personaId) {
    return $user->id === (int) $userId
        && Persona::where('id', $personaId)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->exists();
});
