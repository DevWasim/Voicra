<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The legacy `users.plan` column has a CHECK constraint (users_plan_check) whose
 * allowed values predate the current Voicra plan slugs. The admin "Assign Plan"
 * action writes plan = <slug>, so assigning `eternal` (or any newer slug) raised
 * a Postgres 23514 check violation.
 *
 * Redefine the constraint to allow the current plan slugs and NULL. Postgres-only;
 * other drivers are left untouched.
 */
return new class extends Migration
{
    private array $allowed = ['free', 'memory', 'remembrance', 'eternal'];

    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        if (! Schema::hasColumn('users', 'plan')) {
            return;
        }

        DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_plan_check');

        $list = collect($this->allowed)
            ->map(fn ($slug) => "'" . $slug . "'")
            ->implode(', ');

        DB::statement(
            "ALTER TABLE users ADD CONSTRAINT users_plan_check " .
            "CHECK (plan IS NULL OR plan::text IN ({$list}))"
        );
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        // Drop our redefined constraint. We do not restore the prior (unknown)
        // narrower list, since that is exactly what caused the failure.
        DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_plan_check');
    }
};
