<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contribution_members', function (Blueprint $table) {
            // Lien optionnel vers un utilisateur enregistré
            $table->foreignUuid('user_id')
                ->nullable()
                ->after('group_id')
                ->constrained('users')
                ->nullOnDelete();

            // Statut de l'invitation
            $table->string('invitation_status')->default('active')->after('is_active');
            // invited = invitation envoyée, pending_accept = attend acceptation, active = membre actif, left = parti

            $table->timestamp('invited_at')->nullable()->after('invitation_status');
            $table->timestamp('joined_at')->nullable()->after('invited_at');

            $table->index(['user_id', 'invitation_status']);
        });
    }

    public function down(): void
    {
        Schema::table('contribution_members', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropColumn(['user_id', 'invitation_status', 'invited_at', 'joined_at']);
        });
    }
};
