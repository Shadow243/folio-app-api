<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->foreignUuid('reply_to_message_id')->nullable()->after('poll_id')
                ->constrained('messages')->nullOnDelete();
        });

        // "Supprimer pour moi" : masque le message uniquement pour l'utilisateur qui l'a
        // supprimé, sans affecter les autres participants — distinct du soft delete natif
        // du modèle Message (qui, lui, sert au "supprimer pour tout le monde").
        Schema::create('message_deletions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('message_id')->constrained('messages')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['message_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('message_deletions');

        Schema::table('messages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reply_to_message_id');
        });
    }
};
