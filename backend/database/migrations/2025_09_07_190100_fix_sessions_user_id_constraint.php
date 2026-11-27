<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Remove foreign key constraint on sessions.user_id so it can store IDs from multiple guards
        Schema::table('sessions', function (Blueprint $table) {
            // Drop FK if it exists; name is typically sessions_user_id_foreign
            try {
                $table->dropForeign(['user_id']);
            } catch (\Throwable $e) {
                // Ignore if FK not present (already dropped)
            }
        });
    }

    public function down(): void
    {
        // Re-adding the foreign key is intentionally omitted to avoid breaking multi-guard sessions
        // If needed, you can manually add it back referencing the appropriate table.
    }
};

