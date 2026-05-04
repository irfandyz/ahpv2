<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // Reporting currently uses transactional tables directly.
        // Placeholder migration to keep module grouping explicit.
    }

    public function down(): void
    {
        // No reporting tables to drop for now.
    }
};
