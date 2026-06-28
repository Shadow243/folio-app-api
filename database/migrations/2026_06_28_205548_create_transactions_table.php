<?php

use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('organisation_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('account_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('to_account_id')->nullable()->constrained('accounts')->nullOnDelete();

            $table->string('type');       // TransactionType enum
            $table->string('status');     // TransactionStatus enum

            $table->unsignedBigInteger('amount');  // en centimes
            $table->string('currency', 10);

            $table->string('category')->nullable();
            $table->text('description')->nullable();
            $table->string('reference')->nullable()->unique();

            // Qui a soumis / approuvé / rejeté
            $table->foreignUuid('submitted_by')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('rejected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('rejection_reason')->nullable();

            // Auditable
            $table->foreignUuid('created_by')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamp('transacted_at');
            $table->timestamps();

            $table->index(['organisation_id', 'status']);
            $table->index(['account_id', 'transacted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
