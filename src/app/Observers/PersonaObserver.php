<?php

namespace App\Observers;

use App\Models\Persona;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * PersonaObserver
 *
 * GDPR Compliance: When a Persona is soft-deleted, we purge their pgvector
 * embeddings to comply with right-to-erasure requirements.
 *
 * Nega: Embeddings may contain intimate personal data that should be
 * removed when user requests deletion. This is a legal requirement under
 * GDPR Article 17 (Right to Erasure).
 */
class PersonaObserver
{
    public function deleted(Persona $persona): void
    {
        $deletedCount = DB::table('memory_chunks')
            ->where('persona_id', $persona->id)
            ->delete();

        Log::info('PersonaObserver: Purged pgvector embeddings for GDPR compliance', [
            'persona_id' => $persona->id,
            'embeddings_deleted' => $deletedCount,
        ]);
    }

    public function restored(Persona $persona): void
    {
        Log::info('PersonaObserver: Persona restored', [
            'persona_id' => $persona->id,
        ]);
    }

    public function forceDeleted(Persona $persona): void
    {
        DB::table('memory_chunks')
            ->where('persona_id', $persona->id)
            ->delete();

        Log::info('PersonaObserver: Force-deleted persona, embeddings purged', [
            'persona_id' => $persona->id,
        ]);
    }
}