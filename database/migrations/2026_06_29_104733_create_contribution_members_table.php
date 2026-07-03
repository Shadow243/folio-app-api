<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contribution_members', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('group_id')->constrained('contribution_groups')->cascadeOnDelete();

            $table->string('name');
            $table->string('phone')->nullable();

            // Pour la tontine : ordre de rotation et statut de réception
            $table->unsignedSmallInteger('tontine_order')->default(0);
            $table->boolean('has_received_tontine')->default(false);
            $table->timestamp('received_at')->nullable();

            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['group_id', 'is_active']);
            $table->index(['group_id', 'tontine_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contribution_members');
    }
};
