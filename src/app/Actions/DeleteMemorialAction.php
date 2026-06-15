<?php

namespace App\Actions;

use App\Models\AuditLog;
use App\Models\Persona;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * DeleteMemorialAction
 *
 * Single-responsibility action that removes a memorial (Persona) from the owner's
 * view. By product decision this is a RECOVERABLE soft delete — not a permanent
 * purge — so the row can be restored if the user changes their mind, and no
 * irreversible side effects (ElevenLabs voice deletion, storage wipes, child-record
 * destruction) are performed here.
 *
 * Permanent / GDPR-style hard deletion remains the responsibility of the separate
 * {@see \App\Jobs\DeletePersonaJob} pipeline, which is intentionally NOT triggered
 * from this user-facing flow.
 *
 * The Persona model uses SoftDeletes; its non-soft-delete children (conversations,
 * messages, memory chunks, audio samples) are deliberately left in place so a
 * restore is lossless. Only the Persona row is soft-deleted, inside a transaction.
 */
class DeleteMemorialAction
{
    public function execute(Persona $persona): void
    {
        $personaId = $persona->id;
        $userId = $persona->user_id;

        DB::transaction(function () use ($persona) {
            // SoftDeletes: fires model events and sets deleted_at (recoverable).
            $persona->delete();
        });

        AuditLog::record('memorial_soft_deleted', $userId, $personaId, null, [
            'soft_deleted' => true,
            'recoverable' => true,
        ]);

        Log::info('DeleteMemorialAction: memorial soft deleted', [
            'persona_id' => $personaId,
            'user_id' => $userId,
        ]);
    }
}
