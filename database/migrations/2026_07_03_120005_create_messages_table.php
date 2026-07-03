<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('conversation_id')->constrained('conversations')->cascadeOnDelete();
            $table->foreignUuid('sender_id')->constrained('users')->cascadeOnDelete();

            $table->string('type')->default('text'); // MessageType: text, poll, system
            $table->text('body')->nullable();
            $table->foreignUuid('poll_id')->nullable()->constrained('polls')->nullOnDelete();
            $table->json('metadata')->nullable();

            $table->timestamp('edited_at')->nullable();
            // Précision microseconde : plusieurs messages peuvent être envoyés dans la même
            // seconde (rafale dans un groupe), il faut pouvoir les départager pour la pagination par curseur.
            $table->timestamps(6);
            $table->softDeletes();

            $table->index(['conversation_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
