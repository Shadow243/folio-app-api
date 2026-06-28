<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organisation_user', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('organisation_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('role');

            // Workflow maker-checker
            $table->boolean('can_submit_transactions')->default(false);
            $table->unsignedBigInteger('transaction_limit')->default(0); // centimes, 0 = illimité

            $table->timestamp('joined_at');
            $table->foreignUuid('invited_by')->nullable()->constrained('users')->nullOnDelete();

            $table->unique(['organisation_id', 'user_id']);
            $table->index('organisation_id');
            $table->index('user_id');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organisation_user');
    }
};
