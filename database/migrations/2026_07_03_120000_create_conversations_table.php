<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->string('type');    // ConversationType: direct, group
            $table->string('title')->nullable();
            $table->string('avatar')->nullable();

            $table->foreignUuid('created_by')->constrained('users')->cascadeOnDelete();

            // Liaison optionnelle à une cotisation/tontine ou un projet existant
            $table->foreignUuid('contribution_group_id')->nullable()->constrained('contribution_groups')->nullOnDelete();
            $table->foreignUuid('project_id')->nullable()->constrained('projects')->nullOnDelete();

            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();

            $table->index(['last_message_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conversations');
    }
};
