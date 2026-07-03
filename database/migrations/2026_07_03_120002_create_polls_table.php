<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('polls', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // Pas de contrainte FK ici : "messages" est créé après "polls" (référence circulaire
            // message <-> poll). La contrainte est ajoutée dans add_message_foreign_to_polls_table.
            $table->uuid('message_id')->nullable();

            $table->string('question', 255);
            $table->boolean('allow_multiple')->default(false);
            $table->boolean('is_closed')->default(false);
            $table->timestamp('closes_at')->nullable();

            $table->foreignUuid('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('polls');
    }
};
